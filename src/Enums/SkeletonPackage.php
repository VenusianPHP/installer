<?php

namespace Venusian\Installer\Enums;

enum SkeletonPackage: string
{
    case VENUSIAN = 'venusian/venusian:^0.11.4';

    /** The skeleton's console entry point, run with `php`. */
    case CONSOLE = 'computer';

    /** The skeleton's entry script, which install:topside renames as asked. */
    case ENTRY = 'main';

    /** The skeleton's main application class, which install:topside renames as asked. */
    case APPLICATION = 'MainApplication';
}
