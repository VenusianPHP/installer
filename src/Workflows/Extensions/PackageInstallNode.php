<?php

namespace Venusian\Installer\Workflows\Extensions;

use ProjectSaturnStudios\PocketFlow\Node;
use Throwable;
use Venusian\Installer\Enums\FirstPartyExtension;
use Venusian\Installer\Enums\PackageSource;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;

/**
 * Installs the ready-built packages of the selected extensions the tap or the
 * repository carries, for the running PHP's series: from the
 * php-io-extensions Homebrew tap on macOS, from its signed apt repository on
 * Debian and Ubuntu, which is added first when the machine does not have it.
 * One install for all of them, on the terminal, so sudo and the package
 * manager can ask. The extensions with no package go on to PIE.
 */
class PackageInstallNode extends Node
{
    public function __construct(
        private Host $host = new Host,
        private ProcessRunner $runner = new ProcessRunner,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        $packaged = array_values(array_intersect($shared['extensions_selected'], $shared['extensions_packaged']));

        return [
            'packaged' => array_map(fn (string $package): FirstPartyExtension => FirstPartyExtension::from($package), $packaged),
            'left' => array_values(array_diff($shared['extensions_selected'], $packaged)),
            'series' => $shared['php_series'],
            'manager' => $shared['package_manager'],
            'output_callback' => $shared['output_callback'] ?? null,
        ];
    }

    /**
     * @return array<string, string> Extension name => outcome.
     */
    public function exec(mixed $prep_res): mixed
    {
        $darwin = $this->host->osFamily() === 'Darwin';
        $by = $darwin ? 'Homebrew' : 'apt';
        $php = $this->host->phpBinary();

        try {
            $failure = $darwin ? $this->brew($prep_res) : $this->apt($prep_res);
        } catch (Throwable $e) {
            $failure = $e->getMessage();
        }

        $results = [];
        foreach ($prep_res['packaged'] as $extension) {
            $name = $extension->extension();

            $results[$name] = match (true) {
                !is_null($failure) => "failed ({$failure})",
                !$this->runner->succeeds([$php, '--ri', $name]) => "installed by {$by}, but {$php} does not load it",
                default => 'installed',
            };
        }

        return $results;
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['extension_results'] = $exec_res;

        if($prep_res['left'] === []) {
            return null;
        }

        $shared['extensions_selected'] = $prep_res['left'];

        return 'find-php-config';
    }

    /**
     * A thread-safe PHP's extension formula depends on that PHP's formula in
     * shivammathur/php, and Homebrew loads a dependency from a tap only once
     * it is trusted: that one formula is trusted first, nothing else in its
     * tap.
     *
     * @param  array<string, mixed>  $prep_res
     * @return ?string Why it failed, or null.
     */
    private function brew(array $prep_res): ?string
    {
        $brew = $prep_res['manager']['binary'];

        if(str_ends_with($prep_res['series'], '-zts')) {
            $php_formula = PackageSource::BREW_PHP_TAP->value.'/'.$prep_res['manager']['php_formula'];
            $exit = $this->runner->run([$brew, 'trust', '--formula', $php_formula], null, $prep_res['output_callback']);

            if($exit !== 0) {
                return "brew trust {$php_formula} exit code {$exit}";
            }
        }

        $formulae = array_map(
            fn (FirstPartyExtension $extension): string => PackageSource::BREW_TAP->value.'/'.$extension->systemPackage($prep_res['series']),
            $prep_res['packaged'],
        );
        $exit = $this->runner->run([$brew, 'install', ...$formulae], null, $prep_res['output_callback'], true);

        return $exit === 0 ? null : "brew install exit code {$exit}";
    }

    /**
     * @param  array<string, mixed>  $prep_res
     * @return ?string Why it failed, or null.
     */
    private function apt(array $prep_res): ?string
    {
        $apt = $prep_res['manager']['binary'];
        $sudo = $this->runner->output(['id', '-u']) === '0' ? [] : ['sudo'];

        if(!$this->host->exists(PackageSource::APT_LIST->value)) {
            $failure = $this->addRepository($sudo, $prep_res['manager']['codename'], $prep_res['output_callback']);

            if(!is_null($failure)) {
                return $failure;
            }
        }

        $exit = $this->runner->run([...$sudo, $apt, 'update'], null, $prep_res['output_callback'], true);

        if($exit !== 0) {
            return "apt-get update exit code {$exit}";
        }

        $packages = array_map(fn (FirstPartyExtension $extension): string => $extension->systemPackage($prep_res['series']), $prep_res['packaged']);
        $exit = $this->runner->run([...$sudo, $apt, 'install', '-y', ...$packages], null, $prep_res['output_callback'], true);

        return $exit === 0 ? null : "apt-get install exit code {$exit}";
    }

    /**
     * The repository's key into /etc/apt/keyrings and its line into
     * sources.list.d, as its README sets it up.
     *
     * @param  list<string>  $sudo
     * @return ?string Why it failed, or null.
     */
    private function addRepository(array $sudo, string $codename, ?callable $output): ?string
    {
        $keyring = PackageSource::APT_KEYRING->value;
        $steps = [
            [...$sudo, 'install', '-d', '-m', '0755', dirname($keyring)],
            [...$sudo, 'curl', '-fsSL', '-o', $keyring, PackageSource::APT_KEY_URL->value],
        ];

        foreach ($steps as $command) {
            $exit = $this->runner->run($command, null, $output, true);

            if($exit !== 0) {
                return 'adding the apt repository: '.implode(' ', array_slice($command, count($sudo), 2))." exit code {$exit}";
            }
        }

        $directory = $this->host->temporaryDirectory();

        try {
            $list = $directory.'/'.basename(PackageSource::APT_LIST->value);

            if(!$this->host->write($list, PackageSource::aptLine($codename))) {
                return "adding the apt repository: {$list} could not be written";
            }

            $exit = $this->runner->run([...$sudo, 'install', '-m', '0644', $list, PackageSource::APT_LIST->value], null, $output, true);
        } finally {
            $this->host->remove($directory);
        }

        return $exit === 0 ? null : "adding the apt repository: install {$list} exit code {$exit}";
    }
}
