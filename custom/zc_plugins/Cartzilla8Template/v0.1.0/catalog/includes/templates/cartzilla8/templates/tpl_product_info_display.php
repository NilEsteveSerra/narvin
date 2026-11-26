<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_product_info_display.php
 *
 * Delegates to the configured product_detail partial (default: electronics).
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$product_info_html_id = $product_info_html_id ?? 'productGeneral';
$product_info_class = $product_info_class ?? 'productGeneral';

$variant = 'electronics';
if (class_exists(ThemeConfig::class)) {
    $parts = ThemeConfig::getEffectiveParts();
    $variant = preg_replace('/[^a-z0-9_]/', '', strtolower((string)($parts['product_detail'] ?? 'electronics'))) ?: 'electronics';
}

$partialFile = dirname(__DIR__) . '/partials/product_detail_' . $variant . '.php';
if (!is_file($partialFile)) {
    $partialFile = dirname(__DIR__) . '/partials/product_detail_electronics.php';
}

require $partialFile;
