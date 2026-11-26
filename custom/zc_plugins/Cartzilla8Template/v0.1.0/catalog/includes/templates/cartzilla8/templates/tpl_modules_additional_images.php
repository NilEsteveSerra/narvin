<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_additional_images.php
 *
 * Renders additional product images as a Swiper thumbnail strip wired to GLightbox.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory('additional_images.php');

if (empty($flag_show_product_info_additional_images) || (empty($modal_images) && empty($list_box_contents))) {
    return;
}

$prevLabel = defined('TEXT_CZ8_PREVIOUS_IMAGE') ? TEXT_CZ8_PREVIOUS_IMAGE : 'Previous image';
$nextLabel = defined('TEXT_CZ8_NEXT_IMAGE') ? TEXT_CZ8_NEXT_IMAGE : 'Next image';
$swiperConfig = [
    'slidesPerView' => 4,
    'spaceBetween' => 12,
    'navigation' => [
        'prevEl' => '.cz8-thumbs-prev',
        'nextEl' => '.cz8-thumbs-next',
    ],
    'breakpoints' => [
        '576' => ['slidesPerView' => 4],
        '768' => ['slidesPerView' => 5],
    ],
];
?>
<div id="productAdditionalImages" class="mt-3 position-relative">
    <?php
    if (!empty($use_legacy_additional_images_columnar_template)) {
        require $template->get_template_dir('tpl_columnar_display.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_columnar_display.php';
        $modal_images = [];
    }

    if (!empty($modal_images) && is_array($modal_images)) {
    ?>
    <div class="d-flex align-items-center gap-2">
        <button type="button" class="btn btn-icon btn-sm btn-outline-secondary rounded-circle flex-shrink-0 cz8-thumbs-prev" aria-label="<?= zen_output_string_protected($prevLabel) ?>">
            <i class="ci-chevron-left" aria-hidden="true"></i>
        </button>

        <div class="swiper cz8-thumbs-swiper flex-grow-1" data-swiper='<?= zen_output_string_protected((string)json_encode($swiperConfig, JSON_UNESCAPED_SLASHES)) ?>'>
            <div class="swiper-wrapper">
                <?php
                $i = 0;
                foreach ($modal_images as $image) {
                    $i++;
                    $modal_id = 'imageModal' . $i;
                    $modal_content_id = 'modalContent' . $i;
                    $modal_link_id = 'modalLink' . $i;
                    require $template->get_template_dir('tpl_image_additional.php', DIR_WS_TEMPLATE, $current_page_base, 'modalboxes') . '/tpl_image_additional.php';
                }
                ?>
            </div>
        </div>

        <button type="button" class="btn btn-icon btn-sm btn-outline-secondary rounded-circle flex-shrink-0 cz8-thumbs-next" aria-label="<?= zen_output_string_protected($nextLabel) ?>">
            <i class="ci-chevron-right" aria-hidden="true"></i>
        </button>
    </div>
    <?php } ?>
</div>
