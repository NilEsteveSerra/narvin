<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_create_account_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="createAcctDefault">
    <div class="mx-auto" style="max-width: 52rem;">
        <div class="mb-4">
            <h1 id="createAcctDefaultHeading" class="h2 mb-2"><?= HEADING_TITLE ?></h1>
            <p class="text-body-secondary mb-2"><?= zen_output_string_protected(defined('TEXT_CZ8_CREATE_ACCOUNT_INTRO') ? TEXT_CZ8_CREATE_ACCOUNT_INTRO : 'Register for faster checkout, order tracking, and saved addresses.') ?></p>
            <div id="createAcctDefaultLoginLink" class="fs-sm text-body-secondary">
                <?= sprintf(TEXT_ORIGIN_LOGIN, htmlspecialchars((string)zen_href_link(FILENAME_LOGIN, zen_get_all_get_params(['action']), 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)) ?>
            </div>
        </div>

        <div class="card border rounded-4 p-4 p-sm-5">
            <?= zen_draw_form('createAccountForm', zen_href_link(FILENAME_CREATE_ACCOUNT, '', 'SSL'), 'post', 'onsubmit="return check_form(createAccountForm);" id="createAccountForm"') . zen_draw_hidden_field('action', 'process') . zen_draw_hidden_field('email_pref_html', 'email_format') ?>
            <?php if (function_exists('zen_hide_session_id')) {
                echo zen_hide_session_id();
            } ?>
            <fieldset class="border-0 p-0 m-0">
                <legend class="h5 mb-3 w-auto"><?= CATEGORY_PERSONAL ?></legend>
                <?php require $template->get_template_dir('tpl_modules_create_account.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_create_account.php'; ?>
            </fieldset>
            <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                <?= zen_image_submit(BUTTON_IMAGE_SUBMIT, BUTTON_SUBMIT_ALT, 'class="btn btn-lg btn-primary"') ?>
            </div>
            <?= '</form>' ?>
        </div>
    </div>
</div>
