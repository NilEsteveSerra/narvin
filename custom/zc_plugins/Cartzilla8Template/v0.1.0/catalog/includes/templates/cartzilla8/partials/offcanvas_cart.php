<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - offcanvas_cart.php
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8Parts = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectiveParts() : ['free_shipping_threshold' => 100.0];
$cz8Threshold = max(0.0, (float)($cz8Parts['free_shipping_threshold'] ?? 100.0));
$cz8Cart = $_SESSION['cart'] ?? null;
$cz8Subtotal = is_object($cz8Cart) ? (float)$cz8Cart->show_total() : 0.0;
$cz8Products = is_object($cz8Cart) ? ($cz8Cart->get_products() ?: []) : [];
$cz8Remaining = max(0.0, $cz8Threshold - $cz8Subtotal);
$cz8ProgressPct = $cz8Threshold > 0.0 ? (int)min(100, max(0, round(($cz8Subtotal / $cz8Threshold) * 100))) : 100;
$cz8Qualified = $cz8Threshold <= 0.0 || $cz8Subtotal >= $cz8Threshold;

$cz8FormatMoney = static function (float $val) use (&$currencies): string {
    if (isset($currencies) && is_object($currencies) && method_exists($currencies, 'format')) {
        return (string)$currencies->format($val);
    }
    return '$' . number_format($val, 2);
};
$cz8WebCatalog = (defined('DIR_WS_CATALOG') ? rtrim((string)DIR_WS_CATALOG, '/') : '') . '/';
$cz8ImgPrefix = $cz8WebCatalog . (defined('DIR_WS_IMAGES') ? ltrim((string)DIR_WS_IMAGES, '/') : 'images/');
?>
<div class="offcanvas offcanvas-end pb-sm-2 px-sm-2" id="shoppingCart" tabindex="-1" aria-labelledby="shoppingCartLabel" style="width: 500px">
    <div class="offcanvas-header flex-column align-items-start py-3 pt-lg-4">
        <div class="d-flex align-items-center justify-content-between w-100 mb-3 mb-lg-4">
            <h4 class="offcanvas-title" id="shoppingCartLabel"><?= zen_output_string_protected(defined('TEXT_CZ8_SHOPPING_CART') ? TEXT_CZ8_SHOPPING_CART : 'Shopping cart') ?></h4>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_CLOSE') ? TEXT_CZ8_CLOSE : 'Close') ?>"></button>
        </div>
        <?php if ($cz8Threshold > 0.0) { ?>
        <p class="fs-sm mb-2" data-cz8-shipping-text>
            <?php if ($cz8Qualified) { ?>
                <?= zen_output_string_protected(defined('TEXT_CZ8_FREE_SHIPPING_UNLOCKED') ? TEXT_CZ8_FREE_SHIPPING_UNLOCKED : 'Congratulations! You have unlocked Free Shipping!') ?>
            <?php } else { ?>
                <?= zen_output_string_protected(sprintf(defined('TEXT_CZ8_FREE_SHIPPING_AWAY') ? TEXT_CZ8_FREE_SHIPPING_AWAY : 'Add %s more to qualify for Free Shipping!', $cz8FormatMoney($cz8Remaining))) ?>
            <?php } ?>
        </p>
        <div class="progress w-100" role="progressbar" aria-label="Free shipping progress" aria-valuenow="<?= $cz8ProgressPct ?>" aria-valuemin="0" aria-valuemax="100" style="height: 4px">
            <div class="progress-bar bg-warning rounded-pill" data-cz8-shipping-bar style="width: <?= $cz8ProgressPct ?>%"></div>
        </div>
        <?php } ?>
    </div>

    <div class="offcanvas-body d-flex flex-column gap-4 pt-2" data-cz8-cart-items>
        <?php if ($cz8Products === []) { ?>
            <div class="text-center py-5">
                <div class="mb-3 text-body-secondary">
                    <i class="ci-shopping-cart fs-1"></i>
                </div>
                <h6 class="mb-2"><?= zen_output_string_protected(defined('TEXT_CZ8_CART_EMPTY') ? TEXT_CZ8_CART_EMPTY : 'Your shopping cart is empty.') ?></h6>
                <p class="fs-sm text-body-secondary mb-0"><?= zen_output_string_protected(defined('TEXT_CZ8_CART_EMPTY_HINT') ? TEXT_CZ8_CART_EMPTY_HINT : 'Explore our catalog and add items to your cart.') ?></p>
            </div>
        <?php } else { ?>
            <?php foreach ($cz8Products as $item) {
                $uprid = (string)($item['id'] ?? '');
                $pid = (int)$uprid;
                $qty = (int)($item['quantity'] ?? 1);
                $price = (float)($item['final_price'] ?? ($item['price'] ?? 0.0));
                $lineTotal = $price * $qty;
                $img = trim((string)($item['image'] ?? ''));
                $url = zen_href_link(function_exists('zen_get_info_page') ? zen_get_info_page($pid) : FILENAME_PRODUCT_INFO, 'products_id=' . $pid);
            ?>
            <div class="d-flex align-items-center">
                <a class="flex-shrink-0" href="<?= zen_output_string_protected($url) ?>">
                    <?php if ($img !== '') { ?>
                        <img src="<?= zen_output_string_protected($cz8ImgPrefix . ltrim($img, '/')) ?>" width="96" height="96" alt="<?= zen_output_string_protected((string)$item['name']) ?>" class="rounded object-fit-contain bg-body-tertiary p-1" loading="lazy">
                    <?php } else { ?>
                        <span class="d-inline-flex align-items-center justify-content-center rounded bg-body-tertiary text-body-secondary" style="width: 96px; height: 96px"><i class="ci-shopping-bag fs-3"></i></span>
                    <?php } ?>
                </a>
                <div class="w-100 min-w-0 ps-3">
                    <h5 class="d-flex animate-underline mb-2">
                        <a class="d-block fs-sm fw-medium text-truncate animate-target" href="<?= zen_output_string_protected($url) ?>"><?= zen_output_string_protected((string)$item['name']) ?></a>
                    </h5>
                    <div class="h6 pb-1 mb-2"><?= zen_output_string_protected($cz8FormatMoney($lineTotal)) ?></div>
                    <div class="d-flex align-items-center justify-content-between">
                        <div class="cz8-count-input rounded-2">
                            <button type="button" class="btn btn-icon btn-sm" data-cz8-qty-dec="1" data-uprid="<?= zen_output_string_protected($uprid) ?>" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_DECREASE_QTY') ? TEXT_CZ8_DECREASE_QTY : 'Decrease quantity') ?>">
                                <i class="ci-minus"></i>
                            </button>
                            <input type="number" class="form-control form-control-sm" value="<?= $qty ?>" min="1" readonly data-cz8-qty-input="1">
                            <button type="button" class="btn btn-icon btn-sm" data-cz8-qty-inc="1" data-uprid="<?= zen_output_string_protected($uprid) ?>" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_INCREASE_QTY') ? TEXT_CZ8_INCREASE_QTY : 'Increase quantity') ?>">
                                <i class="ci-plus"></i>
                            </button>
                        </div>
                        <button type="button" class="btn-close fs-sm" data-cz8-cart-remove="1" data-uprid="<?= zen_output_string_protected($uprid) ?>" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_REMOVE') ? TEXT_CZ8_REMOVE : 'Remove') ?>"></button>
                    </div>
                </div>
            </div>
            <?php } ?>
        <?php } ?>
    </div>

    <div class="offcanvas-header flex-column align-items-start<?= $cz8Products === [] ? ' d-none' : '' ?>" data-cz8-cart-footer>
        <div class="d-flex align-items-center justify-content-between w-100 mb-3 mb-md-4">
            <span class="text-light-emphasis"><?= zen_output_string_protected(defined('TEXT_CZ8_SUBTOTAL') ? TEXT_CZ8_SUBTOTAL : 'Subtotal:') ?></span>
            <span class="h6 mb-0" data-cz8-cart-subtotal><?= zen_output_string_protected($cz8FormatMoney($cz8Subtotal)) ?></span>
        </div>
        <div class="d-flex w-100 gap-3">
            <a class="btn btn-lg btn-secondary w-100" href="<?= zen_output_string_protected(zen_href_link(FILENAME_SHOPPING_CART)) ?>">
                <?= zen_output_string_protected(defined('TEXT_CZ8_VIEW_CART') ? TEXT_CZ8_VIEW_CART : 'View cart') ?>
            </a>
            <a class="btn btn-lg btn-primary w-100" href="<?= zen_output_string_protected(zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL')) ?>">
                <?= zen_output_string_protected(defined('TEXT_CZ8_CHECKOUT') ? TEXT_CZ8_CHECKOUT : 'Checkout') ?>
            </a>
        </div>
    </div>
</div>
