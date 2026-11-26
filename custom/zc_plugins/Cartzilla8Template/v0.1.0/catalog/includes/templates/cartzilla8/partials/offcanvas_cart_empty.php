<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - offcanvas_cart_empty.php
 *
 * Shared between initial SSR rendering and <template data-cz8-cart-empty-template>.
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="text-center py-5">
    <div class="mb-3 text-body-secondary">
        <i class="ci-shopping-cart fs-1"></i>
    </div>
    <h6 class="mb-2" data-cz8-cart-empty-title><?= zen_output_string_protected(defined('TEXT_CZ8_CART_EMPTY') ? TEXT_CZ8_CART_EMPTY : 'Your shopping cart is empty.') ?></h6>
    <p class="fs-sm text-body-secondary mb-0" data-cz8-cart-empty-hint><?= zen_output_string_protected(defined('TEXT_CZ8_CART_EMPTY_HINT') ? TEXT_CZ8_CART_EMPTY_HINT : 'Explore our catalog and add items to your cart.') ?></p>
</div>
