<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_checkout_shipping_address_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8CheckoutStep = 'shipping';
$cz8MaxEntries = (int)zen_config('MAX_ADDRESS_BOOK_ENTRIES');
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="checkoutShipAddressDefault">
    <?php require $cz8TemplateBase . 'partials/checkout_steps.php'; ?>

    <h1 id="checkoutShipAddressDefaultHeading" class="h2 mb-4"><?= HEADING_TITLE ?></h1>

    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('checkout_address') > 0) { ?>
        <div class="mb-3"><?= $messageStack->output('checkout_address') ?></div>
    <?php } ?>

    <?php if (empty($process) || !empty($error)) { ?>
        <div class="card border rounded-4 p-4 mb-4">
            <h2 id="checkoutShipAddressDefaultAddress" class="h5 mb-3"><?= TITLE_SHIPPING_ADDRESS ?></h2>
            <address class="bg-body-tertiary rounded-3 p-3 fs-sm mb-2"><?= zen_address_label($_SESSION['customer_id'], $_SESSION['sendto'], true, ' ', '<br>') ?></address>
            <?php if (($addresses_count ?? 0) < $cz8MaxEntries) { ?>
                <div class="instructions fs-xs text-body-secondary"><?= TEXT_CREATE_NEW_SHIPPING_ADDRESS ?></div>
            <?php } ?>
        </div>

        <div class="row g-4">
            <?php if (($addresses_count ?? 0) < $cz8MaxEntries) { ?>
                <div class="col-lg-<?= ($addresses_count ?? 0) > 1 ? '6' : '12' ?>">
                    <div class="card border rounded-4 p-4 h-100">
                        <?= zen_draw_form('checkout_address', zen_href_link(FILENAME_CHECKOUT_SHIPPING_ADDRESS, '', 'SSL'), 'post', 'class="group"') ?>
                        <?php if (function_exists('zen_hide_session_id')) {
                            echo zen_hide_session_id();
                        } ?>
                        <?php require $template->get_template_dir('tpl_modules_checkout_new_address.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_checkout_new_address.php'; ?>
                        <div class="d-flex justify-content-end mt-3">
                            <?= zen_draw_hidden_field('action', 'submit') . zen_image_submit(BUTTON_IMAGE_CONTINUE, BUTTON_CONTINUE_ALT, 'class="btn btn-primary"') ?>
                        </div>
                        <?= '</form>' ?>
                    </div>
                </div>
            <?php } ?>

            <?php if (($addresses_count ?? 0) > 1) { ?>
                <div class="col-lg-<?= ($addresses_count ?? 0) < $cz8MaxEntries ? '6' : '12' ?>">
                    <div class="card border rounded-4 p-4 h-100">
                        <?= zen_draw_form('checkout_address_book', zen_href_link(FILENAME_CHECKOUT_SHIPPING_ADDRESS, '', 'SSL'), 'post', 'class="group"') ?>
                        <?php if (function_exists('zen_hide_session_id')) {
                            echo zen_hide_session_id();
                        } ?>
                        <fieldset class="border-0 p-0 m-0">
                            <legend class="h5 mb-3 w-auto"><?= TABLE_HEADING_ADDRESS_BOOK_ENTRIES ?></legend>
                            <?php require $template->get_template_dir('tpl_modules_checkout_address_book.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_checkout_address_book.php'; ?>
                        </fieldset>
                        <div class="d-flex justify-content-end mt-3">
                            <?= zen_draw_hidden_field('action', 'submit') . zen_image_submit(BUTTON_IMAGE_CONTINUE, BUTTON_CONTINUE_ALT, 'class="btn btn-primary"') ?>
                        </div>
                        <?= '</form>' ?>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php } ?>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 pt-3 border-top">
        <div class="fs-sm text-body-secondary">
            <strong><?= TITLE_CONTINUE_CHECKOUT_PROCEDURE ?></strong><br><?= TEXT_CONTINUE_CHECKOUT_PROCEDURE ?>
        </div>
        <?php if (!empty($process)) { ?>
            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CHECKOUT_SHIPPING_ADDRESS, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
            </a>
        <?php } ?>
    </div>
</div>
