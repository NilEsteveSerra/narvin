<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_account_notifications_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="accountNotifications">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>

        <div class="col-lg-9">
            <div class="card border rounded-4 p-4 p-sm-5">
                <?= zen_draw_form('account_notifications', zen_href_link(FILENAME_ACCOUNT_NOTIFICATIONS, '', 'SSL')) . zen_draw_hidden_field('action', 'process') ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>

                <h1 id="accountNotificationsHeading" class="h3 mb-2"><?= HEADING_TITLE ?></h1>
                <div class="notice fs-sm text-body-secondary mb-4"><?= MY_NOTIFICATIONS_DESCRIPTION ?></div>

                <fieldset class="border rounded-3 p-3 mb-4">
                    <legend class="float-none w-auto px-2 fs-sm fw-semibold mb-2"><?= GLOBAL_NOTIFICATIONS_TITLE ?></legend>
                    <div class="form-check">
                        <?= zen_draw_checkbox_field('product_global', '1', (($global->fields['global_product_notifications'] ?? '') == '1'), 'id="globalnotify" class="form-check-input"') ?>
                        <label class="form-check-label checkboxLabel" for="globalnotify"><?= GLOBAL_NOTIFICATIONS_DESCRIPTION ?></label>
                    </div>
                </fieldset>

                <?php if (($flag_global_notifications ?? '') != '1') { ?>
                    <fieldset class="border rounded-3 p-3 mb-4">
                        <legend class="float-none w-auto px-2 fs-sm fw-semibold mb-2"><?= NOTIFICATIONS_TITLE ?></legend>
                        <?php if (!empty($flag_products_check)) { ?>
                            <div class="notice fs-sm text-body-secondary mb-3"><?= NOTIFICATIONS_DESCRIPTION ?></div>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach (($notificationsArray ?? []) as $notifications) {
                                    $notifyId = 'notify-' . (int)$notifications['counter'];
                                ?>
                                    <div class="form-check">
                                        <?= zen_draw_checkbox_field('notify[]', $notifications['products_id'], true, 'id="' . $notifyId . '" class="form-check-input"') ?>
                                        <label class="form-check-label checkboxLabel" for="<?= $notifyId ?>"><?= zen_output_string_protected((string)$notifications['products_name']) ?></label>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php } else { ?>
                            <div class="notice fs-sm text-body-secondary mb-0"><?= NOTIFICATIONS_NON_EXISTING ?></div>
                        <?php } ?>
                    </fieldset>
                <?php } ?>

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
