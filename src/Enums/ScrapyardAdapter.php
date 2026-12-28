<?php

namespace Venusian\Installer\Enums;

/**
 * The adapters ScrapyardIO drives hardware through. Each value is the
 * `composer require` token of its microscrap package; each registers one
 * driver, by the name scrapyard-io:install's --driver takes.
 */
enum ScrapyardAdapter: string
{
    case NATIVE = 'microscrap/scrapyard-linux:^0.12';
    case FTDI = 'microscrap/scrapyard-ftdi:^0.12';

    /** The driver name it goes by: native, ftdi. */
    public function key(): string
    {
        return strtolower($this->name);
    }

    /** The adapter package, without the version line. */
    public function package(): string
    {
        return explode(':', $this->value)[0];
    }

    public function description(): string
    {
        return match ($this) {
            self::NATIVE => "the board's own pins and buses on Linux",
            self::FTDI => 'an FTDI USB bridge such as the FT232H',
        };
    }

    /**
     * Why this operating system cannot have the adapter, or null when it can.
     * The native adapter binds Linux interfaces; neither builds on Windows.
     *
     * @param  string  $os_family  A PHP_OS_FAMILY value.
     */
    public function unsupportedOn(string $os_family): ?string
    {
        return match (true) {
            $os_family === 'Windows' => 'not on Windows',
            $this === self::NATIVE && $os_family !== 'Linux' => 'Linux only',
            default => null,
        };
    }
}
