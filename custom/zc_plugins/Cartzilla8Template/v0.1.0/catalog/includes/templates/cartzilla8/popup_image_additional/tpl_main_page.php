<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Popup Template - popup_image_additional/tpl_main_page.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$rawAdditional = trim((string)($_GET['products_image_large_additional'] ?? ''));
$isSafeLocalPath = $rawAdditional !== ''
    && !str_contains($rawAdditional, '..')
    && !str_contains($rawAdditional, ':')
    && is_file($rawAdditional);

$imgBase = defined('DIR_WS_IMAGES') ? (string)DIR_WS_IMAGES : 'images/';
$imgSrc = $isSafeLocalPath
    ? $rawAdditional
    : (!empty($products_image) ? $imgBase . ltrim((string)$products_image, '/') : '');
$pName = (string)($products_values->fields['products_name'] ?? '');
$closeImgText = (string)(defined('TEXT_CLOSE_WINDOW_IMAGE') ? TEXT_CLOSE_WINDOW_IMAGE : (defined('TEXT_CZ8_CLOSE_WINDOW') ? TEXT_CZ8_CLOSE_WINDOW : 'Close window'));
$altText = trim(($pName !== '' ? $pName . ' ' : '') . $closeImgText);
?>
<body id="popupAdditionalImage" class="bg-body text-body p-3 p-md-4 tpl_cartzilla8">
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
