<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Custom Widget View - cz8_deal_countdown.php
 *
 * Combines Cartzilla 8 Timezz countdown header with product_card_renderer.php cards.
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
$title = (string)($data['title'] ?? 'Special offers for you');
$badge = (string)($data['badge'] ?? '');
$endDatetime = trim((string)($data['end_datetime'] ?? ''));
$countdownAttr = $endDatetime !== '' ? $endDatetime : 'demoDate';
$viewAllLabel = (string)($data['view_all_label'] ?? '');
$viewAllUrl = (string)($data['view_all_url'] ?? '');
$showPrice = !empty($data['show_price']);
$showCartBtn = !empty($data['show_add_to_cart']);
?>
<div <?= $wrapperAttributes ?>>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 border-bottom pb-3 mb-4">
        <div class="d-flex flex-wrap align-items-center gap-3">
<?php if ($title !== '') { ?>
            <h2 class="h3 mb-0"><?= $esc($title) ?></h2>
<?php } ?>
<?php if ($badge !== '') { ?>
            <span class="badge text-bg-danger rounded-pill"><?= $esc($badge) ?></span>
<?php } ?>
            <div class="d-flex align-items-center gap-2" data-countdown-date="<?= $esc($countdownAttr) ?>">
                <span class="btn btn-primary btn-sm pe-none px-2"><span data-days>00</span>d</span>
                <span class="text-body-tertiary fw-semibold">:</span>
                <span class="btn btn-primary btn-sm pe-none px-2"><span data-hours>00</span>h</span>
                <span class="text-body-tertiary fw-semibold">:</span>
                <span class="btn btn-primary btn-sm pe-none px-2"><span data-minutes>00</span>m</span>
                <span class="text-body-tertiary fw-semibold">:</span>
                <span class="btn btn-primary btn-sm pe-none px-2"><span data-seconds>00</span>s</span>
            </div>
        </div>
<?php if ($viewAllLabel !== '' && $viewAllUrl !== '') { ?>
        <a href="<?= $esc($viewAllUrl) ?>" class="nav-link animate-underline p-0">
            <span class="animate-target"><?= $esc($viewAllLabel) ?></span>
            <i class="ci-chevron-right fs-base ms-1" aria-hidden="true"></i>
        </a>
<?php } ?>
    </div>

<?php if ($products === []) { ?>
    <div class="bg-body-tertiary rounded-4 p-4 text-center text-body-secondary fs-sm">
        <?= $esc(defined('TEXT_CZ8_SEARCH_NO_RESULTS') ? TEXT_CZ8_SEARCH_NO_RESULTS : 'No deal products available right now.') ?>
    </div>
<?php } else { ?>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-4">
<?php foreach ($products as $product) { ?>
        <div class="col">
<?php if (function_exists('render_cartzilla8_product_card')) { ?>
            <?= render_cartzilla8_product_card($product, [
                'variant' => 'electronics',
                'show_price' => $showPrice,
                'show_add_to_cart' => $showCartBtn,
            ]) ?>
<?php } else { ?>
            <div class="product-card p-3 border rounded h-100"><?= $esc((string)($product['name'] ?? '')) ?></div>
<?php } ?>
        </div>
<?php } ?>
    </div>
<?php } ?>
</div>
