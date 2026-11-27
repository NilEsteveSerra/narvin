<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_checkout_success_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8CheckoutStep = 'success';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="checkoutSuccess">
    <?php require $cz8TemplateBase . 'partials/checkout_steps.php'; ?>

    <?php if (!empty($customer_has_gv_balance)) { ?>
        <div id="sendSpendWrapper" class="card border rounded-4 p-4 mb-4">
            <?php require $template->get_template_dir('tpl_modules_send_or_spend.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_send_or_spend.php'; ?>
        </div>
    <?php } ?>

    <div class="card border rounded-4 p-4 p-sm-5 text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mx-auto mb-3" style="width: 4rem; height: 4rem;">
            <i class="ci-check fs-2" aria-hidden="true"></i>
        </div>
        <h1 id="checkoutSuccessHeading" class="h2 mb-2"><?= HEADING_TITLE ?></h1>
        <p class="text-body-secondary mb-2"><?= zen_output_string_protected(defined('TEXT_CZ8_ORDER_CONFIRMED') ? TEXT_CZ8_ORDER_CONFIRMED : 'Thank you! Your order has been placed.') ?></p>
        <div id="checkoutSuccessOrderNumber" class="fs-lg fw-semibold text-primary mb-3">
            <?= TEXT_YOUR_ORDER_NUMBER . zen_output_string_protected((string)$zv_orders_id) ?>
        </div>

        <?php if (isset($tplSetting) && (int)$tplSetting->DEFINE_CHECKOUT_SUCCESS_STATUS >= 1 && (int)$tplSetting->DEFINE_CHECKOUT_SUCCESS_STATUS <= 2 && !empty($define_page) && is_file((string)$define_page)) { ?>
            <div id="checkoutSuccessMainContent" class="content text-body-secondary fs-sm mb-3">
                <?php require $define_page; ?>
            </div>
        <?php } ?>

        <?php if (!empty($additional_payment_messages)) { ?>
            <div class="alert alert-info rounded-3 text-start mb-3">
                <?= $additional_payment_messages ?>
            </div>
        <?php } ?>

        <div id="checkoutSuccessLogoff" class="fs-sm text-body-secondary mb-4">
            <?php
            if (isset($_SESSION['customer_guest_id'])) {
                echo TEXT_CHECKOUT_LOGOFF_GUEST;
            } elseif (isset($_SESSION['customer_id'])) {
                echo TEXT_CHECKOUT_LOGOFF_CUSTOMER;
            }
            ?>
        </div>

        <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CONTACT_US, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" id="linkContactUs">
                <?= zen_output_string_protected(defined('BUTTON_CONTACT_US_TEXT') ? BUTTON_CONTACT_US_TEXT : 'Contact Us') ?>
            </a>
            <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" id="linkMyAccount">
                <?= zen_output_string_protected(defined('BUTTON_MY_ORDERS_TEXT') ? BUTTON_MY_ORDERS_TEXT : 'My Orders') ?>
            </a>
            <a class="btn btn-outline-danger" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_LOGOFF, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" id="linkLogoff">
                <?= zen_output_string_protected(defined('BUTTON_LOG_OFF_ALT') ? BUTTON_LOG_OFF_ALT : 'Log Off') ?>
            </a>
        </div>

        <div id="checkoutSuccessContactLink" class="fs-xs text-body-secondary"><?= TEXT_CONTACT_STORE_OWNER ?></div>
    </div>

    <div class="mb-4">
        <?php require $template->get_template_dir('tpl_account_history_info_default.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_account_history_info_default.php'; ?>
    </div>

    <?php if (!empty($flag_show_products_notification)) { ?>
        <div class="card border rounded-4 p-4 mb-4">
            <fieldset id="csNotifications" class="border-0 p-0 m-0">
                <legend class="h5 mb-3 w-auto"><?= TEXT_NOTIFY_PRODUCTS ?></legend>
                <?= zen_draw_form('order', zen_href_link(FILENAME_ACCOUNT_NOTIFICATIONS, 'action=notify', 'SSL')) ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>
                <div class="d-flex flex-column gap-2 mb-3">
                    <?php foreach (($notificationsArray ?? []) as $notifications) {
                        $notifyId = 'notify-' . (int)$notifications['counter'];
                    ?>
                        <div class="form-check">
                            <?= zen_draw_checkbox_field('notify[]', $notifications['products_id'], true, 'id="' . $notifyId . '" class="form-check-input"') ?>
                            <label class="form-check-label checkboxLabel" for="<?= $notifyId ?>"><?= zen_output_string_protected((string)$notifications['products_name']) ?></label>
                        </div>
                    <?php } ?>
                </div>
                <div class="d-flex justify-content-end">
                    <?= zen_image_submit(BUTTON_IMAGE_UPDATE, BUTTON_UPDATE_ALT, 'class="btn btn-outline-primary"') ?>
                </div>
                <?= '</form>' ?>
            </fieldset>
        </div>
    <?php } ?>

    <h3 id="checkoutSuccessThanks" class="h4 text-center text-body-secondary mb-0"><?= TEXT_THANKS_FOR_SHOPPING ?></h3>
</div>
