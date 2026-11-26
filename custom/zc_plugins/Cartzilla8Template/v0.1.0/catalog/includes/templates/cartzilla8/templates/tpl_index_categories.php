<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_index_categories.php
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
?>
<?php if ($cz8CatTopHtml !== '') { ?>
<div class="cz8-category-top mb-4"><?= $cz8CatTopHtml ?></div>
<?php } ?>

<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="indexCategories">
    <?php if (!empty($show_welcome)) { ?>
        <h1 id="indexCategoriesHeading" class="h2 mb-3"><?= zen_output_string_protected(defined('HEADING_TITLE_NESTED') ? HEADING_TITLE_NESTED : '') ?></h1>

        <?php if ((int)($tplSetting->SHOW_CUSTOMER_GREETING ?? 0) === 1 && function_exists('zen_customer_greeting')) { ?>
        <h2 class="h5 text-body-secondary mb-3 greeting"><?= zen_customer_greeting() ?></h2>
        <?php } ?>

        <?php if ((int)($tplSetting->DEFINE_MAIN_PAGE_STATUS ?? 0) >= 1 && (int)($tplSetting->DEFINE_MAIN_PAGE_STATUS ?? 0) <= 2 && !empty($define_page) && is_file((string)$define_page)) { ?>
        <div id="indexCategoriesMainContent" class="content mb-4">
            <?php include $define_page; ?>
        </div>
        <?php } ?>
    <?php } else { ?>
        <h1 id="indexCategoriesHeading" class="h2 mb-3"><?= zen_output_string_protected((string)($current_categories_name ?? '')) ?></h1>
    <?php } ?>

    <?php
    if (($tplSetting->PRODUCT_LIST_CATEGORIES_IMAGE_STATUS_TOP ?? '') === 'true' && function_exists('zen_get_categories_image')) {
        $categories_image = zen_get_categories_image((int)($current_category_id ?? 0));
        if (!empty($categories_image)) {
            $imgSrc = (defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/') . ltrim((string)$categories_image, '/');
    ?>
    <div id="categoryImgListing" class="categoryImg mb-4">
        <img src="<?= zen_output_string_protected($imgSrc) ?>"
             alt="<?= zen_output_string_protected((string)($current_categories_name ?? '')) ?>"
             class="img-fluid rounded-4 border bg-body-tertiary p-2"
             style="max-height: 240px; object-fit: contain;"
             loading="lazy">
    </div>
    <?php
        }
    }
    ?>

    <?php if (!empty($current_categories_description)) { ?>
    <div id="categoryDescription" class="catDescContent text-body-secondary mb-4"><?= $current_categories_description ?></div>
    <?php } ?>

    <?php
    if ((int)($tplSetting->PRODUCT_LIST_CATEGORY_ROW_STATUS ?? 1) !== 0) {
        require $template->get_template_dir('tpl_modules_category_row.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_category_row.php';
    }
    ?>

    <?php
    if (defined('SQL_SHOW_PRODUCT_INFO_CATEGORY') && isset($db) && is_object($db)) {
        $show_display_category = $db->Execute(SQL_SHOW_PRODUCT_INFO_CATEGORY);
        while ($show_display_category && !$show_display_category->EOF) {
            $cfgKey = (string)($show_display_category->fields['configuration_key'] ?? '');
            if ($cfgKey === 'SHOW_PRODUCT_INFO_CATEGORY_FEATURED_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_featured_products.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_featured_products.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_CATEGORY_SPECIALS_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_specials_default.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_specials_default.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_CATEGORY_NEW_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_whats_new.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_whats_new.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_CATEGORY_UPCOMING') {
                include DIR_WS_MODULES . zen_get_module_directory(FILENAME_UPCOMING_PRODUCTS);
            }
            $show_display_category->MoveNext();
        }
    }
    ?>
</div>

<?php if ($cz8CatBottomHtml !== '') { ?>
<div class="cz8-category-bottom mt-4"><?= $cz8CatBottomHtml ?></div>
<?php }
