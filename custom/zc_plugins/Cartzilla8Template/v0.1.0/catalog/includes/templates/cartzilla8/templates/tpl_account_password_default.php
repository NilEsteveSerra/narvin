<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_account_password_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="accountPassword">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>

        <div class="col-lg-9">
            <div class="card border rounded-4 p-4 p-sm-5">
                <?= zen_draw_form('account_password', zen_href_link(FILENAME_ACCOUNT_PASSWORD, '', 'SSL'), 'post', 'onsubmit="return check_form(account_password);"') . zen_draw_hidden_field('action', 'process') ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>

                <fieldset class="border-0 p-0 m-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                        <legend class="h3 mb-0 w-auto"><?= HEADING_TITLE ?></legend>
                        <span class="fs-xs text-danger"><?= FORM_REQUIRED_INFORMATION ?></span>
                    </div>

                    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('account_password') > 0) { ?>
                        <div class="mb-3"><?= $messageStack->output('account_password') ?></div>
                    <?php } ?>

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="password-current"><?= ENTRY_PASSWORD_CURRENT ?></label>
                        <?= zen_draw_password_field('password_current', '', 'id="password-current" class="form-control" autocomplete="current-password" placeholder="' . zen_output_string_protected(ENTRY_PASSWORD_CURRENT_TEXT) . '" required autofocus') ?>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="password-new"><?= ENTRY_PASSWORD_NEW ?></label>
                            <?= zen_draw_password_field('password_new', '', 'id="password-new" class="form-control" autocomplete="new-password" placeholder="' . zen_output_string_protected(ENTRY_PASSWORD_NEW_TEXT) . '" required') ?>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" for="password-confirm"><?= ENTRY_PASSWORD_CONFIRMATION ?></label>
                            <?= zen_draw_password_field('password_confirmation', '', 'id="password-confirm" class="form-control" autocomplete="new-password" placeholder="' . zen_output_string_protected(ENTRY_PASSWORD_CONFIRMATION_TEXT) . '" required') ?>
                        </div>
                    </div>
                </fieldset>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                    </a>
                    <?= zen_image_submit(BUTTON_IMAGE_SUBMIT, BUTTON_SUBMIT_ALT, 'class="btn btn-primary"') ?>
                </div>
                <?= '</form>' ?>
            </div>
        </div>
    </div>
</div>
