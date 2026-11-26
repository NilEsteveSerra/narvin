<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Clean CSS Loader - html_header_css_loader.php
 *
 * Loads template-specific stylesheets without pulling in legacy template_default/css/* files.
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8CssWebPrefix = (defined('DIR_WS_CATALOG') ? rtrim((string)DIR_WS_CATALOG, '/') : '') . '/';
$cz8EmitStylesheet = static function (string $filePath, string $media = '') use ($cz8CssWebPrefix): void {
    $normalized = str_replace('\\', '/', $filePath);
    if (str_contains($normalized, 'template_default/css')) {
        return;
    }
    $href = $cz8CssWebPrefix . ltrim(zen_add_filemtime($normalized), '/');
    $mediaAttr = $media !== '' ? ' media="' . zen_output_string_protected($media) . '"' : '';
    echo '<link rel="stylesheet"' . $mediaAttr . ' href="' . zen_output_string_protected($href) . '">' . "\n";
};

foreach ($template->getTemplateFilesWithDir('^style.*\.css', $current_page_base, 'css') as $next_css_file) {
    $cz8EmitStylesheet($next_css_file);
}

$manufacturers_id = $_GET['manufacturers_id'] ?? '';
$tmp_products_id = (int)($_GET['products_id'] ?? 0);
$tmp_pagename = !empty($this_is_home_page) ? 'index_home' : $current_page_base;
if ($current_page_base === 'page' && isset($ezpage_id)) {
    $tmp_pagename = $current_page_base . (int)$ezpage_id;
}
$sheets_array = [
    $_SESSION['language'] . '_stylesheet',
    $tmp_pagename,
    $_SESSION['language'] . '_' . $tmp_pagename,
    'c_' . ($cPath ?? ''),
    $_SESSION['language'] . '_c_' . ($cPath ?? ''),
    'm_' . (int)$manufacturers_id,
    $_SESSION['language'] . '_m_' . (int)$manufacturers_id,
    'p_' . $tmp_products_id,
    $_SESSION['language'] . '_p_' . $tmp_products_id,
];
foreach ($sheets_array as $value) {
    foreach ($template->getTemplateFilesWithDir('^' . $value . '\.css', $current_page_base, 'css') as $next_css_file) {
        $cz8EmitStylesheet($next_css_file);
    }
}

$tmp_cats = explode('_', (string)($cPath ?? ''));
$value = '';
foreach ($tmp_cats as $val) {
    if ($val === '') {
        continue;
    }
    $value .= $val;
    foreach (['c_' . $value . '_children', $_SESSION['language'] . '_c_' . $value . '_children'] as $ppfile) {
        foreach ($template->getTemplateFilesWithDir('^' . $ppfile . '\.css', $current_page_base, 'css') as $next_css_file) {
            $cz8EmitStylesheet($next_css_file);
        }
    }
    $value .= '_';
}

foreach ($template->getTemplateFilesWithDir('^print.*\.css', $current_page_base, 'css') as $next_css_file) {
    $cz8EmitStylesheet($next_css_file, 'print');
}

foreach ($template->getTemplateFilesWithDir('^style.*\.php', $current_page_base, 'css') as $next_css_file) {
    $normalized = str_replace('\\', '/', $next_css_file);
    if (!str_contains($normalized, 'template_default/css')) {
        $fsPath = is_file($next_css_file) ? $next_css_file : (DIR_FS_CATALOG . ltrim($normalized, '/'));
        if (is_file($fsPath)) {
            require $fsPath;
        }
    }
}

foreach ($template->getTemplateFilesWithDir('^site_specific_styles\.php', $current_page_base, 'css') as $next_user_style) {
    $normalized = str_replace('\\', '/', $next_user_style);
    if (!str_contains($normalized, 'template_default/css')) {
        $fsPath = is_file($next_user_style) ? $next_user_style : (DIR_FS_CATALOG . ltrim($normalized, '/'));
        if (is_file($fsPath)) {
            require $fsPath;
        }
    }
}
