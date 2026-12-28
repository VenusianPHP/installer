<?php

namespace Venusian\Installer\Enums;

/**
 * The releases the php-io-extensions apt repository publishes for, by codename.
 */
enum AptRelease: string
{
    case TRIXIE = 'trixie';
    case NOBLE = 'noble';
    case RESOLUTE = 'resolute';

    /** Every codename, for a message. */
    public static function names(): string
    {
        return implode(', ', array_map(fn (self $release): string => $release->value, self::cases()));
    }
}
