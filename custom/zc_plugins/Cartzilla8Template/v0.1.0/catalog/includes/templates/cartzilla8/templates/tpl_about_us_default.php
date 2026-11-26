<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_about_us_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8DefineCfg = [
    'center_id' => 'aboutUs',
    'heading_id' => 'aboutUsHeading',
    'content_id' => 'aboutUsContent',
    'status_prop' => null,
    'icon' => 'ci-info',
];
require dirname(__DIR__) . '/partials/define_page_shell.php';
