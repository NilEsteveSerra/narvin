<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_password_forgotten_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="passwordForgotten">
    <div class="mx-auto" style="max-width: 32rem;">
        <div class="card border rounded-4 p-4 p-sm-5">
            <?= zen_draw_form('password_forgotten', zen_href_link(FILENAME_PASSWORD_FORGOTTEN, 'action=process', 'SSL')) ?>
            <?php if (function_exists('zen_hide_session_id')) {
                echo zen_hide_session_id();
            } ?>

            <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('password_forgotten') > 0) { ?>
                <div class="mb-3"><?= $messageStack->output('password_forgotten') ?></div>
            <?php } ?>

            <fieldset class="border-0 p-0 m-0">
                <legend class="h3 mb-2 w-auto"><?= HEADING_TITLE ?></legend>
                <div id="passwordForgottenMainContent" class="content fs-sm text-body-secondary mb-3"><?= TEXT_MAIN ?></div>
                <div class="text-end fs-xs text-danger mb-3"><?= FORM_REQUIRED_INFORMATION ?></div>

                <div class="mb-4">
                    <label class="form-label fw-medium" for="email-address"><?= ENTRY_EMAIL_ADDRESS ?></label>
                    <?= zen_draw_input_field('email_address', '', zen_set_field_length(TABLE_CUSTOMERS, 'customers_email_address', '40') . ' id="email-address" class="form-control form-control-lg" autocomplete="username" placeholder="' . zen_output_string_protected(ENTRY_EMAIL_ADDRESS_TEXT) . '" required', 'email') ?>
                </div>
            </fieldset>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="buttonRow back">
                    <?= zen_back_link() ?>
                    <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
                    </a>
                </div>
                <div class="buttonRow forward">
                    <?= zen_image_submit(BUTTON_IMAGE_SUBMIT, BUTTON_SUBMIT_ALT, 'class="btn btn-primary"') ?>
                </div>
            </div>
            <?= '</form>' ?>
        </div>
    </div>
</div>
