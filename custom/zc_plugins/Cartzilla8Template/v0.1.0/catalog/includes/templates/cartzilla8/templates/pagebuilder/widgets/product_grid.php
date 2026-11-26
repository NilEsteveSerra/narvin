<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Override - pagebuilder/widgets/product_grid.php
 *
 * Reuses partials/cards/product_card_renderer.php so product cards remain single-sourced.
 */

$rendererFile = dirname(__DIR__, 3) . '/partials/cards/product_card_renderer.php';
if (is_file($rendererFile)) {
    require_once $rendererFile;
}

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$products = isset($data['products']) && is_array($data['products']) ? $data['products'] : [];
$mode = ($data['display_mode'] ?? 'grid') === 'carousel' ? 'carousel' : 'grid';
$cols = (int)($data['columns_desktop'] ?? 4);
$safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?: 'cz8pgrid';
$showPrice = !empty($data['show_price']);
$showCartBtn = !empty($data['show_add_to_cart']);
$cardVariant = ($variant === 'electronics' || $variant === 'default' || $variant === '') ? 'electronics' : $variant;

$rowColsClass = match ($cols) {
    2 => 'row-cols-2 row-cols-md-2',
    3 => 'row-cols-2 row-cols-md-3',
    6 => 'row-cols-2 row-cols-md-3 row-cols-lg-6',
    default => 'row-cols-2 row-cols-md-3 row-cols-lg-4',
};

$renderCard = static function (array $product) use ($cardVariant, $showPrice, $showCartBtn, $esc): string {
    if (!isset($product['has_attributes']) && isset($product['id']) && function_exists('zen_has_product_attributes')) {
        $product['has_attributes'] = zen_has_product_attributes((int)$product['id'], false);
    }
    if (function_exists('render_cartzilla8_product_card')) {
        return render_cartzilla8_product_card($product, [
            'variant' => $cardVariant,
            'show_price' => $showPrice,
            'show_add_to_cart' => $showCartBtn,
        ]);
    }
    return '<div class="product-card p-3 border rounded h-100">' . $esc((string)($product['name'] ?? '')) . '</div>';
};
?>
<div <?= $wrapperAttributes ?>>
<?php if (!empty($data['title'])) { ?>
    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-4">
        <h2 class="h3 mb-0"><?= $esc((string)$data['title']) ?></h2>
    </div>
<?php } ?>

<?php if ($products === []) { ?>
    <div class="bg-body-tertiary rounded-4 p-4 text-center text-body-secondary fs-sm">
        <?= $esc(defined('TEXT_CZ8_SEARCH_NO_RESULTS') ? TEXT_CZ8_SEARCH_NO_RESULTS : 'No products available in this selection yet.') ?>
    </div>
<?php } elseif ($mode === 'carousel') {
    $swiperConfig = [
        'slidesPerView' => 2,
        'spaceBetween' => 16,
        'loop' => count($products) > $cols,
        'navigation' => [
            'prevEl' => '#cz8-pg-prev-' . $safeId,
            'nextEl' => '#cz8-pg-next-' . $safeId,
        ],
        'breakpoints' => [
            '768' => ['slidesPerView' => min(3, $cols), 'spaceBetween' => 24],
            '992' => ['slidesPerView' => $cols, 'spaceBetween' => 24],
        ],
    ];
    ?>
    <div class="position-relative">
        <div class="swiper" data-swiper="<?= $esc((string)json_encode($swiperConfig, JSON_UNESCAPED_SLASHES)) ?>">
            <div class="swiper-wrapper">
<?php foreach ($products as $product) { ?>
                <div class="swiper-slide h-auto">
                    <?= $renderCard($product) ?>
                </div>
<?php } ?>
            </div>
        </div>
        <button type="button" id="cz8-pg-prev-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 start-0 translate-middle-y ms-n3 z-2 d-none d-md-inline-flex" aria-label="<?= $esc(defined('TEXT_NPB_PREV_SLIDE') ? TEXT_NPB_PREV_SLIDE : 'Previous') ?>">
            <i class="ci-chevron-left fs-lg" aria-hidden="true"></i>
        </button>
        <button type="button" id="cz8-pg-next-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 end-0 translate-middle-y me-n3 z-2 d-none d-md-inline-flex" aria-label="<?= $esc(defined('TEXT_NPB_NEXT_SLIDE') ? TEXT_NPB_NEXT_SLIDE : 'Next') ?>">
            <i class="ci-chevron-right fs-lg" aria-hidden="true"></i>
        </button>
    </div>
<?php } else { ?>
    <div class="row <?= $esc($rowColsClass) ?> g-4">
<?php foreach ($products as $product) { ?>
        <div class="col">
            <?= $renderCard($product) ?>
        </div>
<?php } ?>
    </div>
<?php } ?>
</div>
