<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - listing_toolbar.php
 *
 * Renders the catalog/search/specials/new/all filter & sort toolbar,
 * including the mobile #shopFilters offcanvas trigger, optional alpha/category filter form,
 * and tpl_modules_listing_display_order.php.
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8FilterLabel = defined('TEXT_CZ8_FILTERS') ? TEXT_CZ8_FILTERS : 'Filters';
$cz8ToolbarAlphaHtml = isset($cz8ToolbarAlphaHtml) ? (string)$cz8ToolbarAlphaHtml : '';
$cz8HasSidebar = !empty($cz8ShowFilterSidebar);
?>
<div id="filter-wrapper" class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-4 border-bottom">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($cz8HasSidebar) { ?>
        <button type="button"
                class="btn btn-outline-secondary btn-sm d-lg-none d-inline-flex align-items-center gap-2"
                data-bs-toggle="offcanvas"
                data-bs-target="#shopFilters"
                aria-controls="shopFilters">
            <i class="ci-filter fs-sm" aria-hidden="true"></i>
            <span><?= zen_output_string_protected($cz8FilterLabel) ?></span>
        </button>
        <?php } ?>
        <?php if ($cz8ToolbarAlphaHtml !== '') { ?>
        <div class="d-flex flex-wrap align-items-center gap-2 cz8-alpha-filter">
            <?= $cz8ToolbarAlphaHtml ?>
        </div>
        <?php } ?>
    </div>
    <div class="d-flex align-items-center gap-2 ms-auto">
        <?php require $template->get_template_dir('tpl_modules_listing_display_order.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_listing_display_order.php'; ?>
    </div>
</div>
<?php
unset($cz8ToolbarAlphaHtml);
