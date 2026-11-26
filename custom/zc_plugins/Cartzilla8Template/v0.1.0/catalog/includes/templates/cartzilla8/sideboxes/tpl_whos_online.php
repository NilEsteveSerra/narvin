<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_whos_online.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'whos_online');
$items = isset($whos_online) && is_array($whos_online) ? $whos_online : [];

$content = '<div id="' . $domId . '" class="sideBoxContent d-flex align-items-center gap-2 text-body-secondary">';
$content .= '<i class="ci-user fs-base text-primary flex-shrink-0" aria-hidden="true"></i>';
$content .= '<div class="min-w-0">';
foreach ($items as $line) {
    $content .= '<div>' . cz8_esc((string)$line) . '</div>';
}
$content .= '</div></div>';
