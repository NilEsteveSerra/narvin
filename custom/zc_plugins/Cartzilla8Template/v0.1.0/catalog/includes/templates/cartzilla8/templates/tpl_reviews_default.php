<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_reviews_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require_once dirname(__DIR__) . '/partials/review_helpers.php';

$prevNextLoc = (string)($tplSetting->PREV_NEXT_BAR_LOCATION ?? '3');
$maxPreview = (int)($tplSetting->MAX_PREVIEW ?? 200);
$imgBase = defined('DIR_WS_IMAGES') ? (string)DIR_WS_IMAGES : 'images/';
$paginationPartial = dirname(__DIR__) . '/partials/pagination.php';
$cz8SplitParams = function_exists('zen_get_all_get_params') ? zen_get_all_get_params(['page', 'info', 'main_page']) : '';
$readLabel = defined('TEXT_CZ8_READ_REVIEWS') ? TEXT_CZ8_READ_REVIEWS : (defined('BUTTON_READ_REVIEWS_ALT') ? BUTTON_READ_REVIEWS_ALT : 'Read review');
$detailsLabel = defined('BUTTON_GOTO_PROD_DETAILS_ALT') ? BUTTON_GOTO_PROD_DETAILS_ALT : 'Product details';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="reviewsDefault">
    <h1 id="reviewsDefaultHeading" class="h2 mb-4"><?= zen_output_string_protected(defined('HEADING_TITLE') ? HEADING_TITLE : 'Reviews') ?></h1>

    <?php if (isset($reviews_split) && is_object($reviews_split) && (int)$reviews_split->number_of_rows > 0 && isset($db) && is_object($db)) { ?>
        <?php if ($prevNextLoc === '1' || $prevNextLoc === '3') { ?>
            <div id="reviewsDefaultListingTopNumber" class="navSplitPagesResult fs-sm text-body-secondary mb-3">
                <?= $reviews_split->display_count(defined('TEXT_DISPLAY_NUMBER_OF_REVIEWS') ? TEXT_DISPLAY_NUMBER_OF_REVIEWS : 'Displaying %d to %d (of %d reviews)') ?>
            </div>
        <?php } ?>

        <div class="vstack gap-3 mb-4">
            <?php
            $reviews = $db->Execute($reviews_split->sql_query);
            while ($reviews && !$reviews->EOF) {
                $f = $reviews->fields;
                $pid = (int)($f['products_id'] ?? 0);
                $revId = (int)($f['reviews_id'] ?? 0);
                $pName = (string)($f['products_name'] ?? '');
                $pImg = trim((string)($f['products_image'] ?? ''));
                $revRating = (int)($f['reviews_rating'] ?? 0);
                $revTitle = stripslashes((string)($f['reviews_title'] ?? ''));
                $revText = stripslashes((string)($f['reviews_text'] ?? ''));
                $revDate = (string)($f['date_added'] ?? '');
                $revAuthor = (string)($f['customers_name'] ?? '');
                $reviewHref = zen_href_link(FILENAME_PRODUCT_REVIEWS_INFO, 'products_id=' . $pid . '&reviews_id=' . $revId);
                $productHref = zen_href_link(zen_get_info_page($pid), 'products_id=' . $pid);
            ?>
                <article class="card border rounded-4 p-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-auto">
                            <a href="<?= htmlspecialchars((string)$reviewHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" class="d-inline-flex align-items-center justify-content-center rounded-3 bg-body-tertiary p-2" style="width: 96px; height: 96px;">
                                <?php if ($pImg !== '') { ?>
                                    <img src="<?= zen_output_string_protected($imgBase . ltrim($pImg, '/')) ?>"
                                         alt="<?= zen_output_string_protected($pName) ?>"
                                         width="88"
                                         height="88"
                                         class="img-fluid object-fit-contain"
                                         loading="lazy">
                                <?php } else { ?>
                                    <i class="ci-image fs-2 text-body-secondary" aria-hidden="true"></i>
                                <?php } ?>
                            </a>
                        </div>

                        <div class="col min-w-0">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                <h2 class="h5 mb-0">
                                    <a class="text-decoration-none text-body-emphasis" href="<?= htmlspecialchars((string)$productHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                        <?= zen_output_string_protected($pName) ?>
                                    </a>
                                </h2>
                                <div class="rating d-flex align-items-center gap-2">
                                    <?= cz8_render_star_icons((float)$revRating) ?>
                                    <span class="fs-xs text-body-secondary"><?= zen_output_string_protected(sprintf(defined('TEXT_OF_5_STARS') ? TEXT_OF_5_STARS : '%s of 5 Stars', (string)$revRating)) ?></span>
                                </div>
                            </div>

                            <div class="content mb-2">
                                <?php if ($revTitle !== '') { ?>
                                    <h6 class="fw-semibold mb-1"><?= zen_output_string_protected($revTitle) ?></h6>
                                <?php } ?>
                                <p class="text-body mb-0"><?= nl2br(zen_output_string_protected(zen_trunc_string($revText, $maxPreview > 0 ? $maxPreview : 200)), false) ?></p>
                            </div>

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="fs-xs text-body-secondary">
                                    <?= zen_output_string_protected(sprintf(defined('TEXT_REVIEW_DATE_ADDED') ? TEXT_REVIEW_DATE_ADDED : 'Date Added: %s', function_exists('zen_date_short') ? zen_date_short($revDate) : $revDate)) ?>
                                    &middot;
                                    <strong><?= zen_output_string_protected(sprintf(defined('TEXT_REVIEW_BY') ? TEXT_REVIEW_BY : 'by %s', $revAuthor)) ?></strong>
                                </div>
                                <div class="d-flex flex-wrap gap-2">
                                    <a class="btn btn-outline-secondary btn-sm" href="<?= htmlspecialchars((string)$reviewHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                        <?= zen_output_string_protected($readLabel) ?>
                                    </a>
                                    <a class="btn btn-outline-primary btn-sm" href="<?= htmlspecialchars((string)$productHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                        <?= zen_output_string_protected($detailsLabel) ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            <?php
                $reviews->MoveNext();
            }
            ?>
        </div>

        <?php if ($prevNextLoc === '2' || $prevNextLoc === '3') { ?>
            <div id="reviewsDefaultListingBottomNumber" class="navSplitPagesResult fs-sm text-body-secondary mb-2">
                <?= $reviews_split->display_count(defined('TEXT_DISPLAY_NUMBER_OF_REVIEWS') ? TEXT_DISPLAY_NUMBER_OF_REVIEWS : 'Displaying %d to %d (of %d reviews)') ?>
            </div>
            <div id="reviewsDefaultListingBottomLinks" class="navSplitPagesLinks">
                <?php
                $cz8Split = $reviews_split;
                require $paginationPartial;
                ?>
            </div>
        <?php } ?>
    <?php } else { ?>
        <div id="reviewsDefaultNoReviews" class="alert alert-info rounded-4 p-4">
            <?= zen_output_string_protected(defined('TEXT_NO_REVIEWS') ? TEXT_NO_REVIEWS : 'There are currently no product reviews.') ?>
        </div>
    <?php } ?>
</div>
