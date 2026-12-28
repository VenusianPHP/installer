<?php

namespace Venusian\Installer;

use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\ExecutableFinder;
use Venusian\Installer\Enums\InstallerPackage;
use Venusian\Installer\Enums\InstallerReleaseChannel;

/**
 * The machine the installer runs on, and the PHP binary running it.
 */
class Host
{
    public function phpBinary(): string
    {
        return PHP_BINARY;
    }

    /** The directory this PHP was configured to install its binaries into. */
    public function phpBindir(): string
    {
        return PHP_BINDIR;
    }

    /** The --prefix this PHP was configured with. */
    public function phpPrefix(): string
    {
        return PHP_PREFIX;
    }

    public function phpVersionId(): int
    {
        return PHP_VERSION_ID;
    }

    public function threadSafe(): bool
    {
        return (bool) PHP_ZTS;
    }

    /**
     * The command that runs a script under the PHP binary running the
     * installer: [PHP_BINARY, script] for a PHP script or phar, so its
     * shebang never picks another PHP from PATH; [script] for anything else.
     *
     * @return list<string>
     */
    public function phpCommand(string $script): array
    {
        return $this->isPhpScript($script) ? [$this->phpBinary(), $script] : [$script];
    }

    private function isPhpScript(string $path): bool
    {
        if (str_ends_with(strtolower($path), '.phar')) {
            return true;
        }

        $handle = is_file($path) ? @fopen($path, 'rb') : false;
        if ($handle === false) {
            return false;
        }

        $head = (string) fread($handle, 256);
        fclose($handle);

        $first_line = explode("\n", $head, 2)[0];

        return str_starts_with($head, '<?php')
            || (str_starts_with($head, '#!') && str_contains($first_line, 'php'));
    }

    /** A PHP_OS_FAMILY value. */
    public function osFamily(): string
    {
        return PHP_OS_FAMILY;
    }

    /** Whether the running PHP binary has the extension loaded. */
    public function loaded(string $extension): bool
    {
        return extension_loaded($extension);
    }

    public function home(): ?string
    {
        $home = getenv('HOME');

        return is_string($home) && $home !== '' ? $home : null;
    }

    /**
     * @param  list<string>  $extra_directories  Searched after PATH.
     */
    public function find(string $name, array $extra_directories = []): ?string
    {
        return (new ExecutableFinder)->find($name, null, $extra_directories);
    }

    /** Fetches a URL into an executable file, creating its directory. */
    public function download(string $url, string $path): bool
    {
        $filesystem = new Filesystem;

        try {
            $filesystem->mkdir(dirname($path));
            $filesystem->copy($url, $path, true);
            $filesystem->chmod($path, 0755);
        } catch (IOExceptionInterface) {
            $filesystem->remove($path);

            return false;
        }

        return true;
    }

    /**
     * The versions Packagist lists for a package, tagged releases then
     * development branches ("0.12.x-dev"), without a leading "v". Empty when
     * it lists none; null when Packagist could not be asked.
     *
     * @return ?list<string>
     */
    public function releases(string $package): ?array
    {
        $tagged = $this->packagistVersions($package, $package);
        $branches = $this->packagistVersions($package, "{$package}~dev");

        return is_null($tagged) || is_null($branches) ? null : [...$tagged, ...$branches];
    }

    /**
     * @return ?list<string>
     */
    private function packagistVersions(string $package, string $file): ?array
    {
        $context = stream_context_create(['http' => [
            'timeout' => InstallerReleaseChannel::HTTP_TIMEOUT_SECONDS->value,
            'ignore_errors' => true,
            'header' => 'User-Agent: '.InstallerPackage::USER_AGENT->value,
        ]]);

        $body = @file_get_contents("https://repo.packagist.org/p2/{$file}.json", false, $context);
        if ($body === false) {
            return null;
        }

        $status = (int) (explode(' ', $http_response_header[0] ?? '')[1] ?? 0);
        if ($status === 404) {
            return [];
        }

        $versions = json_decode($body, true)['packages'][$package] ?? null;
        if ($status !== 200 || ! is_array($versions)) {
            return null;
        }

        return array_map(fn (array $version): string => ltrim((string) $version['version'], 'v'), array_values($versions));
    }

    /** The body a URL answers with, or null when it answers with none: not found, or not reached. */
    public function fetch(string $url): ?string
    {
        $context = stream_context_create(['http' => [
            'timeout' => InstallerReleaseChannel::HTTP_TIMEOUT_SECONDS->value,
            'header' => 'User-Agent: '.InstallerPackage::USER_AGENT->value,
        ]]);

        $body = @file_get_contents($url, false, $context);

        return $body === false ? null : $body;
    }

    /** The path with every link in it followed, or the path itself when it cannot be resolved. */
    public function realPath(string $path): string
    {
        $real = realpath($path);

        return $real === false ? $path : $real;
    }

    /** A new, empty directory of the caller's own under the system's temporary directory. */
    public function temporaryDirectory(): string
    {
        $path = sys_get_temp_dir().'/venusian-installer-'.bin2hex(random_bytes(6));
        (new Filesystem)->mkdir($path, 0700);

        return $path;
    }

    /** A file's contents, or null when it cannot be read. */
    public function read(string $path): ?string
    {
        $contents = is_file($path) ? @file_get_contents($path) : false;

        return $contents === false ? null : $contents;
    }

    /** Writes a file, answering whether it could. */
    public function write(string $path, string $contents): bool
    {
        try {
            (new Filesystem)->dumpFile($path, $contents);
        } catch (IOExceptionInterface) {
            return false;
        }

        return true;
    }

    public function exists(string $path): bool
    {
        return file_exists($path);
    }

    public function remove(string $path): void
    {
        (new Filesystem)->remove($path);
    }
}
