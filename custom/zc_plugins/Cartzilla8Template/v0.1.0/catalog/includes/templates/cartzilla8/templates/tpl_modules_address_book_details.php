<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_address_book_details.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<fieldset class="border-0 p-0 m-0">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <legend class="h5 mb-0 w-auto"><?= HEADING_TITLE ?></legend>
        <span class="fs-xs text-danger"><?= FORM_REQUIRED_INFORMATION ?></span>
    </div>

    <?php if (zen_config('ACCOUNT_GENDER') === 'true') {
        if (isset($gender)) {
            $male = ($gender === 'm');
            $female = ($gender === 'f');
        } else {
            $male = (($entry->fields['entry_gender'] ?? '') === 'm');
            $female = (($entry->fields['entry_gender'] ?? '') === 'f');
        }
    ?>
        <div class="mb-3">
            <div class="form-check form-check-inline">
                <?= zen_draw_radio_field('gender', 'm', $male, 'id="gender-male" class="form-check-input"') ?>
                <label class="form-check-label radioButtonLabel" for="gender-male"><?= MALE ?></label>
            </div>
            <div class="form-check form-check-inline">
                <?= zen_draw_radio_field('gender', 'f', $female, 'id="gender-female" class="form-check-input"') ?>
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
            <?= zen_draw_input_field('firstname', ($entry->fields['entry_firstname'] ?? ''), zen_set_field_length(TABLE_CUSTOMERS, 'customers_firstname', '40') . ' id="firstname" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_FIRST_NAME_TEXT) . '"' . ((int)zen_config('ENTRY_FIRST_NAME_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-medium" for="lastname"><?= ENTRY_LAST_NAME ?></label>
            <?= zen_draw_input_field('lastname', ($entry->fields['entry_lastname'] ?? ''), zen_set_field_length(TABLE_CUSTOMERS, 'customers_lastname', '40') . ' id="lastname" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_LAST_NAME_TEXT) . '"' . ((int)zen_config('ENTRY_LAST_NAME_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>

        <?php if (zen_config('ACCOUNT_COMPANY') === 'true') { ?>
            <div class="col-12">
                <label class="form-label fw-medium" for="company"><?= ENTRY_COMPANY ?></label>
                <?= zen_draw_input_field('company', ($entry->fields['entry_company'] ?? ''), zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_company', '40') . ' id="company" class="form-control" autocomplete="organization" placeholder="' . zen_output_string_protected(ENTRY_COMPANY_TEXT) . '"' . ((int)zen_config('ENTRY_COMPANY_MIN_LENGTH') !== 0 ? ' required' : '')) ?>
            </div>
        <?php } ?>

        <div class="col-12">
            <label class="form-label fw-medium" for="street-address"><?= ENTRY_STREET_ADDRESS ?></label>
            <?= zen_draw_input_field('street_address', ($entry->fields['entry_street_address'] ?? ''), zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_street_address', '40') . ' id="street-address" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_STREET_ADDRESS_TEXT) . '"' . ((int)zen_config('ENTRY_STREET_ADDRESS_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>

        <?php if (zen_config('ACCOUNT_SUBURB') === 'true') { ?>
            <div class="col-12">
                <label class="form-label fw-medium" for="suburb"><?= ENTRY_SUBURB ?></label>
                <?= zen_draw_input_field('suburb', ($entry->fields['entry_suburb'] ?? ''), zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_suburb', '40') . ' id="suburb" class="form-control" autocomplete="address-line2" placeholder="' . zen_output_string_protected(ENTRY_SUBURB_TEXT) . '"') ?>
            </div>
        <?php } ?>

        <div class="col-md-6">
            <label class="form-label fw-medium" for="city"><?= ENTRY_CITY ?></label>
            <?= zen_draw_input_field('city', ($entry->fields['entry_city'] ?? ''), zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_city', '40') . ' id="city" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_CITY_TEXT) . '"' . ((int)zen_config('ENTRY_CITY_MIN_LENGTH') > 0 ? ' required' : '')) ?>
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
                <?= zen_draw_input_field('state', zen_get_zone_name((int)($entry->fields['entry_country_id'] ?? 0), (int)($entry->fields['entry_zone_id'] ?? 0), ($entry->fields['entry_state'] ?? '')), zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_state', '40') . ' id="state" class="form-control"' . ((int)zen_config('ENTRY_STATE_MIN_LENGTH') > 0 ? ' placeholder="' . zen_output_string_protected(ENTRY_STATE_TEXT) . '"' : '')) ?>
                <?php if (empty($flag_show_pulldown_states)) {
                    echo zen_draw_hidden_field('zone_id', ($zone_name ?? ''), ' ');
                } ?>
            </div>
        <?php } ?>

        <div class="col-md-6">
            <label class="form-label fw-medium" for="postcode"><?= ENTRY_POST_CODE ?></label>
            <?= zen_draw_input_field('postcode', ($entry->fields['entry_postcode'] ?? ''), zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_postcode', '40') . ' id="postcode" class="form-control" placeholder="' . zen_output_string_protected(ENTRY_POST_CODE_TEXT) . '"' . ((int)zen_config('ENTRY_POSTCODE_MIN_LENGTH') > 0 ? ' required' : '')) ?>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-medium" for="country"><?= ENTRY_COUNTRY ?></label>
            <?= zen_get_country_list('zone_country_id', ($entry->fields['entry_country_id'] ?? ($selected_country ?? 0)), 'id="country" class="form-select"' . (!empty($flag_show_pulldown_states) ? ' onchange="update_zone(this.form);"' : '')) ?>
        </div>

        <?php if ((isset($_GET['edit']) && (int)$_SESSION['customer_default_address_id'] !== (int)$_GET['edit']) || !isset($_GET['edit'])) { ?>
            <div class="col-12">
                <div class="form-check mt-2">
                    <?= zen_draw_checkbox_field('primary', 'on', false, 'id="primary" class="form-check-input"') ?>
                    <label class="form-check-label checkboxLabel" for="primary"><?= SET_AS_PRIMARY ?></label>
                </div>
            </div>
        <?php } ?>
    </div>
</fieldset>
