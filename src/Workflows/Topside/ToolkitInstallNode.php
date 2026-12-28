<?php

namespace Venusian\Installer\Workflows\Topside;

use ProjectSaturnStudios\PocketFlow\Node;
use Venusian\Installer\Enums\FirstPartyExtension;
use Venusian\Installer\Enums\Toolkit;
use Venusian\Installer\Enums\ToolkitEnvironment;
use Venusian\Installer\Enums\VideoPackage;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;
use Venusian\Installer\Workflows\Extensions\ExtensionsFlow;

/**
 * Installs the selected toolkits: first the extensions they run on, through
 * the extension flow with no list (one already loaded is left alone), then
 * each adapter with `composer require`. An adapter is required only once
 * every extension it needs loads in the PHP binary running the installer,
 * since its composer.json requires them. The extension flow offers gstreamer
 * with gtk or raven and avkit with appkit; a video package is then required once its extension
 * loads and the adapter of a toolkit it plays for is installed. The first
 * toolkit installed is named in the application's .env as the one its
 * windows open on, since Topside picks none by itself.
 */
class ToolkitInstallNode extends Node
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
            'selected' => $shared['toolkits_selected'],
            'composer' => $shared['composer_command'],
            'directory' => $shared['directory'],
            'interactive' => $shared['interactive'] ?? false,
            'output_callback' => $shared['output_callback'] ?? null,
        ];
    }

    /**
     * @return array{results: array<string, string>, extensions: array<string, mixed>}
     *         Toolkit or video package name => outcome, and the extension flow's bag.
     */
    public function exec(mixed $prep_res): mixed
    {
        $toolkits = array_map(fn (string $value): Toolkit => Toolkit::from($value), $prep_res['selected']);
        $catalog = array_map(fn (Toolkit $toolkit): FirstPartyExtension => $toolkit->extension(), $toolkits);

        $extensions = [
            'interactive' => $prep_res['interactive'],
            'output_callback' => $prep_res['output_callback'],
        ];
        (new ExtensionsFlow($this->host, $this->runner, $catalog, ask: false, pick: false))->run($extensions);

        $php = $this->host->phpBinary();
        $results = [];

        foreach ($toolkits as $toolkit) {
            $name = $toolkit->extension()->extension();

            if(!$this->runner->succeeds([$php, '--ri', $name])) {
                $why = $extensions['extension_results'][$name] ?? $extensions['extensions_note'] ?? 'not loaded';
                $results[$toolkit->key()] = "not installed: ext-{$name} ({$why})";

                continue;
            }

            $exit = $this->runner->run(
                [...$prep_res['composer'], 'require', $toolkit->value, '--no-interaction'],
                $prep_res['directory'],
                $prep_res['output_callback'],
            );

            $results[$toolkit->key()] = $exit === 0
                ? 'installed'
                : "not installed: composer require {$toolkit->package()} failed (exit code {$exit})";
        }

        foreach (VideoPackage::cases() as $video) {
            $outcome = $this->installVideo($video, $results, $extensions, $prep_res);

            if(!is_null($outcome)) {
                $results[$video->key()] = $outcome;
            }
        }

        $default = $this->nameDefault($toolkits, $results, $prep_res['directory']);

        if(!is_null($default)) {
            $results['default'] = $default;
        }

        return ['results' => $results, 'extensions' => $extensions];
    }

    /**
     * Names the first installed toolkit as ui-toolkits.default through
     * UI_TOOLKITS_DEFAULT_LIBRARY in the application's .env, unless the file
     * names one already. Null when no toolkit was installed.
     *
     * @param  list<Toolkit>  $toolkits
     * @param  array<string, string>  $results
     */
    private function nameDefault(array $toolkits, array $results, string $directory): ?string
    {
        $installed = array_values(array_filter($toolkits, fn (Toolkit $toolkit): bool => ($results[$toolkit->key()] ?? null) === 'installed'));

        if($installed === []) {
            return null;
        }

        $key = $installed[0]->key();
        $variable = ToolkitEnvironment::DEFAULT_LIBRARY->value;
        $path = "{$directory}/.env";
        $env = $this->host->read($path);

        if(is_null($env)) {
            return "not named: {$path} cannot be read, so set {$variable}={$key} there";
        }

        if(preg_match('/^'.preg_quote($variable, '/').'=(\S+)/m', $env, $match) === 1) {
            return "{$match[1]}, as .env already names it";
        }

        $env = preg_match('/^'.preg_quote($variable, '/').'=\s*$/m', $env) === 1
            ? (string) preg_replace('/^'.preg_quote($variable, '/').'=\s*$/m', "{$variable}={$key}", $env, 1)
            : rtrim($env, "\n")."\n\n{$variable}={$key}\n";

        return $this->host->write($path, $env)
            ? "{$key} ({$variable} in .env)"
            : "not named: {$path} cannot be written, so set {$variable}={$key} there";
    }

    /**
     * Requires the video package when a toolkit it plays for was installed and
     * its extension loads. Null when there is nothing to say: no such toolkit,
     * or its extension neither loads nor was installed in this run.
     *
     * @param  array<string, string>  $results
     * @param  array<string, mixed>  $extensions
     * @param  array<string, mixed>  $prep_res
     */
    private function installVideo(VideoPackage $video, array $results, array $extensions, array $prep_res): ?string
    {
        $played = array_filter($video->toolkits(), fn (Toolkit $toolkit): bool => ($results[$toolkit->key()] ?? null) === 'installed');
        $name = $video->extension()->extension();

        if($played === []) {
            return null;
        }

        if(!$this->runner->succeeds([$this->host->phpBinary(), '--ri', $name])) {
            $why = $extensions['extension_results'][$name] ?? null;

            return is_null($why) ? null : "not installed: ext-{$name} ({$why})";
        }

        $exit = $this->runner->run(
            [...$prep_res['composer'], 'require', $video->value, '--no-interaction'],
            $prep_res['directory'],
            $prep_res['output_callback'],
        );

        return $exit === 0
            ? 'installed'
            : "not installed: composer require {$video->package()} failed (exit code {$exit})";
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['toolkit_results'] = $exec_res['results'];

        return null;
    }
}
