<?php

namespace Venusian\Installer\Enums;

/**
 * How a Topside application presents itself, by the name topside:install's
 * --mode takes: each one sets the kernel the main application extends.
 */
enum PresentationMode: string
{
    case TOOLKIT = 'toolkit';
    case STAGED = 'staged';
    case MAPPED = 'mapped';
    case PANEL = 'panel';

    public function description(): string
    {
        return match ($this) {
            self::TOOLKIT => 'windows of native widgets, with views, routes and controllers',
            self::STAGED => 'one window whose whole content the application draws',
            self::MAPPED => 'a display with no window system, mapped into memory',
            self::PANEL => 'a panel wired to the board',
        };
    }

    /** The kernel topside:install gives the main application, for the summary. */
    public function kernel(): string
    {
        return match ($this) {
            self::TOOLKIT => 'WindowedMVCApplication',
            self::STAGED => 'WindowStageApplication',
            self::MAPPED, self::PANEL => 'DisplayApplication',
        };
    }
}
