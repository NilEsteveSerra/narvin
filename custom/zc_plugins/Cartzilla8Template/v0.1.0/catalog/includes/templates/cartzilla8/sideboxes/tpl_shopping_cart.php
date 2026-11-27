<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_shopping_cart.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'shopping_cart');
$cartObj = (isset($_SESSION['cart']) && is_object($_SESSION['cart'])) ? $_SESSION['cart'] : null;
$cartCount = ($cartObj && method_exists($cartObj, 'count_contents')) ? (int)$cartObj->count_contents() : 0;
$qtySuffix = defined('CART_QUANTITY_SUFFIX') ? (string)CART_QUANTITY_SUFFIX : 'x ';
$emptyText = defined('BOX_SHOPPING_CART_EMPTY') ? (string)BOX_SHOPPING_CART_EMPTY : 'Your cart is empty.';
$viewCartLabel = defined('TEXT_CZ8_VIEW_CART') ? TEXT_CZ8_VIEW_CART : 'View cart';
$subtotalLabel = defined('TEXT_CZ8_SUBTOTAL') ? TEXT_CZ8_SUBTOTAL : 'Subtotal:';

$content = '<div id="' . $domId . '" class="sideBoxContent">';
if ($cartObj && $cartCount > 0) {
    $products = method_exists($cartObj, 'get_products') ? (array)$cartObj->get_products() : [];
    $content .= '<div id="cartBoxListWrapper"><ul class="list-group list-group-flush mb-0">';
    foreach ($products as $product) {
        $pid = (string)($product['id'] ?? '');
        $qty = (string)($product['quantity'] ?? 1);
        $name = (string)($product['name'] ?? '');
        $isNew = isset($_SESSION['new_products_id_in_cart']) && ((string)$_SESSION['new_products_id_in_cart'] === $pid);
        if ($isNew) {
            $_SESSION['new_products_id_in_cart'] = '';
        }
        $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page((int)$pid) : 'product_info';
        $href = zen_href_link($infoPage, 'products_id=' . $pid);

        $content .= '<li class="list-group-item px-0 py-2 bg-transparent border-bottom d-flex align-items-center gap-2">';
        $content .= '<span class="badge ' . ($isNew ? 'text-bg-primary' : 'bg-body-secondary text-body-secondary') . ' rounded-pill flex-shrink-0">' . cz8_esc($qty . $qtySuffix) . '</span>';
        $content .= '<a class="min-w-0 flex-grow-1 text-truncate text-decoration-none ' . ($isNew ? 'fw-semibold text-primary' : 'text-body') . '" href="' . cz8_esc($href) . '">' . cz8_esc($name) . '</a>';
        $content .= '</li>';
    }
    $content .= '</ul></div>';

    if (isset($currencies) && is_object($currencies) && method_exists($cartObj, 'show_total')) {
        $totalFormatted = (string)$currencies->format($cartObj->show_total());
        $content .= '<div class="d-flex align-items-center justify-content-between pt-3 mt-2 border-top fw-semibold">'
            . '<span class="text-body-secondary">' . cz8_esc($subtotalLabel) . '</span>'
            . '<span class="cartBoxTotal text-body-emphasis">' . cz8_esc($totalFormatted) . '</span>'
            . '</div>';
    }

    if (defined('FILENAME_SHOPPING_CART')) {
        $content .= '<div class="d-grid gap-2 mt-3">'
            . '<a class="btn btn-primary btn-sm rounded-pill" href="' . cz8_esc_url(zen_href_link(FILENAME_SHOPPING_CART)) . '">' . cz8_esc($viewCartLabel) . '</a>'
            . '</div>';
    }
} else {
    $content .= '<div id="cartBoxEmpty" class="text-center text-body-secondary py-2">'
        . '<i class="ci-shopping-cart fs-4 d-block mb-1 opacity-50" aria-hidden="true"></i>'
        . '<span>' . cz8_esc($emptyText) . '</span>'
        . '</div>';
}

if (!empty($gv_balance) && isset($currencies) && is_object($currencies) && defined('FILENAME_GV_SEND')) {
    $gvLabel = defined('VOUCHER_BALANCE') ? (string)VOUCHER_BALANCE : 'Voucher Balance: ';
    $gvBtnLabel = defined('BUTTON_SEND_A_GIFT_CERT_ALT') ? (string)BUTTON_SEND_A_GIFT_CERT_ALT : 'Send Gift Certificate';
    $content .= '<div class="mt-3 pt-3 border-top d-flex flex-column gap-2">'
        . '<div id="cartBoxVoucherBalance" class="fs-xs text-body-secondary">' . cz8_esc($gvLabel . $currencies->format($gv_balance)) . '</div>'
        . '<a id="cartBoxGVButton" class="btn btn-outline-secondary btn-sm" href="' . cz8_esc_url(zen_href_link(FILENAME_GV_SEND, '', 'SSL')) . '">' . cz8_esc($gvBtnLabel) . '</a>'
        . '</div>';
}

$content .= '</div>';
