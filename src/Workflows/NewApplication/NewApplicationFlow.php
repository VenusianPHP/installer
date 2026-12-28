<?php

namespace Venusian\Installer\Workflows\NewApplication;

use ProjectSaturnStudios\PocketFlow\Flow;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;
use Venusian\Installer\Workflows\Extensions\ExtensionsFlow;
use Venusian\Installer\Workflows\Misc\ComposerFinderNode;
use Venusian\Installer\Workflows\Scrapyard\ScrapyardFlow;
use Venusian\Installer\Workflows\Topside\TopsideFlow;

/**
 * `new`: Start → ComposerFinder → ProjectCreation → ExtensionsFlow →
 * TopsideFlow → ScrapyardFlow. Everything after ProjectCreation is optional:
 * each of the three flows ends with a note or a result in the bag, hands on
 * to the next however it ended, and the application stays.
 */
class NewApplicationFlow extends Flow
{
    public function __construct(
        string $directory,
        Host $host = new Host,
        ProcessRunner $runner = new ProcessRunner,
    ) {
        $start_node = new NewApplicationStartNode($directory);
        $finder_node = new ComposerFinderNode($host);
        $creation_node = new ProjectCreationNode($runner);
        $extensions_flow = new ExtensionsFlow($host, $runner, then: 'offer-topside');
        $topside_flow = new TopsideFlow($host, $runner, then: 'offer-scrapyard');
        $scrapyard_flow = new ScrapyardFlow($host, $runner);

        $start_node->next($finder_node, 'find-composer');
        $finder_node->next($creation_node, 'create-project');
        $creation_node->next($extensions_flow, 'offer-extensions');
        $extensions_flow->next($topside_flow, 'offer-topside');
        $topside_flow->next($scrapyard_flow, 'offer-scrapyard');

        parent::__construct($start_node);
    }
}
