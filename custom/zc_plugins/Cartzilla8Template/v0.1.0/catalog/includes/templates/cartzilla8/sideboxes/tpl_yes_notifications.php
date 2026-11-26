<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_yes_notifications.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'product_notifications');
$mainPage = (string)($_GET['main_page'] ?? FILENAME_DEFAULT);
$pid = (int)($_GET['products_id'] ?? 0);
$keepParams = function_exists('zen_get_all_get_params') ? zen_get_all_get_params(['action']) : '';
$href = zen_href_link($mainPage, $keepParams . 'action=notify_remove', '');
$prodName = ($pid > 0 && function_exists('zen_get_products_name')) ? (string)zen_get_products_name($pid) : '';
$label = defined('BOX_NOTIFICATIONS_NOTIFY_REMOVE')
    ? sprintf((string)BOX_NOTIFICATIONS_NOTIFY_REMOVE, $prodName)
    : ('Do not notify me of updates to ' . $prodName);

$content = '<div id="' . $domId . '" class="sideBoxContent">';
$content .= '<a class="btn btn-outline-secondary btn-sm w-100 d-flex align-items-center gap-2 text-start" href="' . cz8_esc($href) . '">'
    . '<i class="ci-bell-off fs-base text-body-secondary flex-shrink-0" aria-hidden="true"></i>'
    . '<span class="min-w-0 flex-grow-1">' . cz8_esc($label) . '</span>'
    . '</a>';
$content .= '</div>';
