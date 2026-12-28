<?php

namespace Venusian\Installer\Workflows\Extensions;

use ProjectSaturnStudios\PocketFlow\Node;
use Venusian\Installer\Enums\AptRelease;
use Venusian\Installer\Enums\FirstPartyExtension;
use Venusian\Installer\Enums\InstallRoute;
use Venusian\Installer\Enums\PackageSource;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;
use function Laravel\Prompts\note;
use function Laravel\Prompts\select;

/**
 * Works out which routes this machine can take for the selected extensions,
 * then which one to take: the one `via` names, the only one there is, or the
 * one picked from the list. Without a terminal and without `via` it is PIE,
 * as it always was.
 *
 * Packages need the running PHP to be one that package manager installed,
 * since they are built for its PHP and no other: on macOS a Homebrew PHP, on
 * Debian 13 and Ubuntu 24.04 and 26.04 an apt PHP, of the 8.4, 8.5 or 8.6
 * series. The tap and the repository do not carry every extension, so what
 * they carry is asked per extension; with packages picked, an extension they
 * lack is built by PIE.
 */
class RouteNode extends Node
{
    public function __construct(
        private Host $host = new Host,
        private ProcessRunner $runner = new ProcessRunner,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        $os = $this->host->osFamily();
        $series = intdiv($this->host->phpVersionId(), 10000).'.'.(intdiv($this->host->phpVersionId(), 100) % 100).($this->host->threadSafe() ? '-zts' : '');
        $selected = array_map(fn (string $package): FirstPartyExtension => FirstPartyExtension::from($package), $shared['extensions_selected']);
        $manager = $os === 'Darwin' ? $this->homebrew($series) : $this->apt($series);
        $carried = is_null($manager['reason']) ? $this->carried($selected, $series, $manager) : [];

        if(is_null($manager['reason']) && $carried === []) {
            $manager['reason'] = 'it has no package of '.implode(' or ', array_map(fn (FirstPartyExtension $extension): string => $extension->extension(), $selected))." for PHP {$series}";
        }

        $git = $this->host->find('git');

        return [
            'os' => $os,
            'via' => $shared['via'] ?? null,
            'interactive' => $shared['interactive'] ?? false,
            'series' => $series,
            'git' => $git,
            'manager' => $manager,
            'carried' => $carried,
            'selected' => $selected,
            'reasons' => [
                InstallRoute::PACKAGES->value => $manager['reason'],
                InstallRoute::PIE->value => null,
                InstallRoute::INSTALLER->value => is_null($git) ? 'needs git' : null,
            ],
        ];
    }

    /**
     * @return array{note: ?string, route: ?string}
     */
    public function exec(mixed $prep_res): mixed
    {
        $os = $prep_res['os'];

        if(!is_null($prep_res['via'])) {
            $route = InstallRoute::tryFrom(strtolower($prep_res['via']));

            if(is_null($route)) {
                return ['note' => "Unknown route [{$prep_res['via']}]. Choose one of: ".InstallRoute::names().'.', 'route' => null];
            }

            $reason = $prep_res['reasons'][$route->value];

            return is_null($reason)
                ? ['note' => null, 'route' => $route->value]
                : ['note' => "Cannot install with {$route->label($os)}: {$reason}.", 'route' => null];
        }

        $available = array_keys(array_filter($prep_res['reasons'], fn (?string $reason): bool => is_null($reason)));

        if(!$prep_res['interactive'] || $available === [InstallRoute::PIE->value]) {
            return ['note' => null, 'route' => InstallRoute::PIE->value];
        }

        $options = [];
        $unavailable = [];
        foreach (InstallRoute::cases() as $route) {
            $reason = $prep_res['reasons'][$route->value];

            if(!is_null($reason)) {
                $unavailable[] = "{$route->label($os)} ({$reason})";

                continue;
            }

            $options[$route->value] = "{$route->label($os)} — ".($this->coverage($route, $prep_res) ?? $route->description($os));
        }

        if($unavailable !== []) {
            note('Not available here: '.implode(', ', $unavailable).'.');
        }

        return ['note' => null, 'route' => (string) select(label: 'Install them with', options: $options)];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if(!is_null($exec_res['note'])) {
            $shared['extensions_note'] = $exec_res['note'];

            return null;
        }

        $shared['install_route'] = $exec_res['route'];
        $shared['php_series'] = $prep_res['series'];
        $shared['git_binary'] = $prep_res['git'];
        $shared['package_manager'] = $prep_res['manager'];
        $shared['extensions_packaged'] = array_map(fn (FirstPartyExtension $extension): string => $extension->value, $prep_res['carried']);

        return match (InstallRoute::from($exec_res['route'])) {
            InstallRoute::PACKAGES => 'install-packages',
            InstallRoute::PIE => 'find-php-config',
            InstallRoute::INSTALLER => 'run-installers',
        };
    }

