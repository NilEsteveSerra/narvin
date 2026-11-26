<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_listing_display_order.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (isset($show_sort_by_on_product_listing) && $show_sort_by_on_product_listing === false) {
    return;
}

$disp_order = (int)($disp_order ?? 0);
$disp_order_default = (int)($disp_order_default ?? 8);
if ($disp_order === 0) {
    $disp_order = $disp_order_default;
}

$cz8MainPage = (string)($_GET['main_page'] ?? ($current_page_base ?? FILENAME_DEFAULT));
$cz8SortLabel = defined('TEXT_INFO_SORT_BY') ? (string)TEXT_INFO_SORT_BY : 'Sort by:';
$cz8SortOptions = [
    8 => defined('TEXT_INFO_SORT_BY_RECOMMENDED') ? TEXT_INFO_SORT_BY_RECOMMENDED : 'Recommended',
    1 => defined('TEXT_INFO_SORT_BY_PRODUCTS_NAME') ? TEXT_INFO_SORT_BY_PRODUCTS_NAME : 'Product Name',
    2 => defined('TEXT_INFO_SORT_BY_PRODUCTS_NAME_DESC') ? TEXT_INFO_SORT_BY_PRODUCTS_NAME_DESC : 'Product Name - desc',
    3 => defined('TEXT_INFO_SORT_BY_PRODUCTS_PRICE') ? TEXT_INFO_SORT_BY_PRODUCTS_PRICE : 'Price - low to high',
    4 => defined('TEXT_INFO_SORT_BY_PRODUCTS_PRICE_DESC') ? TEXT_INFO_SORT_BY_PRODUCTS_PRICE_DESC : 'Price - high to low',
    5 => defined('TEXT_INFO_SORT_BY_PRODUCTS_MODEL') ? TEXT_INFO_SORT_BY_PRODUCTS_MODEL : 'Model',
    6 => defined('TEXT_INFO_SORT_BY_PRODUCTS_DATE_DESC') ? TEXT_INFO_SORT_BY_PRODUCTS_DATE_DESC : 'Date Added - New to Old',
    7 => defined('TEXT_INFO_SORT_BY_PRODUCTS_DATE') ? TEXT_INFO_SORT_BY_PRODUCTS_DATE : 'Date Added - Old to New',
];

echo zen_draw_form('sorter_form', zen_href_link($cz8MainPage), 'get', 'class="d-flex align-items-center gap-2"');
foreach ($_GET as $key => $value) {
    if (!is_scalar($value)) {
        continue;
    }
    if (in_array($key, ['main_page', 'cPath', 'manufacturers_id', 'filter_id', 'alpha_filter_id', 'music_genre_id', 'record_company_id'], true)) {
        echo zen_draw_hidden_field((string)$key, (string)$value);
    }
    if (defined('FILENAME_SEARCH_RESULT') && ($current_page_base ?? '') === FILENAME_SEARCH_RESULT && in_array($key, ['keyword', 'search_in_description', 'categories_id', 'inc_subcat', 'pfrom', 'pto', 'dfrom', 'dto'], true)) {
        echo zen_draw_hidden_field((string)$key, (string)$value);
    }
}
echo zen_hide_session_id();
?>
    <label for="disp-order-sorter" class="form-label mb-0 fs-sm text-nowrap text-body-secondary"><?= zen_output_string_protected($cz8SortLabel) ?></label>
    <select name="disp_order"
            id="disp-order-sorter"
            class="form-select form-select-sm w-auto"
            aria-label="<?= zen_output_string_protected($cz8SortLabel) ?>"
            onchange="this.form.submit();">
        <?php foreach ($cz8SortOptions as $optVal => $optLabel) { ?>
        <option value="<?= (int)$optVal ?>"<?= $disp_order === $optVal ? ' selected' : '' ?>><?= zen_output_string_protected((string)$optLabel) ?></option>
        <?php } ?>
    </select>
<?= '</form>';
