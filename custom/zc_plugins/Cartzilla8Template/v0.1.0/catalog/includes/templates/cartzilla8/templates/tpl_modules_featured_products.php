<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_featured_products.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (class_exists('zcObserverCartzilla8Template')) {
    zcObserverCartzilla8Template::resetCenterboxProducts('featured');
}

$zc_show_featured = false;
include DIR_WS_MODULES . zen_get_module_directory(FILENAME_FEATURED_PRODUCTS_MODULE);

if ($zc_show_featured) {
    $cz8CenterboxId = 'featuredProducts';
    $cz8CenterboxProducts = class_exists('zcObserverCartzilla8Template')
        ? zcObserverCartzilla8Template::consumeCenterboxProducts('featured')
        : [];
    require dirname(__DIR__) . '/partials/centerbox_product_grid.php';
}
