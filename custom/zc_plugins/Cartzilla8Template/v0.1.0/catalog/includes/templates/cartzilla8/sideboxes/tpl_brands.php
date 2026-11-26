<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_brands.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'brands');
$brandsList = isset($brands_array) && is_array($brands_array) ? $brands_array : [];
$activeMfgId = (int)($_GET['manufacturers_id'] ?? 0);

$content = '<div id="' . $domId . '" class="sideBoxContent d-flex flex-wrap gap-2">';
foreach ($brandsList as $brand) {
    $bid = (int)($brand['id'] ?? 0);
    $bName = (string)($brand['text'] ?? '');
    $isActive = ($activeMfgId > 0 && $activeMfgId === $bid);
    $btnClass = $isActive ? 'btn btn-primary btn-sm rounded-pill' : 'btn btn-outline-secondary btn-sm rounded-pill';
    $href = zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . $bid);
    $content .= '<a class="' . cz8_esc($btnClass) . '" href="' . cz8_esc($href) . '"' . ($isActive ? ' aria-current="true"' : '') . '>'
        . cz8_esc($bName)
        . '</a>';
}
$content .= '</div>';
