<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_main_product_image.php
 *
 * Main product image with fetchpriority="high" (never loading="lazy"),
 * Drift zoom trigger, and GLightbox gallery modal trigger.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory(FILENAME_MAIN_PRODUCT_IMAGE);

$pName = (string)($products_name ?? '');
$mainMedium = !empty($products_image_medium) ? (string)$products_image_medium : ((string)($products_image ?? ''));
$mainLarge = !empty($products_image_large) ? (string)$products_image_large : $mainMedium;
$zoomHint = defined('TEXT_CZ8_GALLERY_ZOOM_HINT') ? TEXT_CZ8_GALLERY_ZOOM_HINT : 'Hover to zoom or click to enlarge';
$enlargeLabel = (defined('TEXT_CLICK_TO_ENLARGE') ? TEXT_CLICK_TO_ENLARGE . ' ' : '') . $pName;
$medWidth = isset($tplSetting->MEDIUM_IMAGE_WIDTH) ? (int)$tplSetting->MEDIUM_IMAGE_WIDTH : 0;
$medHeight = isset($tplSetting->MEDIUM_IMAGE_HEIGHT) ? (int)$tplSetting->MEDIUM_IMAGE_HEIGHT : 0;
?>
<div id="productMainImage" class="position-relative bg-body-tertiary rounded-4 p-3 p-md-4 text-center overflow-hidden">
    <?php if ($mainMedium !== '') { ?>
        <a href="<?= htmlspecialchars((string)$mainLarge, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"
           data-glightbox="product-gallery"
           data-gallery="product-gallery"
           data-title="<?= zen_output_string_protected($pName) ?>"
           title="<?= zen_output_string_protected(trim($enlargeLabel)) ?>"
           class="d-flex align-items-center justify-content-center text-decoration-none">
            <img src="<?= zen_output_string_protected($mainMedium) ?>"
                 alt="<?= zen_output_string_protected($pName) ?>"
                 <?php if ($medWidth > 0) { ?>width="<?= $medWidth ?>"<?php } ?>
                 <?php if ($medHeight > 0) { ?>height="<?= $medHeight ?>"<?php } ?>
                 class="img-fluid cz8-pdp-main-img"
                 fetchpriority="high"
                 data-zoom="<?= zen_output_string_protected($mainLarge) ?>"
                 data-zoom-options='{"paneSelector":"#cz8ZoomPane","inlinePane":1200,"hoverBoundingBox":true,"touchDisable":true}'>
        </a>
        <span class="badge bg-body text-body border shadow-sm position-absolute bottom-0 end-0 m-3 d-inline-flex align-items-center gap-1 fs-xs" aria-hidden="true">
            <i class="ci-zoom-in"></i>
            <span class="d-none d-sm-inline"><?= zen_output_string_protected($zoomHint) ?></span>
        </span>
    <?php } else { ?>
        <div class="d-flex align-items-center justify-content-center py-5 text-body-secondary">
            <i class="ci-image fs-1" aria-hidden="true"></i>
        </div>
    <?php } ?>
</div>
