<?php

namespace Venusian\Installer\Enums;

/**
 * The video drivers Topside's toolkits can play through. Each value is the
 * `composer require` token of its jovian package; each runs on a first-party
 * PHP extension.
 */
enum VideoPackage: string
{
    case GSTREAMER = 'jovian/topside-gstreamer:^0.12';
    case AVKIT = 'jovian/topside-avkit:^0.12';

    /** The name it goes by: gstreamer, avkit. */
    public function key(): string
    {
        return strtolower($this->name);
    }

    /** The package, without the version line. */
    public function package(): string
    {
        return explode(':', $this->value)[0];
    }

    /** The extension it is written over. */
    public function extension(): FirstPartyExtension
    {
        return match ($this) {
            self::GSTREAMER => FirstPartyExtension::GSTREAMER,
            self::AVKIT => FirstPartyExtension::AVKIT,
        };
    }

    /**
     * The toolkits whose video driver it is.
     *
     * @return list<Toolkit>
     */
    public function toolkits(): array
    {
        return match ($this) {
            self::GSTREAMER => [Toolkit::GTK, Toolkit::RAVEN],
            self::AVKIT => [Toolkit::APPKIT],
        };
    }
}
