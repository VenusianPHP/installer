<?php

namespace Venusian\Installer\Workflows\Topside;

use ProjectSaturnStudios\PocketFlow\Node;
use Venusian\Installer\Enums\SkeletonPackage;
use Venusian\Installer\Enums\TopsidePackage;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;

/**
 * Requires venusian/topside in the application, then runs its install:topside
 * through the application's own console with the names TopsideNamesNode
 * asked for, both under the PHP binary running the installer.
 */
class TopsideInstallNode extends Node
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
            'names' => $shared['topside_names'],
        ];
    }

    /**
     * @return array{installed: bool, outcome: string}
     */
    public function exec(mixed $prep_res): mixed
    {
        $package = explode(':', TopsidePackage::COMPOSER->value)[0];

        $required = $this->runner->run(
            [...$prep_res['composer'], 'require', TopsidePackage::COMPOSER->value, '--no-interaction'],
            $prep_res['directory'],
            $prep_res['output_callback'],
        );

        if($required !== 0) {
            return ['installed' => false, 'outcome' => "composer require {$package} failed (exit code {$required})."];
        }

        ['entry' => $entry, 'application' => $application, 'kernel' => $kernel] = $prep_res['names'];
        $command = TopsidePackage::INSTALL_COMMAND->value;

        $set_up = $this->runner->run(
            [
                $this->host->phpBinary(),
                SkeletonPackage::CONSOLE->value,
                $command,
                "--entry={$entry}",
                "--application={$application}",
                "--kernel={$kernel}",
                '--no-interaction',
            ],
            $prep_res['directory'],
            $prep_res['output_callback'],
        );

        return [
            'installed' => true,
            'outcome' => $set_up === 0
                ? "installed, {$entry} runs App\\{$application} ({$kernel})"
                : "installed, but {$command} failed (exit code {$set_up})",
        ];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if(!$exec_res['installed']) {
            $shared['topside_note'] = $exec_res['outcome'];

            return null;
        }

        $shared['topside_result'] = $exec_res['outcome'];

        return 'offer-toolkits';
    }
}
