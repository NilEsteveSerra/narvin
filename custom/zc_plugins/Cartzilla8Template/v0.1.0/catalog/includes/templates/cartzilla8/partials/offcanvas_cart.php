<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - offcanvas_cart.php
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;
use Zencart\Plugins\Catalog\Cartzilla8Template\Shipping\ShippingProgress;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!class_exists(ShippingProgress::class)) {
    $shippingProgressFile = dirname(__DIR__, 3) . '/classes/Shipping/ShippingProgress.php';
    if (is_file($shippingProgressFile)) {
        require_once $shippingProgressFile;
    }
}

$cz8Cart = $_SESSION['cart'] ?? null;
$cz8Subtotal = is_object($cz8Cart) ? (float)$cz8Cart->show_total() : 0.0;
$cz8Products = is_object($cz8Cart) ? ($cz8Cart->get_products() ?: []) : [];
$cz8Shipping = ShippingProgress::resolve(
    is_object($cz8Cart) ? $cz8Cart : null,
    isset($currencies) && is_object($currencies) ? $currencies : null,
    isset($zco_notifier) && is_object($zco_notifier) ? $zco_notifier : null,
    'cartzilla8'
);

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
        <div class="w-100<?= empty($cz8Shipping['enabled']) ? ' d-none' : '' ?>" data-cz8-shipping-box>
            <p class="fs-sm mb-2" data-cz8-shipping-text><?= zen_output_string_protected((string)($cz8Shipping['message'] ?? '')) ?></p>
            <div class="progress w-100" role="progressbar" aria-label="Free shipping progress" aria-valuenow="<?= (int)($cz8Shipping['percent'] ?? 0) ?>" aria-valuemin="0" aria-valuemax="100" style="height: 4px">
                <div class="progress-bar bg-warning rounded-pill" data-cz8-shipping-bar style="width: <?= (int)($cz8Shipping['percent'] ?? 0) ?>%"></div>
            </div>
        </div>
    </div>

    <div class="offcanvas-body d-flex flex-column gap-4 pt-2" data-cz8-cart-items>
        <?php if ($cz8Products === []) {
            require __DIR__ . '/offcanvas_cart_empty.php';
        } else {
            foreach ($cz8Products as $item) {
                $uprid = (string)($item['id'] ?? '');
                $pid = (int)$uprid;
                $qty = (int)($item['quantity'] ?? 1);
                $price = (float)($item['final_price'] ?? ($item['price'] ?? 0.0));
                $lineTotal = $price * $qty;
                $img = trim((string)($item['image'] ?? ''));
                $cz8CartItem = [
                    'uprid' => $uprid,
                    'url' => zen_href_link(function_exists('zen_get_info_page') ? zen_get_info_page($pid) : FILENAME_PRODUCT_INFO, 'products_id=' . $pid),
                    'image' => $img !== '' ? $cz8ImgPrefix . ltrim($img, '/') : '',
                    'name' => (string)($item['name'] ?? ''),
                    'qty' => $qty,
                    'line_total_formatted' => $cz8FormatMoney($lineTotal),
                ];
                require __DIR__ . '/offcanvas_cart_item.php';
            }
            $cz8CartItem = null;
        } ?>
    </div>

    <div class="offcanvas-header flex-column align-items-start<?= $cz8Products === [] ? ' d-none' : '' ?>" data-cz8-cart-footer>
        <div class="d-flex align-items-center justify-content-between w-100 mb-3 mb-md-4">
            <span class="text-light-emphasis"><?= zen_output_string_protected(defined('TEXT_CZ8_SUBTOTAL') ? TEXT_CZ8_SUBTOTAL : 'Subtotal:') ?></span>
            <span class="h6 mb-0" data-cz8-cart-subtotal><?= zen_output_string_protected($cz8FormatMoney($cz8Subtotal)) ?></span>
        </div>
        <div class="d-flex w-100 gap-3">
            <a class="btn btn-lg btn-secondary w-100" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SHOPPING_CART), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('TEXT_CZ8_VIEW_CART') ? TEXT_CZ8_VIEW_CART : 'View cart') ?>
            </a>
            <a class="btn btn-lg btn-primary w-100" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('TEXT_CZ8_CHECKOUT') ? TEXT_CZ8_CHECKOUT : 'Checkout') ?>
            </a>
        </div>
    </div>

    <template data-cz8-cart-item-template>
        <?php
        $cz8CartItem = null;
        require __DIR__ . '/offcanvas_cart_item.php';
        ?>
    </template>
    <template data-cz8-cart-empty-template>
        <?php require __DIR__ . '/offcanvas_cart_empty.php'; ?>
    </template>
</div>
