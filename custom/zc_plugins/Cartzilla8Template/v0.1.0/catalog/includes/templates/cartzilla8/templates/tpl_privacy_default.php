<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_privacy_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8DefineCfg = [
    'center_id' => 'privacy',
    'heading_id' => 'privacyDefaultHeading',
    'content_id' => 'privacyDefaultMainContent',
    'status_prop' => 'DEFINE_PRIVACY_STATUS',
    'icon' => 'ci-lock',
];
require dirname(__DIR__) . '/partials/define_page_shell.php';
