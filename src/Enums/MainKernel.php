<?php

namespace Venusian\Installer\Enums;

/**
 * What the main application can extend, by the name install:topside's --kernel takes.
 */
enum MainKernel: string
{
    case APPLICATION_KERNEL = 'ApplicationKernel';
    case TOOLKIT_APPLICATION = 'ToolkitApplication';
}
