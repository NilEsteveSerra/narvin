<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - product_detail_electronics.php
 *
 * Shared Electronics 2-column gallery/buy-box + tabs product detail layout
 * consumed by all Zen Cart product type display templates.
 */

use Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer\PageBuilderRenderer;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require_once __DIR__ . '/review_helpers.php';

$pid = (int)($_GET['products_id'] ?? $products_id_current ?? 0);
$products_id_current = (int)($products_id_current ?? $pid);
$product_info_html_id = (string)($product_info_html_id ?? 'productGeneral');
$product_info_class = (string)($product_info_class ?? 'productGeneral');

$pName = (string)($products_name ?? '');
$pModel = (string)($products_model ?? '');
$pDescription = (string)($products_description ?? '');
$pQty = (float)($products_quantity ?? 0);
$pDateAvailable = (string)($products_date_available ?? '');
$pDateAdded = (string)($products_date_added ?? '');
$reviewCount = (int)($reviews->fields['count'] ?? 0);

$showOneTime = (string)($show_onetime_charges_description ?? 'false') === 'true';
$showStartingAt = (int)($flag_show_product_info_starting_at ?? 0) === 1;
$showFreeShip = (int)($flag_show_product_info_free_shipping ?? 0) === 1;
$showInCartQty = (int)($flag_show_product_info_in_cart_qty ?? 0) === 1;
$showReviews = (int)($flag_show_product_info_reviews ?? 0) === 1;
$showReviewsCount = (int)($flag_show_product_info_reviews_count ?? 0) === 1;
$showDateAvail = (int)($flag_show_product_info_date_available ?? 0) === 1;
$showDateAdded = (int)($flag_show_product_info_date_added ?? 0) === 1;
$showUrl = (int)($flag_show_product_info_url ?? 0) === 1;
$showQuantity = (int)($flag_show_product_info_quantity ?? 0) === 1;
$showAskQuestion = !empty($flag_show_ask_a_question);

$labelDesc = defined('TEXT_CZ8_TAB_DESCRIPTION') ? TEXT_CZ8_TAB_DESCRIPTION : 'Description';
$labelSpecs = defined('TEXT_CZ8_TAB_SPECIFICATIONS') ? TEXT_CZ8_TAB_SPECIFICATIONS : 'Specifications';
$labelReviews = defined('TEXT_CZ8_TAB_REVIEWS') ? TEXT_CZ8_TAB_REVIEWS : 'Reviews';
$labelMedia = defined('TEXT_CZ8_TAB_MEDIA') ? TEXT_CZ8_TAB_MEDIA : 'Media & Samples';
$labelInStock = defined('TEXT_CZ8_IN_STOCK') ? TEXT_CZ8_IN_STOCK : 'In stock';
$labelOutStock = defined('TEXT_CZ8_OUT_OF_STOCK') ? TEXT_CZ8_OUT_OF_STOCK : 'Out of stock';
$labelWriteReview = defined('TEXT_CZ8_WRITE_REVIEW') ? TEXT_CZ8_WRITE_REVIEW : 'Write a review';
$labelReadReviews = defined('TEXT_CZ8_READ_REVIEWS') ? TEXT_CZ8_READ_REVIEWS : 'Read reviews';
$labelNoReviews = defined('TEXT_CZ8_NO_REVIEWS_YET') ? TEXT_CZ8_NO_REVIEWS_YET : 'No customer reviews yet. Be the first to review this product!';
$labelDecQty = defined('TEXT_CZ8_DECREASE_QTY') ? TEXT_CZ8_DECREASE_QTY : 'Decrease quantity';
$labelIncQty = defined('TEXT_CZ8_INCREASE_QTY') ? TEXT_CZ8_INCREASE_QTY : 'Increase quantity';
$labelSku = defined('TEXT_CZ8_PRODUCT_CODE') ? TEXT_CZ8_PRODUCT_CODE : 'Model / SKU';

