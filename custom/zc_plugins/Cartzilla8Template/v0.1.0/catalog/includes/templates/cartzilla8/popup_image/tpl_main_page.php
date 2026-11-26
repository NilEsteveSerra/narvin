<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Popup Template - popup_image/tpl_main_page.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$imgSrc = (string)($products_image_large ?? '');
$pName = (string)($products_values->fields['products_name'] ?? '');
$closeImgText = (string)(defined('TEXT_CLOSE_WINDOW_IMAGE') ? TEXT_CLOSE_WINDOW_IMAGE : (defined('TEXT_CZ8_CLOSE_WINDOW') ? TEXT_CZ8_CLOSE_WINDOW : 'Close window'));
$altText = trim($pName . ' ' . $closeImgText);
?>
<body id="popupImage" class="bg-body text-body p-3 p-md-4 tpl_cartzilla8">
<main class="container text-center">
    <div class="card border rounded-4 shadow-sm p-3 p-md-4 d-inline-block">
        <?php if ($imgSrc !== '') { ?>
            <div class="mb-3">
                <img src="<?= zen_output_string_protected($imgSrc) ?>"
                     alt="<?= zen_output_string_protected($altText) ?>"
                     class="img-fluid rounded"
                     fetchpriority="high">
            </div>
        <?php } ?>
        <div>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected(strip_tags($closeImgText)) ?>
            </button>
        </div>
    </div>
</main>
</body>
