<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_accessibility_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8DefineCfg = [
    'center_id' => 'accessibility',
    'heading_id' => 'accessibilityDefaultHeading',
    'content_id' => 'accessibilityDefaultMainContent',
    'status_prop' => null,
    'icon' => 'ci-check-shield',
];
require dirname(__DIR__) . '/partials/define_page_shell.php';
