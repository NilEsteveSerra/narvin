<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_page_2_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8DefineCfg = [
    'center_id' => 'pageTwo',
    'heading_id' => 'pageTwoHeading',
    'content_id' => 'pageTwoMainContent',
    'status_prop' => 'DEFINE_PAGE_2_STATUS',
    'icon' => 'ci-file-text',
];
require dirname(__DIR__) . '/partials/define_page_shell.php';
