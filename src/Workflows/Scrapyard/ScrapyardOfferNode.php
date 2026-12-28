<?php

namespace Venusian\Installer\Workflows\Scrapyard;

use ProjectSaturnStudios\PocketFlow\Node;
use function Laravel\Prompts\confirm;

/**
 * Asks whether to add scrapyard-io/framework to the new application.
 */
class ScrapyardOfferNode extends Node
{
    public function prep(mixed &$shared): mixed
    {
        return $shared['interactive'] ?? false;
    }

    /**
     * @return ?string Why the step ends here, or null to go on.
     */
    public function exec(mixed $prep_res): mixed
    {
        if(!$prep_res) {
            return 'Not offered: this run is not interactive.';
        }

        $accepted = confirm(
            label: 'Install scrapyard-io/framework?',
            default: false,
            hint: 'GPIO, I2C, SPI, UART and PWM for hardware. It sets the application up on an adapter and installs the PHP extensions that adapter needs.',
        );

        return $accepted ? null : 'Declined.';
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if(!is_null($exec_res)) {
            $shared['scrapyard_note'] = $exec_res;

            return null;
        }

        return 'pick-adapter';
    }
}
