<?php

namespace Venusian\Installer\Workflows\Extensions;

use ProjectSaturnStudios\PocketFlow\Node;
use Venusian\Installer\Actions\ResolveExtensionState;
use Venusian\Installer\Enums\FirstPartyExtension;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;
use function Laravel\Prompts\confirm;

/**
 * Offers the companions of the selected extensions (gstreamer with gtk or
 * raven, avkit with appkit) before they are installed. A companion is not offered when the run
 * is not interactive, when it cannot be installed here (another operating
 * system, already loaded, not on Packagist), or when pkg-config does not
 * find the library it builds against.
 */
class CompanionOfferNode extends Node
{
    public function __construct(
        private Host $host = new Host,
        private ProcessRunner $runner = new ProcessRunner,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return [
            'selected' => $shared['extensions_selected'],
            'tokens' => $shared['extension_tokens'] ?? [],
            'interactive' => $shared['interactive'] ?? false,
        ];
    }

    /**
     * @return array{selected: list<string>, tokens: array<string, string>}
     */
    public function exec(mixed $prep_res): mixed
    {
        $selected = $prep_res['selected'];
        $tokens = $prep_res['tokens'];

        if(!$prep_res['interactive']) {
            return ['selected' => $selected, 'tokens' => $tokens];
        }

        foreach ($this->companions($selected) as $companion => $for) {
            $extension = FirstPartyExtension::from($companion);
            [$reason, $token] = ResolveExtensionState::run($this->host, $extension);

            if(!is_null($reason) || !$this->libraryFound($extension)) {
                continue;
            }

            $accepted = confirm(
                label: "Install {$extension->extension()} as well?",
                hint: ucfirst($extension->description()).'. Selected: '.implode(', ', $for).'.',
            );

            if($accepted) {
                $selected[] = $companion;
                $tokens[$companion] = $token;
            }
        }

        return ['selected' => $selected, 'tokens' => $tokens];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['extensions_selected'] = $exec_res['selected'];
        $shared['extension_tokens'] = $exec_res['tokens'];

        return 'choose-route';
    }

    /**
     * Each companion of the selection that is not selected itself, with the
     * names of the selected extensions it comes with.
     *
     * @param  list<string>  $selected  FirstPartyExtension values.
     * @return array<string, list<string>>
     */
    private function companions(array $selected): array
    {
        $companions = [];

        foreach ($selected as $package) {
            $extension = FirstPartyExtension::from($package);

            foreach ($extension->companions() as $companion) {
                if(!in_array($companion->value, $selected, true)) {
                    $companions[$companion->value][] = $extension->extension();
                }
            }
        }

        return $companions;
    }

    /**
     * Whether pkg-config finds every module the extension builds against;
     * true for one that names none.
     */
    private function libraryFound(FirstPartyExtension $extension): bool
    {
        $modules = $extension->pkgConfigModules();

        if(is_null($modules)) {
            return true;
        }

        $pkg_config = $this->host->find('pkg-config');

        return !is_null($pkg_config) && $this->runner->succeeds([$pkg_config, '--exists', $modules]);
    }
}
