<?php

namespace Venusian\Installer\Actions;

use Venusian\Installer\Enums\FirstPartyExtension;
use Venusian\Installer\Host;

class ResolveExtensionState
{
    /**
     * Why the extension cannot be installed here, or null when it can, and
     * what `pie install` takes for it: the operating system, then whether this
     * PHP already loads it, then what Packagist lists on its line. A tagged
     * release installs as the enum's value; with none, the line's development
     * branch (0.11.x-dev) installs instead; with neither, the extension cannot
     * be installed. Packagist is asked only for an extension that got that
     * far, and an unanswered question leaves the value as the token: PIE asks
     * again and reports what it finds.
     *
     * @return array{?string, ?string} The reason, and the token (null when there is nothing to install).
     */
    public static function run(Host $host, FirstPartyExtension $extension): array
    {
        $reason = $extension->unsupportedOn($host->osFamily())
            ?? ($host->loaded($extension->extension()) ? 'installed' : null);

        if(!is_null($reason)) {
            return [$reason, null];
        }

        $releases = $host->releases($extension->package());

        if(is_null($releases)) {
            return [null, $extension->value];
        }

        foreach ($releases as $version) {
            if(preg_match('/^'.preg_quote($extension->line(), '/').'\.\d+$/', $version) === 1) {
                return [null, $extension->value];
            }
        }

        if(in_array("{$extension->line()}.x-dev", $releases, true)) {
            return [null, $extension->developmentToken()];
        }

        return ["not on Packagist at {$extension->line()}", null];
    }
}
