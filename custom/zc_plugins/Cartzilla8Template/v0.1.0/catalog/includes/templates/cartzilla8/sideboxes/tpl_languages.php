<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_languages.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'languages');
$langs = (isset($lng) && is_object($lng) && method_exists($lng, 'get_languages_by_code'))
    ? $lng->get_languages_by_code()
    : [];
$currentLang = (string)($_SESSION['languages_code'] ?? '');
$mainPage = (string)($_GET['main_page'] ?? FILENAME_DEFAULT);
$keepParams = function_exists('zen_get_all_get_params') ? zen_get_all_get_params(['language', 'currency']) : '';

$content = '<div id="' . $domId . '" class="sideBoxContent d-flex flex-wrap gap-2">';
foreach ($langs as $key => $value) {
    $isActive = ($currentLang !== '' && $currentLang === (string)$key);
    $btnClass = $isActive ? 'btn btn-primary btn-sm rounded-pill' : 'btn btn-outline-secondary btn-sm rounded-pill';
    $href = zen_href_link($mainPage, $keepParams . 'language=' . (string)$key);
    $name = (string)($value['name'] ?? strtoupper((string)$key));
    $content .= '<a class="' . cz8_esc($btnClass) . '" href="' . cz8_esc($href) . '"' . ($isActive ? ' aria-current="true"' : '') . '>'
        . '<i class="ci-globe me-1" aria-hidden="true"></i>'
        . cz8_esc($name)
        . '</a>';
}
$content .= '</div>';
