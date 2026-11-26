<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_conditions_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8DefineCfg = [
    'center_id' => 'conditions',
    'heading_id' => 'conditionsHeading',
    'content_id' => 'conditionsMainContent',
    'status_prop' => 'DEFINE_CONDITIONS_STATUS',
    'icon' => 'ci-file-text',
];
require dirname(__DIR__) . '/partials/define_page_shell.php';
