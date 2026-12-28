<?php

namespace Venusian\Installer\Workflows\Scrapyard;

use ProjectSaturnStudios\PocketFlow\Node;
use Venusian\Installer\Enums\ScrapyardAdapter;
use Venusian\Installer\Host;
use function Laravel\Prompts\note;
use function Laravel\Prompts\select;

/**
 * Picks the adapter the application drives its hardware through. One this
 * operating system cannot have is named with its reason and not listed; when
 * only one is left it is the pick and nothing is asked.
 */
class ScrapyardAdapterNode extends Node
{
    public function __construct(
        private Host $host = new Host,
    ) {
        parent::__construct();
    }

    public function prep(mixed &$shared): mixed
    {
        return $this->host->osFamily();
    }

    /**
     * @return array{adapter: ?string, note: ?string} The ScrapyardAdapter value, or why there is none.
     */
    public function exec(mixed $prep_res): mixed
    {
        $options = [];
        $unavailable = [];

        foreach (ScrapyardAdapter::cases() as $adapter) {
            $reason = $adapter->unsupportedOn($prep_res);

            if(is_null($reason)) {
                $options[$adapter->value] = "{$adapter->key()} — {$adapter->description()} ({$adapter->package()})";
            } else {
                $unavailable[] = "{$adapter->key()} ({$reason})";
            }
        }

        if($options === []) {
            return ['adapter' => null, 'note' => 'No adapter can be had here: '.implode(', ', $unavailable).'.'];
        }

        if($unavailable !== []) {
            note('Not available here: '.implode(', ', $unavailable).'.');
        }

        if(count($options) === 1) {
            return ['adapter' => array_key_first($options), 'note' => null];
        }

        return ['adapter' => (string) select(label: 'Which adapter drives the hardware?', options: $options), 'note' => null];
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        if(is_null($exec_res['adapter'])) {
            $shared['scrapyard_note'] = $exec_res['note'];

            return null;
        }

        $shared['scrapyard_adapter'] = $exec_res['adapter'];

        return 'install-scrapyard';
    }
}
