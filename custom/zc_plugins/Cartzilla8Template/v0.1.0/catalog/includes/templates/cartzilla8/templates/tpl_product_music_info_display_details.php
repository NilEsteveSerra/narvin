<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_product_music_info_display_details.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$display_product_model = (($flag_show_product_info_model ?? '0') === '1' && ($products_model ?? '') !== '');
$display_product_weight = (($flag_show_product_info_weight ?? '0') === '1' && (float)($products_weight ?? 0) != 0);
$display_product_quantity = (($flag_show_product_info_quantity ?? '0') === '1');
$display_product_manufacturer = (($flag_show_product_info_manufacturer ?? '0') === '1' && !empty($manufacturers_name));
$display_product_music_artist = (($flag_show_product_music_info_artist ?? '0') === '1' && !empty($products_artist_name));
$display_product_music_genre = (($flag_show_product_music_info_genre ?? '0') === '1' && !empty($products_music_genre_name));

if ($display_product_model || $display_product_weight || $display_product_quantity || $display_product_manufacturer || $display_product_music_artist || $display_product_music_genre) {
?>
<ul id="productDetailsList" class="list-group list-group-flush border rounded-3">
    <?php if ($display_product_model) { ?>
        <li class="list-group-item d-flex justify-content-between gap-3 py-2 px-3">
            <span class="text-body-secondary"><?= zen_output_string_protected(trim((string)(defined('TEXT_PRODUCT_MODEL') ? TEXT_PRODUCT_MODEL : 'Model:'))) ?></span>
            <span class="fw-medium text-body-emphasis"><?= zen_output_string_protected((string)$products_model) ?></span>
        </li>
    <?php } ?>
    <?php if ($display_product_weight) { ?>
        <li class="list-group-item d-flex justify-content-between gap-3 py-2 px-3">
            <span class="text-body-secondary"><?= zen_output_string_protected(trim((string)(defined('TEXT_PRODUCT_WEIGHT') ? TEXT_PRODUCT_WEIGHT : 'Shipping Weight:'))) ?></span>
            <span class="fw-medium text-body-emphasis"><?= zen_output_string_protected((string)$products_weight . (defined('TEXT_PRODUCT_WEIGHT_UNIT') ? TEXT_PRODUCT_WEIGHT_UNIT : '')) ?></span>
        </li>
    <?php } ?>
    <?php if ($display_product_quantity) { ?>
        <li class="list-group-item d-flex justify-content-between gap-3 py-2 px-3">
            <span class="text-body-secondary"><?= zen_output_string_protected(trim((string)(defined('TEXT_PRODUCT_QUANTITY') ? TEXT_PRODUCT_QUANTITY : 'Units in Stock'))) ?></span>
            <span class="fw-medium text-body-emphasis"><?= zen_output_string_protected((string)($products_quantity ?? 0)) ?></span>
        </li>
    <?php } ?>
    <?php if ($display_product_manufacturer) { ?>
        <li class="list-group-item d-flex justify-content-between gap-3 py-2 px-3">
            <span class="text-body-secondary"><?= zen_output_string_protected(trim((string)(defined('TEXT_PRODUCT_MANUFACTURER') ? TEXT_PRODUCT_MANUFACTURER : 'Manufactured by:'))) ?></span>
            <span class="fw-medium text-body-emphasis"><?= zen_output_string_protected((string)$manufacturers_name) ?></span>
        </li>
    <?php } ?>
    <?php if ($display_product_music_artist) { ?>
        <li class="list-group-item d-flex justify-content-between gap-3 py-2 px-3">
            <span class="text-body-secondary"><?= zen_output_string_protected(trim((string)(defined('TEXT_PRODUCT_ARTIST') ? TEXT_PRODUCT_ARTIST : 'Artist:'))) ?></span>
            <span class="fw-medium text-body-emphasis">
                <?php if (!empty($products_artist_url) && is_object($artist ?? null) && !empty($artist->fields['artists_name'])) {
                    $artistId = is_object($music_extras ?? null) ? (int)($music_extras->fields['artists_id'] ?? 0) : 0;
                    $artistHref = zen_href_link(FILENAME_REDIRECT, 'action=music_artist&artists_id=' . $artistId, 'NONSSL', true, false);
                ?>
                    <a href="<?= htmlspecialchars((string)$artistHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" rel="noopener noreferrer" target="_blank"><?= zen_output_string_protected((string)$artist->fields['artists_name']) ?></a>
                <?php } elseif (!empty($products_artist_url)) { ?>
                    <?= zen_output_string_protected(strip_tags((string)$products_artist_name)) ?>
                <?php } else { ?>
                    <?= zen_output_string_protected((string)$products_artist_name) ?>
                <?php } ?>
            </span>
        </li>
    <?php } ?>
    <?php if ($display_product_music_genre) { ?>
        <li class="list-group-item d-flex justify-content-between gap-3 py-2 px-3">
            <span class="text-body-secondary"><?= zen_output_string_protected(trim((string)(defined('TEXT_PRODUCT_MUSIC_GENRE') ? TEXT_PRODUCT_MUSIC_GENRE : 'Genre:'))) ?></span>
            <span class="fw-medium text-body-emphasis"><?= zen_output_string_protected((string)$products_music_genre_name) ?></span>
        </li>
    <?php } ?>
</ul>
<?php
}