// Capture details list and extra product-type sections for clean tabbed rendering
$detailsFilename = '/tpl_' . $current_page_base . '_display_details.php';
$detailsFilepath = $template->get_template_dir($detailsFilename, DIR_WS_TEMPLATE, $current_page_base, 'templates') . $detailsFilename;
if (!is_file($detailsFilepath)) {
    $detailsFilepath = $template->get_template_dir('/tpl_product_info_display_details.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_product_info_display_details.php';
}
$detailsHtml = '';
if (is_file($detailsFilepath)) {
    ob_start();
    require $detailsFilepath;
    $detailsHtml = trim((string)ob_get_clean());
}

$extraHtml = '';
if (!empty($product_info_display_extra)) {
    $extraFilepath = $template->get_template_dir((string)$product_info_display_extra, DIR_WS_TEMPLATE, $current_page_base, 'templates') . $product_info_display_extra;
    if (is_file($extraFilepath)) {
        ob_start();
        require $extraFilepath;
        $extraHtml = trim((string)ob_get_clean());
    }
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="<?= zen_output_string_protected($product_info_html_id) ?>">
    <?= zen_draw_form('cart_quantity', zen_href_link(zen_get_info_page($pid), zen_get_all_get_params(['action']) . 'action=add_product'), 'post', 'enctype="multipart/form-data" id="addToCartForm"') . "\n" ?>
    <?php if (function_exists('zen_hide_session_id')) {
        echo zen_hide_session_id();
    } ?>

    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('product_info') > 0) { ?>
        <div class="mb-4"><?= $messageStack->output('product_info') ?></div>
    <?php } ?>

    <?php if (!empty($module_show_categories)) {
        require $template->get_template_dir('/tpl_modules_category_icon_display.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_category_icon_display.php';
    } ?>

    <?php if ((string)($tplSetting->PRODUCT_INFO_PREVIOUS_NEXT ?? '0') === '1' || (string)($tplSetting->PRODUCT_INFO_PREVIOUS_NEXT ?? '0') === '3') {
        require $template->get_template_dir('/tpl_products_next_previous.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_products_next_previous.php';
    } ?>

    <section class="pb-4 mb-4 border-bottom">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 id="productName" class="h2 mb-2 <?= zen_output_string_protected($product_info_class) ?>">
                    <?= zen_output_string_protected($pName) ?>
                </h1>
                <div class="d-flex flex-wrap align-items-center gap-3 fs-sm text-body-secondary">
                    <?php if ($pModel !== '') { ?>
                        <span><?= zen_output_string_protected($labelSku) ?>: <strong class="text-body-emphasis"><?= zen_output_string_protected($pModel) ?></strong></span>
                    <?php } ?>
                    <?php if ($showReviews) {
                        $avgRating = 0.0;
                        if ($reviewCount > 0 && isset($db) && is_object($db) && defined('TABLE_REVIEWS') && defined('TABLE_REVIEWS_DESCRIPTION')) {
                            $avgSql = 'SELECT AVG(r.reviews_rating) AS avg_rating
                                       FROM ' . TABLE_REVIEWS . ' r
                                       INNER JOIN ' . TABLE_REVIEWS_DESCRIPTION . ' rd ON rd.reviews_id = r.reviews_id
                                       WHERE r.products_id = :productsID:
                                         AND rd.languages_id = :langID:
                                         AND r.status = 1';
                            $avgSql = $db->bindVars($avgSql, ':productsID:', $products_id_current, 'integer');
                            $avgSql = $db->bindVars($avgSql, ':langID:', (int)($_SESSION['languages_id'] ?? 1), 'integer');
                            $avgRes = $db->Execute($avgSql);
                            if ($avgRes && !$avgRes->EOF && isset($avgRes->fields['avg_rating'])) {
                                $avgRating = (float)$avgRes->fields['avg_rating'];
                            }
                        }
                    ?>
                        <a class="d-inline-flex align-items-center gap-2 text-decoration-none text-body-secondary" href="#cz8ProductTabs">
                            <?= cz8_render_star_icons($avgRating, 'fs-xs') ?>
                            <span><?= (int)$reviewCount ?> <?= zen_output_string_protected($labelReviews) ?></span>
                        </a>
                    <?php } ?>
                    <?php if (function_exists('zen_get_product_is_always_free_shipping') && zen_get_product_is_always_free_shipping($products_id_current) && $showFreeShip) { ?>
                        <span id="freeShippingIcon" class="badge bg-success bg-opacity-10 text-success d-inline-flex align-items-center gap-1">
                            <i class="ci-delivery" aria-hidden="true"></i>
                            <span><?= zen_output_string_protected(strip_tags(defined('TEXT_PRODUCT_FREE_SHIPPING_ICON') ? TEXT_PRODUCT_FREE_SHIPPING_ICON : 'Free Shipping')) ?></span>
                        </span>
                    <?php } ?>
                </div>
            </div>
        </div>
    </section>

    <section class="row g-4 g-lg-5 pb-5">
        <!-- Product Gallery -->
        <div class="col-md-6 col-lg-7">
            <?php if (!empty($products_image) || !empty($enable_additional_images_without_main_image)) {
                require $template->get_template_dir('/tpl_modules_main_product_image.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_main_product_image.php';
            } ?>
            <?php require $template->get_template_dir('/tpl_modules_additional_images.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_additional_images.php'; ?>
        </div>

        <!-- Product Buy Box -->
        <div class="col-md-6 col-lg-5">
            <div id="cz8ZoomPane" class="cz8-zoom-pane-wrap">
                <div class="card border rounded-4 p-4 shadow-sm">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div id="productPrices" class="h3 fw-bold mb-0 <?= zen_output_string_protected($product_info_class) ?>">
                            <?php
                            $oneTimeHtml = $showOneTime
                                ? '<div class="fs-xs fw-normal text-body-secondary mb-1">' . zen_output_string_protected((defined('TEXT_ONETIME_CHARGE_SYMBOL') ? TEXT_ONETIME_CHARGE_SYMBOL : '') . (defined('TEXT_ONETIME_CHARGE_DESCRIPTION') ? TEXT_ONETIME_CHARGE_DESCRIPTION : '')) . '</div>'
                                : '';
                            $startingAtHtml = (function_exists('zen_has_product_attributes_values') && zen_has_product_attributes_values($pid) && $showStartingAt && defined('TEXT_BASE_PRICE'))
                                ? '<span class="fs-sm fw-normal text-body-secondary me-1">' . zen_output_string_protected(TEXT_BASE_PRICE) . '</span>'
                                : '';
                            echo $oneTimeHtml . $startingAtHtml . zen_get_products_display_price($pid);
                            ?>
                        </div>

                        <?php if ($showQuantity || $pQty > 0) { ?>
                            <?php if ($pQty > 0 || !defined('SHOW_PRODUCTS_SOLD_OUT_IMAGE')) { ?>
                                <span class="badge bg-success bg-opacity-10 text-success d-inline-flex align-items-center gap-1 py-2 px-3">
                                    <i class="ci-check-circle" aria-hidden="true"></i>
                                    <span><?= zen_output_string_protected($labelInStock) ?></span>
                                </span>
                            <?php } else { ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger d-inline-flex align-items-center gap-1 py-2 px-3">
                                    <i class="ci-close-circle" aria-hidden="true"></i>
                                    <span><?= zen_output_string_protected($labelOutStock) ?></span>
                                </span>
                            <?php } ?>
                        <?php } ?>
                    </div>

                    <?php if (isset($pr_attr->fields['total']) && (int)$pr_attr->fields['total'] > 0) {
                        require $template->get_template_dir('/tpl_modules_attributes.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_attributes.php';
                    } ?>

                    <?php if (zen_config('CUSTOMERS_APPROVAL') === '3' && defined('TEXT_LOGIN_FOR_PRICE_BUTTON_REPLACE_SHOWROOM') && TEXT_LOGIN_FOR_PRICE_BUTTON_REPLACE_SHOWROOM === '') {
                        // Showroom only
                    } else {
                        $inCartQtyHtml = ($showInCartQty && isset($_SESSION['cart']) && is_object($_SESSION['cart']) && method_exists($_SESSION['cart'], 'in_cart') && $_SESSION['cart']->in_cart($pid))
                            ? '<div class="alert alert-info py-2 px-3 fs-sm mb-3">' . zen_output_string_protected((defined('PRODUCTS_ORDER_QTY_TEXT_IN_CART') ? PRODUCTS_ORDER_QTY_TEXT_IN_CART : 'In cart: ') . $_SESSION['cart']->get_quantity($pid)) . '</div>'
                            : '';

                        $qtyBoxDisabled = ((int)($products_qty_box_status ?? 1) === 0 || (int)($products_quantity_order_max ?? 0) === 1);
                        if ($qtyBoxDisabled) {
                            $theButton = zen_draw_hidden_field('cart_quantity', '1')
                                . zen_draw_hidden_field('products_id', (string)$pid)
                                . '<div class="d-grid">'
                                . zen_image_submit(defined('BUTTON_IMAGE_IN_CART') ? BUTTON_IMAGE_IN_CART : 'button_in_cart.gif', defined('BUTTON_IN_CART_ALT') ? BUTTON_IN_CART_ALT : 'Add to Cart', 'class="btn btn-primary btn-lg w-100"')
                                . '</div>';
                        } else {
                            $qtyVal = (string)($products_get_buy_now_qty ?? 1);
                            $qtyLabel = defined('ARIA_QTY_ADD_TO_CART') ? ARIA_QTY_ADD_TO_CART : 'Quantity';
                            $minUnitsHtml = function_exists('zen_get_products_quantity_min_units_display')
                                ? trim((string)zen_get_products_quantity_min_units_display($pid))
                                : '';
                            $theButton = '<div class="d-flex flex-wrap align-items-stretch gap-2">'
                                . '<div class="cz8-count-input">'
                                . '<button type="button" class="btn btn-icon btn-lg" data-cz8-pdp-qty-dec="1" aria-label="' . zen_output_string_protected($labelDecQty) . '"><i class="ci-minus" aria-hidden="true"></i></button>'
                                . '<input type="text" name="cart_quantity" value="' . zen_output_string_protected($qtyVal) . '" maxlength="6" size="4" min="1" aria-label="' . zen_output_string_protected($qtyLabel) . '" class="form-control form-control-lg" data-cz8-pdp-qty="1">'
                                . '<button type="button" class="btn btn-icon btn-lg" data-cz8-pdp-qty-inc="1" aria-label="' . zen_output_string_protected($labelIncQty) . '"><i class="ci-plus" aria-hidden="true"></i></button>'
                                . '</div>'
                                . zen_draw_hidden_field('products_id', (string)$pid)
                                . '<div class="flex-grow-1 d-grid">'
                                . zen_image_submit(defined('BUTTON_IMAGE_IN_CART') ? BUTTON_IMAGE_IN_CART : 'button_in_cart.gif', defined('BUTTON_IN_CART_ALT') ? BUTTON_IN_CART_ALT : 'Add to Cart', 'class="btn btn-primary btn-lg w-100"')
                                . '</div>'
                                . '</div>'
                                . ($minUnitsHtml !== '' ? '<div class="form-text mt-2">' . $minUnitsHtml . '</div>' : '');
                        }

                        $displayButton = function_exists('zen_get_buy_now_button') ? zen_get_buy_now_button($pid, $theButton) : $theButton;
                        if ($inCartQtyHtml !== '' || $displayButton !== '') {
                    ?>
                        <div id="cartAdd" class="mb-3">
                            <?= $inCartQtyHtml . $displayButton ?>
                        </div>
                    <?php
                        }
                    } ?>

                    <?php if (!empty($products_discount_type) && (int)$products_discount_type !== 0) {
                        require $template->get_template_dir('/tpl_modules_products_quantity_discounts.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_products_quantity_discounts.php';
                    } ?>

                    <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                        <?php if ($showAskQuestion && defined('FILENAME_ASK_A_QUESTION')) { ?>
                            <a id="productQuestions" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ASK_A_QUESTION, 'pID=' . $pid, 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <i class="ci-help-circle" aria-hidden="true"></i>
                                <span><?= zen_output_string_protected(defined('ASK_A_QUESTION') ? ASK_A_QUESTION : 'Ask a question') ?></span>
                            </a>
                        <?php } ?>

                        <?php if (!empty($products_url) && $showUrl && defined('FILENAME_REDIRECT')) { ?>
                            <a id="productInfoLink" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_REDIRECT, 'action=product&products_id=' . $pid, 'NONSSL', true, false), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" target="_blank" rel="noopener noreferrer">
                                <i class="ci-external-link" aria-hidden="true"></i>
                                <span><?= zen_output_string_protected(trim(strip_tags(defined('TEXT_MORE_INFORMATION') ? sprintf(TEXT_MORE_INFORMATION, '') : 'More information'))) ?></span>
                            </a>
                        <?php } ?>
                    </div>

                    <?php if ($pDateAvailable !== '' && $pDateAvailable > date('Y-m-d H:i:s') && $showDateAvail && defined('TEXT_DATE_AVAILABLE') && function_exists('zen_date_long')) { ?>
                        <p id="productDateAvailable" class="fs-xs text-body-secondary mt-3 mb-0 <?= zen_output_string_protected($product_info_class) ?>">
                            <?= zen_output_string_protected(sprintf(TEXT_DATE_AVAILABLE, zen_date_long($pDateAvailable))) ?>
                        </p>
                    <?php } elseif ($showDateAdded && $pDateAdded !== '' && defined('TEXT_DATE_ADDED') && function_exists('zen_date_long')) { ?>
                        <p id="productDateAdded" class="fs-xs text-body-secondary mt-3 mb-0 <?= zen_output_string_protected($product_info_class) ?>">
                            <?= zen_output_string_protected(sprintf(TEXT_DATE_ADDED, zen_date_long($pDateAdded))) ?>
                        </p>
                    <?php } ?>
                </div>
            </div>
        </div>
    </section>

    <?php
    $tabs = [];
    if ($pDescription !== '') {
        $tabs[] = ['id' => 'cz8TabDesc', 'label' => $labelDesc, 'badge' => ''];
    }
    if ($detailsHtml !== '') {
        $tabs[] = ['id' => 'cz8TabSpecs', 'label' => $labelSpecs, 'badge' => ''];
    }
    if ($extraHtml !== '') {
        $tabs[] = ['id' => 'cz8TabMedia', 'label' => $labelMedia, 'badge' => ''];
    }
    if ($showReviews) {
        $tabs[] = ['id' => 'cz8TabReviews', 'label' => $labelReviews, 'badge' => ($showReviewsCount ? (string)$reviewCount : '')];
    }
    ?>

    <?php if ($tabs !== []) { ?>
    <section id="cz8ProductTabs" class="pb-5">
        <ul class="nav nav-underline fs-base border-bottom mb-4" role="tablist">
            <?php foreach ($tabs as $idx => $tab) {
                $isActive = ($idx === 0);
            ?>
                <li class="nav-item" role="presentation">
                    <button type="button"
                            class="nav-link<?= $isActive ? ' active' : '' ?>"
                            id="<?= zen_output_string_protected($tab['id']) ?>Btn"
                            data-bs-toggle="tab"
                            data-bs-target="#<?= zen_output_string_protected($tab['id']) ?>"
                            role="tab"
                            aria-controls="<?= zen_output_string_protected($tab['id']) ?>"
                            aria-selected="<?= $isActive ? 'true' : 'false' ?>">
                        <?= zen_output_string_protected($tab['label']) ?>
                        <?php if ($tab['badge'] !== '') { ?>
                            <span class="badge bg-body-secondary text-body ms-1"><?= zen_output_string_protected($tab['badge']) ?></span>
                        <?php } ?>
                    </button>
                </li>
            <?php } ?>
        </ul>

        <div class="tab-content">
            <?php $firstTabId = $tabs[0]['id']; ?>

            <?php if ($pDescription !== '') { ?>
                <div class="tab-pane fade<?= $firstTabId === 'cz8TabDesc' ? ' show active' : '' ?>" id="cz8TabDesc" role="tabpanel" aria-labelledby="cz8TabDescBtn">
                    <div id="productDescription" class="fs-base lh-lg text-body <?= zen_output_string_protected($product_info_class) ?>">
                        <?= stripslashes($pDescription) ?>
                    </div>
                </div>
            <?php } ?>

            <?php if ($detailsHtml !== '') { ?>
                <div class="tab-pane fade<?= $firstTabId === 'cz8TabSpecs' ? ' show active' : '' ?>" id="cz8TabSpecs" role="tabpanel" aria-labelledby="cz8TabSpecsBtn">
                    <?= $detailsHtml ?>
                </div>
            <?php } ?>

            <?php if ($extraHtml !== '') { ?>
                <div class="tab-pane fade<?= $firstTabId === 'cz8TabMedia' ? ' show active' : '' ?>" id="cz8TabMedia" role="tabpanel" aria-labelledby="cz8TabMediaBtn">
                    <?= $extraHtml ?>
                </div>
            <?php } ?>

            <?php if ($showReviews) { ?>
                <div class="tab-pane fade<?= $firstTabId === 'cz8TabReviews' ? ' show active' : '' ?>" id="cz8TabReviews" role="tabpanel" aria-labelledby="cz8TabReviewsBtn">
                    <div class="card border rounded-4 p-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div>
                                <?php if ($reviewCount > 0) { ?>
                                    <p class="reviewCount fw-semibold mb-1">
                                        <?= zen_output_string_protected(($showReviewsCount && defined('TEXT_CURRENT_REVIEWS') ? TEXT_CURRENT_REVIEWS . ' ' : '') . $reviewCount) ?>
                                    </p>
                                <?php } else { ?>
                                    <p class="text-body-secondary mb-0"><?= zen_output_string_protected($labelNoReviews) ?></p>
                                <?php } ?>
                            </div>
                            <div id="productReviewLink" class="buttonRow d-flex flex-wrap gap-2">
                                <?php if ($reviewCount > 0 && defined('FILENAME_PRODUCT_REVIEWS')) { ?>
                                    <a class="btn btn-outline-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCT_REVIEWS, zen_get_all_get_params()), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                        <i class="ci-message-square me-2" aria-hidden="true"></i>
                                        <span><?= zen_output_string_protected($labelReadReviews) ?></span>
                                    </a>
                                <?php } ?>
                                <?php if (defined('FILENAME_PRODUCT_REVIEWS_WRITE')) { ?>
                                    <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCT_REVIEWS_WRITE, zen_get_all_get_params()), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                        <i class="ci-edit me-2" aria-hidden="true"></i>
                                        <span><?= zen_output_string_protected($labelWriteReview) ?></span>
                                    </a>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </section>
    <?php } ?>

    <?php if ((string)($tplSetting->PRODUCT_INFO_PREVIOUS_NEXT ?? '0') === '2' || (string)($tplSetting->PRODUCT_INFO_PREVIOUS_NEXT ?? '0') === '3') {
        require $template->get_template_dir('/tpl_products_next_previous.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_products_next_previous.php';
    } ?>

    <?php
    if (class_exists(PageBuilderRenderer::class)) {
        $cz8BelowTabsHtml = trim((string)PageBuilderRenderer::render('product_below_tabs', 'cartzilla8'));
        if ($cz8BelowTabsHtml !== '') {
            echo '<div class="cz8-product-below-tabs my-5">' . $cz8BelowTabsHtml . '</div>';
        }
    }
    ?>

    <?php require $template->get_template_dir('tpl_modules_also_purchased_products.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_also_purchased_products.php'; ?>

    <?= '</form>' ?>
</div>
