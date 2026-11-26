<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_music_genres_select.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'music_genres');
$options = isset($music_genres_array) && is_array($music_genres_array) ? $music_genres_array : [];
$selected = $default_selection ?? '';
$ariaLabel = defined('BOX_HEADING_MUSIC_GENRES') ? (string)BOX_HEADING_MUSIC_GENRES : 'Music Genres';
$maxList = function_exists('zen_config') ? (int)zen_config('MAX_MUSIC_GENRES_LIST', 1) : 1;
$sizeAttr = $maxList > 1 ? ('size="' . $maxList . '"') : '';
$extraAttrs = trim((string)($required ?? ''));

$content = cz8_render_sidebox_select_form(
    $domId,
    'music_genres_form',
    'music_genre',
    'music_genre_id',
    $options,
    $selected,
    $ariaLabel,
    $sizeAttr,
    $extraAttrs
);
