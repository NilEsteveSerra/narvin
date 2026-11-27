<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_time_out_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="timeoutDefault">
    <div class="mx-auto" style="max-width: 34rem;">
        <?php if (zen_is_logged_in()) { ?>
            <div class="card border rounded-4 p-4 p-sm-5 text-center">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary mx-auto mb-3" style="width: 3.5rem; height: 3.5rem;">
                    <i class="ci-user fs-3" aria-hidden="true"></i>
                </div>
                <h1 id="timeoutDefaultHeading" class="h2 mb-3"><?= HEADING_TITLE_LOGGED_IN ?></h1>
                <div id="timeoutDefaultContent" class="content text-body-secondary mb-4"><?= TEXT_INFORMATION_LOGGED_IN ?></div>
                <div>
                    <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <?= zen_output_string_protected(defined('TEXT_CZ8_MY_ACCOUNT') ? TEXT_CZ8_MY_ACCOUNT : 'Account') ?>
                    </a>
                </div>
            </div>
        <?php } else { ?>
            <div class="card border rounded-4 p-4 p-sm-5">
                <h1 id="timeoutDefaultHeading" class="h2 mb-2"><?= HEADING_TITLE ?></h1>
                <p class="fs-sm text-body-secondary mb-2"><?= zen_output_string_protected(defined('TEXT_CZ8_TIMEOUT_SUBTITLE') ? TEXT_CZ8_TIMEOUT_SUBTITLE : 'For your security, your session has expired. Sign in again to continue.') ?></p>
                <div id="timeoutDefaultContent" class="content fs-sm text-body-secondary mb-4"><?= TEXT_INFORMATION ?></div>

                <?= zen_draw_form('login', zen_href_link(FILENAME_LOGIN, 'action=process', 'SSL')) ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>
                <fieldset class="border-0 p-0 m-0">
                    <legend class="h5 mb-3 w-auto"><?= HEADING_RETURNING_CUSTOMER ?></legend>

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="login-email-address"><?= ENTRY_EMAIL_ADDRESS ?></label>
                        <?= zen_draw_input_field('email_address', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_email_address', '40') . ' id="login-email-address" class="form-control" autocomplete="username"', 'email') ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="login-password"><?= ENTRY_PASSWORD ?></label>
                        <?= zen_draw_password_field('password', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_password', 40) . ' id="login-password" class="form-control" autocomplete="current-password"') ?>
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
        <?php } ?>
    </div>
</div>
