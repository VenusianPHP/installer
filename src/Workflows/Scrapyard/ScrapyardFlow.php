<?php

namespace Venusian\Installer\Workflows\Scrapyard;

use ProjectSaturnStudios\PocketFlow\Flow;
use Throwable;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;

/**
 * Offers scrapyard-io/framework: Offer → Adapter → Install. A flow of its
 * own, so it runs as one node of `new`. However it ends, it returns `$then`;
 * the step is optional, so an error becomes its note and the application
 * stays.
 */
class ScrapyardFlow extends Flow
{
    public function __construct(
        Host $host = new Host,
        ProcessRunner $runner = new ProcessRunner,
        private ?string $then = null,
    ) {
        $offer_node = new ScrapyardOfferNode;
        $adapter_node = new ScrapyardAdapterNode($host);
        $install_node = new ScrapyardInstallNode($host, $runner);

        $offer_node->next($adapter_node, 'pick-adapter');
        $adapter_node->next($install_node, 'install-scrapyard');

        parent::__construct($offer_node);
    }

    public function _run(mixed &$shared): mixed
    {
        try {
            return parent::_run($shared);
        } catch (Throwable $e) {
            $shared['scrapyard_note'] = "Stopped by an error: {$e->getMessage()}";

            return $this->then;
        }
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        return $this->then;
    }
}
