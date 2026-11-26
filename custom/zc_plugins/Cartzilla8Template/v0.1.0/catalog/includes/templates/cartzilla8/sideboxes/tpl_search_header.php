<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_search_header.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$searchResultPage = defined('FILENAME_SEARCH_RESULT') ? FILENAME_SEARCH_RESULT : 'search_result';
$action = function_exists('zen_href_link') ? zen_href_link($searchResultPage, '', '', false) : 'index.php?main_page=search_result';
$placeholder = defined('HEADER_SEARCH_DEFAULT_TEXT') ? (string)HEADER_SEARCH_DEFAULT_TEXT : 'Search';
$btnLabel = defined('HEADER_SEARCH_BUTTON') ? (string)HEADER_SEARCH_BUTTON : 'Search';
$keyword = (string)($_GET['keyword'] ?? '');

$content = '';
$content .= function_exists('zen_draw_form')
    ? zen_draw_form('quick_find_header', $action, 'get', 'class="d-flex align-items-center gap-2 cz8-search-wrapper"')
    : '<form name="quick_find_header" action="' . cz8_esc($action) . '" method="get" class="d-flex align-items-center gap-2 cz8-search-wrapper">';
$content .= function_exists('zen_draw_hidden_field')
    ? zen_draw_hidden_field('main_page', $searchResultPage) . zen_draw_hidden_field('search_in_description', '1')
    : '<input type="hidden" name="main_page" value="' . cz8_esc($searchResultPage) . '"><input type="hidden" name="search_in_description" value="1">';
if (function_exists('zen_hide_session_id')) {
    $content .= zen_hide_session_id();
}
$content .= '<input type="search" name="keyword" maxlength="100" value="' . cz8_esc($keyword) . '" class="form-control form-control-sm rounded-pill" placeholder="' . cz8_esc($placeholder) . '" aria-label="' . cz8_esc($placeholder) . '">';
$content .= '<button type="submit" class="btn btn-icon btn-sm btn-secondary rounded-circle flex-shrink-0" aria-label="' . cz8_esc($btnLabel) . '"><i class="ci-search" aria-hidden="true"></i></button>';
$content .= '</form>';
