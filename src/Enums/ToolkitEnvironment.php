<?php

namespace Venusian\Installer\Enums;

/**
 * The environment variables Topside's config reads that the installer sets
 * in a new application's .env.
 */
enum ToolkitEnvironment: string
{
    /** ui-toolkits.default: the toolkit the application's windows open on, by the name its adapter registers. */
    case DEFAULT_LIBRARY = 'UI_TOOLKITS_DEFAULT_LIBRARY';
}
