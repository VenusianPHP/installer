<?php

namespace Venusian\Installer\Enums;

/**
 * Where the ready-built extensions come from: the php-io-extensions apt
 * repository on Debian and Ubuntu, and its Homebrew tap on macOS.
 */
enum PackageSource: string
{
    case APT_URL = 'https://php-io-extensions.github.io/apt';
    case APT_KEY_URL = 'https://php-io-extensions.github.io/apt/key.gpg';
    case APT_KEYRING = '/etc/apt/keyrings/php-io-extensions.gpg';
    case APT_LIST = '/etc/apt/sources.list.d/php-io-extensions.list';
    case BREW_TAP = 'php-io-extensions/tap';
    case BREW_PHP_TAP = 'shivammathur/php';
    case BREW_FORMULA_URL = 'https://raw.githubusercontent.com/php-io-extensions/homebrew-tap/HEAD/Formula';

    /** The repository's line for apt, for a release codename. */
    public static function aptLine(string $codename): string
    {
        return 'deb [signed-by='.self::APT_KEYRING->value.'] '.self::APT_URL->value." {$codename} main\n";
    }

    /** The signed list of what the apt repository carries for a release and CPU. */
    public static function aptIndex(string $codename, string $architecture): string
    {
        return self::APT_URL->value."/dists/{$codename}/main/binary-{$architecture}/Packages";
    }

    /** The tap's formula file for a package, which is there when the tap carries it. */
    public static function brewFormula(string $package): string
    {
        return self::BREW_FORMULA_URL->value."/{$package}.rb";
    }
}
