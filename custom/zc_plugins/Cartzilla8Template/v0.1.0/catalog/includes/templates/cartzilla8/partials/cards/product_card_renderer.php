<?php

declare(strict_types=1);

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;

if (!function_exists('render_cartzilla8_product_card')) {
    /**
     * Render a Cartzilla 8 product card using the configured card family (with Electronics fallback).
     *
     * @param array<string, mixed> $productData
     * @param array<string, mixed> $options
     */
    function render_cartzilla8_product_card(array $productData, array $options = []): string
    {
        $variant = (string)($options['variant'] ?? '');
        if ($variant === '' && class_exists(ThemeConfig::class)) {
            $parts = ThemeConfig::getEffectiveParts();
            $variant = (string)($parts['card'] ?? 'electronics');
        }
        $variant = preg_replace('/[^a-z0-9_]/', '', strtolower($variant)) ?: 'electronics';

        $cardFile = __DIR__ . '/product_card_' . $variant . '.php';
        if (!is_file($cardFile)) {
            $cardFile = __DIR__ . '/product_card_electronics.php';
        }

        ob_start();
        require $cardFile;
        return (string)ob_get_clean();
    }
}
