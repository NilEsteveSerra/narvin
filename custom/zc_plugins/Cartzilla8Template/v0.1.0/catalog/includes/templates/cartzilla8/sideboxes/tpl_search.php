<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_search.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'search');
$searchResultPage = defined('FILENAME_SEARCH_RESULT') ? FILENAME_SEARCH_RESULT : 'search_result';
$searchPage = defined('FILENAME_SEARCH') ? FILENAME_SEARCH : 'search';
$action = function_exists('zen_href_link') ? zen_href_link($searchResultPage, '', '', false) : 'index.php?main_page=search_result';
$placeholder = defined('SEARCH_DEFAULT_TEXT') ? (string)SEARCH_DEFAULT_TEXT : 'Search';
$btnLabel = defined('HEADER_SEARCH_BUTTON') ? (string)HEADER_SEARCH_BUTTON : 'Search';
$advLabel = defined('BOX_SEARCH_ADVANCED_SEARCH') ? (string)BOX_SEARCH_ADVANCED_SEARCH : 'Advanced Search';
$keyword = (string)($_GET['keyword'] ?? '');

$content = '<div id="' . $domId . '" class="sideBoxContent">';
$content .= function_exists('zen_draw_form')
    ? zen_draw_form('quick_find', $action, 'get')
    : '<form name="quick_find" action="' . cz8_esc($action) . '" method="get">';
$content .= function_exists('zen_draw_hidden_field')
    ? zen_draw_hidden_field('main_page', $searchResultPage) . zen_draw_hidden_field('search_in_description', '1')
    : '<input type="hidden" name="main_page" value="' . cz8_esc($searchResultPage) . '"><input type="hidden" name="search_in_description" value="1">';
if (function_exists('zen_hide_session_id')) {
    $content .= zen_hide_session_id();
}
$content .= '<div class="input-group input-group-sm mb-2">';
$content .= '<input type="search" name="keyword" maxlength="100" value="' . cz8_esc($keyword) . '" class="form-control" placeholder="' . cz8_esc($placeholder) . '" aria-label="' . cz8_esc($placeholder) . '">';
$content .= '<button type="submit" class="btn btn-primary" aria-label="' . cz8_esc($btnLabel) . '"><i class="ci-search" aria-hidden="true"></i></button>';
$content .= '</div>';
$content .= '<a class="d-inline-flex align-items-center gap-1 fs-xs text-decoration-none" href="' . cz8_esc_url(zen_href_link($searchPage)) . '">'
    . '<i class="ci-sliders" aria-hidden="true"></i>'
    . '<span>' . cz8_esc($advLabel) . '</span>'
    . '</a>';
$content .= '</form></div>';
