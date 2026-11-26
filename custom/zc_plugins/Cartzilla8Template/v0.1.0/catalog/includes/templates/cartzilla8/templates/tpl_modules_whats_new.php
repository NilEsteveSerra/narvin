<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_whats_new.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (class_exists('zcObserverCartzilla8Template')) {
    zcObserverCartzilla8Template::resetCenterboxProducts('new');
}

$zc_show_new_products = false;
include DIR_WS_MODULES . zen_get_module_directory(FILENAME_NEW_PRODUCTS);

if ($zc_show_new_products) {
    $cz8CenterboxId = 'whatsNew';
    $cz8CenterboxProducts = class_exists('zcObserverCartzilla8Template')
        ? zcObserverCartzilla8Template::consumeCenterboxProducts('new')
        : [];
    require dirname(__DIR__) . '/partials/centerbox_product_grid.php';
}
