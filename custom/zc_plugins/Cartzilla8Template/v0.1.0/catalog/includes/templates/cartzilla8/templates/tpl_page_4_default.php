<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_page_4_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8DefineCfg = [
    'center_id' => 'pageFour',
    'heading_id' => 'pageFourHeading',
    'content_id' => 'pageFourMainContent',
    'status_prop' => 'DEFINE_PAGE_4_STATUS',
    'icon' => 'ci-file-text',
];
require dirname(__DIR__) . '/partials/define_page_shell.php';
