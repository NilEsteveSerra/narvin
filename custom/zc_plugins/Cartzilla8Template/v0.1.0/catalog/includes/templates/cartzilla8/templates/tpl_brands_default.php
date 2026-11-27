<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_brands_default.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8FeaturedBrands = isset($brands['featured']) && is_array($brands['featured']) ? $brands['featured'] : [];
$cz8OtherBrands = isset($brands['other']) && is_array($brands['other']) ? $brands['other'] : [];
$cz8ImgPrefix = (defined('DIR_WS_CATALOG') ? rtrim((string)DIR_WS_CATALOG, '/') : '') . '/'
    . (defined('DIR_WS_IMAGES') ? ltrim((string)DIR_WS_IMAGES, '/') : 'images/');
$cz8NoImg = (string)($tplSetting->PRODUCTS_IMAGE_NO_IMAGE ?? '');

$cz8RenderBrandGrid = static function (array $items) use ($cz8ImgPrefix, $cz8NoImg): void {
    ?>
    <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-6 g-3 g-md-4">
        <?php foreach ($items as $record) {
            $mfgId = (int)($record['manufacturers_id'] ?? 0);
            $mfgName = (string)($record['manufacturers_name'] ?? '');
            $rawImg = trim((string)($record['manufacturers_image'] ?? ''));
            $hasImg = $rawImg !== '' && $rawImg !== 'pixel_trans.gif' && $rawImg !== $cz8NoImg;
            $href = zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . $mfgId);
        ?>
        <div class="col">
            <a href="<?= htmlspecialchars((string)$href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"
               class="cz8-brand-tile border rounded-4 p-3 h-100 d-flex flex-column align-items-center justify-content-center text-center text-decoration-none bg-body hover-effect-scale animate-underline">
                <div class="d-flex align-items-center justify-content-center mb-2" style="height: 64px;">
                    <?php if ($hasImg) { ?>
                    <img src="<?= zen_output_string_protected($cz8ImgPrefix . ltrim($rawImg, '/')) ?>"
                         alt="<?= zen_output_string_protected($mfgName) ?>"
                         class="img-fluid mh-100 object-fit-contain hover-effect-target"
                         loading="lazy">
                    <?php } else { ?>
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-body-tertiary text-body-secondary" style="width: 48px; height: 48px;">
                        <i class="ci-tag fs-4" aria-hidden="true"></i>
                    </span>
                    <?php } ?>
                </div>
                <span class="fs-sm fw-medium text-body-emphasis animate-target"><?= zen_output_string_protected($mfgName) ?></span>
            </a>
        </div>
        <?php } ?>
    </div>
    <?php
};
?>
<div id="indexBrandsList" class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4">
    <h1 id="indexBrandsList-pageHeading" class="h2 mb-4 pageHeading"><?= zen_output_string_protected(defined('HEADING_TITLE') ? HEADING_TITLE : 'Brands') ?></h1>

    <?php if ($cz8FeaturedBrands === [] && $cz8OtherBrands === []) { ?>
    <div class="bg-body-tertiary rounded-4 p-4 p-md-5 text-center text-body-secondary">
        <i class="ci-tag fs-1 d-block mb-3 opacity-50" aria-hidden="true"></i>
        <p class="mb-0"><?= zen_output_string_protected(defined('NO_BRANDS_AVAILABLE') ? NO_BRANDS_AVAILABLE : 'No brands available.') ?></p>
    </div>
    <?php } else { ?>
        <?php if ($cz8FeaturedBrands !== []) { ?>
        <section class="featuredBrands mb-5">
            <h2 class="h4 border-bottom pb-2 mb-4"><?= zen_output_string_protected(defined('FEATURED_BRANDS') ? FEATURED_BRANDS : 'Featured Brands') ?></h2>
            <?php $cz8RenderBrandGrid($cz8FeaturedBrands); ?>
        </section>
        <?php } ?>

        <?php if ($cz8OtherBrands !== []) { ?>
        <section class="otherBrands">
            <h2 class="h4 border-bottom pb-2 mb-4"><?= zen_output_string_protected(defined('OTHER_BRANDS') ? OTHER_BRANDS : 'All Brands') ?></h2>
            <?php $cz8RenderBrandGrid($cz8OtherBrands); ?>
        </section>
        <?php } ?>
    <?php } ?>
</div>
