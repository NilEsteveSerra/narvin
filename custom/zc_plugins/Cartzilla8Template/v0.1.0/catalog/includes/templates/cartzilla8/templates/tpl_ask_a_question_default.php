<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_ask_a_question_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$pId = (int)($pid ?? ($_GET['pID'] ?? ($_GET['products_id'] ?? 0)));
$pDetails = isset($product_details) && is_array($product_details) ? $product_details : [];
$pName = (string)($pDetails['products_name'] ?? '');
$pImage = trim((string)($pDetails['products_image'] ?? ''));
$imgBase = defined('DIR_WS_IMAGES') ? (string)DIR_WS_IMAGES : 'images/';
$headingTitle = (string)($heading_title ?? (defined('HEADING_TITLE') ? HEADING_TITLE : 'Ask a Question: '));
$formTitle = (string)($form_title ?? $headingTitle);
$spamField = (string)($antiSpamFieldName ?? 'anti_spam');
$reqSymbol = defined('ENTRY_REQUIRED_SYMBOL') ? ENTRY_REQUIRED_SYMBOL : '*';
$isSuccess = (isset($_GET['action']) && $_GET['action'] === 'success');
$introText = defined('TEXT_CZ8_ASK_QUESTION_INTRO') ? TEXT_CZ8_ASK_QUESTION_INTRO : 'Have a question about this product? Send us a message and our team will respond shortly.';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="askAQuestion">
    <?= zen_draw_form('ask_a_question', zen_href_link(FILENAME_ASK_A_QUESTION, 'action=send&pID=' . $pId, 'SSL')) ?>
    <?php if (function_exists('zen_hide_session_id')) {
        echo zen_hide_session_id();
    } ?>

    <div class="mb-4">
        <h1 class="h2 mb-2"><?= zen_output_string_protected($headingTitle . $pName) ?></h1>
        <p class="text-body-secondary mb-0"><?= zen_output_string_protected($introText) ?></p>
        <?php if (zen_config('CONTACT_US_STORE_NAME_ADDRESS') === '1') { ?>
            <address class="fs-sm text-body-secondary mt-2 mb-0"><?= nl2br(zen_output_string_protected((string)zen_config('STORE_NAME_ADDRESS')), false) ?></address>
        <?php } ?>
    </div>

    <?php if ($isSuccess) { ?>
        <div class="alert alert-success rounded-4 p-4 mb-4 mainContent success">
            <div class="d-flex align-items-center gap-2 fw-medium">
                <i class="ci-check-circle fs-5" aria-hidden="true"></i>
                <span><?= zen_output_string_protected(strip_tags(defined('TEXT_SUCCESS') ? TEXT_SUCCESS : 'Your message has been successfully sent.')) ?></span>
            </div>
        </div>
        <div class="buttonRow">
            <?= zen_back_link() ?>
            <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
            </a>
        </div>
    <?php } else { ?>
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card border rounded-4 p-4 h-100">
                    <a href="<?= htmlspecialchars((string)zen_href_link(zen_get_info_page($pId), 'products_id=' . $pId, 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" class="d-block text-center text-decoration-none mb-3">
                        <?php if ($pImage !== '') { ?>
                            <img src="<?= zen_output_string_protected($imgBase . ltrim($pImage, '/')) ?>"
                                 alt="<?= zen_output_string_protected($pName) ?>"
                                 class="img-fluid rounded object-fit-contain"
                                 style="max-height: 220px;"
                                 loading="lazy">
                        <?php } else { ?>
                            <span class="d-inline-flex align-items-center justify-content-center bg-body-tertiary rounded w-100 py-5 text-body-secondary">
                                <i class="ci-image fs-1" aria-hidden="true"></i>
                            </span>
                        <?php } ?>
                    </a>
                    <h2 class="h6 text-center mb-3"><?= zen_output_string_protected($pName) ?></h2>
                    <?php if (!empty($define_page) && is_file((string)$define_page)) { ?>
                        <div id="contactUsNoticeContent" class="content fs-sm text-body-secondary border-top pt-3">
                            <?php require $define_page; ?>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="col-lg-8">
                <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('contact') > 0) { ?>
                    <div class="mb-3"><?= $messageStack->output('contact') ?></div>
                <?php } ?>

                <div class="card border rounded-4 p-4">
                    <fieldset id="contactUsForm" class="border-0 p-0 m-0">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <legend class="h5 mb-0 w-auto"><?= zen_output_string_protected($formTitle) ?></legend>
                            <span class="fs-xs text-danger"><?= zen_output_string_protected(strip_tags(defined('FORM_REQUIRED_INFORMATION') ? FORM_REQUIRED_INFORMATION : '* Required information')) ?></span>
                        </div>

                        <?php if (!empty(zen_config('CONTACT_US_LIST')) && isset($send_to_array) && is_array($send_to_array)) { ?>
                            <div class="mb-3">
                                <label class="form-label fw-medium" for="send-to">
                                    <?= zen_output_string_protected(defined('SEND_TO_TEXT') ? SEND_TO_TEXT : 'Send To:') ?>
                                    <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                </label>
                                <?= zen_draw_pull_down_menu('send_to', $send_to_array, 0, 'id="send-to" class="form-select"') ?>
                            </div>
                        <?php } ?>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="contactname">
                                    <?= zen_output_string_protected(defined('ENTRY_NAME') ? ENTRY_NAME : 'Full Name:') ?>
                                    <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                </label>
                                <?= zen_draw_input_field('contactname', (string)($name ?? ''), 'size="40" id="contactname" class="form-control" placeholder="' . zen_output_string_protected($reqSymbol) . '" autofocus required') ?>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="email-address">
                                    <?= zen_output_string_protected(defined('ENTRY_EMAIL') ? ENTRY_EMAIL : 'Email Address:') ?>
                                    <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                </label>
                                <?= zen_draw_input_field('email', (string)($email_address ?? ''), 'size="40" id="email-address" class="form-control" autocomplete="off" placeholder="' . zen_output_string_protected($reqSymbol) . '" required', 'email') ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="telephone">
                                <?= zen_output_string_protected(defined('ENTRY_TELEPHONE_NUMBER') ? ENTRY_TELEPHONE_NUMBER : 'Telephone Number:') ?>
                                <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                            </label>
                            <?= zen_draw_input_field('telephone', (string)($telephone ?? ''), 'size="20" id="telephone" class="form-control" autocomplete="off" placeholder="' . zen_output_string_protected($reqSymbol) . '" required', 'tel') ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="enquiry">
                                <?= zen_output_string_protected(defined('ENTRY_ENQUIRY') ? ENTRY_ENQUIRY : 'Message:') ?>
                                <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                            </label>
                            <?= zen_draw_textarea_field('enquiry', '30', '7', (string)($enquiry ?? ''), 'id="enquiry" class="form-control" placeholder="' . zen_output_string_protected($reqSymbol) . '" required') ?>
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
                            <?= zen_image_submit(defined('BUTTON_IMAGE_SEND') ? BUTTON_IMAGE_SEND : 'button_send.gif', defined('BUTTON_SEND_ALT') ? BUTTON_SEND_ALT : 'Send', 'class="btn btn-primary"') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>

    <?= '</form>' ?>
</div>
