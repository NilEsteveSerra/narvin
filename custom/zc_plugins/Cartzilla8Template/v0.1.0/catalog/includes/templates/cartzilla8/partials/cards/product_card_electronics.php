<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - cards/product_card_electronics.php
 *
 * Expected local variables from product_card_renderer.php:
 * - array $productData
 * - array $options
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$escUrl = static fn (mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);

$pid = (int)($productData['id'] ?? 0);
$name = (string)($productData['name'] ?? '');
$image = (string)($productData['image'] ?? '');
$url = (string)($productData['url'] ?? ('index.php?main_page=product_info&products_id=' . $pid));
$priceHtml = (string)($productData['price_html'] ?? '');
$badgeText = (string)($productData['badge'] ?? '');
$rating = isset($productData['rating']) ? (float)$productData['rating'] : 0.0;
$reviewCount = isset($productData['review_count']) ? (int)$productData['review_count'] : 0;
$hasAttributes = !empty($productData['has_attributes']);
$showPrice = $options['show_price'] ?? true;
$showCartBtn = $options['show_add_to_cart'] ?? true;
$quickViewLabel = defined('TEXT_CZ8_QUICK_VIEW') ? TEXT_CZ8_QUICK_VIEW : 'Quick view';
$addToCartLabel = defined('TEXT_CZ8_ADD_TO_CART') ? TEXT_CZ8_ADD_TO_CART : 'Add to cart';
$viewOptionsLabel = defined('TEXT_CZ8_VIEW_OPTIONS') ? TEXT_CZ8_VIEW_OPTIONS : 'Select options';
?>
<div class="product-card animate-underline hover-effect-opacity bg-body rounded h-100 d-flex flex-column">
    <div class="position-relative">
        <div class="position-absolute top-0 end-0 z-2 hover-effect-target opacity-0 mt-3 me-3">
            <button type="button"
                    class="btn btn-icon btn-sm btn-secondary animate-pulse rounded-circle"
                    data-cz8-quick-view="1"
                    data-product-id="<?= $pid ?>"
                    aria-label="<?= $esc($quickViewLabel) ?>">
                <i class="ci-eye fs-sm animate-target"></i>
            </button>
        </div>

        <?php if ($badgeText !== '') { ?>
        <span class="badge bg-danger position-absolute top-0 start-0 z-2 mt-2 ms-2 mt-lg-3 ms-lg-3"><?= $esc($badgeText) ?></span>
        <?php } ?>

        <a class="d-block rounded-top overflow-hidden p-3 p-sm-4 text-center" href="<?= $escUrl($url) ?>">
            <?php if ($image !== '') { ?>
                <img src="<?= $esc($image) ?>"
                     alt="<?= $esc($name) ?>"
                     class="img-fluid cz8-product-thumb"
                     loading="lazy">
            <?php } else { ?>
                <span class="d-inline-flex align-items-center justify-content-center bg-body-tertiary rounded w-100 cz8-product-thumb text-body-secondary">
                    <i class="ci-image fs-1"></i>
                </span>
            <?php } ?>
        </a>
    </div>

    <div class="w-100 min-w-0 px-1 pb-2 px-sm-3 pb-sm-3 mt-auto">
        <?php if ($rating > 0 || $reviewCount > 0) { ?>
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="d-flex gap-1 fs-xs">
                <?php for ($star = 1; $star <= 5; $star++) { ?>
                    <i class="<?= $star <= round($rating) ? 'ci-star-filled text-warning' : 'ci-star text-body-tertiary opacity-75' ?>"></i>
                <?php } ?>
            </div>
            <span class="text-body-tertiary fs-xs">(<?= $reviewCount ?>)</span>
        </div>
        <?php } ?>

        <h3 class="pb-1 mb-2">
            <a class="d-block fs-sm fw-medium text-truncate" href="<?= $escUrl($url) ?>">
                <span class="animate-target"><?= $esc($name) ?></span>
            </a>
        </h3>

        <div class="d-flex align-items-center justify-content-between gap-2">
            <?php if ($showPrice && $priceHtml !== '') { ?>
                <div class="h5 lh-1 mb-0"><?= $priceHtml ?></div>
            <?php } else { ?>
                <div></div>
            <?php } ?>

            <?php if ($showCartBtn && $pid > 0) { ?>
                <?php if ($hasAttributes) { ?>
                    <a class="product-card-button btn btn-icon btn-secondary animate-slide-end ms-auto"
                       href="<?= $escUrl($url) ?>"
                       aria-label="<?= $esc($viewOptionsLabel) ?>"
                       title="<?= $esc($viewOptionsLabel) ?>">
                        <i class="ci-arrow-right fs-base animate-target"></i>
                    </a>
                <?php } else { ?>
                    <button type="button"
                            class="product-card-button btn btn-icon btn-secondary animate-slide-end ms-auto"
                            data-cz8-add-to-cart="1"
                            data-product-id="<?= $pid ?>"
                            data-fallback-url="<?= $escUrl($url) ?>"
                            aria-label="<?= $esc($addToCartLabel) ?>"
                            title="<?= $esc($addToCartLabel) ?>">
                        <i class="ci-shopping-cart fs-base animate-target"></i>
                    </button>
                <?php } ?>
            <?php } ?>
        </div>
    </div>
</div>
