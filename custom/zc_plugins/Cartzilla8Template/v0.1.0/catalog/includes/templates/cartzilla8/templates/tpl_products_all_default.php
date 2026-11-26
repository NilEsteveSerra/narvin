<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_products_all_default.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8WrapClass = empty($cz8ShowFilterSidebar) ? 'centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4' : 'centerColumn';
?>
<div class="<?= zen_output_string_protected($cz8WrapClass) ?>" id="allProductsDefault">
    <h1 id="allProductsDefaultHeading" class="h2 mb-3"><?= zen_output_string_protected(defined('HEADING_TITLE') ? HEADING_TITLE : 'All Products') ?></h1>

    <?php
    $cz8ToolbarAlphaHtml = '';
    if (($tplSetting->PRODUCT_LIST_ALPHA_SORTER ?? '') === 'true' && defined('FILENAME_PRODUCT_LISTING_ALPHA_SORTER')) {
        ob_start();
        echo zen_draw_form('filter', zen_href_link(FILENAME_SEARCH_RESULT), 'get', 'class="d-flex flex-wrap align-items-center gap-2"');
        echo '<label class="form-label mb-0 fs-sm text-body-secondary">' . zen_output_string_protected(defined('TEXT_SHOW') ? TEXT_SHOW : 'Show:') . '</label>';
        if (function_exists('zen_post_all_get_params')) {
            echo zen_post_all_get_params(['currency']);
        }
        require DIR_WS_MODULES . zen_get_module_directory(FILENAME_PRODUCT_LISTING_ALPHA_SORTER);
        echo '</form>';
        $cz8ToolbarAlphaHtml = (string)ob_get_clean();
    }

    require dirname(__DIR__) . '/partials/listing_toolbar.php';
    require $template->get_template_dir('tpl_modules_product_listing.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_product_listing.php';
    ?>
</div>
