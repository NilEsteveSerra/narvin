<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_specials_default.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (class_exists('zcObserverCartzilla8Template')) {
    zcObserverCartzilla8Template::resetCenterboxProducts('specials');
}

$zc_show_specials = false;
include DIR_WS_MODULES . zen_get_module_directory(FILENAME_SPECIALS_INDEX);

if ($zc_show_specials) {
    $cz8CenterboxId = 'specialsDefault';
    $cz8CenterboxProducts = class_exists('zcObserverCartzilla8Template')
        ? zcObserverCartzilla8Template::consumeCenterboxProducts('specials')
        : [];
    require dirname(__DIR__) . '/partials/centerbox_product_grid.php';
}
