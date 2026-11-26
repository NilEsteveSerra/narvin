<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - review_helpers.php
 *
 * Shared star icon and rating breakdown bar helpers for Cartzilla 8 review templates.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!function_exists('cz8_render_star_icons')) {
    function cz8_render_star_icons(float $rating, string $sizeClass = 'fs-sm'): string
    {
        $clamped = max(0.0, min(5.0, $rating));
        $filled = (int)round($clamped);
        $ariaLabel = defined('TEXT_CZ8_STAR_RATING_LABEL')
            ? sprintf(TEXT_CZ8_STAR_RATING_LABEL, $filled)
            : sprintf('%d out of 5 stars', $filled);

        $html = '<div class="d-inline-flex align-items-center gap-1 ' . zen_output_string_protected($sizeClass) . '" aria-label="' . zen_output_string_protected($ariaLabel) . '">';
        for ($star = 1; $star <= 5; $star++) {
            if ($star <= $clamped) {
                $html .= '<i class="ci-star-filled text-warning" aria-hidden="true"></i>';
            } elseif (($star - 0.5) <= $clamped) {
                $html .= '<i class="ci-star-half text-warning" aria-hidden="true"></i>';
            } else {
                $html .= '<i class="ci-star text-body-tertiary opacity-75" aria-hidden="true"></i>';
            }
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('cz8_render_review_summary_box')) {
    /**
     * @param array<int, array<string, mixed>> $reviewsArray
     */
    function cz8_render_review_summary_box(array $reviewsArray): string
    {
        $total = count($reviewsArray);
        if ($total === 0) {
            return '';
        }

        $counts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $sum = 0.0;
        foreach ($reviewsArray as $rev) {
            $r = max(1, min(5, (int)($rev['reviewsRating'] ?? 0)));
            $counts[$r]++;
            $sum += $r;
        }
        $avg = $sum / $total;
        $avgLabel = defined('TEXT_CZ8_AVERAGE_RATING') ? TEXT_CZ8_AVERAGE_RATING : 'Average rating';
        $reviewsWord = defined('TEXT_CZ8_TAB_REVIEWS') ? TEXT_CZ8_TAB_REVIEWS : 'Reviews';

        $html = '<div class="row g-4 align-items-center bg-body-tertiary rounded-4 p-4 mb-4">';
        $html .= '<div class="col-sm-4 text-center text-sm-start">';
        $html .= '<div class="fs-xs text-body-secondary text-uppercase fw-semibold mb-1">' . zen_output_string_protected($avgLabel) . '</div>';
        $html .= '<div class="display-5 fw-bold text-body-emphasis mb-1">' . number_format($avg, 1) . '</div>';
        $html .= cz8_render_star_icons($avg, 'fs-sm mb-2');
        $html .= '<div class="fs-sm text-body-secondary">' . $total . ' ' . zen_output_string_protected(strtolower($reviewsWord)) . '</div>';
        $html .= '</div>';

        $html .= '<div class="col-sm-8">';
        $html .= '<div class="vstack gap-2">';
        foreach ([5, 4, 3, 2, 1] as $star) {
            $count = $counts[$star];
            $pct = (int)round(($count / $total) * 100);
            $html .= '<div class="hstack gap-2 fs-sm">';
            $html .= '<div class="hstack gap-1 flex-shrink-0" style="width: 2.5rem;">';
            $html .= '<span class="fw-medium">' . $star . '</span><i class="ci-star-filled text-warning fs-xs" aria-hidden="true"></i>';
            $html .= '</div>';
            $html .= '<div class="progress w-100" role="progressbar" aria-label="' . $star . ' stars" aria-valuenow="' . $pct . '" aria-valuemin="0" aria-valuemax="100" style="height: 6px;">';
            $html .= '<div class="progress-bar bg-warning rounded-pill" style="width: ' . $pct . '%;"></div>';
            $html .= '</div>';
            $html .= '<span class="text-body-secondary text-end flex-shrink-0" style="width: 2rem;">' . $count . '</span>';
            $html .= '</div>';
        }
        $html .= '</div></div></div>';

        return $html;
    }
}
