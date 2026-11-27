<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - offcanvas_cart_item.php
 *
 * Shared between initial SSR rendering and the <template data-cz8-cart-item-template>
 * cloned by jscript_cartzilla8.js on AJAX cart updates.
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8ItemData = is_array($cz8CartItem ?? null) ? $cz8CartItem : null;
$cz8IsTemplate = ($cz8ItemData === null);

$cz8Uprid = $cz8IsTemplate ? '' : (string)($cz8ItemData['uprid'] ?? '');
$cz8Url = $cz8IsTemplate ? '#' : (string)($cz8ItemData['url'] ?? '#');
$cz8Image = $cz8IsTemplate ? '' : trim((string)($cz8ItemData['image'] ?? ''));
$cz8Name = $cz8IsTemplate ? '' : (string)($cz8ItemData['name'] ?? '');
$cz8Qty = $cz8IsTemplate ? 1 : max(1, (int)($cz8ItemData['qty'] ?? 1));
$cz8PriceText = $cz8IsTemplate
    ? ''
    : (string)($cz8ItemData['line_total_formatted'] ?? ($cz8ItemData['price_formatted'] ?? ''));
$cz8HasImg = !$cz8IsTemplate && $cz8Image !== '';
?>
<div class="d-flex align-items-center" data-cz8-cart-item>
    <a class="flex-shrink-0" href="<?= htmlspecialchars((string)$cz8Url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" data-cz8-item-link>
        <img<?= $cz8HasImg ? ' src="' . zen_output_string_protected($cz8Image) . '"' : '' ?> width="96" height="96" alt="<?= zen_output_string_protected($cz8Name) ?>" class="rounded object-fit-contain bg-body-tertiary p-1<?= $cz8HasImg ? '' : ' d-none' ?>" loading="lazy" data-cz8-item-image>
        <span class="d-inline-flex align-items-center justify-content-center rounded bg-body-tertiary text-body-secondary<?= $cz8HasImg ? ' d-none' : '' ?>" style="width: 96px; height: 96px" data-cz8-item-placeholder>
            <i class="ci-shopping-bag fs-3"></i>
        </span>
    </a>
    <div class="w-100 min-w-0 ps-3">
        <h5 class="d-flex animate-underline mb-2">
            <a class="d-block fs-sm fw-medium text-truncate animate-target" href="<?= htmlspecialchars((string)$cz8Url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" data-cz8-item-link data-cz8-item-name><?= zen_output_string_protected($cz8Name) ?></a>
        </h5>
        <div class="h6 pb-1 mb-2" data-cz8-item-price><?= zen_output_string_protected($cz8PriceText) ?></div>
        <div class="d-flex align-items-center justify-content-between">
            <div class="cz8-count-input rounded-2">
                <button type="button" class="btn btn-icon btn-sm" data-cz8-qty-dec="1" data-uprid="<?= zen_output_string_protected($cz8Uprid) ?>" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_DECREASE_QTY') ? TEXT_CZ8_DECREASE_QTY : 'Decrease quantity') ?>">
                    <i class="ci-minus"></i>
                </button>
                <input type="number" class="form-control form-control-sm" value="<?= $cz8Qty ?>" min="1" readonly data-cz8-qty-input="1">
                <button type="button" class="btn btn-icon btn-sm" data-cz8-qty-inc="1" data-uprid="<?= zen_output_string_protected($cz8Uprid) ?>" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_INCREASE_QTY') ? TEXT_CZ8_INCREASE_QTY : 'Increase quantity') ?>">
                    <i class="ci-plus"></i>
                </button>
            </div>
            <button type="button" class="btn-close fs-sm" data-cz8-cart-remove="1" data-uprid="<?= zen_output_string_protected($cz8Uprid) ?>" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_REMOVE') ? TEXT_CZ8_REMOVE : 'Remove') ?>"></button>
        </div>
    </div>
</div>
