<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_contact_us_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$isSuccess = (isset($_GET['action']) && $_GET['action'] === 'success');
$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Contact Us'));
$subtitleText = defined('TEXT_CZ8_CONTACT_SUBTITLE') ? TEXT_CZ8_CONTACT_SUBTITLE : 'Have a question or need support? Fill out the form and our team will reply promptly.';
$storeInfoTitle = defined('TEXT_CZ8_STORE_INFO') ? TEXT_CZ8_STORE_INFO : 'Store Information';
$successTitle = defined('TEXT_CZ8_CONTACT_SUCCESS_TITLE') ? TEXT_CZ8_CONTACT_SUCCESS_TITLE : 'Message sent';
$reqSymbol = defined('ENTRY_REQUIRED_SYMBOL') ? ENTRY_REQUIRED_SYMBOL : '*';
$spamField = (string)($antiSpamFieldName ?? 'should_be_empty');
$defineStatus = isset($tplSetting) && is_object($tplSetting) ? (int)($tplSetting->DEFINE_CONTACT_US_STATUS ?? 0) : 0;
$showNotice = ($defineStatus >= 1 && $defineStatus <= 2 && !empty($define_page) && is_file((string)$define_page));
$showAddress = (zen_config('CONTACT_US_STORE_NAME_ADDRESS') === '1' && trim((string)zen_config('STORE_NAME_ADDRESS')) !== '');
$hasSendToList = (zen_config('CONTACT_US_LIST') !== '' && isset($send_to_array) && is_array($send_to_array) && $send_to_array !== []);
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="contactUsDefault">
    <?= zen_draw_form('contact_us', zen_href_link(FILENAME_CONTACT_US, 'action=send', 'SSL')) ?>
    <?php if (function_exists('zen_hide_session_id')) {
        echo zen_hide_session_id();
    } ?>

    <div class="mb-4">
        <h1 class="h2 mb-2"><?= zen_output_string_protected($headingText) ?></h1>
        <p class="text-body-secondary mb-0"><?= zen_output_string_protected($subtitleText) ?></p>
    </div>

    <?php if ($isSuccess) { ?>
        <div class="alert alert-success rounded-4 p-4 mb-4 mainContent success" role="status">
            <div class="d-flex align-items-start gap-3">
                <i class="ci-check-circle fs-4 flex-shrink-0 mt-1" aria-hidden="true"></i>
                <div>
                    <h2 class="h5 mb-1"><?= zen_output_string_protected($successTitle) ?></h2>
                    <div class="mb-0"><?= (string)(defined('TEXT_SUCCESS') ? TEXT_SUCCESS : 'Your message has been successfully sent.') ?></div>
                </div>
            </div>
        </div>
        <div class="buttonRow">
            <?= zen_back_link() ?>
            <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
            </a>
        </div>
    <?php } else { ?>
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card border rounded-4 p-4 h-100 bg-body-tertiary">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary flex-shrink-0" style="width: 2.75rem; height: 2.75rem;">
                            <i class="ci-mail fs-5" aria-hidden="true"></i>
                        </span>
                        <h2 class="h5 mb-0"><?= zen_output_string_protected($storeInfoTitle) ?></h2>
                    </div>

                    <?php if ($showAddress) { ?>
                        <div class="d-flex align-items-start gap-2 mb-3 text-body">
                            <i class="ci-map-pin fs-base text-primary mt-1 flex-shrink-0" aria-hidden="true"></i>
                            <address class="fs-sm mb-0"><?= nl2br(zen_output_string_protected((string)zen_config('STORE_NAME_ADDRESS')), false) ?></address>
                        </div>
                    <?php } ?>

                    <?php if ($showNotice) { ?>
                        <div id="contactUsNoticeContent" class="content fs-sm text-body-secondary<?= $showAddress ? ' border-top pt-3 mt-2' : '' ?>">
                            <?php require $define_page; ?>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="col-lg-7">
                <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('contact') > 0) { ?>
                    <div class="mb-3"><?= $messageStack->output('contact') ?></div>
                <?php } ?>

                <div class="card border rounded-4 p-4 p-md-5">
                    <fieldset id="contactUsForm" class="border-0 p-0 m-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                            <legend class="h5 mb-0 w-auto"><?= zen_output_string_protected($headingText) ?></legend>
                            <span class="fs-xs text-danger"><?= zen_output_string_protected(strip_tags((string)(defined('FORM_REQUIRED_INFORMATION') ? FORM_REQUIRED_INFORMATION : '* Required information'))) ?></span>
                        </div>

                        <?php if ($hasSendToList) { ?>
                            <div class="mb-3">
                                <label class="form-label fw-medium" for="send-to">
                                    <?= zen_output_string_protected(strip_tags((string)(defined('SEND_TO_TEXT') ? SEND_TO_TEXT : 'Send To:'))) ?>
                                    <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                </label>
                                <?= zen_draw_pull_down_menu('send_to', $send_to_array, $send_to_default ?? 0, 'id="send-to" class="form-select" required') ?>
                            </div>
                        <?php } ?>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="contactname">
                                    <?= zen_output_string_protected(strip_tags((string)(defined('ENTRY_NAME') ? ENTRY_NAME : 'Full Name:'))) ?>
                                    <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                </label>
                                <?= zen_draw_input_field('contactname', (string)($name ?? ''), 'size="40" id="contactname" class="form-control" placeholder="' . zen_output_string_protected($reqSymbol) . '" required') ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="email-address">
                                    <?= zen_output_string_protected(strip_tags((string)(defined('ENTRY_EMAIL') ? ENTRY_EMAIL : 'Email Address:'))) ?>
                                    <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                </label>
                                <?= zen_draw_input_field('email', (string)($email_address ?? ''), 'size="40" id="email-address" class="form-control" autocomplete="off" placeholder="' . zen_output_string_protected($reqSymbol) . '" required', 'email') ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="telephone">
                                <?= zen_output_string_protected(strip_tags((string)(defined('ENTRY_TELEPHONE_NUMBER') ? ENTRY_TELEPHONE_NUMBER : 'Telephone Number:'))) ?>
                            </label>
                            <?= zen_draw_input_field('telephone', (string)($telephone ?? ''), 'size="20" id="telephone" class="form-control" autocomplete="off"', 'tel') ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="enquiry">
                                <?= zen_output_string_protected(strip_tags((string)(defined('ENTRY_ENQUIRY') ? ENTRY_ENQUIRY : 'Message:'))) ?>
                                <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                            </label>
                            <?= zen_draw_textarea_field('enquiry', '30', '7', htmlspecialchars((string)($enquiry ?? ''), ENT_COMPAT, defined('CHARSET') ? (string)CHARSET : 'UTF-8', false), 'id="enquiry" class="form-control" rows="5" placeholder="' . zen_output_string_protected($reqSymbol) . '" required') ?>
                        </div>

                        <?= zen_draw_input_field($spamField, '', 'size="40" id="CUAS" class="d-none" autocomplete="off" tabindex="-1"') ?>
                    </fieldset>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2">
                        <div class="buttonRow back">
                            <?= zen_back_link() ?>
                            <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
                            </a>
                        </div>
                        <div class="buttonRow forward">
                            <?= zen_image_submit(defined('BUTTON_IMAGE_SEND') ? BUTTON_IMAGE_SEND : 'button_send.gif', defined('BUTTON_SEND_ALT') ? BUTTON_SEND_ALT : 'Send', 'class="btn btn-primary btn-lg"') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>

    <?= '</form>' ?>
</div>
