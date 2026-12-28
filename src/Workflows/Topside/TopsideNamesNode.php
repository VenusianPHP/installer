<?php

namespace Venusian\Installer\Workflows\Topside;

use ProjectSaturnStudios\PocketFlow\Node;
use Venusian\Installer\Enums\PresentationMode;
use Venusian\Installer\Enums\SkeletonPackage;
use Venusian\Installer\Host;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Asks what topside:install is to call the entry script and the main
 * application, and how the application presents itself. Each answer is
 * checked as topside:install checks it, so the run after composer require
 * does not stop on one.
 */
class TopsideNamesNode extends Node
{
    public function __construct(private Host $host = new Host)
    {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return $shared['directory'];
    }

    /**
     * @return array{entry: string, application: string, mode: string}
     */
    public function exec(mixed $prep_res): mixed
    {
        $entry = text(
            label: 'What should the entry script be called?',
            default: SkeletonPackage::ENTRY->value,
            required: true,
            validate: fn (string $name): ?string => $this->entryError($prep_res, $name),
        );

        $application = text(
            label: 'What should the main application class be called?',
            default: SkeletonPackage::APPLICATION->value,
            required: true,
            validate: fn (string $name): ?string => $this->applicationError($prep_res, $name),
        );

        $modes = [];
        foreach (PresentationMode::cases() as $mode) {
            $modes[$mode->value] = "{$mode->value} — {$mode->description()}";
        }

        $mode = select(
            label: "How does {$application} present itself?",
            options: $modes,
            default: PresentationMode::TOOLKIT->value,
        );

        return ['entry' => $entry, 'application' => $application, 'mode' => (string) $mode];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['topside_names'] = $exec_res;

        return 'install-topside';
    }

    private function entryError(string $directory, string $name): ?string
    {
        if(!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name)) {
            return 'Use letters, digits, dots, dashes and underscores, starting with a letter or digit.';
        }

        return $name !== SkeletonPackage::ENTRY->value && $this->host->exists("{$directory}/{$name}") ? "[{$name}] already exists." : null;
    }

    private function applicationError(string $directory, string $name): ?string
    {
        $tokens = token_get_all("<?php {$name}");

        if(count($tokens) !== 2 || !is_array($tokens[1]) || $tokens[1][0] !== T_STRING) {
            return "[{$name}] is not a class name PHP takes.";
        }

        return $name !== SkeletonPackage::APPLICATION->value && $this->host->exists("{$directory}/app/{$name}.php") ? "[app/{$name}.php] already exists." : null;
    }
}
