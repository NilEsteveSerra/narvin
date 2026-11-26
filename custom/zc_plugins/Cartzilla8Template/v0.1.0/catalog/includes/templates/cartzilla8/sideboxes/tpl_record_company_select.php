<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_record_company_select.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'record_companies');
$options = isset($record_company_array) && is_array($record_company_array) ? $record_company_array : [];
$selected = $default_selection ?? '';
$ariaLabel = defined('BOX_HEADING_RECORD_COMPANY') ? (string)BOX_HEADING_RECORD_COMPANY : 'Record Companies';
$maxList = function_exists('zen_config') ? (int)zen_config('MAX_RECORD_COMPANY_LIST', 1) : 1;
$sizeAttr = $maxList > 1 ? ('size="' . $maxList . '"') : '';
$extraAttrs = trim((string)($required ?? ''));

$content = cz8_render_sidebox_select_form(
    $domId,
    'record_company_form',
    'record_company',
    'record_company_id',
    $options,
    $selected,
    $ariaLabel,
    $sizeAttr,
    $extraAttrs
);
