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
    $linkHref = (string)($linksList[$i]['link'] ?? '#');
    $linkName = (string)($linksList[$i]['name'] ?? '');
    $content .= '<li class="list-group-item px-0 py-2 bg-transparent border-bottom">'
        . '<a class="d-flex align-items-center justify-content-between text-decoration-none text-body" href="' . cz8_esc($linkHref) . '">'
        . '<span class="text-truncate">' . cz8_esc($linkName) . '</span>'
        . '<i class="ci-chevron-right fs-xs text-body-tertiary ms-2" aria-hidden="true"></i>'
        . '</a></li>';
}
$content .= '</ul></div>';
