<?php

namespace Venusian\Installer\Enums;

enum TopsidePackage: string
{
    /** What `composer require` takes. */
    case COMPOSER = 'venusian/topside:^0.12';

    /** Topside's command that sets the skeleton up for toolkit windows, its config published with it. */
    case INSTALL_COMMAND = 'topside:install';
}
