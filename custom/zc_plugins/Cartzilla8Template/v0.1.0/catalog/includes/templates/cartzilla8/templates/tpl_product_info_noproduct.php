<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_product_info_noproduct.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="productInfoNoProduct">
    <div id="productInfoNoProductMainContent" class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-3 rounded-4 p-4 mb-5">
        <div class="d-flex align-items-center gap-3">
            <i class="ci-alert-circle fs-3 flex-shrink-0" aria-hidden="true"></i>
            <span class="fw-medium"><?= zen_output_string_protected(strip_tags(defined('TEXT_PRODUCT_NOT_FOUND') ? TEXT_PRODUCT_NOT_FOUND : 'Sorry, the product was not found.')) ?></span>
        </div>
        <div class="buttonRow">
            <?= zen_back_link() ?>
            <span class="btn btn-outline-primary btn-sm"><?= zen_output_string_protected(defined('BUTTON_CONTINUE_ALT') ? BUTTON_CONTINUE_ALT : 'Continue') ?></span>
            </a>
        </div>
    </div>

    <?php
    if (defined('SQL_SHOW_PRODUCT_INFO_MISSING') && isset($db) && is_object($db)) {
        $show_display_category = $db->Execute(SQL_SHOW_PRODUCT_INFO_MISSING);
        while ($show_display_category && !$show_display_category->EOF) {
            $cfgKey = (string)($show_display_category->fields['configuration_key'] ?? '');
            if ($cfgKey === 'SHOW_PRODUCT_INFO_MISSING_FEATURED_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_featured_products.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_featured_products.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MISSING_SPECIALS_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_specials_default.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_specials_default.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MISSING_NEW_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_whats_new.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_whats_new.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MISSING_UPCOMING' && defined('FILENAME_UPCOMING_PRODUCTS')) {
                include DIR_WS_MODULES . zen_get_module_directory(FILENAME_UPCOMING_PRODUCTS);
            }
            $show_display_category->MoveNext();
        }
    }
    ?>
</div>
