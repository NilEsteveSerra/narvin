<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_create_account.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('create_account') > 0) { ?>
    <div class="mb-3"><?= $messageStack->output('create_account') ?></div>
<?php } ?>

<div class="d-flex justify-content-end mb-3">
    <span class="fs-xs text-danger"><?= FORM_REQUIRED_INFORMATION ?></span>
</div>

<?php if (zen_config('DISPLAY_PRIVACY_CONDITIONS') === 'true') { ?>
    <fieldset class="border rounded-3 p-3 mb-4">
        <legend class="float-none w-auto px-2 fs-sm fw-semibold mb-2"><?= TABLE_HEADING_PRIVACY_CONDITIONS ?></legend>
        <div class="information fs-sm text-body-secondary mb-2"><?= TEXT_PRIVACY_CONDITIONS_DESCRIPTION ?></div>
        <div class="form-check">
            <?= zen_draw_checkbox_field('privacy_conditions', '1', false, 'id="privacy" class="form-check-input"') ?>
            <label class="form-check-label checkboxLabel" for="privacy"><?= TEXT_PRIVACY_CONDITIONS_CONFIRM ?></label>
        </div>
    </fieldset>
<?php } ?>

<?php if (zen_config('ACCOUNT_COMPANY') === 'true') { ?>
    <fieldset class="border-0 p-0 m-0 mb-4">
        <legend class="h6 border-bottom pb-2 mb-3 w-100"><?= CATEGORY_COMPANY ?></legend>
        <div class="mb-0">
            <label class="form-label fw-medium" for="company"><?= ENTRY_COMPANY ?></label>
            <?= zen_draw_input_field('company', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_company', '40') . ' id="company" class="form-control" autocomplete="organization" placeholder="' . zen_output_string_protected(ENTRY_COMPANY_TEXT) . '"' . ((int)zen_config('ENTRY_COMPANY_MIN_LENGTH') !== 0 ? ' required' : '')) ?>
        </div>
    </fieldset>
<?php } ?>

<fieldset class="border-0 p-0 m-0 mb-4">
    <legend class="h6 border-bottom pb-2 mb-3 w-100"><?= TABLE_HEADING_ADDRESS_DETAILS ?></legend>

    <?php if (zen_config('ACCOUNT_GENDER') === 'true') { ?>
        <div class="mb-3">
            <div class="form-check form-check-inline">
                <?= zen_draw_radio_field('gender', 'm', false, 'id="gender-male" class="form-check-input"') ?>
                <label class="form-check-label radioButtonLabel" for="gender-male"><?= MALE ?></label>
            </div>
            <div class="form-check form-check-inline">
                <?= zen_draw_radio_field('gender', 'f', false, 'id="gender-female" class="form-check-input"') ?>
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
            <?= zen_draw_input_field('firstname', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_firstname', '40') . ' id="firstname" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_FIRST_NAME_TEXT) . '"' . ((int)zen_config('ENTRY_FIRST_NAME_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-medium" for="lastname"><?= ENTRY_LAST_NAME ?></label>
            <?= zen_draw_input_field('lastname', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_lastname', '40') . ' id="lastname" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_LAST_NAME_TEXT) . '"' . ((int)zen_config('ENTRY_LAST_NAME_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>

        <div class="col-12">
            <label class="form-label fw-medium" for="country"><?= ENTRY_COUNTRY ?></label>
            <?= zen_get_country_list('zone_country_id', $selected_country, 'id="country" class="form-select" ' . (!empty($flag_show_pulldown_states) ? 'onchange="update_zone(this.form);"' : '')) ?>
            <?php if (!empty(ENTRY_COUNTRY_TEXT)) { ?>
                <div class="form-text text-danger"><?= ENTRY_COUNTRY_TEXT ?></div>
            <?php } ?>
        </div>

        <div class="col-12">
            <label class="form-label fw-medium" for="street-address"><?= ENTRY_STREET_ADDRESS ?></label>
            <?= zen_draw_input_field('street_address', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_street_address', '40') . ' id="street-address" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_STREET_ADDRESS_TEXT) . '"' . ((int)zen_config('ENTRY_STREET_ADDRESS_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>

        <?= zen_draw_input_field(($antiSpamFieldName ?? 'anti_spam'), '', 'size="40" id="CAAS" class="d-none" autocomplete="off" tabindex="-1"') ?>

        <?php if (zen_config('ACCOUNT_SUBURB') === 'true') { ?>
            <div class="col-12">
                <label class="form-label fw-medium" for="suburb"><?= ENTRY_SUBURB ?></label>
                <?= zen_draw_input_field('suburb', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_suburb', '40') . ' id="suburb" class="form-control" autocomplete="address-line2" placeholder="' . zen_output_string_protected(ENTRY_SUBURB_TEXT) . '"') ?>
            </div>
        <?php } ?>

        <div class="col-md-6">
            <label class="form-label fw-medium" for="city"><?= ENTRY_CITY ?></label>
            <?= zen_draw_input_field('city', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_city', '40') . ' id="city" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_CITY_TEXT) . '"' . ((int)zen_config('ENTRY_CITY_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>

        <?php if (zen_config('ACCOUNT_STATE') === 'true') { ?>
            <?php if (!empty($flag_show_pulldown_states)) { ?>
                <div class="col-md-6">
                    <label class="form-label fw-medium" for="stateZone" id="zoneLabel"><?= ENTRY_STATE ?></label>
                    <?= zen_draw_pull_down_menu('zone_id', zen_prepare_country_zones_pull_down($selected_country), ($zone_id ?? ''), 'id="stateZone" class="form-select"') ?>
                    <?php if (!empty(ENTRY_STATE_TEXT) && (int)zen_config('ENTRY_STATE_MIN_LENGTH') > 0) { ?>
                        <div class="form-text text-danger"><?= ENTRY_STATE_TEXT ?></div>
                    <?php } ?>
                </div>
                <br class="d-none" id="stBreak">
            <?php } ?>
            <div class="col-md-6">
                <label class="form-label fw-medium" for="state" id="stateLabel"><?= $state_field_label ?? ENTRY_STATE ?></label>
                <?= zen_draw_input_field('state', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_state', '40') . ' id="state" class="form-control"' . ((int)zen_config('ENTRY_STATE_MIN_LENGTH') > 0 ? ' placeholder="' . zen_output_string_protected(ENTRY_STATE_TEXT) . '"' : '')) ?>
                <?php if (empty($flag_show_pulldown_states)) {
                    echo zen_draw_hidden_field('zone_id', ($zone_name ?? ''), ' ');
                } ?>
            </div>
        <?php } ?>

        <div class="col-md-6">
            <label class="form-label fw-medium" for="postcode"><?= ENTRY_POST_CODE ?></label>
            <?= zen_draw_input_field('postcode', '', zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_postcode', '40') . ' id="postcode" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_POST_CODE_TEXT) . '"' . ((int)zen_config('ENTRY_POSTCODE_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>
    </div>
</fieldset>

<fieldset class="border-0 p-0 m-0 mb-4">
    <legend class="h6 border-bottom pb-2 mb-3 w-100"><?= TABLE_HEADING_PHONE_FAX_DETAILS ?></legend>
    <div class="row g-3">
        <div class="col-md-<?= zen_config('ACCOUNT_FAX_NUMBER') === 'true' ? '6' : '12' ?>">
            <label class="form-label fw-medium" for="telephone"><?= ENTRY_TELEPHONE_NUMBER ?></label>
            <?= zen_draw_input_field('telephone', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_telephone', '40') . ' id="telephone" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_TELEPHONE_NUMBER_TEXT) . '"' . ((int)zen_config('ENTRY_TELEPHONE_MIN_LENGTH') > 0 ? ' required' : ''), 'tel') ?>
        </div>
        <?php if (zen_config('ACCOUNT_FAX_NUMBER') === 'true') { ?>
            <div class="col-md-6">
                <label class="form-label fw-medium" for="fax"><?= ENTRY_FAX_NUMBER ?></label>
                <?= zen_draw_input_field('fax', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_fax', '32') . ' id="fax" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_FAX_NUMBER_TEXT) . '"', 'tel') ?>
            </div>
        <?php } ?>
    </div>
</fieldset>

<?php if (zen_config('ACCOUNT_DOB') === 'true') { ?>
    <fieldset class="border-0 p-0 m-0 mb-4">
        <legend class="h6 border-bottom pb-2 mb-3 w-100"><?= TABLE_HEADING_DATE_OF_BIRTH ?></legend>
        <div class="mb-0">
            <label class="form-label fw-medium" for="dob"><?= ENTRY_DATE_OF_BIRTH ?></label>
            <?= zen_draw_input_field('dob', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_dob', '20') . ' id="dob" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_DATE_OF_BIRTH_TEXT) . '"' . ((int)zen_config('ENTRY_DOB_MIN_LENGTH') !== 0 ? ' required' : '')) ?>
        </div>
    </fieldset>
<?php } ?>

<fieldset class="border-0 p-0 m-0 mb-4">
    <legend class="h6 border-bottom pb-2 mb-3 w-100"><?= TABLE_HEADING_LOGIN_DETAILS ?></legend>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label fw-medium" for="email-address"><?= ENTRY_EMAIL_ADDRESS ?></label>
            <?= zen_draw_input_field('email_address', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_email_address', '40') . ' id="email-address" class="form-control" autocomplete="username" placeholder="' . zen_output_string_protected(ENTRY_EMAIL_ADDRESS_TEXT) . '"' . ((int)zen_config('ENTRY_EMAIL_ADDRESS_MIN_LENGTH') > 0 ? ' required' : ''), 'email') ?>
        </div>

        <?php if (!empty($display_nick_field)) { ?>
            <div class="col-12">
                <label class="form-label fw-medium" for="nickname"><?= ENTRY_NICK ?></label>
                <?= zen_draw_input_field('nick', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_nick', '32') . ' id="nickname" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_NICK_TEXT) . '"') ?>
            </div>
        <?php } ?>

        <div class="col-md-6">
            <label class="form-label fw-medium" for="password-new"><?= ENTRY_PASSWORD ?></label>
            <?= zen_draw_password_field('password', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_password', '20') . ' id="password-new" class="form-control" autocomplete="new-password" placeholder="' . zen_output_string_protected(ENTRY_PASSWORD_TEXT) . '"' . ((int)zen_config('ENTRY_PASSWORD_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-medium" for="password-confirm"><?= ENTRY_PASSWORD_CONFIRMATION ?></label>
            <?= zen_draw_password_field('confirmation', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_password', '20') . ' id="password-confirm" class="form-control" autocomplete="new-password" placeholder="' . zen_output_string_protected(ENTRY_PASSWORD_CONFIRMATION_TEXT) . '"' . ((int)zen_config('ENTRY_PASSWORD_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>
    </div>
</fieldset>

<fieldset class="border-0 p-0 m-0<?= (int)zen_config('CUSTOMERS_REFERRAL_STATUS') === 2 ? ' mb-4' : '' ?>">
    <legend class="h6 border-bottom pb-2 mb-3 w-100"><?= ENTRY_EMAIL_PREFERENCE ?></legend>
    <?php if ((int)zen_config('ACCOUNT_NEWSLETTER_STATUS') !== 0) { ?>
        <div class="form-check mb-2">
            <?= zen_draw_checkbox_field('newsletter', '1', ($newsletter ?? false), 'id="newsletter-checkbox" class="form-check-input"') ?>
            <label class="form-check-label checkboxLabel" for="newsletter-checkbox"><?= ENTRY_NEWSLETTER ?></label>
            <?php if (!empty(ENTRY_NEWSLETTER_TEXT)) { ?>
                <span class="text-danger fs-xs"><?= ENTRY_NEWSLETTER_TEXT ?></span>
            <?php } ?>
        </div>
    <?php } ?>

    <div class="d-flex flex-wrap gap-3">
        <div class="form-check">
            <?= zen_draw_radio_field('email_format', 'HTML', (($email_format ?? 'HTML') === 'HTML'), 'id="email-format-html" class="form-check-input"') ?>
            <label class="form-check-label radioButtonLabel" for="email-format-html"><?= ENTRY_EMAIL_HTML_DISPLAY ?></label>
        </div>
        <div class="form-check">
            <?= zen_draw_radio_field('email_format', 'TEXT', (($email_format ?? '') === 'TEXT'), 'id="email-format-text" class="form-check-input"') ?>
            <label class="form-check-label radioButtonLabel" for="email-format-text"><?= ENTRY_EMAIL_TEXT_DISPLAY ?></label>
        </div>
    </div>
</fieldset>

<?php if ((int)zen_config('CUSTOMERS_REFERRAL_STATUS') === 2) { ?>
    <fieldset class="border-0 p-0 m-0">
        <legend class="h6 border-bottom pb-2 mb-3 w-100"><?= TABLE_HEADING_REFERRAL_DETAILS ?></legend>
        <label class="form-label fw-medium" for="customers_referral"><?= ENTRY_CUSTOMERS_REFERRAL ?></label>
        <?= zen_draw_input_field('customers_referral', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_referral', '15') . ' id="customers_referral" class="form-control"') ?>
    </fieldset>
<?php } ?>
