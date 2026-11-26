<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_page_3_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8DefineCfg = [
    'center_id' => 'pageThree',
    'heading_id' => 'pageThreeHeading',
    'content_id' => 'pageThreeMainContent',
    'status_prop' => 'DEFINE_PAGE_3_STATUS',
    'icon' => 'ci-file-text',
];
require dirname(__DIR__) . '/partials/define_page_shell.php';
