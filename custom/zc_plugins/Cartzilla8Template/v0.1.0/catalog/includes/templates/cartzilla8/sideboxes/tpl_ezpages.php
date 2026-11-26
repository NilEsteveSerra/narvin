<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_ezpages.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'ezpages');
$linksList = isset($var_linksList) && is_array($var_linksList) ? $var_linksList : [];

$content = '<div id="' . $domId . '" class="sideBoxContent">';
$content .= '<ul class="list-group list-group-flush">';
for ($i = 1, $n = count($linksList); $i <= $n; $i++) {
    if (!isset($linksList[$i]) || !is_array($linksList[$i])) {
        continue;
    }
    $rawLink = (string)($linksList[$i]['link'] ?? '#');
    $openNewWindow = str_contains($rawLink, 'target="_blank') || str_contains($rawLink, '" rel="noreferrer noopener"');
    $cleanHref = $rawLink;
    if (str_contains($rawLink, '"')) {
        $quotePos = strpos($rawLink, '"');
        $cleanHref = $quotePos !== false ? trim(substr($rawLink, 0, $quotePos)) : $rawLink;
    }
    if ($cleanHref === '') {
        $cleanHref = '#';
    }
    $linkName = (string)($linksList[$i]['name'] ?? '');
    $targetAttrs = $openNewWindow ? ' rel="noreferrer noopener" target="_blank"' : '';
    $content .= '<li class="list-group-item px-0 py-2 bg-transparent border-bottom">'
        . '<a class="d-flex align-items-center justify-content-between text-decoration-none text-body" href="' . cz8_esc($cleanHref) . '"' . $targetAttrs . '>'
        . '<span class="text-truncate">' . cz8_esc($linkName) . '</span>'
        . '<i class="ci-chevron-right fs-xs text-body-tertiary ms-2" aria-hidden="true"></i>'
        . '</a></li>';
}
$content .= '</ul></div>';
