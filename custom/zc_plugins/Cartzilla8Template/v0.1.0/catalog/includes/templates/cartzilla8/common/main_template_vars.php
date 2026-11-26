<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - main_template_vars.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$zco_notifier->notify('NOTIFY_MAIN_TEMPLATE_VARS_START', $template_dir);

if (class_exists('zcObserverCartzilla8Template')) {
    zcObserverCartzilla8Template::loadLanguageDefines();
}

$layoutType = $layoutType ?? 'default';
$max_display_page_links = $max_display_page_links ?? ($layoutType === 'mobile' ? $tplSetting->MAX_DISPLAY_PAGE_LINKS_MOBILE : $tplSetting->MAX_DISPLAY_PAGE_LINKS);
$paginateAsUL = true;

if (!isset($flag_disable_left)) {
    $flag_disable_left = false;
}
if (!isset($flag_disable_right)) {
    $flag_disable_right = false;
}

if (isset($pageLoader) && is_object($pageLoader)) {
    $body_code = $pageLoader->getBodyCode();
}
$body_code = $body_code ?? '';

$zco_notifier->notify('NOTIFY_MAIN_TEMPLATE_VARS_END', $template_dir, $body_code);
