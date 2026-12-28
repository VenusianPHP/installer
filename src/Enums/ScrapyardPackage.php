<?php

namespace Venusian\Installer\Enums;

enum ScrapyardPackage: string
{
    /** What `composer require` takes. */
    case COMPOSER = 'scrapyard-io/framework:^0.12';

    /** ScrapyardIO's command that sets the application up on an adapter and installs the extensions it needs. */
    case INSTALL_COMMAND = 'scrapyard-io:install';
}
