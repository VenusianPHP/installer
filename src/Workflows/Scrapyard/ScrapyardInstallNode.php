<?php

namespace Venusian\Installer\Workflows\Scrapyard;

use ProjectSaturnStudios\PocketFlow\Node;
use Venusian\Installer\Enums\ScrapyardAdapter;
use Venusian\Installer\Enums\ScrapyardPackage;
use Venusian\Installer\Enums\SkeletonPackage;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;

/**
 * Requires scrapyard-io/framework in the application, runs its
 * scrapyard-io:install for the adapter picked through the application's own
 * console, then requires the adapter's package, all under the PHP binary
 * running the installer. The command has the terminal: it asks how to install
 * the extensions the adapter needs, and the route it takes may ask for a sudo
 * password. The adapter's package requires those extensions, so it is
 * required only once the command has ended well.
 */
class ScrapyardInstallNode extends Node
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
            'composer' => $shared['composer_command'],
            'directory' => $shared['directory'],
            'output_callback' => $shared['output_callback'] ?? null,
            'adapter' => ScrapyardAdapter::from($shared['scrapyard_adapter']),
        ];
    }

    /**
     * @return array{installed: bool, outcome: string}
     */
    public function exec(mixed $prep_res): mixed
    {
        $adapter = $prep_res['adapter'];
        $package = explode(':', ScrapyardPackage::COMPOSER->value)[0];

        $required = $this->runner->run(
            [...$prep_res['composer'], 'require', ScrapyardPackage::COMPOSER->value, '--no-interaction'],
            $prep_res['directory'],
            $prep_res['output_callback'],
        );

        if($required !== 0) {
            return ['installed' => false, 'outcome' => "composer require {$package} failed (exit code {$required})."];
        }

        $command = ScrapyardPackage::INSTALL_COMMAND->value;

        $set_up = $this->runner->run(
            [$this->host->phpBinary(), SkeletonPackage::CONSOLE->value, $command, "--driver={$adapter->key()}"],
            $prep_res['directory'],
            $prep_res['output_callback'],
            true,
        );

        if($set_up !== 0) {
            return ['installed' => true, 'outcome' => "installed, but {$command} did not finish (exit code {$set_up}), so {$adapter->package()} is not required"];
        }

        $adapter_required = $this->runner->run(
            [...$prep_res['composer'], 'require', $adapter->value, '--no-interaction'],
            $prep_res['directory'],
            $prep_res['output_callback'],
        );

        return [
            'installed' => true,
            'outcome' => $adapter_required === 0
                ? "installed, on the {$adapter->key()} driver of {$adapter->package()}"
                : "installed, but composer require {$adapter->package()} failed (exit code {$adapter_required})",
        ];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared[$exec_res['installed'] ? 'scrapyard_result' : 'scrapyard_note'] = $exec_res['outcome'];

        return null;
    }
}
