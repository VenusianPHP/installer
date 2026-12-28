<?php

namespace Venusian\Installer\Enums;

enum SkeletonPackage: string
{
    case VENUSIAN = 'venusian/venusian:^0.12';

    /** The skeleton's console entry point, run with `php`. */
    case CONSOLE = 'computer';

    /** The skeleton's entry script, which topside:install renames as asked. */
    case ENTRY = 'main';

    /** The skeleton's main application class, which topside:install renames as asked. */
    case APPLICATION = 'MainApplication';
}
