<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Modalbox Template - modalboxes/tpl_image.php
 *
 * Clean Bootstrap 5.3 + GLightbox + Drift zoom image box replacing legacy inline modal markup.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory(FILENAME_MAIN_PRODUCT_IMAGE);

$pName = (string)($products_name ?? '');
$mainMedium = !empty($products_image_medium) ? (string)$products_image_medium : ((string)($products_image ?? ''));
$mainLarge = !empty($products_image_large) ? (string)$products_image_large : $mainMedium;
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
           rel="noopener"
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
    <?php } ?>
</div>
