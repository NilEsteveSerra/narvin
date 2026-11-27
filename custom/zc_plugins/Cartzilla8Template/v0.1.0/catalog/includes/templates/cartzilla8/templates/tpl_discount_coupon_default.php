<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_discount_coupon_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Discount Coupons'));
$couponHelp = (string)($text_coupon_help ?? '');
$defineStatus = isset($tplSetting) && is_object($tplSetting) ? (int)($tplSetting->DEFINE_DISCOUNT_COUPON_STATUS ?? 0) : 0;
$showDefine = ($defineStatus >= 1 && $defineStatus <= 2 && $couponHelp === '' && !empty($define_page) && is_file((string)$define_page));
$showRightCard = ($showDefine || $couponHelp !== '');
$lookupVal = (string)($_POST['lookup_discount_coupon'] ?? '');
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="discountcouponInfo">
    <div class="row g-4<?= $showRightCard ? '' : ' justify-content-center' ?>">
        <div class="<?= $showRightCard ? 'col-lg-5' : 'col-lg-6' ?>">
            <div class="card border rounded-4 p-4 h-100">
                <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary flex-shrink-0" style="width: 2.75rem; height: 2.75rem;">
                        <i class="ci-percent fs-5" aria-hidden="true"></i>
                    </span>
                    <h1 id="discountcouponInfoHeading" class="h4 mb-0"><?= zen_output_string_protected($headingText) ?></h1>
                </div>

                <?= zen_draw_form('discount_coupon', zen_href_link(FILENAME_DISCOUNT_COUPON, 'action=lookup', 'SSL', false)) ?>
                    <?php if (function_exists('zen_hide_session_id')) {
                        echo zen_hide_session_id();
                    } ?>
                    <fieldset class="border-0 p-0 m-0">
                        <legend class="h6 text-body-secondary mb-3 w-auto"><?= zen_output_string_protected(strip_tags((string)(defined('TEXT_DISCOUNT_COUPON_ID_INFO') ? TEXT_DISCOUNT_COUPON_ID_INFO : 'Coupon Lookup'))) ?></legend>
                        <div class="mb-3">
                            <label class="form-label fw-medium" for="lookup-discount-coupon">
                                <?= zen_output_string_protected(strip_tags((string)(defined('TEXT_DISCOUNT_COUPON_ID') ? TEXT_DISCOUNT_COUPON_ID : 'Your Code:'))) ?>
                            </label>
                            <?= zen_draw_input_field('lookup_discount_coupon', $lookupVal, 'size="40" id="lookup-discount-coupon" class="form-control" autofocus', 'search') ?>
                        </div>
                    </fieldset>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2">
                        <div class="buttonRow back">
                            <?= zen_back_link() ?>
                            <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
                            </a>
                        </div>
                        <div class="buttonRow forward d-flex align-items-center gap-2">
                            <?php if ($couponHelp !== '') { ?>
                                <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DISCOUNT_COUPON), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <?= zen_output_string_protected(defined('BUTTON_CANCEL_ALT') ? BUTTON_CANCEL_ALT : 'Cancel') ?>
                                </a>
                            <?php } ?>
                            <?= zen_image_submit(defined('BUTTON_IMAGE_SEND') ? BUTTON_IMAGE_SEND : 'button_send.gif', defined('BUTTON_LOOKUP_ALT') ? BUTTON_LOOKUP_ALT : 'Lookup', 'class="btn btn-primary"') ?>
                        </div>
                    </div>
                <?= '</form>' ?>
            </div>
        </div>

        <?php if ($showRightCard) { ?>
            <div class="col-lg-7">
                <div class="card border rounded-4 p-4 h-100 bg-body-tertiary">
                    <h2 class="h5 mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_COUPON_LOOKUP') ? TEXT_CZ8_COUPON_LOOKUP : 'Coupon Lookup') ?></h2>
                    <div id="discountcouponInfoMainContent" class="content fs-base lh-base">
                        <?php if ($showDefine) {
                            require $define_page;
                        } else {
                            echo $couponHelp;
                        } ?>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>
