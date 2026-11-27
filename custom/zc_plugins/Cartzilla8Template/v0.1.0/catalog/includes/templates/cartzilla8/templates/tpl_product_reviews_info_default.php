<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_product_reviews_info_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require_once dirname(__DIR__) . '/partials/review_helpers.php';

$pid = (int)($review_info->fields['products_id'] ?? ($_GET['products_id'] ?? 0));
$pName = (string)($products_name ?? '');
$pModelText = trim(strip_tags((string)($products_model ?? '')));
$pPriceHtml = (string)($products_price ?? '');
$revRating = (int)($review_info->fields['reviews_rating'] ?? 0);
$revTitle = stripslashes((string)($review_info->fields['reviews_title'] ?? ''));
$revText = stripslashes((string)($review_info->fields['reviews_text'] ?? ''));
$revAuthor = (string)($review_info->fields['customers_name'] ?? '');
$revDate = (string)($review_info->fields['date_added'] ?? '');
$moreReviewsCount = (int)($reviews_counter ?? 0);
$detailsLabel = defined('BUTTON_GOTO_PROD_DETAILS_ALT') ? BUTTON_GOTO_PROD_DETAILS_ALT : 'Go to product details';
$moreReviewsLabel = defined('BUTTON_MORE_REVIEWS_ALT') ? BUTTON_MORE_REVIEWS_ALT : 'More reviews';
$writeReviewLabel = defined('TEXT_CZ8_WRITE_REVIEW') ? TEXT_CZ8_WRITE_REVIEW : (defined('BUTTON_WRITE_REVIEW_ALT') ? BUTTON_WRITE_REVIEW_ALT : 'Write a review');
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="reviewsInfoDefault">
    <div class="card border rounded-4 p-4 mb-4">
        <div class="row g-4 align-items-center">
            <?php if (!empty($products_image)) { ?>
                <div class="col-md-4" id="reviewsInfoDefaultProductImage">
                    <?php require $template->get_template_dir('/tpl_modules_main_product_image.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_main_product_image.php'; ?>
                </div>
            <?php } ?>
            <div class="<?= !empty($products_image) ? 'col-md-8' : 'col-12' ?>">
                <h1 id="reviewsInfoDefaultHeading" class="h2 mb-2">
                    <?= zen_output_string_protected($pName) ?>
                    <?php if ($pModelText !== '') { ?>
                        <span class="fs-base fw-normal text-body-secondary ms-1"><?= zen_output_string_protected($pModelText) ?></span>
                    <?php } ?>
                </h1>
                <h2 id="reviewsInfoDefaultPrice" class="h4 fw-bold text-primary mb-3"><?= $pPriceHtml ?></h2>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php
                    if ($pid > 0) {
                        $buyLink = (function_exists('zen_has_product_attributes') && zen_has_product_attributes($pid))
                            ? ''
                            : '<a class="btn btn-primary" href="' . htmlspecialchars((string)zen_href_link((string)($_GET['main_page'] ?? FILENAME_PRODUCT_REVIEWS_INFO), zen_get_all_get_params(['action', 'reviews_id']) . 'action=buy_now'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '">' . zen_output_string_protected(defined('BUTTON_IN_CART_ALT') ? BUTTON_IN_CART_ALT : 'Add to Cart') . '</a>';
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
                    <div id="reviewsInfoDefaultProductPageLink" class="buttonRow">
                        <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(zen_get_info_page($pid), zen_get_all_get_params(['reviews_id'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                            <?= zen_output_string_protected($detailsLabel) ?>
                        </a>
                    </div>
                    <?php if ($moreReviewsCount > 1 && defined('FILENAME_PRODUCT_REVIEWS')) { ?>
                        <div id="reviewsInfoDefaultReviewsListingLink" class="buttonRow">
                            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCT_REVIEWS, zen_get_all_get_params(['reviews_id'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected($moreReviewsLabel) ?>
                            </a>
                        </div>
                    <?php } ?>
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

    <article class="card border rounded-4 p-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div class="rating d-flex align-items-center gap-2">
                <?= cz8_render_star_icons((float)$revRating, 'fs-base') ?>
                <span class="fs-sm fw-medium text-body-secondary"><?= zen_output_string_protected(sprintf(defined('TEXT_OF_5_STARS') ? TEXT_OF_5_STARS : '%s of 5 Stars', (string)$revRating)) ?></span>
            </div>
            <div id="reviewsInfoDefaultDate" class="fs-sm text-body-secondary">
                <?= zen_output_string_protected(sprintf(defined('TEXT_REVIEW_DATE_ADDED') ? TEXT_REVIEW_DATE_ADDED : 'Date Added: %s', function_exists('zen_date_short') ? zen_date_short($revDate) : $revDate)) ?>
                &middot;
                <strong><?= zen_output_string_protected(sprintf(defined('TEXT_REVIEW_BY') ? TEXT_REVIEW_BY : 'by %s', $revAuthor)) ?></strong>
            </div>
        </div>

        <div id="reviewsInfoDefaultMainContent" class="content fs-base lh-lg">
            <?php if ($revTitle !== '') { ?>
                <h3 class="h5 mb-2"><?= zen_output_string_protected($revTitle) ?></h3>
            <?php } ?>
            <p class="mb-0"><?= nl2br(zen_output_string_protected($revText), false) ?></p>
        </div>
    </article>
</div>
