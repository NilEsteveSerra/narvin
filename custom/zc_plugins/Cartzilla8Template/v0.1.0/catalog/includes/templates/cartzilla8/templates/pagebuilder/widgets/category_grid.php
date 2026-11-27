<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Override - pagebuilder/widgets/category_grid.php
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$escUrl = static fn (mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);

$categories = isset($data['categories']) && is_array($data['categories']) ? $data['categories'] : [];
$mode = ($data['display_mode'] ?? 'grid') === 'carousel' ? 'carousel' : 'grid';
$cols = (int)($data['columns_desktop'] ?? 4);
$showCounts = !empty($data['show_counts']);
$safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?: 'cz8cgrid';

$rowColsClass = match ($cols) {
    2 => 'row-cols-2 row-cols-md-2',
    3 => 'row-cols-2 row-cols-md-3',
    6 => 'row-cols-2 row-cols-sm-3 row-cols-lg-6',
    default => 'row-cols-2 row-cols-md-3 row-cols-lg-4',
};

$renderCatCard = static function (array $category) use ($showCounts, $esc, $escUrl): string {
    $url = (string)($category['url'] ?? '#');
    $name = (string)($category['name'] ?? '');
    $img = (string)($category['image'] ?? '');
    $count = (int)($category['product_count'] ?? 0);
    $itemsLabel = defined('TEXT_NPB_ITEMS_COUNT') ? TEXT_NPB_ITEMS_COUNT : 'items';

    ob_start();
    ?>
    <a href="<?= $escUrl($url) ?>" class="card h-100 border-0 bg-body-tertiary rounded-4 text-decoration-none hover-effect-scale animate-underline">
        <div class="card-body d-flex flex-column align-items-center text-center p-3 p-sm-4">
            <div class="ratio ratio-4x3 w-100 mb-3 rounded-3 overflow-hidden d-flex align-items-center justify-content-center bg-body">
                <?php if ($img !== '') { ?>
                    <img src="<?= $esc($img) ?>"
                         alt="<?= $esc($name) ?>"
                         class="w-100 h-100 object-fit-contain p-2 hover-effect-target"
                         loading="lazy">
                <?php } else { ?>
                    <span class="d-inline-flex align-items-center justify-content-center text-body-secondary">
                        <i class="ci-grid fs-1" aria-hidden="true"></i>
                    </span>
                <?php } ?>
            </div>
            <h3 class="h6 mb-1 text-body">
                <span class="animate-target"><?= $esc($name) ?></span>
            </h3>
            <?php if ($showCounts) { ?>
                <span class="fs-xs text-body-secondary"><?= $count ?> <?= $esc($itemsLabel) ?></span>
            <?php } ?>
        </div>
    </a>
    <?php
    return (string)ob_get_clean();
};
?>
<div <?= $wrapperAttributes ?>>
<?php if (!empty($data['title'])) { ?>
    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-4">
        <h2 class="h3 mb-0"><?= $esc((string)$data['title']) ?></h2>
    </div>
<?php } ?>

<?php if ($categories === []) { ?>
    <div class="bg-body-tertiary rounded-4 p-4 text-center text-body-secondary fs-sm">
        <?= $esc(defined('TEXT_CZ8_BROWSE_CATEGORIES') ? TEXT_CZ8_BROWSE_CATEGORIES : 'No categories available.') ?>
    </div>
<?php } elseif ($mode === 'carousel') {
    $swiperConfig = [
        'slidesPerView' => 2,
        'spaceBetween' => 16,
        'navigation' => [
            'prevEl' => '#cz8-cg-prev-' . $safeId,
            'nextEl' => '#cz8-cg-next-' . $safeId,
        ],
        'breakpoints' => [
            '768' => ['slidesPerView' => min(3, $cols), 'spaceBetween' => 20],
            '992' => ['slidesPerView' => $cols, 'spaceBetween' => 24],
        ],
    ];
    ?>
    <div class="position-relative">
        <div class="swiper" data-swiper="<?= $esc((string)json_encode($swiperConfig, JSON_UNESCAPED_SLASHES)) ?>">
            <div class="swiper-wrapper">
<?php foreach ($categories as $category) { ?>
                <div class="swiper-slide h-auto">
                    <?= $renderCatCard($category) ?>
                </div>
<?php } ?>
            </div>
        </div>
        <button type="button" id="cz8-cg-prev-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 start-0 translate-middle-y ms-n3 z-2 d-none d-md-inline-flex" aria-label="<?= $esc(defined('TEXT_NPB_PREV_SLIDE') ? TEXT_NPB_PREV_SLIDE : 'Previous') ?>">
            <i class="ci-chevron-left fs-lg" aria-hidden="true"></i>
        </button>
        <button type="button" id="cz8-cg-next-<?= $esc($safeId) ?>" class="btn btn-icon btn-outline-secondary bg-body rounded-circle position-absolute top-50 end-0 translate-middle-y me-n3 z-2 d-none d-md-inline-flex" aria-label="<?= $esc(defined('TEXT_NPB_NEXT_SLIDE') ? TEXT_NPB_NEXT_SLIDE : 'Next') ?>">
            <i class="ci-chevron-right fs-lg" aria-hidden="true"></i>
        </button>
    </div>
<?php } else { ?>
    <div class="row <?= $esc($rowColsClass) ?> g-3 g-md-4">
<?php foreach ($categories as $category) { ?>
        <div class="col">
            <?= $renderCatCard($category) ?>
        </div>
<?php } ?>
    </div>
<?php } ?>
</div>
