<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_gv_send_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$charset = defined('CHARSET') ? (string)CHARSET : 'UTF-8';
$escapeOnce = static fn (string $val): string => htmlspecialchars($val, ENT_COMPAT, $charset, false);

$action = (string)($_GET['action'] ?? '');
// header_php.php already runs zen_output_string_protected() on $_POST['to_name'] and $_POST['message'];
// use htmlspecialchars(..., double_encode: false) so storefront double-encoding never occurs.
$toName = isset($_POST['to_name']) ? $escapeOnce(stripslashes((string)$_POST['to_name'])) : '';
$safeMessage = isset($_POST['message']) ? $escapeOnce(stripslashes((string)$_POST['message'])) : '';
$safeEmail = isset($_POST['email']) ? $escapeOnce((string)$_POST['email']) : '';
$error = $error ?? false;
$gvAmountNum = (isset($gv_result) && is_object($gv_result) && isset($gv_result->fields['amount']))
    ? (float)$gv_result->fields['amount']
    : 0.0;
$reqSymbol = defined('ENTRY_REQUIRED_SYMBOL') ? ENTRY_REQUIRED_SYMBOL : '*';
$advisoryText = (string)(defined('EMAIL_ADVISORY_INCLUDED_WARNING') ? EMAIL_ADVISORY_INCLUDED_WARNING : '')
    . str_replace('-----', '', (string)(defined('EMAIL_ADVISORY') ? EMAIL_ADVISORY : ''));
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="gvSendDefault">
    <div class="row g-4">
        <div class="col-lg-4 order-lg-2">
            <div id="sendSpendWrapper" class="card border rounded-4 p-4 bg-body-tertiary">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary flex-shrink-0" style="width: 2.5rem; height: 2.5rem;">
                        <i class="ci-gift fs-5" aria-hidden="true"></i>
                    </span>
                    <h2 class="h5 mb-0"><?= zen_output_string_protected(strip_tags((string)(defined('TEXT_AVAILABLE_BALANCE') ? TEXT_AVAILABLE_BALANCE : 'Available Balance'))) ?></h2>
                </div>
                <p id="gvSendDefaultBalance" class="fs-5 fw-semibold text-body-emphasis mb-0">
                    <?= zen_output_string_protected(strip_tags((string)(defined('TEXT_BALANCE_IS') ? TEXT_BALANCE_IS : ''))) ?>
                    <?= zen_output_string_protected((string)($gv_current_balance ?? '')) ?>
                </p>
                <?php if ($gvAmountNum > 0 && $action === 'doneprocess') { ?>
                    <p class="fs-sm text-body-secondary mt-3 mb-3"><?= (string)(defined('TEXT_SEND_ANOTHER') ? TEXT_SEND_ANOTHER : '') ?></p>
                    <div class="buttonRow forward d-grid">
                        <a class="btn btn-outline-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_GV_SEND, '', 'SSL', false), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                            <?= zen_output_string_protected(defined('BUTTON_SEND_ANOTHER_ALT') ? BUTTON_SEND_ANOTHER_ALT : 'Send Another') ?>
                        </a>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div class="col-lg-8 order-lg-1">
            <?php if ($action === 'doneprocess') { ?>
                <div class="card border rounded-4 p-4 p-md-5">
                    <div class="alert alert-success rounded-3 d-flex align-items-center gap-2 mb-4" role="status">
                        <i class="ci-check-circle fs-5 flex-shrink-0" aria-hidden="true"></i>
                        <h1 id="gvSendDefaultHeadingDone" class="h4 mb-0"><?= zen_output_string_protected(strip_tags((string)(defined('HEADING_TITLE_COMPLETED') ? HEADING_TITLE_COMPLETED : 'Gift Certificate Sent'))) ?></h1>
                    </div>
                    <div id="gvSendDefaultContentSuccess" class="content text-body-secondary mb-4">
                        <?= (string)(defined('TEXT_SUCCESS') ? TEXT_SUCCESS : '') ?>
                    </div>
                    <div class="buttonRow forward">
                        <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, '', 'SSL', false), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                            <?= zen_output_string_protected(defined('BUTTON_CONTINUE_ALT') ? BUTTON_CONTINUE_ALT : 'Continue') ?>
                        </a>
                    </div>
                </div>
            <?php } elseif ($action === 'send' && $error === false) {
                $formattedAmount = isset($currencies) && is_object($currencies)
                    ? $currencies->format($currencies->normalizeValue((string)($_POST['amount'] ?? 0)), false)
                    : (string)($_POST['amount'] ?? '');
            ?>
                <div class="card border rounded-4 p-4 p-md-5">
                    <h1 id="gvSendDefaultHeadingConfirm" class="h2 mb-4"><?= zen_output_string_protected(strip_tags((string)(defined('HEADING_TITLE_CONFIRM_SEND') ? HEADING_TITLE_CONFIRM_SEND : 'Confirm Gift Certificate'))) ?></h1>

                    <?= zen_draw_form('gv_send_process', zen_href_link(FILENAME_GV_SEND, 'action=process', 'SSL', false)) ?>
                        <?php if (function_exists('zen_hide_session_id')) {
                            echo zen_hide_session_id();
                        } ?>
                        <div class="bg-body-tertiary rounded-3 p-4 vstack gap-3 mb-4">
                            <div id="gvSendDefaultMainMessage" class="content fw-medium">
                                <?= sprintf((string)MAIN_MESSAGE, $escapeOnce($formattedAmount), $toName, $safeEmail) ?>
                            </div>
                            <div id="gvSendDefaultMessageSecondary" class="content fs-sm text-body-secondary">
                                <?= sprintf((string)SECONDARY_MESSAGE, $toName, $escapeOnce($formattedAmount), $escapeOnce((string)($send_name ?? ''))) ?>
                            </div>
                            <?php if ($safeMessage !== '') { ?>
                                <div class="border-top pt-3">
                                    <div id="gvSendDefaultMessagePersonal" class="content fs-sm fw-medium mb-1">
                                        <?= sprintf((string)PERSONAL_MESSAGE, $escapeOnce((string)($send_firstname ?? ''))) ?>
                                    </div>
                                    <div id="gvSendDefaultMessage" class="content fs-sm text-body-secondary">
                                        <?= nl2br($safeMessage, false) ?>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>

                        <?= zen_draw_hidden_field('to_name', $toName) ?>
                        <?= zen_draw_hidden_field('email', $safeEmail) ?>
                        <?= zen_draw_hidden_field('amount', (string)($gv_amount ?? 0)) ?>
                        <?= zen_draw_hidden_field('message', $safeMessage) ?>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                            <div class="buttonRow back">
                                <button type="submit" name="edit_x" value="1" class="btn btn-outline-secondary">
                                    <?= $escapeOnce(defined('BUTTON_EDIT_SMALL_ALT') ? BUTTON_EDIT_SMALL_ALT : 'Edit') ?>
                                </button>
                            </div>
                            <div class="buttonRow forward">
                                <?= zen_image_submit(defined('BUTTON_IMAGE_CONFIRM_SEND') ? BUTTON_IMAGE_CONFIRM_SEND : 'button_confirm_send.gif', defined('BUTTON_CONFIRM_SEND_ALT') ? BUTTON_CONFIRM_SEND_ALT : 'Confirm Send', 'class="btn btn-primary btn-lg"') ?>
                            </div>
                        </div>
                    <?= '</form>' ?>

                    <?php if (trim($advisoryText) !== '') { ?>
                        <div class="advisory alert alert-info rounded-3 fs-xs mb-0"><?= $advisoryText ?></div>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <div class="card border rounded-4 p-4 p-md-5">
                    <h1 id="gvSendDefaultHeadingSend" class="h2 mb-2"><?= zen_output_string_protected(strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Send Gift Certificate'))) ?></h1>
                    <div id="gvSendDefaultMainContent" class="content text-body-secondary mb-4">
                        <?= (string)(defined('HEADING_TEXT') ? HEADING_TEXT : '') ?>
                    </div>

                    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('gv_send') > 0) { ?>
                        <div class="mb-3"><?= $messageStack->output('gv_send') ?></div>
                    <?php } ?>

                    <?= zen_draw_form('gv_send_send', zen_href_link(FILENAME_GV_SEND, 'action=send', 'SSL', false)) ?>
                        <?php if (function_exists('zen_hide_session_id')) {
                            echo zen_hide_session_id();
                        } ?>
                        <fieldset class="border-0 p-0 m-0">
                            <legend class="visually-hidden"><?= zen_output_string_protected(strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Send Gift Certificate'))) ?></legend>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-medium" for="to-name">
                                        <?= zen_output_string_protected(strip_tags((string)(defined('ENTRY_RECIPIENT_NAME') ? ENTRY_RECIPIENT_NAME : 'Recipient Name:'))) ?>
                                        <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                    </label>
                                    <?= zen_draw_input_field('to_name', $toName, 'size="40" id="to-name" class="form-control" required') ?>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-medium" for="email-address">
                                        <?= zen_output_string_protected(strip_tags((string)(defined('ENTRY_EMAIL') ? ENTRY_EMAIL : 'Email Address:'))) ?>
                                        <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                    </label>
                                    <?= zen_draw_input_field('email', (string)($_POST['email'] ?? ''), 'size="40" id="email-address" class="form-control" required', 'email') ?>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-medium" for="amount">
                                    <?= zen_output_string_protected(strip_tags((string)(defined('ENTRY_AMOUNT') ? ENTRY_AMOUNT : 'Amount:'))) ?>
                                    <span class="text-danger"><?= zen_output_string_protected($reqSymbol) ?></span>
                                </label>
                                <?= zen_draw_input_field('amount', (string)($_POST['amount'] ?? ''), 'id="amount" class="form-control" required', 'text', false) ?>
                            </div>

                            <div class="mb-4">
                                <label class="form-label fw-medium" for="message-area">
                                    <?= zen_output_string_protected(strip_tags((string)(defined('ENTRY_MESSAGE') ? ENTRY_MESSAGE : 'Message:'))) ?>
                                </label>
                                <?= zen_draw_textarea_field('message', 50, 6, $safeMessage, 'id="message-area" class="form-control" rows="4"') ?>
                            </div>
                        </fieldset>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                            <div class="buttonRow back">
                                <?= zen_back_link() ?>
                                <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
                                </a>
                            </div>
                            <div class="buttonRow forward">
                                <?= zen_image_submit(defined('BUTTON_IMAGE_SEND') ? BUTTON_IMAGE_SEND : 'button_send.gif', defined('BUTTON_SEND_ALT') ? BUTTON_SEND_ALT : 'Send', 'class="btn btn-primary btn-lg"') ?>
                            </div>
                        </div>
                    <?= '</form>' ?>

                    <?php if (trim($advisoryText) !== '') { ?>
                        <div class="advisory alert alert-info rounded-3 fs-xs mb-0"><?= $advisoryText ?></div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
