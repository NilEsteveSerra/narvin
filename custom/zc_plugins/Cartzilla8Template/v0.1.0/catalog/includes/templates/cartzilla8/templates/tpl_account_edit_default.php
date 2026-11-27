<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_account_edit_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="accountEditDefault">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>

        <div class="col-lg-9">
            <div class="card border rounded-4 p-4 p-sm-5">
                <?= zen_draw_form('account_edit', zen_href_link(FILENAME_ACCOUNT_EDIT, '', 'SSL'), 'post', 'onsubmit="return check_form(account_edit);"') . zen_draw_hidden_field('action', 'process') ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>

                <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('account_edit') > 0) { ?>
                    <div class="mb-3"><?= $messageStack->output('account_edit') ?></div>
                <?php } ?>

                <fieldset class="border-0 p-0 m-0 mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                        <legend class="h3 mb-0 w-auto"><?= HEADING_TITLE ?></legend>
                        <span class="fs-xs text-danger"><?= FORM_REQUIRED_INFORMATION ?></span>
                    </div>

                    <?php if (zen_config('ACCOUNT_GENDER') === 'true') { ?>
                        <div class="mb-3">
                            <div class="form-check form-check-inline">
                                <?= zen_draw_radio_field('gender', 'm', ($male ?? false), 'id="gender-male" class="form-check-input"') ?>
                                <label class="form-check-label radioButtonLabel" for="gender-male"><?= MALE ?></label>
                            </div>
                            <div class="form-check form-check-inline">
                                <?= zen_draw_radio_field('gender', 'f', ($female ?? false), 'id="gender-female" class="form-check-input"') ?>
                                <label class="form-check-label radioButtonLabel" for="gender-female"><?= FEMALE ?></label>
                            </div>
                            <?php if (!empty(ENTRY_GENDER_TEXT)) { ?>
                                <span class="text-danger fs-xs"><?= ENTRY_GENDER_TEXT ?></span>
                            <?php } ?>
                        </div>
                    <?php } ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="firstname"><?= ENTRY_FIRST_NAME ?></label>
                            <?= zen_draw_input_field('firstname', $account->fields['customers_firstname'], 'id="firstname" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_FIRST_NAME_TEXT) . '"' . ((int)zen_config('ENTRY_FIRST_NAME_MIN_LENGTH') > 0 ? ' required' : '')) ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="lastname"><?= ENTRY_LAST_NAME ?></label>
                            <?= zen_draw_input_field('lastname', $account->fields['customers_lastname'], 'id="lastname" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_LAST_NAME_TEXT) . '"' . ((int)zen_config('ENTRY_LAST_NAME_MIN_LENGTH') > 0 ? ' required' : '')) ?>
                        </div>

                        <?php if (zen_config('ACCOUNT_DOB') === 'true') { ?>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="dob"><?= ENTRY_DATE_OF_BIRTH ?></label>
                                <?= zen_draw_input_field('dob', zen_date_short($account->fields['customers_dob']), 'id="dob" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_DATE_OF_BIRTH_TEXT) . '"' . ((int)zen_config('ENTRY_DOB_MIN_LENGTH') !== 0 ? ' required' : '')) ?>
                            </div>
                        <?php } ?>

                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="email-address"><?= ENTRY_EMAIL_ADDRESS ?></label>
                            <?= zen_draw_input_field('email_address', $account->fields['customers_email_address'], 'id="email-address" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_EMAIL_ADDRESS_TEXT) . '"' . ((int)zen_config('ENTRY_EMAIL_ADDRESS_MIN_LENGTH') > 0 ? ' required' : ''), 'email') ?>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="telephone"><?= ENTRY_TELEPHONE_NUMBER ?></label>
                            <?= zen_draw_input_field('telephone', $account->fields['customers_telephone'], 'id="telephone" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_TELEPHONE_NUMBER_TEXT) . '"' . ((int)zen_config('ENTRY_TELEPHONE_MIN_LENGTH') > 0 ? ' required' : ''), 'tel') ?>
                        </div>

                        <?php if (zen_config('ACCOUNT_FAX_NUMBER') === 'true') { ?>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="fax"><?= ENTRY_FAX_NUMBER ?></label>
                                <?= zen_draw_input_field('fax', $account->fields['customers_fax'], 'id="fax" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_FAX_NUMBER_TEXT) . '"', 'tel') ?>
                            </div>
                        <?php } ?>

                        <?php if ((int)zen_config('CUSTOMERS_REFERRAL_STATUS') === 2 && ($customers_referral ?? '') === '') { ?>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="customers-referral"><?= ENTRY_CUSTOMERS_REFERRAL ?></label>
                                <?= zen_draw_input_field('customers_referral', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_referral', 15) . ' id="customers-referral" class="form-control"') ?>
                            </div>
                        <?php } elseif ((int)zen_config('CUSTOMERS_REFERRAL_STATUS') === 2 && ($customers_referral ?? '') !== '') { ?>
                            <div class="col-md-6">
                                <label class="form-label fw-medium" for="customers-referral-readonly"><?= ENTRY_CUSTOMERS_REFERRAL ?></label>
                                <div class="form-control-plaintext"><?= zen_output_string_protected((string)$customers_referral) ?></div>
                                <?= zen_draw_hidden_field('customers_referral', $customers_referral, 'id="customers-referral-readonly"') ?>
                            </div>
                        <?php } ?>
                    </div>
                </fieldset>

                <fieldset class="border-0 p-0 m-0 mb-4">
                    <legend class="h6 border-bottom pb-2 mb-3 w-100"><?= ENTRY_EMAIL_PREFERENCE ?></legend>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="form-check">
                            <?= zen_draw_radio_field('email_format', 'HTML', ($email_pref_html ?? false), 'id="email-format-html" class="form-check-input"') ?>
                            <label class="form-check-label radioButtonLabel" for="email-format-html"><?= ENTRY_EMAIL_HTML_DISPLAY ?></label>
                        </div>
                        <div class="form-check">
                            <?= zen_draw_radio_field('email_format', 'TEXT', ($email_pref_text ?? false), 'id="email-format-text" class="form-check-input"') ?>
                            <label class="form-check-label radioButtonLabel" for="email-format-text"><?= ENTRY_EMAIL_TEXT_DISPLAY ?></label>
                        </div>
                    </div>
                </fieldset>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                    </a>
                    <?= zen_image_submit(BUTTON_IMAGE_UPDATE, BUTTON_UPDATE_ALT, 'class="btn btn-primary"') ?>
                </div>
                <?= '</form>' ?>
            </div>
        </div>
    </div>
</div>
