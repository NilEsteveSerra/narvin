<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_index_product_list.php
 */

use Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer\PageBuilderRenderer;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8CatTopHtml = class_exists(PageBuilderRenderer::class)
    ? trim((string)PageBuilderRenderer::render('category_top', 'cartzilla8'))
    : '';
$cz8CatBottomHtml = class_exists(PageBuilderRenderer::class)
    ? trim((string)PageBuilderRenderer::render('category_bottom', 'cartzilla8'))
    : '';
$cz8WrapClass = empty($cz8ShowFilterSidebar) ? 'centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4' : 'centerColumn';
?>
<div class="<?= zen_output_string_protected($cz8WrapClass) ?>" id="indexProductList">
    <?php if ($cz8CatTopHtml !== '') { ?>
    <div class="cz8-category-top mb-4"><?= $cz8CatTopHtml ?></div>
    <?php } ?>

    <h1 id="productListHeading" class="h2 mb-3"><?= zen_output_string_protected((string)($current_categories_name ?? '')) ?></h1>

    <?php
    if (($tplSetting->PRODUCT_LIST_CATEGORIES_IMAGE_STATUS ?? '') === 'true' && function_exists('zen_get_categories_image')) {
        $categories_image = zen_get_categories_image((int)($current_category_id ?? 0));
        if (!empty($categories_image)) {
            $imgSrc = (defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/') . ltrim((string)$categories_image, '/');
    ?>
    <div id="categoryImgListing" class="categoryImg mb-3">
        <img src="<?= zen_output_string_protected($imgSrc) ?>"
             alt="<?= zen_output_string_protected((string)($current_categories_name ?? '')) ?>"
             class="img-fluid rounded-4 border bg-body-tertiary p-2"
             style="max-height: 200px; object-fit: contain;"
             loading="lazy">
    </div>
    <?php
        }
    }
    ?>

    <?php if (!empty($current_categories_description)) { ?>
    <div id="indexProductListCatDescription" class="content text-body-secondary mb-4"><?= $current_categories_description ?></div>
    <?php } ?>

    <?php
    $cz8ToolbarAlphaHtml = '';
    $checkForAlphaCount = 0;
    if (!empty($listing_sql) && isset($db) && is_object($db)) {
        $check_for_alpha = $db->Execute($listing_sql);
        $checkForAlphaCount = $check_for_alpha ? (int)$check_for_alpha->RecordCount() : 0;
    }

    if (!empty($do_filter_list) || isset($_GET['alpha_filter_id']) || ($checkForAlphaCount > 0 && ($tplSetting->PRODUCT_LIST_ALPHA_SORTER ?? '') === 'true')) {
        ob_start();
        echo zen_draw_form('filter', zen_href_link(FILENAME_DEFAULT), 'get', 'class="d-flex flex-wrap align-items-center gap-2"');
        echo '<label class="form-label mb-0 fs-sm text-body-secondary">' . zen_output_string_protected(defined('TEXT_SHOW') ? TEXT_SHOW : 'Show:') . '</label>';
        echo zen_draw_hidden_field('main_page', FILENAME_DEFAULT);

        if (empty($getoption_set)) {
            echo zen_draw_hidden_field('cPath', (string)($cPath ?? ''));
        } elseif (!empty($get_option_variable) && isset($_GET[$get_option_variable])) {
            echo zen_draw_hidden_field((string)$get_option_variable, (string)$_GET[$get_option_variable]);
        }

        if (isset($_GET['music_genre_id']) && (int)$_GET['music_genre_id'] > 0) {
            echo zen_draw_hidden_field('music_genre_id', (string)(int)$_GET['music_genre_id']);
        }
        if (isset($_GET['record_company_id']) && (int)$_GET['record_company_id'] > 0) {
            echo zen_draw_hidden_field('record_company_id', (string)(int)$_GET['record_company_id']);
        }
        if (isset($_GET['typefilter']) && $_GET['typefilter'] !== '') {
            echo zen_draw_hidden_field('typefilter', (string)$_GET['typefilter']);
        }
        if (!(isset($get_option_variable) && $get_option_variable === 'manufacturers_id') && !empty($_GET['manufacturers_id'])) {
            echo zen_draw_hidden_field('manufacturers_id', (string)$_GET['manufacturers_id']);
        }

        if (!empty($_GET['disp_order']) && (string)$_GET['disp_order'] !== '8') {
            echo zen_draw_hidden_field('disp_order', (string)$_GET['disp_order']);
        } else {
            unset($_GET['disp_order']);
        }

        if (!empty($_GET['sort']) && (string)$_GET['sort'] !== '20a') {
            echo zen_draw_hidden_field('sort', (string)$_GET['sort']);
        } else {
            unset($_GET['sort']);
        }

        if (!empty($do_filter_list) && !empty($options) && is_array($options)) {
            $filterAria = defined('TEXT_SHOW') ? TEXT_SHOW : 'Filter';
            echo zen_draw_pull_down_menu('filter_id', $options, ($_GET['filter_id'] ?? ''), 'class="form-select form-select-sm w-auto" aria-label="' . zen_output_string_protected($filterAria) . '" onchange="this.form.submit()"');
        }

        if (defined('FILENAME_PRODUCT_LISTING_ALPHA_SORTER')) {
            require DIR_WS_MODULES . zen_get_module_directory(FILENAME_PRODUCT_LISTING_ALPHA_SORTER);
        }
        echo '</form>';
        $cz8ToolbarAlphaHtml = (string)ob_get_clean();
    }

    require dirname(__DIR__) . '/partials/listing_toolbar.php';

    require $template->get_template_dir('tpl_modules_product_listing.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_product_listing.php';

    if (!empty($error_categories) && isset($db) && is_object($db)) {
        $cz8LeafCatId = 0;
        if (!empty($cPath)) {
            $cPathParts = array_values(array_filter(explode('_', (string)$cPath), static fn (string $seg): bool => $seg !== ''));
            if ($cPathParts !== []) {
                $cz8LeafCatId = (int)end($cPathParts);
            }
        }
        if ($cz8LeafCatId <= 0) {
            $cz8LeafCatId = (int)($current_category_id ?? 0);
        }
        $checkCatSql = 'SELECT categories_id FROM ' . TABLE_CATEGORIES . ' WHERE categories_id = :catId';
        if (method_exists($db, 'bindVars')) {
            $checkCatSql = $db->bindVars($checkCatSql, ':catId', $cz8LeafCatId, 'integer');
        } else {
            $checkCatSql = str_replace(':catId', (string)$cz8LeafCatId, $checkCatSql);
        }
        $check_category = $db->Execute($checkCatSql);
        if ($check_category && $check_category->RecordCount() === 0) {
            $new_products_category_id = '0';
            $cPath = '';
        }
        if (defined('SQL_SHOW_PRODUCT_INFO_MISSING')) {
            $show_display_category = $db->Execute(SQL_SHOW_PRODUCT_INFO_MISSING);
            foreach ($show_display_category as $content_box_to_display) {
                $cfgKey = (string)($content_box_to_display['configuration_key'] ?? '');
                if ($cfgKey === 'SHOW_PRODUCT_INFO_MISSING_FEATURED_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_featured_products.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_featured_products.php';
                } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MISSING_SPECIALS_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_specials_default.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_specials_default.php';
                } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MISSING_NEW_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_whats_new.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_whats_new.php';
                } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MISSING_UPCOMING') {
                    include DIR_WS_MODULES . zen_get_module_directory(FILENAME_UPCOMING_PRODUCTS);
                }
            }
        }
    }

    if (empty($error_categories) && defined('SQL_SHOW_PRODUCT_INFO_LISTING_BELOW') && isset($db) && is_object($db)) {
        $show_display_category = $db->Execute(SQL_SHOW_PRODUCT_INFO_LISTING_BELOW);
        if ($show_display_category && $show_display_category->RecordCount() > 0) {
            foreach ($show_display_category as $content_box_to_display) {
                $cfgKey = (string)($content_box_to_display['configuration_key'] ?? '');
                if ($cfgKey === 'SHOW_PRODUCT_INFO_LISTING_BELOW_FEATURED_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_featured_products.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_featured_products.php';
                } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_LISTING_BELOW_SPECIALS_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_specials_default.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_specials_default.php';
                } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_LISTING_BELOW_NEW_PRODUCTS') {
                    require $template->get_template_dir('tpl_modules_whats_new.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_whats_new.php';
                } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_LISTING_BELOW_UPCOMING') {
                    include DIR_WS_MODULES . zen_get_module_directory(FILENAME_UPCOMING_PRODUCTS);
                }
            }
        }
    }
    ?>

    <?php if ($cz8CatBottomHtml !== '') { ?>
    <div class="cz8-category-bottom mt-4"><?= $cz8CatBottomHtml ?></div>
    <?php } ?>
</div>
