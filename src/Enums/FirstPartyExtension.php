<?php

namespace Venusian\Installer\Enums;

/**
 * Venusian's first-party PHP extensions, installed through PIE. Each value is
 * the token `pie install` takes: the Packagist package and its version line.
 */
enum FirstPartyExtension: string
{
    case EPOLL = 'php-io-extensions/epoll:^0.12';
    case KQUEUE = 'php-io-extensions/kqueue:^0.12';
    case MULTICURL = 'php-io-extensions/multicurl:^0.12';
    case APPKIT = 'php-io-extensions/appkit:^0.12';
    case GTK = 'php-io-extensions/gtk:^0.12';
    case QT = 'php-io-extensions/qt:^0.12';
    case RAVEN = 'php-io-extensions/raven:^0.12';
    case GSTREAMER = 'php-io-extensions/gstreamer:^0.12';
    case AVKIT = 'php-io-extensions/avkit:^0.12';

    /**
     * The ones the framework itself picks up when loaded: what `new` and
     * `install:ext` offer.
     *
     * @return list<self>
     */
    public static function core(): array
    {
        return [self::EPOLL, self::KQUEUE, self::MULTICURL];
    }

    /**
     * The ones Topside's toolkits run on: what `install:toolkit-ext` offers.
     *
     * @return list<self>
     */
    public static function toolkits(): array
    {
        return [self::APPKIT, self::GTK, self::QT, self::RAVEN];
    }

    /**
     * The extensions offered along with this one when it is selected: the
     * gtk and raven toolkits play video through GStreamer, the appkit one
     * through AVKit.
     *
     * @return list<self>
     */
    public function companions(): array
    {
        return match ($this) {
            self::GTK, self::RAVEN => [self::GSTREAMER],
            self::APPKIT => [self::AVKIT],
            default => [],
        };
    }

    /**
     * The pkg-config modules the extension builds against, when it is offered
     * only once they are there; null when it is offered without asking.
     */
    public function pkgConfigModules(): ?string
    {
        return match ($this) {
            self::GSTREAMER => 'gstreamer-1.0 >= 1.24.2 gstreamer-app-1.0 >= 1.24.2 gstreamer-video-1.0 >= 1.24.2 gstreamer-audio-1.0 >= 1.24.2 gstreamer-pbutils-1.0 >= 1.24.2',
            default => null,
        };
    }

    /**
     * The case of the catalog PHP loads under this name, or null.
     *
     * @param  ?list<self>  $catalog  Every case when null.
     */
    public static function named(string $extension, ?array $catalog = null): ?self
    {
        foreach ($catalog ?? self::cases() as $case) {
            if ($case->extension() === strtolower($extension)) {
                return $case;
            }
        }

        return null;
    }

    /** The name PHP loads it under. */
    public function extension(): string
    {
        return strtolower($this->name);
    }

    /** The Packagist package, without the version line. */
    public function package(): string
    {
        return explode(':', $this->value)[0];
    }

    /**
     * The package that carries the extension for a PHP series, in the
     * php-io-extensions apt repository and Homebrew tap alike.
     *
     * @param  string  $series  Such as 8.4, or 8.4-zts for the thread-safe PHP.
     */
    public function systemPackage(string $series): string
    {
        return 'php'.$series.'-'.str_replace('_', '-', $this->extension());
    }

    /** The extension's repository, which its Packagist name is also the GitHub path of. */
    public function repository(): string
    {
        return "https://github.com/{$this->package()}.git";
    }

    /** The release tags a clone may take: the line the value pins. */
    public function tagPattern(): string
    {
        return "v{$this->line()}.*";
    }

    /**
     * The install script at the root of the extension's repository for this
     * operating system. Each takes the PHP binaries to install into as its
     * arguments.
     *
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function installerScript(string $os_family): string
    {
        return $os_family === 'Darwin' ? 'install-macos.sh' : 'install-debian-trixie.sh';
    }

    /** The release line the value pins: "0.12" for "^0.12". */
    public function line(): string
    {
        return ltrim(explode(':', $this->value)[1], '^');
    }

    /** The token for the line's development branch: "vendor/name:0.12.x-dev". */
    public function developmentToken(): string
    {
        return "{$this->package()}:{$this->line()}.x-dev";
    }

    public function description(): string
    {
        return match ($this) {
            self::EPOLL => 'event loop waiting on Linux',
            self::KQUEUE => 'event loop waiting on macOS',
            self::MULTICURL => 'HTTP requests that run on the event loop',
            self::APPKIT => 'native macOS windows and controls',
            self::GTK => 'GTK 4 windows and controls',
            self::QT => 'Qt 6 windows and controls',
            self::RAVEN => 'Raven windows and controls',
            self::GSTREAMER => 'GStreamer video for the gtk and raven toolkits',
            self::AVKIT => 'AVKit video and audio for the appkit toolkit',
        };
    }

    /**
     * Why this operating system cannot have the extension, or null when it
     * can. The families are the ones each package's composer.json names.
     *
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function unsupportedOn(string $os_family): ?string
    {
        return match ($this) {
            self::EPOLL => $os_family === 'Linux' ? null : 'Linux only',
            self::KQUEUE, self::APPKIT, self::AVKIT => $os_family === 'Darwin' ? null : 'macOS only',
            self::GTK, self::QT, self::RAVEN, self::GSTREAMER => in_array($os_family, ['Linux', 'Darwin'], true) ? null : 'Linux and macOS only',
            self::MULTICURL => $os_family === 'Windows' ? 'not on Windows' : null,
        };
    }
}
