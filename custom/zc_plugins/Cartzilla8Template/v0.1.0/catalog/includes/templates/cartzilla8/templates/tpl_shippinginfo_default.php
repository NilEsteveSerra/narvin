<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_shippinginfo_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8DefineCfg = [
    'center_id' => 'shippingInfo',
    'heading_id' => 'shippingInfoHeading',
    'content_id' => 'shippingInfoMainContent',
    'status_prop' => 'DEFINE_SHIPPINGINFO_STATUS',
    'icon' => 'ci-package',
];
require dirname(__DIR__) . '/partials/define_page_shell.php';
