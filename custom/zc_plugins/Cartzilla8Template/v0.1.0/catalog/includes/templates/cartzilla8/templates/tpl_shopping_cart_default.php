<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_shopping_cart_default.php
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer\PageBuilderRenderer;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8CheckoutStep = 'cart';
$cz8Parts = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectiveParts() : ['free_shipping_threshold' => 100.0];
$cz8Threshold = max(0.0, (float)($cz8Parts['free_shipping_threshold'] ?? 100.0));
$cz8SubtotalVal = isset($_SESSION['cart']) && is_object($_SESSION['cart']) ? (float)$_SESSION['cart']->show_total() : 0.0;
$cz8Remaining = max(0.0, $cz8Threshold - $cz8SubtotalVal);
$cz8ProgressPct = $cz8Threshold > 0.0 ? (int)min(100, max(0, round(($cz8SubtotalVal / $cz8Threshold) * 100))) : 100;
$cz8Qualified = $cz8Threshold <= 0.0 || $cz8SubtotalVal >= $cz8Threshold;
$cz8FormatMoney = static function (float $val) use (&$currencies): string {
    if (isset($currencies) && is_object($currencies) && method_exists($currencies, 'format')) {
        return (string)$currencies->format($val);
    }
    return '$' . number_format($val, 2);
};
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="shoppingCartDefault">
    <?php require $cz8TemplateBase . 'partials/checkout_steps.php'; ?>

    <?php if (!empty($flagHasCartContents)) { ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h1 id="cartDefaultHeading" class="h2 mb-0"><?= HEADING_TITLE ?></h1>
            <?php if (isset($_SESSION['cart']) && is_object($_SESSION['cart']) && $_SESSION['cart']->count_contents() > 0 && defined('TEXT_CART_HELP')) { ?>
                <div class="fs-sm text-body-secondary"><?= TEXT_CART_HELP ?></div>
            <?php } ?>
        </div>

        <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('shopping_cart') > 0) { ?>
            <div class="mb-3"><?= $messageStack->output('shopping_cart') ?></div>
        <?php } ?>

        <div class="row g-4 align-items-start">
            <div class="col-lg-8">
                <?php if ($cz8Threshold > 0.0) { ?>
                    <div class="card border rounded-4 p-3 p-sm-4 mb-4">
                        <p class="fs-sm fw-medium mb-2">
                            <?php if ($cz8Qualified) { ?>
                                <i class="ci-check-circle text-success me-1" aria-hidden="true"></i>
                                <?= zen_output_string_protected(defined('TEXT_CZ8_FREE_SHIPPING_UNLOCKED') ? TEXT_CZ8_FREE_SHIPPING_UNLOCKED : 'Congratulations! You have unlocked Free Shipping!') ?>
                            <?php } else { ?>
                                <i class="ci-delivery text-warning me-1" aria-hidden="true"></i>
                                <?= zen_output_string_protected(sprintf(defined('TEXT_CZ8_FREE_SHIPPING_AWAY') ? TEXT_CZ8_FREE_SHIPPING_AWAY : 'Add %s more to qualify for Free Shipping!', $cz8FormatMoney($cz8Remaining))) ?>
                            <?php } ?>
                        </p>
                        <div class="progress w-100" role="progressbar" aria-label="Free shipping progress" aria-valuenow="<?= $cz8ProgressPct ?>" aria-valuemin="0" aria-valuemax="100" style="height: 5px;">
                            <div class="progress-bar bg-warning rounded-pill" style="width: <?= $cz8ProgressPct ?>%;"></div>
                        </div>
                    </div>
                <?php } ?>

                <?= zen_draw_form('cart_quantity', zen_href_link(FILENAME_SHOPPING_CART, 'action=update_product#cartInstructionsDisplay'), 'post', 'id="shoppingCartForm"') ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>

                <?php if (!empty($define_page) && is_file((string)$define_page)) { ?>
                    <div id="cartInstructionsDisplay" class="content fs-sm text-body-secondary mb-3">
                        <?php require $define_page; ?>
                    </div>
                <?php } else { ?>
                    <div id="cartInstructionsDisplay" class="content"></div>
                <?php } ?>

                <?php if (!empty($totalsDisplay)) { ?>
                    <div class="cartTotalsDisplay alert alert-info rounded-3 fs-sm mb-3"><?= $totalsDisplay ?></div>
                <?php } ?>

                <?php if (!empty($flagAnyOutOfStock)) { ?>
                    <?php if (zen_config('STOCK_ALLOW_CHECKOUT') === 'true') { ?>
                        <div class="messageStackError alert alert-warning rounded-3 mb-3"><?= OUT_OF_STOCK_CAN_CHECKOUT ?></div>
                    <?php } else { ?>
                        <div class="messageStackError alert alert-danger rounded-3 mb-3"><?= OUT_OF_STOCK_CANT_CHECKOUT ?></div>
                    <?php } ?>
                <?php } ?>

                <div class="table-responsive">
                    <table id="cartContentsDisplay" class="table align-middle mb-0">
                        <thead>
                            <tr class="tableHeading">
                                <th scope="col" id="scProductsHeading" class="fs-sm fw-medium text-body-secondary"><?= TABLE_HEADING_PRODUCTS ?></th>
                                <th scope="col" id="scUnitHeading" class="fs-sm fw-medium text-body-secondary text-nowrap d-none d-sm-table-cell"><?= TABLE_HEADING_PRICE ?></th>
                                <th scope="col" id="scQuantityHeading" class="fs-sm fw-medium text-body-secondary"><?= TABLE_HEADING_QUANTITY ?></th>
                                <th scope="col" id="scUpdateQuantity" class="visually-hidden"><?= zen_output_string_protected(defined('TEXT_CZ8_UPDATE_CART') ? TEXT_CZ8_UPDATE_CART : 'Update') ?></th>
                                <th scope="col" id="scTotalHeading" class="fs-sm fw-medium text-body-secondary text-end"><?= TABLE_HEADING_TOTAL ?></th>
                                <th scope="col" id="scRemoveHeading" class="text-end">&nbsp;</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($productArray ?? []) as $product) { ?>
                                <tr class="<?= zen_output_string_protected((string)($product['rowClass'] ?? '')) ?>">
                                    <td class="cartProductDisplay py-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <a href="<?= zen_output_string_protected((string)$product['linkProductsName']) ?>" class="flex-shrink-0 cartImage">
                                                <?= $product['productsImage'] ?>
                                            </a>
                                            <div class="min-w-0">
                                                <a href="<?= zen_output_string_protected((string)$product['linkProductsName']) ?>" class="cartProdTitle d-block fw-semibold text-body-emphasis text-decoration-none mb-1">
                                                    <?= $product['productsName'] ?>
                                                </a>
                                                <?php if (!empty($product['flagStockCheck'])) { ?>
                                                    <div class="text-danger fs-xs fw-semibold mb-1"><?= $product['flagStockCheck'] ?></div>
                                                <?php } ?>
                                                <?= $product['attributeHiddenField'] ?? '' ?>
                                                <?php if (isset($product['attributes']) && is_array($product['attributes']) && $product['attributes'] !== []) { ?>
                                                    <div class="cartAttribsList fs-xs text-body-secondary">
                                                        <ul class="list-unstyled mb-0">
                                                            <?php foreach ($product['attributes'] as $value) { ?>
                                                                <li>
                                                                    <span class="fw-medium"><?= zen_output_string_protected((string)$value['products_options_name']) ?></span><?= defined('TEXT_OPTION_DIVIDER') ? TEXT_OPTION_DIVIDER : ': ' ?><?= nl2br(zen_output_string_protected((string)$value['products_options_values_name']), false) ?>
                                                                </li>
                                                            <?php } ?>
                                                        </ul>
                                                    </div>
                                                <?php } ?>
                                                <div class="d-sm-none fs-xs text-body-secondary mt-1"><?= $product['productsPriceEach'] ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="cartUnitDisplay py-3 text-nowrap d-none d-sm-table-cell"><?= $product['productsPriceEach'] ?></td>
                                    <td class="cartQuantity py-3">
                                        <?php if (!empty($product['flagShowFixedQuantity'])) { ?>
                                            <span class="badge text-bg-secondary"><?= $product['showFixedQuantityAmount'] ?></span>
                                        <?php } else { ?>
                                            <div class="cz8-count-input rounded-2">
                                                <button type="button" class="btn btn-icon btn-sm" data-cz8-cart-qty-dec="1" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_DECREASE_QTY') ? TEXT_CZ8_DECREASE_QTY : 'Decrease quantity') ?>">
                                                    <i class="ci-minus" aria-hidden="true"></i>
                                                </button>
                                                <?= $product['quantityField'] ?>
                                                <button type="button" class="btn btn-icon btn-sm" data-cz8-cart-qty-inc="1" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_INCREASE_QTY') ? TEXT_CZ8_INCREASE_QTY : 'Increase quantity') ?>">
                                                    <i class="ci-plus" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        <?php } ?>
                                        <?php if (!empty($product['showMinUnits'])) { ?>
                                            <div class="fs-xs text-body-secondary mt-1"><?= $product['showMinUnits'] ?></div>
                                        <?php } ?>
                                    </td>
                                    <td class="cartQuantityUpdate py-3">
                                        <?= $product['buttonUpdate'] ?? '' ?>
                                    </td>
                                    <td class="cartTotalDisplay py-3 text-end fw-semibold text-nowrap"><?= $product['productsPrice'] ?></td>
                                    <td class="cartRemoveItemDisplay py-3 text-end">
                                        <div class="d-inline-flex align-items-center gap-2">
                                            <?php if (!empty($product['buttonDelete'])) { ?>
                                                <a class="btn btn-icon btn-sm btn-outline-danger rounded-circle"
                                                   href="<?= zen_output_string_protected(zen_href_link(FILENAME_SHOPPING_CART, 'action=remove_product&product_id=' . $product['id'])) ?>"
                                                   aria-label="<?= zen_output_string_protected(defined('ICON_TRASH_ALT') ? ICON_TRASH_ALT : 'Remove') ?>">
                                                    <i class="ci-trash" aria-hidden="true"></i>
                                                </a>
                                            <?php } ?>
                                            <?php if (!empty($product['checkBoxDelete'])) { ?>
                                                <?= zen_draw_checkbox_field('cart_delete[]', $product['id'], false, 'class="form-check-input" aria-label="' . zen_output_string_protected(defined('ARIA_DELETE_ITEM_FROM_CART') ? ARIA_DELETE_ITEM_FROM_CART : 'Delete item') . '"') ?>
                                            <?php } ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-4 mt-2 border-top">
                    <div class="buttonRow back">
                        <?= zen_back_link() ?>
                        <span class="btn btn-outline-secondary">
                            <i class="ci-arrow-left me-1" aria-hidden="true"></i>
                            <?= zen_output_string_protected(defined('BUTTON_CONTINUE_SHOPPING_ALT') ? BUTTON_CONTINUE_SHOPPING_ALT : 'Continue Shopping') ?>
                        </span>
                        </a>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if (isset($tplSetting) && ((int)$tplSetting->SHOW_SHOPPING_CART_UPDATE === 2 || (int)$tplSetting->SHOW_SHOPPING_CART_UPDATE === 3)) { ?>
                            <div class="buttonRow">
                                <?= zen_image_submit(ICON_IMAGE_UPDATE, ICON_UPDATE_ALT, 'class="btn btn-outline-primary"') ?>
                            </div>
                        <?php } ?>
                    </div>
                </div>
                <?= '</form>' ?>

                <?php if (isset($tplSetting) && $tplSetting->SHOW_SHIPPING_ESTIMATOR_BUTTON === '1') { ?>
                    <div class="mt-3">
                        <a class="btn btn-outline-secondary btn-sm"
                           href="<?= zen_output_string_protected(zen_href_link(FILENAME_POPUP_SHIPPING_ESTIMATOR, '', 'SSL')) ?>"
                           data-cz8-popup-window="1">
                            <i class="ci-delivery me-1" aria-hidden="true"></i>
                            <?= zen_output_string_protected(defined('BUTTON_SHIPPING_ESTIMATOR_ALT') ? BUTTON_SHIPPING_ESTIMATOR_ALT : 'Estimate Shipping') ?>
                        </a>
                    </div>
                <?php } ?>

                <?php if (isset($tplSetting) && $tplSetting->SHOW_SHIPPING_ESTIMATOR_BUTTON === '2') { ?>
                    <div class="mt-4">
                        <?php require DIR_WS_MODULES . zen_get_module_directory('shipping_estimator.php'); ?>
                    </div>
                <?php } ?>

                <?php if (!empty($extra_content_shopping_cart) && is_array($extra_content_shopping_cart)) {
                    foreach ($extra_content_shopping_cart as $extra_content) {
                        require $extra_content;
                    }
                } ?>
            </div>

            <aside class="col-lg-4">
                <div class="bg-body-tertiary rounded-4 p-4 sticky-top" style="top: 5.5rem;">
                    <h2 class="h5 border-bottom pb-3 mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_ORDER_SUMMARY') ? TEXT_CZ8_ORDER_SUMMARY : 'Order summary') ?></h2>
                    <div id="cartSubTotal" class="d-flex align-items-center justify-content-between fs-lg fw-semibold mb-4">
                        <span class="text-body-secondary fs-base fw-normal"><?= SUB_TITLE_SUB_TOTAL ?></span>
                        <span><?= $cartShowTotal ?></span>
                    </div>
                    <div class="d-grid gap-2">
                        <a class="btn btn-lg btn-primary" href="<?= zen_output_string_protected(zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL')) ?>">
                            <span><?= zen_output_string_protected(defined('BUTTON_CHECKOUT_ALT') ? BUTTON_CHECKOUT_ALT : 'Checkout') ?></span>
                            <i class="ci-chevron-right ms-1" aria-hidden="true"></i>
                        </a>
                    </div>
                    <?php if (zen_config('MODULE_PAYMENT_PAYPALWPP_STATUS') === 'True' && is_file(DIR_FS_CATALOG . DIR_WS_MODULES . 'payment/paypal/tpl_ec_button.php')) { ?>
                        <div class="mt-3 pt-3 border-top text-center">
                            <?php include DIR_FS_CATALOG . DIR_WS_MODULES . 'payment/paypal/tpl_ec_button.php'; ?>
                        </div>
                    <?php } ?>
                    <div class="d-flex align-items-center justify-content-center gap-2 fs-xs text-body-secondary mt-3 pt-3 border-top">
                        <i class="ci-lock" aria-hidden="true"></i>
                        <span><?= zen_output_string_protected(defined('TEXT_CZ8_SECURE_CHECKOUT') ? TEXT_CZ8_SECURE_CHECKOUT : 'SSL Encrypted Secure Checkout') ?></span>
                    </div>
                </div>
            </aside>
        </div>
    <?php } else { ?>
        <div class="card border rounded-4 text-center py-5 px-3 mb-5">
            <div class="mb-3 text-body-secondary">
                <i class="ci-shopping-cart display-5" aria-hidden="true"></i>
            </div>
            <h1 id="cartEmptyText" class="h3 mb-2"><?= TEXT_CART_EMPTY ?></h1>
            <p class="text-body-secondary mb-4"><?= zen_output_string_protected(defined('TEXT_CZ8_CART_EMPTY_HINT') ? TEXT_CZ8_CART_EMPTY_HINT : 'Explore our catalog and add items to your cart.') ?></p>
            <div>
                <a class="btn btn-primary btn-lg rounded-pill px-4" href="<?= zen_output_string_protected(zen_href_link(FILENAME_DEFAULT)) ?>">
                    <?= zen_output_string_protected(defined('TEXT_CZ8_CONTINUE_SHOPPING') ? TEXT_CZ8_CONTINUE_SHOPPING : 'Continue shopping') ?>
                </a>
            </div>
        </div>

        <?php if (!empty($extra_content_shopping_cart) && is_array($extra_content_shopping_cart)) {
            foreach ($extra_content_shopping_cart as $extra_content) {
                require $extra_content;
            }
        } ?>

        <?php
        if (defined('SQL_SHOW_SHOPPING_CART_EMPTY') && isset($db) && is_object($db)) {
            $show_display_shopping_cart_empty = $db->Execute(SQL_SHOW_SHOPPING_CART_EMPTY);
            while ($show_display_shopping_cart_empty && !$show_display_shopping_cart_empty->EOF) {
                $cfgKey = (string)($show_display_shopping_cart_empty->fields['configuration_key'] ?? '');
                if ($cfgKey === 'SHOW_SHOPPING_CART_EMPTY_FEATURED_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_featured_products.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_featured_products.php';
                } elseif ($cfgKey === 'SHOW_SHOPPING_CART_EMPTY_SPECIALS_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_specials_default.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_specials_default.php';
                } elseif ($cfgKey === 'SHOW_SHOPPING_CART_EMPTY_NEW_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_whats_new.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_whats_new.php';
                } elseif ($cfgKey === 'SHOW_SHOPPING_CART_EMPTY_UPCOMING') {
                    include DIR_WS_MODULES . zen_get_module_directory(FILENAME_UPCOMING_PRODUCTS);
                }
                $show_display_shopping_cart_empty->MoveNext();
            }
        }
        ?>
    <?php } ?>

    <?php
    if (class_exists(PageBuilderRenderer::class)) {
        $cz8CartBelowHtml = trim((string)PageBuilderRenderer::render('cart_below', 'cartzilla8'));
        if ($cz8CartBelowHtml !== '') {
            echo '<div class="mt-5">' . $cz8CartBelowHtml . '</div>';
        }
    }
    ?>
</div>
