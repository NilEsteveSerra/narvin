<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_product_listing.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

include DIR_WS_MODULES . zen_get_module_directory(FILENAME_PRODUCT_LISTING);

$rendererFile = dirname(__DIR__) . '/partials/cards/product_card_renderer.php';
if (is_file($rendererFile)) {
    require_once $rendererFile;
}

$cz8RowCount = (isset($listing_split) && is_object($listing_split)) ? (int)($listing_split->number_of_rows ?? 0) : 0;
$cz8PrevNextLocation = (string)($tplSetting->PREV_NEXT_BAR_LOCATION ?? '3');
$cz8GridCols = empty($cz8ShowFilterSidebar)
    ? 'row row-cols-2 row-cols-md-3 row-cols-lg-4 g-3 g-md-4'
    : 'row row-cols-2 row-cols-md-3 g-3 g-md-4';
$cz8ImgPrefix = (defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/');
$cz8SaleLabel = defined('TEXT_CZ8_SALE_BADGE') ? TEXT_CZ8_SALE_BADGE : 'Sale';
?>
<div id="productListing">
    <?php if (!empty($show_top_submit_button)) { ?>
    <div class="d-flex justify-content-end mb-3 buttonRow forward">
        <?= zen_image_submit(BUTTON_IMAGE_ADD_PRODUCTS_TO_CART, BUTTON_ADD_PRODUCTS_TO_CART_ALT, 'id="submit1" name="submit1"') ?>
    </div>
    <?php } ?>

    <?php if ($cz8RowCount > 0 && ($cz8PrevNextLocation === '1' || $cz8PrevNextLocation === '3')) { ?>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 fs-sm text-body-secondary mb-3">
        <div id="productsListingTopNumber" class="navSplitPagesResult">
            <?= $listing_split->display_count(defined('TEXT_DISPLAY_NUMBER_OF_PRODUCTS') ? TEXT_DISPLAY_NUMBER_OF_PRODUCTS : 'Displaying %d to %d of %d products') ?>
        </div>
    </div>
    <?php } ?>

    <?php if ($cz8RowCount <= 0) { ?>
    <div class="bg-body-tertiary rounded-4 p-4 p-md-5 text-center text-body-secondary">
        <i class="ci-search fs-1 d-block mb-3 opacity-50" aria-hidden="true"></i>
        <p class="mb-0"><?= zen_output_string_protected(defined('TEXT_NO_PRODUCTS') ? TEXT_NO_PRODUCTS : 'There are no products to list in this category.') ?></p>
    </div>
    <?php } elseif (($product_listing_layout_style ?? 'columns') === 'table' || !empty($show_top_submit_button) || !empty($show_bottom_submit_button)) { ?>
        <?php
        if (($product_listing_layout_style ?? 'columns') === 'table') {
            require $template->get_template_dir('tpl_tabular_display.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_tabular_display.php';
        } else {
            require $template->get_template_dir('tpl_columnar_display.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_columnar_display.php';
        }
        ?>
    <?php } elseif (!empty($records) && is_array($records) && function_exists('render_cartzilla8_product_card')) { ?>
    <div class="<?= zen_output_string_protected($cz8GridCols) ?>">
        <?php foreach ($records as $record) {
            if (!is_array($record)) {
                continue;
            }
            $pid = (int)($record['products_id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            $linkCpath = (string)($record['master_categories_id'] ?? '');
            if (!empty($_GET['cPath'])) {
                $linkCpath = (string)$_GET['cPath'];
            }
            if (!empty($_GET['manufacturers_id']) && !empty($_GET['filter_id'])) {
                $linkCpath = (string)$_GET['filter_id'];
            }
            $cPathArg = $linkCpath !== '' && function_exists('zen_get_generated_category_path_rev')
                ? 'cPath=' . zen_get_generated_category_path_rev($linkCpath) . '&products_id=' . $pid
                : 'products_id=' . $pid;
            $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
            $url = zen_href_link($infoPage, $cPathArg);
            $name = (string)($record['products_name'] ?? '');
            if ($name === '' && function_exists('zen_get_products_name')) {
                $name = (string)zen_get_products_name($pid);
            }
            $rawImg = trim((string)($record['products_image'] ?? ''));
            $image = $rawImg !== '' ? ($cz8ImgPrefix . ltrim($rawImg, '/')) : '';
            $priceHtml = function_exists('zen_get_products_display_price')
                ? (string)zen_get_products_display_price($pid)
                : '';
            $hasAttribs = function_exists('zen_has_product_attributes')
                ? zen_has_product_attributes($pid, false)
                : false;
            $isSale = ((string)$current_page_base === 'specials') || !empty($record['specials_new_products_price']);
        ?>
        <div class="col">
            <?= render_cartzilla8_product_card([
                'id' => $pid,
                'name' => $name,
                'image' => $image,
                'url' => $url,
                'price_html' => $priceHtml,
                'badge' => $isSale ? $cz8SaleLabel : '',
                'has_attributes' => $hasAttribs,
            ]) ?>
        </div>
        <?php } ?>
    </div>
    <?php } else {
        require $template->get_template_dir('tpl_columnar_display.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_columnar_display.php';
    } ?>

    <?php if ($cz8RowCount > 0 && ($cz8PrevNextLocation === '2' || $cz8PrevNextLocation === '3')) { ?>
    <div id="productsListingBottomNumber" class="navSplitPagesResult fs-sm text-body-secondary mt-4">
        <?= $listing_split->display_count(defined('TEXT_DISPLAY_NUMBER_OF_PRODUCTS') ? TEXT_DISPLAY_NUMBER_OF_PRODUCTS : 'Displaying %d to %d of %d products') ?>
    </div>
    <?php
        $cz8Split = $listing_split;
        $cz8SplitParams = function_exists('zen_get_all_get_params')
            ? zen_get_all_get_params(['page', 'info', 'x', 'y', 'main_page'])
            : '';
        require dirname(__DIR__) . '/partials/pagination.php';
    } ?>

    <?php if (!empty($show_bottom_submit_button)) { ?>
    <div class="d-flex justify-content-end mt-4 buttonRow forward">
        <?= zen_image_submit(BUTTON_IMAGE_ADD_PRODUCTS_TO_CART, BUTTON_ADD_PRODUCTS_TO_CART_ALT, 'id="submit2" name="submit1"') ?>
    </div>
    <?php } ?>
</div>
<?php if (!empty($show_top_submit_button) || !empty($show_bottom_submit_button)) { ?>
</form>
<?php }
