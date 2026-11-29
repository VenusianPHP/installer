<?php

namespace Venusian\Installer\Enums;

enum BuildPackage: string
{
    /** What `composer global require` takes. */
    case COMPOSER = 'venusian/build:^0.11';

    /** The Composer package type whose commands the installer adds to itself. */
    case TOOL_TYPE = 'venusian-tool';
}
