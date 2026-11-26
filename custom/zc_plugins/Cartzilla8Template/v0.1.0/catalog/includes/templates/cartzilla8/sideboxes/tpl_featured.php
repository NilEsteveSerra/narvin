<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_featured.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'featured');
$content = '<div id="' . $domId . '" class="sideBoxContent d-flex flex-column gap-2">';
$featured_box_counter = 0;

if (isset($random_featured_product) && is_object($random_featured_product)) {
    while (!$random_featured_product->EOF) {
        $fields = is_array($random_featured_product->fields ?? null) ? $random_featured_product->fields : [];
        $pid = (int)($fields['products_id'] ?? 0);
        $data = class_exists('Product') && $pid > 0
            ? (new Product($pid))->withDefaultLanguage()->getData()
            : $fields;
        if (!empty($data['products_id'])) {
            $featured_box_counter++;
            $featured_box_price = function_exists('zen_get_products_display_price')
                ? (string)zen_get_products_display_price((int)$data['products_id'])
                : '';
            $content .= cz8_render_sidebox_product_item($data, $featured_box_price);
        }
        $random_featured_product->MoveNextRandom();
    }
}
$content .= '</div>';
