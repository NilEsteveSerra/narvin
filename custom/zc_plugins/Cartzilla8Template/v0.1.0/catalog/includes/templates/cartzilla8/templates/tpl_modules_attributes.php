<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_attributes.php
 *
 * Preserves native Zen Cart id[...] radio/checkbox/select/text/file controls
 * while framing them cleanly with Bootstrap 5.3 classes.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$optionsCount = isset($options_name) && is_array($options_name) ? count($options_name) : 0;
?>
<div id="productAttributes" class="mb-4">
    <?php if (!empty($zv_display_select_option) && (int)$zv_display_select_option > 0) { ?>
        <h3 id="attribsOptionsText" class="h6 fw-semibold mb-3"><?= zen_output_string_protected(defined('TEXT_PRODUCT_OPTIONS') ? TEXT_PRODUCT_OPTIONS : 'Please Choose:') ?></h3>
    <?php } ?>

    <?php for ($i = 0; $i < $optionsCount; $i++) {
        $optId = (string)($options_html_id[$i] ?? ('attrib-' . $i));
        $optName = (string)($options_name[$i] ?? '');
        $optMenu = (string)($options_menu[$i] ?? '');
        $optComment = (string)($options_comment[$i] ?? '');
        $optCommentPos = (string)($options_comment_position[$i] ?? '');
        $optAttrImg = (string)($options_attributes_image[$i] ?? '');
    ?>
        <div class="attribBlock mb-3 pb-3 border-bottom">
            <?php if ($optComment !== '' && $optCommentPos === '0') { ?>
                <div class="attributesComments fs-xs text-body-secondary mb-2"><?= $optComment ?></div>
            <?php } ?>

            <div class="wrapperAttribsOptions mb-0" id="<?= zen_output_string_protected($optId) ?>">
                <h4 class="optionName h6 fw-semibold mb-2"><?= $optName ?></h4>
                <div class="cz8-attrib-controls">
                    <?= "\n" . $optMenu ?>
                </div>
            </div>

            <?php if ($optComment !== '' && $optCommentPos === '1') { ?>
                <div class="ProductInfoComments fs-xs text-body-secondary mt-2"><?= $optComment ?></div>
            <?php } ?>

            <?php if ($optAttrImg !== '') { ?>
                <div class="mt-2"><?= $optAttrImg ?></div>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (!empty($show_onetime_charges_description)) { ?>
        <div class="wrapperAttribsOneTime alert alert-info py-2 px-3 fs-xs mb-2">
            <?= (defined('TEXT_ONETIME_CHARGE_SYMBOL') ? TEXT_ONETIME_CHARGE_SYMBOL : '') . (defined('TEXT_ONETIME_CHARGE_DESCRIPTION') ? TEXT_ONETIME_CHARGE_DESCRIPTION : '') ?>
        </div>
    <?php } ?>

    <?php if (!empty($show_attributes_qty_prices_description) && defined('FILENAME_POPUP_ATTRIBUTES_QTY_PRICES')) {
        $qtyPriceHref = zen_href_link(
            FILENAME_POPUP_ATTRIBUTES_QTY_PRICES,
            'products_id=' . (int)($_GET['products_id'] ?? 0) . '&products_tax_class_id=' . (int)($products_tax_class_id ?? 0)
        );
    ?>
        <div class="wrapperAttribsQtyPrices fs-sm mt-2">
            <a href="<?= htmlspecialchars((string)$qtyPriceHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"
               target="_blank"
               rel="noopener"
               data-cz8-popup-window="1"
               class="link-primary text-decoration-none d-inline-flex align-items-center gap-1">
                <i class="ci-percent" aria-hidden="true"></i>
                <span><?= zen_output_string_protected(defined('TEXT_ATTRIBUTES_QTY_PRICE_HELP_LINK') ? TEXT_ATTRIBUTES_QTY_PRICE_HELP_LINK : 'Quantity Discounts Available') ?></span>
            </a>
        </div>
    <?php } ?>
</div>
