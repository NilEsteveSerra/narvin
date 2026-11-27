<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_search_result_default.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8WrapClass = empty($cz8ShowFilterSidebar) ? 'centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4' : 'centerColumn';
$cz8SearchBackParams = function_exists('zen_get_all_get_params') ? zen_get_all_get_params(['sort', 'page', 'x', 'y']) : '';
?>
<div class="<?= zen_output_string_protected($cz8WrapClass) ?>" id="searchResultsDefault">
    <h1 id="searchResultsDefaultHeading" class="h2 mb-3"><?= zen_output_string_protected(defined('HEADING_TITLE') ? HEADING_TITLE : 'Search Results') ?></h1>

    <?php
    if (isset($messageStack) && is_object($messageStack) && $messageStack->size('search') > 0) {
        echo $messageStack->output('search');
    }

    $cz8ToolbarAlphaHtml = '';
    if (!empty($do_filter_list) || ($tplSetting->PRODUCT_LIST_ALPHA_SORTER ?? '') === 'true') {
        ob_start();
        echo zen_draw_form('filter', zen_href_link(FILENAME_SEARCH_RESULT), 'get', 'class="d-flex flex-wrap align-items-center gap-2"');
        echo '<label class="form-label mb-0 fs-sm text-body-secondary">' . zen_output_string_protected(defined('TEXT_SHOW') ? TEXT_SHOW : 'Show:') . '</label>';

        if (empty($_GET['disp_order']) || (string)$_GET['disp_order'] === '8') {
            unset($_GET['disp_order']);
        }
        if (!empty($_GET['sort']) && (string)$_GET['sort'] === '20a') {
            unset($_GET['sort']);
        }

        if (function_exists('zen_post_all_get_params')) {
            echo zen_post_all_get_params(['currency', 'page']);
        }
        if (defined('FILENAME_PRODUCT_LISTING_ALPHA_SORTER')) {
            require DIR_WS_MODULES . zen_get_module_directory(FILENAME_PRODUCT_LISTING_ALPHA_SORTER);
        }
        echo '</form>';
        $cz8ToolbarAlphaHtml = (string)ob_get_clean();
    }

    require dirname(__DIR__) . '/partials/listing_toolbar.php';
    require $template->get_template_dir('tpl_modules_product_listing.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_product_listing.php';
    ?>

    <div class="mt-4">
        <a class="btn btn-outline-secondary rounded-pill px-4"
           href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SEARCH, $cz8SearchBackParams, 'NONSSL', true, false), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
            <i class="ci-arrow-left me-2" aria-hidden="true"></i><?= zen_output_string_protected(defined('TEXT_CZ8_NEW_SEARCH') ? TEXT_CZ8_NEW_SEARCH : (defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back')) ?>
        </a>
    </div>
</div>
