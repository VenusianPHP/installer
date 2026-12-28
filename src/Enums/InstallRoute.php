<?php

namespace Venusian\Installer\Enums;

/**
 * How the selected extensions are installed. Each value is what --via takes.
 */
enum InstallRoute: string
{
    case PACKAGES = 'packages';
    case PIE = 'pie';
    case INSTALLER = 'installer';

    /**
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function label(string $os_family): string
    {
        return match ($this) {
            self::PACKAGES => $os_family === 'Darwin' ? 'Homebrew' : 'apt',
            self::PIE => 'PIE',
            self::INSTALLER => 'clone and installer',
        };
    }

    /**
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function description(string $os_family): string
    {
        return match ($this) {
            self::PACKAGES => $os_family === 'Darwin'
                ? 'ready-built bottles from the php-io-extensions tap'
                : 'ready-built packages from the php-io-extensions repository',
            self::PIE => 'builds each one from Packagist',
            self::INSTALLER => 'clones each release and runs its own installer',
        };
    }

    /** Every route's name, for a message. */
    public static function names(): string
    {
        return implode(', ', array_map(fn (self $route): string => $route->value, self::cases()));
    }
}
