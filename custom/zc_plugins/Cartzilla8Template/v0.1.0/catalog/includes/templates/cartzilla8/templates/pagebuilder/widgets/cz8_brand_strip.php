<?php

declare(strict_types=1);

/**
 * Cartzilla 8 Custom Widget View - cz8_brand_strip.php
 */

$esc = static function (mixed $v): string {
    if (function_exists('zen_output_string_protected')) {
        return zen_output_string_protected($v);
    }
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
$escUrl = static fn (mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);

$brands = isset($data['resolved_brands']) && is_array($data['resolved_brands'])
    ? $data['resolved_brands']
    : (isset($data['brands']) && is_array($data['brands']) ? $data['brands'] : []);
$title = (string)($data['title'] ?? '');
$isCarousel = ($variant === 'carousel');
$safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$nodeId) ?: 'cz8brands';

$renderBrandTile = static function (array $brand) use ($esc, $escUrl): string {
    $name = (string)($brand['name'] ?? '');
    $logo = (string)($brand['logo'] ?? '');
    $url = (string)($brand['url'] ?? '');
    $tag = $url !== '' ? 'a' : 'div';
    $hrefAttr = $url !== '' ? ' href="' . $escUrl($url) . '"' : '';

    ob_start();
    ?>
    <<?= $tag ?><?= $hrefAttr ?> class="d-flex align-items-center justify-content-center border rounded-4 p-3 bg-body text-decoration-none text-body-emphasis h-100 cz8-brand-tile" style="min-height: 84px;">
        <?php if ($logo !== '') { ?>
            <img src="<?= $esc($logo) ?>"
                 alt="<?= $esc($name) ?>"
                 class="img-fluid object-fit-contain"
                 style="max-height: 44px;"
                 loading="lazy">
        <?php } else { ?>
            <span class="fw-semibold fs-6 text-truncate"><?= $esc($name) ?></span>
        <?php } ?>
    </<?= $tag ?>>
    <?php
    return (string)ob_get_clean();
};
?>
<div <?= $wrapperAttributes ?>>
<?php if ($title !== '') { ?>
    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-4">
        <h2 class="h3 mb-0"><?= $esc($title) ?></h2>
    </div>
<?php } ?>

<?php if ($brands !== []) { ?>
    <?php if ($isCarousel) {
        $swiperConfig = [
            'slidesPerView' => 2,
            'spaceBetween' => 16,
            'breakpoints' => [
                '576' => ['slidesPerView' => 3, 'spaceBetween' => 16],
                '768' => ['slidesPerView' => 4, 'spaceBetween' => 20],
                '992' => ['slidesPerView' => 6, 'spaceBetween' => 24],
            ],
        ];
        ?>
    <div class="swiper" id="cz8-brands-<?= $esc($safeId) ?>" data-swiper="<?= $esc((string)json_encode($swiperConfig, JSON_UNESCAPED_SLASHES)) ?>">
        <div class="swiper-wrapper">
<?php foreach ($brands as $brand) { ?>
            <div class="swiper-slide h-auto">
                <?= $renderBrandTile($brand) ?>
            </div>
<?php } ?>
        </div>
    </div>
    <?php } else { ?>
    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-6 g-3">
<?php foreach ($brands as $brand) { ?>
        <div class="col">
            <?= $renderBrandTile($brand) ?>
        </div>
<?php } ?>
    </div>
    <?php } ?>
<?php } ?>
</div>
