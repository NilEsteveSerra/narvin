<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_product_reviews_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require_once dirname(__DIR__) . '/partials/review_helpers.php';

$pid = (int)($review->fields['products_id'] ?? ($_GET['products_id'] ?? 0));
$pName = (string)($products_name ?? '');
$pModelText = trim(strip_tags((string)($products_model ?? '')));
$pPriceHtml = (string)($products_price ?? '');
$reviewsList = isset($reviewsArray) && is_array($reviewsArray) ? $reviewsArray : [];
$prevNextLoc = (string)($tplSetting->PREV_NEXT_BAR_LOCATION ?? '3');
$maxPreview = (int)($tplSetting->MAX_PREVIEW ?? 200);
$paginationPartial = dirname(__DIR__) . '/partials/pagination.php';
$cz8SplitParams = function_exists('zen_get_all_get_params') ? zen_get_all_get_params(['page', 'info', 'main_page']) : '';
$readReviewLabel = defined('TEXT_CZ8_READ_REVIEWS') ? TEXT_CZ8_READ_REVIEWS : (defined('BUTTON_READ_REVIEWS_ALT') ? BUTTON_READ_REVIEWS_ALT : 'Read review');
$writeReviewLabel = defined('TEXT_CZ8_WRITE_REVIEW') ? TEXT_CZ8_WRITE_REVIEW : (defined('BUTTON_WRITE_REVIEW_ALT') ? BUTTON_WRITE_REVIEW_ALT : 'Write a review');
$detailsLabel = defined('BUTTON_GOTO_PROD_DETAILS_ALT') ? BUTTON_GOTO_PROD_DETAILS_ALT : 'Go to product details';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="reviewsDefault">
    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('product_info') > 0) { ?>
        <div class="mb-4"><?= $messageStack->output('product_info') ?></div>
    <?php } ?>

    <div class="card border rounded-4 p-4 mb-4">
        <div class="row g-4 align-items-center">
            <?php if (!empty($products_image)) { ?>
                <div class="col-md-4" id="productReviewsDefaultProductImage">
                    <?php require $template->get_template_dir('/tpl_modules_main_product_image.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_main_product_image.php'; ?>
                </div>
            <?php } ?>
            <div class="<?= !empty($products_image) ? 'col-md-8' : 'col-12' ?>">
                <h1 id="productReviewsDefaultHeading" class="h2 mb-2">
                    <?= zen_output_string_protected($pName) ?>
                    <?php if ($pModelText !== '') { ?>
                        <span class="fs-base fw-normal text-body-secondary ms-1"><?= zen_output_string_protected($pModelText) ?></span>
                    <?php } ?>
                </h1>
                <h2 id="productReviewsDefaultPrice" class="h4 fw-bold text-primary mb-3"><?= $pPriceHtml ?></h2>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php
                    if ($pid > 0) {
                        $buyLink = (function_exists('zen_has_product_attributes') && zen_has_product_attributes($pid))
                            ? ''
                            : '<a class="btn btn-primary" href="' . htmlspecialchars((string)zen_href_link((string)($_GET['main_page'] ?? FILENAME_PRODUCT_REVIEWS), zen_get_all_get_params(['action', 'reviews_id']) . 'action=buy_now'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '">' . zen_output_string_protected(defined('BUTTON_IN_CART_ALT') ? BUTTON_IN_CART_ALT : 'Add to Cart') . '</a>';
                        $buyBtnHtml = function_exists('zen_get_buy_now_button') ? zen_get_buy_now_button($pid, $buyLink, '') : $buyLink;
                        if ($buyBtnHtml !== '') {
                            echo '<div class="buttonRow">' . $buyBtnHtml . '</div>';
                        }
                        $minUnits = function_exists('zen_get_products_quantity_min_units_display') ? trim((string)zen_get_products_quantity_min_units_display($pid)) : '';
                        if ($minUnits !== '') {
                            echo '<span class="fs-xs text-body-secondary">' . $minUnits . '</span>';
                        }
                    }
                    ?>
                    <div id="productReviewsDefaultProductPageLink" class="buttonRow">
                        <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(zen_get_info_page($pid), zen_get_all_get_params(['reviews_id'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                            <?= zen_output_string_protected($detailsLabel) ?>
                        </a>
                    </div>
                    <div class="buttonRow">
                        <a class="btn btn-outline-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCT_REVIEWS_WRITE, zen_get_all_get_params(['reviews_id'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                            <i class="ci-edit me-1" aria-hidden="true"></i>
                            <span><?= zen_output_string_protected($writeReviewLabel) ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($reviews_split) && is_object($reviews_split) && (int)$reviews_split->number_of_rows > 0) { ?>
        <?= cz8_render_review_summary_box($reviewsList) ?>

        <?php if ($prevNextLoc === '1' || $prevNextLoc === '3') { ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div id="productReviewsDefaultListingTopNumber" class="navSplitPagesResult fs-sm text-body-secondary">
                    <?= $reviews_split->display_count(defined('TEXT_DISPLAY_NUMBER_OF_REVIEWS') ? TEXT_DISPLAY_NUMBER_OF_REVIEWS : 'Displaying %d to %d (of %d reviews)') ?>
                </div>
            </div>
        <?php } ?>

        <div class="vstack gap-3 mb-4">
            <?php foreach ($reviewsList as $revItem) {
                $revId = (int)($revItem['id'] ?? 0);
                $revRating = (int)($revItem['reviewsRating'] ?? 0);
                $revTitle = stripslashes((string)($revItem['reviewsTitle'] ?? ''));
                $revText = stripslashes((string)($revItem['reviewsText'] ?? ''));
                $revAuthor = (string)($revItem['customersName'] ?? '');
                $revDate = (string)($revItem['dateAdded'] ?? '');
            ?>
                <article class="card border rounded-4 p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div>
                            <div class="productReviewsDefaultReviewer fw-semibold text-body-emphasis">
                                <?= zen_output_string_protected(sprintf(defined('TEXT_REVIEW_BY') ? TEXT_REVIEW_BY : 'by %s', $revAuthor)) ?>
                            </div>
                            <div class="fs-xs text-body-secondary">
                                <?= zen_output_string_protected(sprintf(defined('TEXT_REVIEW_DATE_ADDED') ? TEXT_REVIEW_DATE_ADDED : 'Date Added: %s', function_exists('zen_date_short') ? zen_date_short($revDate) : $revDate)) ?>
                            </div>
                        </div>
                        <div class="rating d-flex align-items-center gap-2">
                            <?= cz8_render_star_icons((float)$revRating) ?>
                            <span class="fs-xs text-body-secondary"><?= zen_output_string_protected(sprintf(defined('TEXT_OF_5_STARS') ? TEXT_OF_5_STARS : '%s of 5 Stars', (string)$revRating)) ?></span>
                        </div>
                    </div>

                    <div class="productReviewsDefaultProductMainContent content mb-3">
                        <?php if ($revTitle !== '') { ?>
                            <h6 class="fw-semibold mb-1"><?= zen_output_string_protected($revTitle) ?></h6>
                        <?php } ?>
                        <p class="text-body mb-0"><?= nl2br(zen_output_string_protected(zen_trunc_string($revText, $maxPreview > 0 ? $maxPreview : 200)), false) ?></p>
                    </div>

                    <div class="buttonRow">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCT_REVIEWS_INFO, 'products_id=' . $pid . '&reviews_id=' . $revId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                            <?= zen_output_string_protected($readReviewLabel) ?>
                        </a>
                    </div>
                </article>
            <?php } ?>
        </div>

        <?php if ($prevNextLoc === '2' || $prevNextLoc === '3') { ?>
            <div id="productReviewsDefaultListingBottomNumber" class="navSplitPagesResult fs-sm text-body-secondary mb-2">
                <?= $reviews_split->display_count(defined('TEXT_DISPLAY_NUMBER_OF_REVIEWS') ? TEXT_DISPLAY_NUMBER_OF_REVIEWS : 'Displaying %d to %d (of %d reviews)') ?>
            </div>
            <div id="productReviewsDefaultListingBottomLinks" class="navSplitPagesLinks">
                <?php
                $cz8Split = $reviews_split;
                require $paginationPartial;
                ?>
            </div>
        <?php } ?>
    <?php } else { ?>
        <div id="productReviewsDefaultNoReviews" class="alert alert-info rounded-4 p-4">
            <?= zen_output_string_protected(defined('TEXT_NO_REVIEWS') ? TEXT_NO_REVIEWS : 'There are currently no product reviews.') ?>
            <?php if (zen_config('REVIEWS_APPROVAL') === '1' && defined('TEXT_APPROVAL_REQUIRED')) { ?>
                <div class="mt-2 fs-sm"><?= zen_output_string_protected(strip_tags((string)TEXT_APPROVAL_REQUIRED)) ?></div>
            <?php } ?>
        </div>
    <?php } ?>
</div>
