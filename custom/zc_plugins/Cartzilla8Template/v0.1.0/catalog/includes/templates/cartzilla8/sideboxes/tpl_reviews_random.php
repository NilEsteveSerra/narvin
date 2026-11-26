<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_reviews_random.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'reviews');
$imgPrefix = (defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/');
$content = '';
$review_box_counter = 0;

if (isset($random_review_sidebox_product) && is_object($random_review_sidebox_product)) {
    $content .= '<div id="' . $domId . '" class="sideBoxContent d-flex flex-column gap-3">';
    while (!$random_review_sidebox_product->EOF) {
        $fields = is_array($random_review_sidebox_product->fields ?? null) ? $random_review_sidebox_product->fields : [];
        $pid = (int)($fields['products_id'] ?? 0);
        $rid = (int)($fields['reviews_id'] ?? 0);
        $rating = max(0, min(5, (int)($fields['reviews_rating'] ?? 0)));
        $prodName = function_exists('zen_get_products_name') ? (string)zen_get_products_name($pid) : '';
        $rawImg = trim((string)($fields['products_image'] ?? ''));
        $rawText = stripslashes((string)($fields['reviews_text'] ?? ''));
        $excerpt = function_exists('zen_trunc_string') ? (string)zen_trunc_string($rawText, 60) : substr($rawText, 0, 60);
        $review_box_counter++;

        $infoPage = defined('FILENAME_PRODUCT_REVIEWS_INFO') ? FILENAME_PRODUCT_REVIEWS_INFO : 'product_reviews_info';
        $href = zen_href_link($infoPage, 'products_id=' . $pid . '&reviews_id=' . $rid);
        $ratingAria = defined('BOX_REVIEWS_TEXT_OF_5_STARS')
            ? sprintf((string)BOX_REVIEWS_TEXT_OF_5_STARS, $rating)
            : ($rating . ' of 5 stars');

        $content .= '<a href="' . cz8_esc($href) . '" class="d-block p-2 rounded-3 bg-body-tertiary text-decoration-none text-body">';
        $content .= '<div class="d-flex align-items-center gap-3 mb-2">';
        $content .= '<span class="flex-shrink-0 rounded-2 bg-body d-inline-flex align-items-center justify-content-center overflow-hidden" style="width: 48px; height: 48px;">';
        if ($rawImg !== '') {
            $content .= '<img src="' . cz8_esc($imgPrefix . ltrim($rawImg, '/')) . '" alt="' . cz8_esc($prodName) . '" width="48" height="48" class="w-100 h-100 object-fit-contain p-1" loading="lazy">';
        } else {
            $content .= '<i class="ci-image fs-5 text-body-secondary" aria-hidden="true"></i>';
        }
        $content .= '</span>';
        $content .= '<div class="min-w-0 flex-grow-1">';
        if ($prodName !== '') {
            $content .= '<div class="fs-xs fw-semibold text-body-emphasis text-truncate mb-1">' . cz8_esc($prodName) . '</div>';
        }
        $content .= '<div class="d-flex gap-1 fs-xs" aria-label="' . cz8_esc($ratingAria) . '">';
        for ($s = 1; $s <= 5; $s++) {
            $content .= '<i class="' . ($s <= $rating ? 'ci-star-filled text-warning' : 'ci-star text-body-tertiary opacity-75') . '" aria-hidden="true"></i>';
        }
        $content .= '</div></div></div>';
        if ($excerpt !== '') {
            $content .= '<div class="fs-xs text-body-secondary">' . nl2br(cz8_esc($excerpt), false) . '</div>';
        }
        $content .= '</a>';
        $random_review_sidebox_product->MoveNextRandom();
    }
    $content .= '</div>';
}
