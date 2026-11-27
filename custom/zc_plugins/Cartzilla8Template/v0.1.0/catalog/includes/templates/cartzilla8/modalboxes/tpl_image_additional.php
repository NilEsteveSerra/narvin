<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Modalbox Template - modalboxes/tpl_image_additional.php
 *
 * Renders an additional product thumbnail as a Swiper slide wired to GLightbox.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$thumbSrc = (string)($image['base_image'] ?? ($image['products_image_large'] ?? ''));
$largeSrc = (string)($image['products_image_large'] ?? $thumbSrc);
$imgTitle = (string)($image['products_name'] ?? ($products_name ?? ''));
$linkId = (string)($modal_link_id ?? ('modalLink' . (int)($i ?? 1)));
$enlargePrefix = defined('TEXT_CLICK_TO_ENLARGE') ? TEXT_CLICK_TO_ENLARGE . ' ' : '';
$smallW = isset($tplSetting->SMALL_IMAGE_WIDTH) ? (int)$tplSetting->SMALL_IMAGE_WIDTH : 0;
$smallH = isset($tplSetting->SMALL_IMAGE_HEIGHT) ? (int)$tplSetting->SMALL_IMAGE_HEIGHT : 0;
?>
<div class="swiper-slide">
    <a id="<?= zen_output_string_protected($linkId) ?>"
       href="<?= htmlspecialchars((string)$largeSrc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"
       data-glightbox="product-gallery"
       data-gallery="product-gallery"
       data-title="<?= zen_output_string_protected($imgTitle) ?>"
       title="<?= zen_output_string_protected(trim($enlargePrefix . $imgTitle)) ?>"
       class="cz8-thumb-item rounded-3 border bg-body-tertiary p-2 text-decoration-none">
        <?php if ($thumbSrc !== '') { ?>
            <img src="<?= zen_output_string_protected($thumbSrc) ?>"
                 alt="<?= zen_output_string_protected($imgTitle) ?>"
                 <?php if ($smallW > 0) { ?>width="<?= $smallW ?>"<?php } ?>
                 <?php if ($smallH > 0) { ?>height="<?= $smallH ?>"<?php } ?>
                 class="img-fluid"
                 loading="lazy">
        <?php } else { ?>
            <i class="ci-image fs-4 text-body-secondary" aria-hidden="true"></i>
        <?php } ?>
    </a>
</div>
