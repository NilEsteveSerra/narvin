<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_currencies.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'currencies');
$currenciesList = isset($currencies_array) && is_array($currencies_array) ? $currencies_array : [];
$currentCurrency = (string)($_SESSION['currency'] ?? '');
$targetPage = basename(preg_replace('/\.php$/', '', (string)($PHP_SELF ?? 'index')) ?? 'index');
$action = function_exists('zen_href_link') ? zen_href_link($targetPage, '', '', false) : 'index.php';
$label = defined('PLEASE_SELECT') ? PLEASE_SELECT : 'Select currency';
$goLabel = defined('TEXT_CZ8_GO') ? TEXT_CZ8_GO : 'Go';

$content = '<div id="' . $domId . '" class="sideBoxContent">';
$content .= function_exists('zen_draw_form')
    ? zen_draw_form('currencies_form', $action, 'get', 'class="sidebox-select-form"')
    : '<form name="currencies_form" action="' . cz8_esc($action) . '" method="get" class="sidebox-select-form">';
$content .= '<label class="visually-hidden" for="select-currency">' . cz8_esc($label) . '</label>';
$content .= '<div class="input-group input-group-sm">';
$content .= function_exists('zen_draw_pull_down_menu')
    ? zen_draw_pull_down_menu('currency', $currenciesList, $currentCurrency, 'id="select-currency" class="form-select form-select-sm" aria-label="' . cz8_esc($label) . '" onchange="this.form.submit()"')
    : '<select id="select-currency" name="currency" class="form-select form-select-sm" onchange="this.form.submit()"></select>';
$content .= '<button type="submit" class="btn btn-outline-secondary" aria-label="' . cz8_esc($goLabel) . '"><i class="ci-check" aria-hidden="true"></i></button>';
$content .= '</div>';
$content .= (string)($hidden_get_variables ?? '');
if (function_exists('zen_hide_session_id')) {
    $content .= zen_hide_session_id();
}
$content .= '</form></div>';
