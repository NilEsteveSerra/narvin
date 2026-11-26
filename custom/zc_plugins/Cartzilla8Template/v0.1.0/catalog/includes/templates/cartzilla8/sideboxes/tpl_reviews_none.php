<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_reviews_none.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'reviews');
$noReviews = defined('BOX_REVIEWS_NO_REVIEWS') ? (string)BOX_REVIEWS_NO_REVIEWS : 'There are currently no product reviews.';

$content = '<div id="' . $domId . '" class="sideBoxContent text-center text-body-secondary py-2">'
    . '<i class="ci-star fs-4 d-block mb-1 opacity-50" aria-hidden="true"></i>'
    . '<span>' . cz8_esc($noReviews) . '</span>'
    . '</div>';
