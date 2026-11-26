<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_whats_new.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'whats_new');
$content = '<div id="' . $domId . '" class="sideBoxContent d-flex flex-column gap-2">';
$whats_new_box_counter = 0;

if (isset($random_whats_new_sidebox_product) && is_object($random_whats_new_sidebox_product)) {
    while (!$random_whats_new_sidebox_product->EOF) {
        $fields = is_array($random_whats_new_sidebox_product->fields ?? null) ? $random_whats_new_sidebox_product->fields : [];
        $pid = (int)($fields['products_id'] ?? 0);
        $data = class_exists('Product') && $pid > 0
            ? (new Product($pid))->withDefaultLanguage()->getData()
            : $fields;
        if (empty($data['products_id'])) {
            $random_whats_new_sidebox_product->MoveNextRandom();
            continue;
        }
        $whats_new_box_counter++;
        $whats_new_price = function_exists('zen_get_products_display_price')
            ? (string)zen_get_products_display_price((int)$data['products_id'])
            : '';
        $content .= cz8_render_sidebox_product_item($data, $whats_new_price);
        $random_whats_new_sidebox_product->MoveNextRandom();
    }
}
$content .= '</div>';
