<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_best_sellers.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'best_sellers');
$list = isset($bestsellers_list) && is_array($bestsellers_list) ? $bestsellers_list : [];
$truncateLen = (int)($tplSetting->BEST_SELLERS_TRUNCATE ?? 40);
$truncateMore = (string)($tplSetting->BEST_SELLERS_TRUNCATE_MORE ?? '...');

$content = '<div id="' . $domId . '" class="sideBoxContent">';
$content .= '<ol class="list-group list-group-flush mb-0">';
$rank = 1;
foreach ($list as $nextBestseller) {
    $pid = (int)($nextBestseller['id'] ?? 0);
    $rawName = (string)($nextBestseller['name'] ?? '');
    $label = function_exists('zen_trunc_string')
        ? (string)zen_trunc_string($rawName, $truncateLen, $truncateMore)
        : $rawName;
    $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
    $href = zen_href_link($infoPage, 'products_id=' . $pid);
    $content .= '<li class="list-group-item px-0 py-2 bg-transparent border-bottom">';
    $content .= '<a class="d-flex align-items-center gap-2 text-decoration-none text-body" href="' . cz8_esc($href) . '">';
    $content .= '<span class="badge bg-body-secondary text-body-secondary rounded-pill flex-shrink-0">' . $rank . '</span>';
    $content .= '<span class="min-w-0 flex-grow-1 text-truncate">' . cz8_esc($label) . '</span>';
    $content .= '<i class="ci-chevron-right fs-xs text-body-tertiary flex-shrink-0" aria-hidden="true"></i>';
    $content .= '</a>';
    $content .= '</li>';
    $rank++;
}
$content .= '</ol></div>';
