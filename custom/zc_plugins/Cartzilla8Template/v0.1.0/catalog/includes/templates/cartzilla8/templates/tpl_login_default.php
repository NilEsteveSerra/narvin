<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_login_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8GvParam = isset($_GET['gv_no']) ? '&gv_no=' . preg_replace('/[^0-9.,%]/', '', (string)$_GET['gv_no']) : '';
$cz8SplitLogin = (
    (isset($tplSetting) && ($tplSetting->USE_SPLIT_LOGIN_MODE ?? '') === 'True')
    || (defined('SHOW_SPLIT_LOGIN_PAGE') && SHOW_SPLIT_LOGIN_PAGE === 'True' && isset($_SESSION['cart']) && is_object($_SESSION['cart']) && $_SESSION['cart']->count_contents() > 0)
    || !empty($ec_button_enabled)
);
$cz8CartCount = (isset($_SESSION['cart']) && is_object($_SESSION['cart'])) ? (int)$_SESSION['cart']->count_contents() : 0;
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="loginDefault">
    <h1 id="loginDefaultHeading" class="h2 mb-4"><?= HEADING_TITLE ?></h1>

    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('login') > 0) { ?>
        <div class="mb-4"><?= $messageStack->output('login') ?></div>
    <?php } ?>

    <?php if ($cz8SplitLogin) { ?>
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border rounded-4 p-4 p-sm-5 h-100">
                    <fieldset class="border-0 p-0 m-0 d-flex flex-column h-100">
                        <legend class="h4 mb-3 w-auto"><?= HEADING_NEW_CUSTOMER_SPLIT ?></legend>

                        <?php if (!empty($ec_button_enabled)) { ?>
                            <div class="information fs-sm text-body-secondary mb-3"><?= TEXT_NEW_CUSTOMER_INTRODUCTION_SPLIT ?></div>
                            <div class="text-center mb-3">
                                <?php if (is_file(DIR_FS_CATALOG . DIR_WS_MODULES . 'payment/paypal/tpl_ec_button.php')) {
                                    require DIR_FS_CATALOG . DIR_WS_MODULES . 'payment/paypal/tpl_ec_button.php';
                                } ?>
                            </div>
                            <div class="d-flex align-items-center my-3">
                                <hr class="w-100 m-0">
                                <span class="text-body-secondary fs-xs px-3 text-nowrap"><?= TEXT_NEW_CUSTOMER_POST_INTRODUCTION_DIVIDER ?></span>
                                <hr class="w-100 m-0">
                            </div>
                        <?php } ?>

                        <div class="information fs-sm text-body-secondary mb-4"><?= TEXT_NEW_CUSTOMER_POST_INTRODUCTION_SPLIT ?></div>

                        <?= zen_draw_form('create', zen_href_link(FILENAME_CREATE_ACCOUNT, $cz8GvParam, 'SSL'), 'post', 'class="mt-auto"') ?>
                        <?php if (function_exists('zen_hide_session_id')) {
                            echo zen_hide_session_id();
                        } ?>
                        <div class="d-grid">
                            <?= zen_image_submit(BUTTON_IMAGE_CREATE_ACCOUNT, BUTTON_CREATE_ACCOUNT_ALT, 'name="registrationButton" class="btn btn-lg btn-outline-primary w-100"') ?>
                        </div>
                        <?= '</form>' ?>
                    </fieldset>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card border rounded-4 p-4 p-sm-5 h-100">
                    <fieldset class="border-0 p-0 m-0">
                        <legend class="h4 mb-2 w-auto"><?= HEADING_RETURNING_CUSTOMER_SPLIT ?></legend>
                        <div class="information fs-sm text-body-secondary mb-4"><?= TEXT_RETURNING_CUSTOMER_SPLIT ?></div>

                        <?= zen_draw_form('loginForm', zen_href_link(FILENAME_LOGIN, 'action=process' . $cz8GvParam, 'SSL'), 'post', 'id="loginForm"') ?>
                        <?php if (function_exists('zen_hide_session_id')) {
                            echo zen_hide_session_id();
                        } ?>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="login-email-address"><?= ENTRY_EMAIL_ADDRESS ?></label>
                            <?= zen_draw_input_field('email_address', '', 'size="18" id="login-email-address" class="form-control form-control-lg" autofocus autocomplete="username" placeholder="' . zen_output_string_protected(ENTRY_EMAIL_ADDRESS_TEXT) . '"' . ((int)zen_config('ENTRY_EMAIL_ADDRESS_MIN_LENGTH') > 0 ? ' required' : ''), 'email') ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="login-password"><?= ENTRY_PASSWORD ?></label>
                            <?= zen_draw_password_field('password', '', 'size="18" id="login-password" class="form-control form-control-lg" autocomplete="current-password" placeholder="' . zen_output_string_protected(ENTRY_REQUIRED_SYMBOL) . '"' . ((int)zen_config('ENTRY_PASSWORD_MIN_LENGTH') > 0 ? ' required' : '')) ?>
                        </div>

                        <div class="d-flex justify-content-end mb-4">
                            <a class="fs-sm text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PASSWORD_FORGOTTEN, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= TEXT_PASSWORD_FORGOTTEN ?>
                            </a>
                        </div>

                        <div class="d-grid">
                            <?= zen_image_submit(BUTTON_IMAGE_LOGIN, BUTTON_LOGIN_ALT, 'class="btn btn-lg btn-primary w-100"') ?>
                        </div>
                        <?= '</form>' ?>
                    </fieldset>
                </div>
            </div>
        </div>
    <?php } else { ?>
        <?php if ($cz8CartCount > 0) { ?>
            <div class="advisory alert alert-info rounded-3 mb-4"><?= TEXT_VISITORS_CART ?></div>
        <?php } ?>

        <div class="row g-4 align-items-start">
            <div class="col-lg-5">
                <div class="card border rounded-4 p-4 p-sm-5">
                    <?= zen_draw_form('loginForm', zen_href_link(FILENAME_LOGIN, 'action=process' . $cz8GvParam, 'SSL'), 'post', 'id="loginForm"') ?>
                    <?php if (function_exists('zen_hide_session_id')) {
                        echo zen_hide_session_id();
                    } ?>
                    <fieldset class="border-0 p-0 m-0">
                        <legend class="h4 mb-3 w-auto"><?= HEADING_RETURNING_CUSTOMER ?></legend>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="login-email-address"><?= ENTRY_EMAIL_ADDRESS ?></label>
                            <?= zen_draw_input_field('email_address', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_email_address', '40') . ' id="login-email-address" class="form-control form-control-lg" autofocus autocomplete="username" placeholder="' . zen_output_string_protected(ENTRY_EMAIL_ADDRESS_TEXT) . '"' . ((int)zen_config('ENTRY_EMAIL_ADDRESS_MIN_LENGTH') > 0 ? ' required' : ''), 'email') ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium" for="login-password"><?= ENTRY_PASSWORD ?></label>
                            <?= zen_draw_password_field('password', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_password', 40) . ' id="login-password" class="form-control form-control-lg" autocomplete="current-password" placeholder="' . zen_output_string_protected(ENTRY_REQUIRED_SYMBOL) . '"' . ((int)zen_config('ENTRY_PASSWORD_MIN_LENGTH') > 0 ? ' required' : '')) ?>
                        </div>

                        <?= zen_draw_hidden_field('securityToken', (string)($_SESSION['securityToken'] ?? '')) ?>

                        <div class="d-flex justify-content-end mb-4">
                            <a class="fs-sm text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PASSWORD_FORGOTTEN, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= TEXT_PASSWORD_FORGOTTEN ?>
                            </a>
                        </div>

                        <div class="d-grid">
                            <?= zen_image_submit(BUTTON_IMAGE_LOGIN, BUTTON_LOGIN_ALT, 'class="btn btn-lg btn-primary w-100"') ?>
                        </div>
                    </fieldset>
                    <?= '</form>' ?>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card border rounded-4 p-4 p-sm-5">
                    <?= zen_draw_form('createAccountForm', zen_href_link(FILENAME_CREATE_ACCOUNT, $cz8GvParam, 'SSL'), 'post', 'onsubmit="return check_form(createAccountForm);" id="createAccountForm"') . zen_draw_hidden_field('action', 'process') . zen_draw_hidden_field('email_pref_html', 'email_format') ?>
                    <?php if (function_exists('zen_hide_session_id')) {
                        echo zen_hide_session_id();
                    } ?>
                    <fieldset class="border-0 p-0 m-0">
                        <legend class="h4 mb-2 w-auto"><?= HEADING_NEW_CUSTOMER ?></legend>
                        <div class="information fs-sm text-body-secondary mb-3"><?= TEXT_NEW_CUSTOMER_INTRODUCTION ?></div>
                        <?php require $template->get_template_dir('tpl_modules_create_account.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_create_account.php'; ?>
                    </fieldset>
                    <div class="d-flex justify-content-end mt-4">
                        <?= zen_image_submit(BUTTON_IMAGE_SUBMIT, BUTTON_SUBMIT_ALT, 'class="btn btn-lg btn-primary"') ?>
                    </div>
                    <?= '</form>' ?>
                </div>
            </div>
        </div>
    <?php } ?>
</div>
