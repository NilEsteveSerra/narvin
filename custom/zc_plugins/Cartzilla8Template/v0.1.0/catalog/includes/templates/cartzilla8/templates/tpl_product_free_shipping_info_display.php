<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_product_free_shipping_info_display.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$product_info_html_id = 'productFreeShipdisplay';
$product_info_class = 'freeShip';

require $template->get_template_dir('/tpl_product_info_display.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_product_info_display.php';
