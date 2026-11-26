<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_manufacturer_info.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'manufacturer_info');
$fields = (isset($manufacturer_info_sidebox) && is_object($manufacturer_info_sidebox) && is_array($manufacturer_info_sidebox->fields ?? null))
    ? $manufacturer_info_sidebox->fields
    : [];
$mfgId = (int)($fields['manufacturers_id'] ?? 0);
$mfgName = (string)($fields['manufacturers_name'] ?? '');
$mfgImg = trim((string)($fields['manufacturers_image'] ?? ''));
$mfgUrl = trim((string)($fields['manufacturers_url'] ?? ''));
$imgPrefix = (defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/');

$content = '<div id="' . $domId . '" class="sideBoxContent">';
if ($mfgImg !== '') {
    $content .= '<div class="text-center p-2 mb-3 rounded-3 bg-body-tertiary">'
        . '<img src="' . cz8_esc($imgPrefix . ltrim($mfgImg, '/')) . '" alt="' . cz8_esc($mfgName) . '" class="img-fluid object-fit-contain" style="max-height: 64px;" loading="lazy">'
        . '</div>';
}
$content .= '<ul class="list-group list-group-flush">';
if ($mfgUrl !== '' && defined('FILENAME_REDIRECT')) {
    $homeLabel = defined('BOX_MANUFACTURER_INFO_HOMEPAGE') ? sprintf((string)BOX_MANUFACTURER_INFO_HOMEPAGE, $mfgName) : ($mfgName . ' Homepage');
    $homeHref = zen_href_link(FILENAME_REDIRECT, 'action=manufacturer&manufacturers_id=' . $mfgId);
    $content .= '<li class="list-group-item px-0 py-2 bg-transparent border-bottom">'
        . '<a class="d-flex align-items-center gap-2 text-decoration-none text-body" href="' . cz8_esc($homeHref) . '" rel="noopener" target="_blank">'
        . '<i class="ci-external-link fs-sm text-body-secondary flex-shrink-0" aria-hidden="true"></i>'
        . '<span class="text-truncate">' . cz8_esc($homeLabel) . '</span>'
        . '</a></li>';
}
$otherLabel = defined('BOX_MANUFACTURER_INFO_OTHER_PRODUCTS') ? (string)BOX_MANUFACTURER_INFO_OTHER_PRODUCTS : 'Other Products';
$otherHref = zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . $mfgId);
$content .= '<li class="list-group-item px-0 py-2 bg-transparent">'
    . '<a class="d-flex align-items-center gap-2 text-decoration-none text-body" href="' . cz8_esc($otherHref) . '">'
    . '<i class="ci-grid fs-sm text-body-secondary flex-shrink-0" aria-hidden="true"></i>'
    . '<span class="text-truncate">' . cz8_esc($otherLabel) . '</span>'
    . '</a></li>';
$content .= '</ul></div>';
