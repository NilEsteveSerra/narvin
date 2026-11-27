<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_product_reviews_write_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$pid = (int)($_GET['products_id'] ?? 0);
$pName = (string)($products_name ?? '');
$pModelText = trim(strip_tags((string)($products_model ?? '')));
$pPriceHtml = (string)($products_price ?? '');
$reviewerFirst = (string)($reviewer->fields['customers_firstname'] ?? '');
$reviewerLast = (string)($reviewer->fields['customers_lastname'] ?? '');
$currentRating = isset($rating) ? (int)$rating : 0;
$revTitleVal = (string)($review_title ?? '');
$revTextVal = (string)($review_text ?? '');
$spamField = (string)($antiSpamFieldName ?? 'anti_spam');
$minRevLen = max(0, (int)zen_config('REVIEW_TEXT_MIN_LENGTH', 0));
$detailsLabel = defined('BUTTON_GOTO_PROD_DETAILS_ALT') ? BUTTON_GOTO_PROD_DETAILS_ALT : 'Go to product details';
$reviewsLabel = defined('BUTTON_REVIEWS_ALT') ? BUTTON_REVIEWS_ALT : 'Reviews';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="reviewsWrite">
    <?= zen_draw_form('product_reviews_write', zen_href_link(FILENAME_PRODUCT_REVIEWS_WRITE, 'action=process&products_id=' . $pid, 'SSL'), 'post', 'class="needs-validation"') ?>
    <?php if (function_exists('zen_hide_session_id')) {
        echo zen_hide_session_id();
    } ?>

    <div class="card border rounded-4 p-4 mb-4">
        <div class="row g-4 align-items-center">
            <?php if (!empty($products_image)) { ?>
                <div class="col-md-4" id="reviewWriteMainImage">
                    <?php require $template->get_template_dir('/tpl_modules_main_product_image.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_main_product_image.php'; ?>
                </div>
            <?php } ?>
            <div class="<?= !empty($products_image) ? 'col-md-8' : 'col-12' ?>">
                <h1 id="reviewsWriteHeading" class="h2 mb-2">
                    <?= zen_output_string_protected($pName) ?>
                    <?php if ($pModelText !== '') { ?>
                        <span class="fs-base fw-normal text-body-secondary ms-1"><?= zen_output_string_protected($pModelText) ?></span>
                    <?php } ?>
                </h1>
                <h2 id="reviewsWritePrice" class="h4 fw-bold text-primary mb-2"><?= $pPriceHtml ?></h2>
                <p id="reviewsWriteReviewer" class="fs-sm text-body-secondary mb-3">
                    <?= zen_output_string_protected((defined('SUB_TITLE_FROM') ? SUB_TITLE_FROM : 'From: ') . trim($reviewerFirst . ' ' . $reviewerLast)) ?>
                </p>

                <div class="d-flex flex-wrap gap-2">
                    <div id="reviewsWriteProductPageLink" class="buttonRow">
                        <a class="btn btn-outline-secondary btn-sm" href="<?= htmlspecialchars((string)zen_href_link(zen_get_info_page($pid), zen_get_all_get_params()), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                            <?= zen_output_string_protected($detailsLabel) ?>
                        </a>
                    </div>
                    <?php if (defined('FILENAME_REVIEWS')) { ?>
                        <div class="buttonRow">
                            <a class="btn btn-outline-secondary btn-sm" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_REVIEWS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected($reviewsLabel) ?>
                            </a>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('review_text') > 0) { ?>
        <div class="mb-4"><?= $messageStack->output('review_text') ?></div>
    <?php } ?>

    <div class="card border rounded-4 p-4">
        <div class="mb-4">
            <label id="reviewsWriteReviewsRate" class="form-label fw-semibold d-block mb-2">
                <?= zen_output_string_protected(defined('SUB_TITLE_RATING') ? SUB_TITLE_RATING : 'Choose a ranking for this item:') ?>
            </label>
            <div class="ratingRow cz8-rating-selector d-flex flex-wrap gap-2" role="radiogroup" aria-label="<?= zen_output_string_protected(defined('SUB_TITLE_RATING') ? SUB_TITLE_RATING : 'Rating') ?>">
                <?php for ($star = 1; $star <= 5; $star++) {
                    $starId = 'rating-' . $star;
                    $checkedAttr = ($currentRating === $star) ? ' checked' : '';
                ?>
                    <div>
                        <input type="radio"
                               class="btn-check"
                               name="rating"
                               id="<?= $starId ?>"
                               value="<?= $star ?>"<?= $checkedAttr ?><?= $star === 1 ? ' required' : '' ?>>
                        <label class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" for="<?= $starId ?>">
                            <?php for ($k = 1; $k <= $star; $k++) { ?>
                                <i class="ci-star-filled text-warning fs-xs" aria-hidden="true"></i>
                            <?php } ?>
                            <span class="ms-1"><?= $star ?></span>
                        </label>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="mb-3">
            <label id="inputAreaReviews" class="form-label fw-semibold" for="review-title">
                <?= zen_output_string_protected(defined('TEXT_REVIEW_TITLE') ? TEXT_REVIEW_TITLE : 'Review Title') ?>
            </label>
            <?= zen_draw_input_field('review_title', $revTitleVal, 'maxlength="128" id="review-title" class="form-control"') ?>
        </div>

        <div class="mb-3">
            <label id="textAreaReviews" class="form-label fw-semibold" for="review-text">
                <?= zen_output_string_protected(defined('SUB_TITLE_REVIEW') ? SUB_TITLE_REVIEW : 'Your Review') ?>
            </label>
            <?php
            $textareaParams = 'id="review-text" class="form-control" required' . ($minRevLen > 0 ? ' minlength="' . $minRevLen . '"' : '');
            echo zen_draw_textarea_field('review_text', 60, 5, $revTextVal, $textareaParams);
            ?>
        </div>

        <?= zen_draw_input_field($spamField, '', 'size="60" id="RAS" class="d-none" autocomplete="off" tabindex="-1"') ?>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
            <div id="reviewsWriteReviewsNotice" class="fs-xs text-body-secondary notice">
                <?= zen_output_string_protected(strip_tags(defined('TEXT_NO_HTML') ? TEXT_NO_HTML : '')) ?>
                <?php if (zen_config('REVIEWS_APPROVAL') === '1' && defined('TEXT_APPROVAL_REQUIRED')) { ?>
                    <div class="mt-1"><?= zen_output_string_protected(strip_tags((string)TEXT_APPROVAL_REQUIRED)) ?></div>
                <?php } ?>
            </div>
            <div class="buttonRow">
                <?= zen_image_submit(defined('BUTTON_IMAGE_SUBMIT') ? BUTTON_IMAGE_SUBMIT : 'button_submit.gif', defined('BUTTON_SUBMIT_ALT') ? BUTTON_SUBMIT_ALT : 'Submit', 'class="btn btn-primary btn-lg"') ?>
            </div>
        </div>
    </div>

    <?= '</form>' ?>
</div>
