<?php

namespace Venusian\Installer\Workflows\Extensions;

use ProjectSaturnStudios\PocketFlow\Node;
use Throwable;
use Venusian\Installer\Enums\FirstPartyExtension;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;

/**
 * Clones each selected extension at its newest release on its line and runs
 * the install script it ships for this operating system, given the PHP binary
 * running the installer. The script builds for that binary, installs the
 * module into its extension directory and enables it; on Linux it asks for
 * sudo itself, which is why it gets the terminal.
 */
class InstallerNode extends Node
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
            'git' => $shared['git_binary'],
            'output_callback' => $shared['output_callback'] ?? null,
        ];
    }

    /**
     * @return array<string, string> Extension name => outcome.
     */
    public function exec(mixed $prep_res): mixed
    {
        $php = $this->host->phpBinary();
        $results = [];

        foreach ($prep_res['selected'] as $package) {
            $extension = FirstPartyExtension::from($package);
            $name = $extension->extension();
            $directory = null;

            try {
                $tag = $this->newestTag($prep_res['git'], $extension);

                if(is_null($tag)) {
                    $results[$name] = "failed (no {$extension->tagPattern()} release of {$extension->package()})";

                    continue;
                }

                $directory = $this->host->temporaryDirectory();
                $clone = "{$directory}/{$name}";
                $exit = $this->runner->run([$prep_res['git'], 'clone', '--quiet', '--depth', '1', '--branch', $tag, $extension->repository(), $clone], null, $prep_res['output_callback']);

                if($exit !== 0) {
                    $results[$name] = "failed (git clone exit code {$exit})";

                    continue;
                }

                $script = $extension->installerScript($this->host->osFamily());

                if(!$this->host->exists("{$clone}/{$script}")) {
                    $results[$name] = "failed ({$tag} has no {$script})";

                    continue;
                }

                $exit = $this->runner->run(['bash', "{$clone}/{$script}", $php], null, $prep_res['output_callback'], true);

                $results[$name] = match (true) {
                    $exit !== 0 => "failed (installer exit code {$exit})",
                    !$this->runner->succeeds([$php, '--ri', $name]) => "installed by the installer, but {$php} does not load it",
                    default => "installed ({$tag})",
                };
            } catch (Throwable $e) {
                $results[$name] = "failed ({$e->getMessage()})";
            } finally {
                if(!is_null($directory)) {
                    $this->host->remove($directory);
                }
            }
        }

        return $results;
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        $shared['extension_results'] = $exec_res;

        return null;
    }

    /** The highest release tag on the extension's line, or null when there is none. */
    private function newestTag(string $git, FirstPartyExtension $extension): ?string
    {
        $refs = $this->runner->output([$git, 'ls-remote', '--tags', '--refs', $extension->repository(), $extension->tagPattern()]);

        if(is_null($refs)) {
            return null;
        }

        $newest = null;
        foreach (preg_split('/\R/', $refs) ?: [] as $line) {
            if(preg_match('#refs/tags/(v'.preg_quote($extension->line(), '#').'\.\d+)$#', trim($line), $match) !== 1) {
                continue;
            }

            if(is_null($newest) || version_compare(ltrim($match[1], 'v'), ltrim($newest, 'v'), '>')) {
                $newest = $match[1];
            }
        }

        return $newest;
    }
}
