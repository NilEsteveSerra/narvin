<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_featured_categories_default.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8Listing = isset($listing) && (is_array($listing) || $listing instanceof Traversable) ? $listing : [];
$cz8Items = [];
foreach ($cz8Listing as $record) {
    if (is_array($record)) {
        $cz8Items[] = $record;
    }
}
$cz8ImgPrefix = (defined('DIR_WS_CATALOG') ? rtrim((string)DIR_WS_CATALOG, '/') : '') . '/'
    . (defined('DIR_WS_IMAGES') ? ltrim((string)DIR_WS_IMAGES, '/') : 'images/');
$cz8NoImg = defined('PRODUCT_IMAGE_NO_IMAGE') ? (string)PRODUCT_IMAGE_NO_IMAGE : '';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="featuredCategoryDefault">
    <h1 id="featuredCategoryDefaultHeading" class="h2 mb-4"><?= zen_output_string_protected(defined('HEADING_TITLE') ? HEADING_TITLE : 'Featured Categories') ?></h1>

    <?php if ($cz8Items === []) { ?>
    <div class="bg-body-tertiary rounded-4 p-4 p-md-5 text-center text-body-secondary">
        <i class="ci-grid fs-1 d-block mb-3 opacity-50" aria-hidden="true"></i>
        <p class="mb-0"><?= zen_output_string_protected(defined('TEXT_NO_FEATURED_CATEGORIES') ? TEXT_NO_FEATURED_CATEGORIES : 'No products to show.') ?></p>
    </div>
    <?php } else { ?>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4">
        <?php foreach ($cz8Items as $record) {
            $catId = (int)($record['categories_id'] ?? 0);
            $catName = (string)($record['categories_name'] ?? '');
            $cPathStr = function_exists('zen_get_generated_category_path_rev')
                ? zen_get_generated_category_path_rev($catId)
                : (string)$catId;
            $href = zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cPathStr);
            $rawImg = trim((string)($record['categories_image'] ?? ''));
            $hasImg = $rawImg !== '' && $rawImg !== 'pixel_trans.gif' && $rawImg !== $cz8NoImg;
        ?>
        <div class="col">
            <a href="<?= htmlspecialchars((string)$href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" class="card h-100 border-0 bg-body-tertiary rounded-4 text-decoration-none hover-effect-scale animate-underline">
                <div class="card-body d-flex flex-column align-items-center text-center p-3 p-sm-4">
                    <div class="ratio ratio-4x3 w-100 mb-3 rounded-3 overflow-hidden d-flex align-items-center justify-content-center bg-body">
                        <?php if ($hasImg) { ?>
                        <img src="<?= zen_output_string_protected($cz8ImgPrefix . ltrim($rawImg, '/')) ?>"
                             alt="<?= zen_output_string_protected($catName) ?>"
                             class="w-100 h-100 object-fit-contain p-2 hover-effect-target"
                             loading="lazy">
                        <?php } else { ?>
                        <span class="d-inline-flex align-items-center justify-content-center text-body-secondary">
                            <i class="ci-grid fs-1" aria-hidden="true"></i>
                        </span>
                        <?php } ?>
                    </div>
                    <h2 class="h6 mb-0 text-body">
                        <span class="animate-target"><?= zen_output_string_protected($catName) ?></span>
                    </h2>
                </div>
            </a>
        </div>
        <?php } ?>
    </div>
    <?php } ?>
</div>
