<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_specials.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'specials');
$saleBadge = defined('TEXT_CZ8_SALE_BADGE') ? TEXT_CZ8_SALE_BADGE : 'Sale';
$content = '<div id="' . $domId . '" class="sideBoxContent d-flex flex-column gap-2">';
$specials_box_counter = 0;

if (isset($random_specials_sidebox_product) && is_object($random_specials_sidebox_product)) {
    while (!$random_specials_sidebox_product->EOF) {
        $fields = is_array($random_specials_sidebox_product->fields ?? null) ? $random_specials_sidebox_product->fields : [];
        $pid = (int)($fields['products_id'] ?? 0);
        $data = class_exists('Product') && $pid > 0
            ? array_merge($fields, (new Product($pid))->withDefaultLanguage()->getData())
            : $fields;
        if (!empty($data['products_id'])) {
            $specials_box_counter++;
            $specials_box_price = function_exists('zen_get_products_display_price')
                ? (string)zen_get_products_display_price((int)$data['products_id'])
                : '';
            $content .= cz8_render_sidebox_product_item($data, $specials_box_price, $saleBadge);
        }
        $random_specials_sidebox_product->MoveNextRandom();
    }
}
$content .= '</div>';
