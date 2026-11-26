<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_manufacturers_select.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'manufacturers');
$options = isset($manufacturer_sidebox_array) && is_array($manufacturer_sidebox_array) ? $manufacturer_sidebox_array : [];
$selected = $default_selection ?? '';
$ariaLabel = defined('BOX_HEADING_MANUFACTURERS') ? (string)BOX_HEADING_MANUFACTURERS : 'Manufacturers';
$maxList = (int)($tplSetting->MAX_MANUFACTURERS_LIST ?? 1);
$sizeAttr = $maxList > 1 ? ('size="' . $maxList . '"') : '';
$extraAttrs = trim((string)($required ?? ''));

$content = cz8_render_sidebox_select_form(
    $domId,
    'manufacturers_form',
    '',
    'manufacturers_id',
    $options,
    $selected,
    $ariaLabel,
    $sizeAttr,
    $extraAttrs
);
