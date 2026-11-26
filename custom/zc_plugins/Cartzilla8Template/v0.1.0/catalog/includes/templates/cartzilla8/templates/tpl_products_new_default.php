<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_products_new_default.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8WrapClass = empty($cz8ShowFilterSidebar) ? 'centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4' : 'centerColumn';
?>
<div class="<?= zen_output_string_protected($cz8WrapClass) ?>" id="newProductsDefault">
    <h1 id="newProductsDefaultHeading" class="h2 mb-3"><?= zen_output_string_protected(defined('HEADING_TITLE') ? HEADING_TITLE : 'New Products') ?></h1>

    <?php
    $cz8ToolbarAlphaHtml = '';
    require dirname(__DIR__) . '/partials/listing_toolbar.php';
    require $template->get_template_dir('tpl_modules_product_listing.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_product_listing.php';
    ?>
</div>
