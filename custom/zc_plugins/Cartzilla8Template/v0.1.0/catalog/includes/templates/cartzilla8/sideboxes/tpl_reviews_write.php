<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_reviews_write.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'reviews');
$pid = (int)($_GET['products_id'] ?? 0);
$writePage = defined('FILENAME_PRODUCT_REVIEWS_WRITE') ? FILENAME_PRODUCT_REVIEWS_WRITE : 'product_reviews_write';
$href = zen_href_link($writePage, 'products_id=' . $pid);
$label = defined('BOX_REVIEWS_WRITE_REVIEW') ? (string)BOX_REVIEWS_WRITE_REVIEW : 'Write a review';

$content = '<div id="' . $domId . '" class="sideBoxContent">';
$content .= '<a class="btn btn-outline-secondary btn-sm w-100 d-flex align-items-center justify-content-center gap-2" href="' . cz8_esc($href) . '">'
    . '<i class="ci-edit fs-sm" aria-hidden="true"></i>'
    . '<span>' . cz8_esc($label) . '</span>'
    . '</a>';
$content .= '</div>';
