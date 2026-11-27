<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_checkout_payment_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8CheckoutStep = 'payment';

echo $payment_modules->javascript_validation();
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="checkoutPayment">
    <?php require $cz8TemplateBase . 'partials/checkout_steps.php'; ?>

    <?= zen_draw_form('checkout_payment', zen_href_link(FILENAME_CHECKOUT_CONFIRMATION, '', 'SSL'), 'post') ?>
    <?= zen_draw_hidden_field('action', 'submit') ?>
    <?php if (function_exists('zen_hide_session_id')) {
        echo zen_hide_session_id();
    } ?>

    <h1 id="checkoutPaymentHeading" class="h2 mb-4"><?= HEADING_TITLE ?></h1>

    <?php if (isset($messageStack) && is_object($messageStack)) {
        if ($messageStack->size('redemptions') > 0) {
            echo '<div class="mb-3">' . $messageStack->output('redemptions') . '</div>';
        }
        if ($messageStack->size('checkout') > 0) {
            echo '<div class="mb-3">' . $messageStack->output('checkout') . '</div>';
        }
        if ($messageStack->size('checkout_payment') > 0) {
            echo '<div class="mb-3">' . $messageStack->output('checkout_payment') . '</div>';
        }
    } ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <?php if (!$payment_modules->in_special_checkout()) { ?>
                <div class="card border rounded-4 p-4 mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 id="checkoutPaymentHeadingAddress" class="h5 mb-0"><?= TITLE_BILLING_ADDRESS ?></h2>
                        <?php if ((int)zen_config('MAX_ADDRESS_BOOK_ENTRIES') >= 2) { ?>
                            <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CHECKOUT_PAYMENT_ADDRESS, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <i class="ci-edit me-1" aria-hidden="true"></i>
                                <?= zen_output_string_protected(defined('BUTTON_CHANGE_ADDRESS_ALT') ? BUTTON_CHANGE_ADDRESS_ALT : 'Change Address') ?>
                            </a>
                        <?php } ?>
                    </div>
                    <div id="checkoutBillto" class="bg-body-tertiary rounded-3 p-3 mb-2">
                        <address class="mb-0 fs-sm"><?= zen_address_label($_SESSION['customer_id'], $_SESSION['billto'], true, ' ', '<br>') ?></address>
                    </div>
                    <p class="fs-xs text-body-secondary mb-0"><?= TEXT_SELECTED_BILLING_DESTINATION ?></p>
                </div>
            <?php } ?>

            <?php
            $creditSelection = $order_total_modules->credit_selection();
            if (is_array($creditSelection) && count($creditSelection) > 0) {
                for ($i = 0, $n = count($creditSelection); $i < $n; $i++) {
                    if (isset($_GET['credit_class_error_code'], $creditSelection[$i]['id']) && (string)$_GET['credit_class_error_code'] === (string)$creditSelection[$i]['id']) {
                        ?>
                        <div class="messageStackError alert alert-danger rounded-3 mb-3"><?= zen_output_string_protected((string)($_GET['credit_class_error'] ?? '')) ?></div>
                        <?php
                    }
                    $fieldsCount = isset($creditSelection[$i]['fields']) && is_array($creditSelection[$i]['fields']) ? count($creditSelection[$i]['fields']) : 0;
                    for ($j = 0; $j < $fieldsCount; $j++) {
                        ?>
                        <div class="card border rounded-4 p-4 mb-4">
                            <fieldset class="border-0 p-0 m-0">
                                <legend class="h5 mb-2 w-auto"><?= $creditSelection[$i]['module'] ?></legend>
                                <div class="fs-sm text-body-secondary mb-3"><?= $creditSelection[$i]['redeem_instructions'] ?></div>
                                <?php if (!empty($creditSelection[$i]['checkbox'])) { ?>
                                    <div class="gvBal form-check mb-3"><?= $creditSelection[$i]['checkbox'] ?></div>
                                <?php } ?>
                                <div class="mb-0">
                                    <label class="form-label fw-medium"<?= !empty($creditSelection[$i]['fields'][$j]['tag']) ? ' for="' . zen_output_string_protected((string)$creditSelection[$i]['fields'][$j]['tag']) . '"' : '' ?>>
                                        <?= $creditSelection[$i]['fields'][$j]['title'] ?>
                                    </label>
                                    <?= $creditSelection[$i]['fields'][$j]['field'] ?>
                                </div>
                            </fieldset>
                        </div>
                        <?php
                    }
                }
            }
            ?>

            <?php if (!$payment_modules->in_special_checkout()) { ?>
                <div class="card border rounded-4 p-4 mb-4">
                    <fieldset class="payment border-0 p-0 m-0">
                        <legend class="h5 mb-3 w-auto"><?= HEADING_PAYMENT_METHOD ?></legend>

                        <?php if (zen_config('SHOW_ACCEPTED_CREDIT_CARDS') !== '0') { ?>
                            <div class="fs-sm text-body-secondary mb-3">
                                <?php
                                if (zen_config('SHOW_ACCEPTED_CREDIT_CARDS') === '1') {
                                    echo TEXT_ACCEPTED_CREDIT_CARDS . zen_get_cc_enabled();
                                } elseif (zen_config('SHOW_ACCEPTED_CREDIT_CARDS') === '2') {
                                    echo TEXT_ACCEPTED_CREDIT_CARDS . zen_get_cc_enabled('IMAGE_');
                                }
                                ?>
                            </div>
                        <?php } ?>

                        <?php
                        $selection = $payment_modules->selection();
                        $selCount = is_array($selection) ? count($selection) : 0;
                        if ($selCount > 1) {
                            ?>
                            <p class="fs-sm text-body-secondary mb-3"><?= TEXT_SELECT_PAYMENT_METHOD ?></p>
                            <?php
                        } elseif ($selCount === 0) {
                            ?>
                            <div class="alert alert-warning rounded-3 mb-0"><?= TEXT_NO_PAYMENT_OPTIONS_AVAILABLE ?></div>
                            <?php
                        }

                        $radio_buttons = 0;
                        for ($i = 0; $i < $selCount; $i++) {
                            $pmtId = (string)$selection[$i]['id'];
                            $isSelectedPmt = ($pmtId === (string)($_SESSION['payment'] ?? ''));
                        ?>
                            <div class="border rounded-3 p-3 mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($selCount > 1) {
                                        if (empty($selection[$i]['noradio'])) {
                                            echo zen_draw_radio_field('payment', $pmtId, $isSelectedPmt, 'id="pmt-' . zen_output_string_protected($pmtId) . '" class="form-check-input mt-0"');
                                        }
                                    } else {
                                        echo zen_draw_hidden_field('payment', $pmtId, 'id="pmt-' . zen_output_string_protected($pmtId) . '"');
                                    } ?>
                                    <label for="pmt-<?= zen_output_string_protected($pmtId) ?>" class="radioButtonLabel fw-semibold mb-0">
                                        <?= $selection[$i]['module'] ?>
                                    </label>
                                </div>

                                <?php if (zen_config('MODULE_ORDER_TOTAL_COD_STATUS') === 'true' && $pmtId === 'cod') { ?>
                                    <div class="alert alert-info rounded-3 fs-xs mt-2 mb-0"><?= TEXT_INFO_COD_FEES ?></div>
                                <?php } ?>

                                <?php if (!empty($selection[$i]['text'])) { ?>
                                    <div class="ccinfoText fs-sm text-body-secondary mt-2"><?= $selection[$i]['text'] ?></div>
                                <?php } ?>

                                <?php if (isset($selection[$i]['error'])) { ?>
                                    <div class="text-danger fs-sm mt-2"><?= $selection[$i]['error'] ?></div>
                                <?php } elseif (isset($selection[$i]['fields']) && is_array($selection[$i]['fields']) && count($selection[$i]['fields']) > 0) { ?>
                                    <div class="ccinfo row g-3 mt-2 pt-2 border-top">
                                        <?php for ($j = 0, $n2 = count($selection[$i]['fields']); $j < $n2; $j++) { ?>
                                            <div class="col-md-6">
                                                <label<?= isset($selection[$i]['fields'][$j]['tag']) ? ' for="' . zen_output_string_protected((string)$selection[$i]['fields'][$j]['tag']) . '"' : '' ?> class="form-label inputLabelPayment fs-sm fw-medium">
                                                    <?= $selection[$i]['fields'][$j]['title'] ?>
                                                </label>
                                                <?= $selection[$i]['fields'][$j]['field'] ?>
                                            </div>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </div>
                        <?php
                            $radio_buttons++;
                        }
                        ?>
                    </fieldset>
                </div>
            <?php } else { ?>
                <input type="hidden" name="payment" value="<?= zen_output_string_protected((string)($_SESSION['payment'] ?? '')) ?>">
            <?php } ?>

            <div class="card border rounded-4 p-4 mb-4">
                <fieldset class="border-0 p-0 m-0">
                    <legend class="h5 mb-3 w-auto"><?= HEADING_ORDER_COMMENTS ?></legend>
                    <?= zen_draw_textarea_field('comments', '45', '3', (string)($comments ?? ''), 'class="form-control" rows="3" aria-label="' . zen_output_string_protected(HEADING_ORDER_COMMENTS) . '"') ?>
                </fieldset>
            </div>

            <?php if (zen_config('DISPLAY_CONDITIONS_ON_CHECKOUT') === 'true') {
                $cz8ConditionsErrorJson = json_encode(
                    strip_tags((string)ERROR_CONDITIONS_NOT_ACCEPTED),
                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
                ) ?: '""';
            ?>
                <div class="card border rounded-4 p-4">
                    <fieldset class="border-0 p-0 m-0">
                        <legend class="h5 mb-2 w-auto"><?= TABLE_HEADING_CONDITIONS ?></legend>
                        <div class="fs-sm text-body-secondary mb-3"><?= TEXT_CONDITIONS_DESCRIPTION ?></div>
                        <div class="form-check">
                            <?= zen_draw_checkbox_field('conditions', '1', (isset($_SESSION['conditions']) && $_SESSION['conditions'] === '1'), 'id="conditions" class="form-check-input" required oninput="this.setCustomValidity(\'\')" onchange="this.setCustomValidity(\'\')" oninvalid="this.setCustomValidity(' . zen_output_string_protected($cz8ConditionsErrorJson) . ')"') ?>
                            <label class="form-check-label checkboxLabel" for="conditions"><?= TEXT_CONDITIONS_CONFIRM ?></label>
                        </div>
                    </fieldset>
                </div>
            <?php } ?>
        </div>

        <aside class="col-lg-4">
            <div class="bg-body-tertiary rounded-4 p-4 sticky-top" style="top: 5.5rem;">
                <fieldset id="checkoutOrderTotals" class="border-0 p-0 m-0 mb-4">
                    <legend id="checkoutPaymentHeadingTotal" class="h5 border-bottom pb-3 mb-3 w-100"><?= TEXT_YOUR_TOTAL ?></legend>
                    <?php
                    if (!empty(zen_config('MODULE_ORDER_TOTAL_INSTALLED'))) {
                        $order_totals = $order_total_modules->process();
                        $order_total_modules->output();
                    }
                    ?>
                </fieldset>

                <p class="fs-xs text-body-secondary mb-3">
                    <strong><?= TITLE_CONTINUE_CHECKOUT_PROCEDURE ?></strong><br><?= TEXT_CONTINUE_CHECKOUT_PROCEDURE ?>
                </p>

                <div class="d-grid" id="paymentSubmit">
                    <?= zen_image_submit(BUTTON_IMAGE_CONTINUE_CHECKOUT, BUTTON_CONTINUE_ALT, 'onclick="submitFunction(' . (float)($gv_balance ?? 0) . ',' . (float)($order->info['total'] ?? 0) . ')" class="btn btn-lg btn-primary w-100"') ?>
                </div>
            </div>
        </aside>
    </div>

    <?= '</form>' ?>
</div>
