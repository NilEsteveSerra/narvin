<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_account_newsletters_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="acctNewslettersDefault">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>

        <div class="col-lg-9">
            <div class="card border rounded-4 p-4 p-sm-5">
                <?= zen_draw_form('account_newsletter', zen_href_link(FILENAME_ACCOUNT_NEWSLETTERS, '', 'SSL')) . zen_draw_hidden_field('action', 'process') ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>

                <h1 id="acctNewslettersDefaultHeading" class="h3 mb-3"><?= HEADING_TITLE ?></h1>

                <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('newsletter') > 0) { ?>
                    <div class="mb-3"><?= $messageStack->output('newsletter') ?></div>
                <?php } ?>

                <fieldset class="border rounded-3 p-3 mb-4">
                    <legend class="float-none w-auto px-2 fs-sm fw-semibold mb-2"><?= MY_NEWSLETTERS_GENERAL_NEWSLETTER ?></legend>
                    <div class="form-check">
                        <?= zen_draw_checkbox_field('newsletter_general', '1', (($newsletter->fields['customers_newsletter'] ?? '') == '1'), 'id="newsletter" class="form-check-input"') ?>
                        <label class="form-check-label checkboxLabel" for="newsletter"><?= MY_NEWSLETTERS_GENERAL_NEWSLETTER_DESCRIPTION ?></label>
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
