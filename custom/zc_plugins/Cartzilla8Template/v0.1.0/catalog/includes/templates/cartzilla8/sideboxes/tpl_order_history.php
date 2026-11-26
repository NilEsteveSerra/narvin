<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_order_history.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'order_history');
$orders = isset($customer_orders) && is_array($customer_orders) ? $customer_orders : [];
$mainPage = (string)($_GET['main_page'] ?? FILENAME_DEFAULT);
$keepParams = function_exists('zen_get_all_get_params') ? zen_get_all_get_params(['action']) : '';
$reorderLabel = defined('ICON_TINYCART_ALT') ? (string)ICON_TINYCART_ALT : (defined('TEXT_CZ8_ADD_TO_CART') ? TEXT_CZ8_ADD_TO_CART : 'Add to cart');

$content = '<div id="' . $domId . '" class="sideBoxContent">';
$content .= '<ul class="list-group list-group-flush orderHistList">';
foreach ($orders as $row) {
    $pid = (int)($row['id'] ?? 0);
    $name = (string)($row['name'] ?? '');
    $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
    $prodHref = zen_href_link($infoPage, 'products_id=' . $pid);
    $cartHref = zen_href_link($mainPage, $keepParams . 'action=cust_order&pID=' . $pid);

    $content .= '<li class="list-group-item px-0 py-2 bg-transparent border-bottom d-flex align-items-center justify-content-between gap-2">';
    $content .= '<a class="min-w-0 flex-grow-1 text-truncate text-decoration-none text-body" href="' . cz8_esc($prodHref) . '">' . cz8_esc($name) . '</a>';
    $content .= '<a class="btn btn-icon btn-sm btn-outline-secondary rounded-circle flex-shrink-0" href="' . cz8_esc($cartHref) . '" aria-label="' . cz8_esc($reorderLabel) . '" title="' . cz8_esc($reorderLabel) . '">'
        . '<i class="ci-shopping-cart fs-xs" aria-hidden="true"></i>'
        . '</a>';
    $content .= '</li>';
}
$content .= '</ul></div>';