    /**
     * What the packages row says when they cover only part of the selection:
     * which extensions they are for, and which PIE builds. Null otherwise.
     *
     * @param  array<string, mixed>  $prep_res
     */
    private function coverage(InstallRoute $route, array $prep_res): ?string
    {
        if($route !== InstallRoute::PACKAGES || count($prep_res['carried']) === count($prep_res['selected'])) {
            return null;
        }

        $name = fn (FirstPartyExtension $extension): string => $extension->extension();
        $left = array_udiff($prep_res['selected'], $prep_res['carried'], fn (FirstPartyExtension $a, FirstPartyExtension $b): int => strcmp($a->value, $b->value));

        return 'ready-built '.implode(', ', array_map($name, $prep_res['carried'])).'; PIE builds '.implode(', ', array_map($name, $left));
    }

    /**
     * The selected extensions the tap or the repository carries for this PHP series.
     *
     * @param  list<FirstPartyExtension>  $selected
     * @param  array{reason: ?string, binary: ?string, php_formula: ?string, codename: ?string, architecture: ?string}  $manager
     * @return list<FirstPartyExtension>
     */
    private function carried(array $selected, string $series, array $manager): array
    {
        if($this->host->osFamily() === 'Darwin') {
            return array_values(array_filter(
                $selected,
                fn (FirstPartyExtension $extension): bool => !is_null($this->host->fetch(PackageSource::brewFormula($extension->systemPackage($series)))),
            ));
        }

        $index = (string) $this->host->fetch(PackageSource::aptIndex((string) $manager['codename'], (string) $manager['architecture']));

        return array_values(array_filter(
            $selected,
            fn (FirstPartyExtension $extension): bool => preg_match('/^Package: '.preg_quote($extension->systemPackage($series), '/').'$/m', $index) === 1,
        ));
    }

    /**
     * @return array{reason: ?string, binary: ?string, php_formula: ?string, codename: ?string, architecture: ?string}
     */
    private function homebrew(string $series): array
    {
        $php = $this->host->phpBinary();
        $brew = $this->host->find('brew');

        if(is_null($brew)) {
            return $this->unavailable('needs Homebrew');
        }

        $prefix = (string) $this->runner->output([$brew, '--prefix']);
        $cellar = rtrim($prefix, '/').'/Cellar/';
        $real = $this->host->realPath($php);

        if($prefix === '' || !str_starts_with($real, $cellar)) {
            return $this->unavailable("{$php} is not a Homebrew PHP");
        }

        $reason = $this->seriesReason($series);

        return is_null($reason)
            ? ['reason' => null, 'binary' => $brew, 'php_formula' => explode('/', substr($real, strlen($cellar)))[0], 'codename' => null, 'architecture' => null]
            : $this->unavailable($reason);
    }

    /**
     * @return array{reason: ?string, binary: ?string, php_formula: ?string, codename: ?string, architecture: ?string}
     */
    private function apt(string $series): array
    {
        $php = $this->host->phpBinary();
        $apt = $this->host->find('apt-get');

        if(is_null($apt)) {
            return $this->unavailable('needs apt');
        }

        $codename = (string) $this->runner->output(['sh', '-c', '. /etc/os-release && echo "$VERSION_CODENAME"']);

        if(is_null(AptRelease::tryFrom($codename))) {
            return $this->unavailable('the apt repository publishes for '.AptRelease::names().' only');
        }

        if(!$this->runner->succeeds(['dpkg', '-S', $this->host->realPath($php)])) {
            return $this->unavailable("{$php} is not a PHP apt installed");
        }

        $reason = $this->seriesReason($series);

        if(!is_null($reason)) {
            return $this->unavailable($reason);
        }

        return ['reason' => null, 'binary' => $apt, 'php_formula' => null, 'codename' => $codename, 'architecture' => (string) $this->runner->output(['dpkg', '--print-architecture'])];
    }

    private function seriesReason(string $series): ?string
    {
        $base = str_replace('-zts', '', $series);

        return in_array($base, ['8.4', '8.5', '8.6'], true) ? null : "no packages for PHP {$base}";
    }

    /**
     * @return array{reason: string, binary: null, php_formula: null, codename: null, architecture: null}
     */
    private function unavailable(string $reason): array
    {
        return ['reason' => $reason, 'binary' => null, 'php_formula' => null, 'codename' => null, 'architecture' => null];
    }
}
