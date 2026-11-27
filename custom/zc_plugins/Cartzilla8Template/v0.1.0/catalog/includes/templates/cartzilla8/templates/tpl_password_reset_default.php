<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_password_reset_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="passwordReset">
    <div class="mx-auto" style="max-width: 32rem;">
        <div class="card border rounded-4 p-4 p-sm-5">
            <h1 class="h3 mb-3"><?= HEADING_TITLE ?></h1>

            <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('reset_password') > 0) { ?>
                <div class="mb-3"><?= $messageStack->output('reset_password') ?></div>
            <?php } ?>

            <?php if (empty($token_error)) { ?>
                <?= zen_draw_form('account_password', zen_href_link(FILENAME_PASSWORD_RESET, '', 'SSL'), 'post', 'onsubmit="return check_form(account_password);"') ?>
                <?= zen_draw_hidden_field('action', 'process') ?>
                <?= zen_draw_hidden_field('reset_token', (string)($reset_token ?? '')) ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>

                <fieldset class="border-0 p-0 m-0">
                    <div class="text-end fs-xs text-danger mb-3"><?= FORM_REQUIRED_INFORMATION ?></div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="password-new"><?= ENTRY_PASSWORD_NEW ?></label>
                        <?= zen_draw_password_field('password_new', '', 'id="password-new" class="form-control form-control-lg" autocomplete="new-password" placeholder="' . zen_output_string_protected(ENTRY_PASSWORD_NEW_TEXT) . '" required') ?>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-medium" for="password-confirm"><?= ENTRY_PASSWORD_CONFIRMATION ?></label>
                        <?= zen_draw_password_field('password_confirmation', '', 'id="password-confirm" class="form-control form-control-lg" autocomplete="new-password" placeholder="' . zen_output_string_protected(ENTRY_PASSWORD_CONFIRMATION_TEXT) . '" required') ?>
                    </div>
                </fieldset>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                    </a>
                    <?= zen_image_submit(BUTTON_IMAGE_SUBMIT, BUTTON_SUBMIT_ALT, 'class="btn btn-primary"') ?>
                </div>
                <?= '</form>' ?>
            <?php } ?>
        </div>
    </div>
</div>
