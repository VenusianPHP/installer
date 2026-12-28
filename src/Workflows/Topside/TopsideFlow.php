<?php

namespace Venusian\Installer\Workflows\Topside;

use ProjectSaturnStudios\PocketFlow\Flow;
use Throwable;
use Venusian\Installer\Host;
use Venusian\Installer\ProcessRunner;

/**
 * Offers venusian/topside and then its toolkit SDKs: Offer → Names → Install
 * → ToolkitOffer → ToolkitSelect → ToolkitInstall. A flow of its own, so it
 * runs as one node of `new`. However it ends, it returns `$then`; both steps
 * are optional, so an error becomes the note of the one it stopped and the
 * application stays.
 */
class TopsideFlow extends Flow
{
    public function __construct(
        Host $host = new Host,
        ProcessRunner $runner = new ProcessRunner,
        private ?string $then = null,
    ) {
        $topside_offer_node = new TopsideOfferNode;
        $topside_names_node = new TopsideNamesNode($host);
        $topside_install_node = new TopsideInstallNode($host, $runner);
        $toolkit_offer_node = new ToolkitOfferNode;
        $toolkit_select_node = new ToolkitSelectNode($host);
        $toolkit_install_node = new ToolkitInstallNode($host, $runner);

        $topside_offer_node->next($topside_names_node, 'name-topside');
        $topside_names_node->next($topside_install_node, 'install-topside');
        $topside_install_node->next($toolkit_offer_node, 'offer-toolkits');
        $toolkit_offer_node->next($toolkit_select_node, 'select-toolkits');
        $toolkit_select_node->next($toolkit_install_node, 'install-toolkits');

        parent::__construct($topside_offer_node);
    }

    public function _run(mixed &$shared): mixed
    {
        try {
            return parent::_run($shared);
        } catch (Throwable $e) {
            $step = array_key_exists('topside_result', $shared) ? 'toolkits_note' : 'topside_note';
            $shared[$step] = "Stopped by an error: {$e->getMessage()}";

            return $this->then;
        }
    }

    public function post(mixed &$shared, mixed $prep_res, mixed $exec_res): mixed
    {
        return $this->then;
    }
}
