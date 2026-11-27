<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_ajax_checkout_confirmation_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8CheckoutStep = 'confirm';
$cz8EditLabel = defined('TEXT_CZ8_EDIT') ? TEXT_CZ8_EDIT : (defined('BUTTON_EDIT_SMALL_ALT') ? BUTTON_EDIT_SMALL_ALT : 'Edit');
$class = &$_SESSION['payment'];
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="checkoutConfirmDefault">
    <?php require $cz8TemplateBase . 'partials/checkout_steps.php'; ?>

    <h1 id="checkoutConfirmDefaultHeading" class="h2 mb-4"><?= HEADING_TITLE ?></h1>

    <?php if (isset($messageStack) && is_object($messageStack)) {
        if ($messageStack->size('redemptions') > 0) {
            echo '<div class="mb-3">' . $messageStack->output('redemptions') . '</div>';
        }
        if ($messageStack->size('checkout_confirmation') > 0) {
            echo '<div class="mb-3">' . $messageStack->output('checkout_confirmation') . '</div>';
        }
        if ($messageStack->size('checkout') > 0) {
            echo '<div class="mb-3">' . $messageStack->output('checkout') . '</div>';
        }
    } ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="row g-4 mb-4">
                <div class="col-md-<?= !empty($_SESSION['sendto']) ? '6' : '12' ?>">
                    <div id="checkoutBillto" class="card border rounded-4 p-4 h-100">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                            <h2 id="checkoutConfirmDefaultBillingAddress" class="h6 mb-0"><?= HEADING_BILLING_ADDRESS ?></h2>
                            <?php if (empty($flagDisablePaymentAddressChange)) { ?>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-edit me-1" aria-hidden="true"></i><?= zen_output_string_protected($cz8EditLabel) ?>
                                </a>
                            <?php } ?>
                        </div>
                        <address class="fs-sm text-body-secondary mb-3"><?= zen_address_format($order->billing['format_id'], $order->billing, true, ' ', '<br>') ?></address>

                        <div class="border-top pt-3">
                            <h3 id="checkoutConfirmDefaultPayment" class="fs-sm fw-semibold mb-1"><?= HEADING_PAYMENT_METHOD ?></h3>
                            <p id="checkoutConfirmDefaultPaymentTitle" class="fs-sm mb-2"><?= $GLOBALS[$class]->title ?? '' ?></p>
                            <?php if (is_array($payment_modules->modules)) {
                                $confirmation = $payment_modules->confirmation();
                                if (!empty($confirmation['title'])) { ?>
                                    <div class="fs-xs text-body-secondary mb-2"><?= $confirmation['title'] ?></div>
                                <?php }
                                if (!empty($confirmation['fields']) && is_array($confirmation['fields'])) { ?>
                                    <dl class="row g-1 fs-xs mb-0">
                                        <?php foreach ($confirmation['fields'] as $confField) { ?>
                                            <dt class="col-5 text-body-secondary fw-normal"><?= $confField['title'] ?></dt>
                                            <dd class="col-7 mb-1"><?= $confField['field'] ?></dd>
                                        <?php } ?>
                                    </dl>
                                <?php }
                            } ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($_SESSION['sendto'])) { ?>
                    <div class="col-md-6">
                        <div id="checkoutShipto" class="card border rounded-4 p-4 h-100">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                <h2 id="checkoutConfirmDefaultShippingAddress" class="h6 mb-0"><?= HEADING_DELIVERY_ADDRESS ?></h2>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)(string)$editShippingButtonLink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-edit me-1" aria-hidden="true"></i><?= zen_output_string_protected($cz8EditLabel) ?>
                                </a>
                            </div>
                            <address class="fs-sm text-body-secondary mb-3"><?= zen_address_format($order->delivery['format_id'], $order->delivery, true, ' ', '<br>') ?></address>

                            <?php if (!empty($order->info['shipping_method'])) { ?>
                                <div class="border-top pt-3">
                                    <h3 id="checkoutConfirmDefaultShipment" class="fs-sm fw-semibold mb-1"><?= HEADING_SHIPPING_METHOD ?></h3>
                                    <p id="checkoutConfirmDefaultShipmentTitle" class="fs-sm mb-0"><?= $order->info['shipping_method'] ?></p>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <div class="card border rounded-4 p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h2 id="checkoutConfirmDefaultHeadingComments" class="h6 mb-0"><?= HEADING_ORDER_COMMENTS ?></h2>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CHECKOUT_PAYMENT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <i class="ci-edit me-1" aria-hidden="true"></i><?= zen_output_string_protected($cz8EditLabel) ?>
                    </a>
                </div>
                <div class="fs-sm text-body-secondary">
                    <?= empty($order->info['comments'])
                        ? NO_COMMENTS_TEXT
                        : nl2br(zen_output_string_protected((string)$order->info['comments']), false) . zen_draw_hidden_field('comments', (string)$order->info['comments']) ?>
                </div>
            </div>

            <div class="card border rounded-4 p-4">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                    <h2 id="checkoutConfirmDefaultHeadingCart" class="h5 mb-0"><?= HEADING_PRODUCTS ?></h2>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SHOPPING_CART, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <i class="ci-edit me-1" aria-hidden="true"></i><?= zen_output_string_protected($cz8EditLabel) ?>
                    </a>
                </div>

                <?php if (!empty($flagAnyOutOfStock)) { ?>
                    <?php if (zen_config('STOCK_ALLOW_CHECKOUT') === 'true') { ?>
                        <div class="messageStackError alert alert-warning rounded-3 mb-3"><?= OUT_OF_STOCK_CAN_CHECKOUT ?></div>
                    <?php } else { ?>
                        <div class="messageStackError alert alert-danger rounded-3 mb-3"><?= OUT_OF_STOCK_CANT_CHECKOUT ?></div>
                    <?php } ?>
                <?php } ?>

                <div class="table-responsive">
                    <table id="cartContentsDisplay" class="table align-middle mb-0">
                        <thead>
                            <tr class="cartTableHeading">
                                <th scope="col" id="ccQuantityHeading" class="fs-sm"><?= TABLE_HEADING_QUANTITY ?></th>
                                <th scope="col" id="ccProductsHeading" class="fs-sm"><?= TABLE_HEADING_PRODUCTS ?></th>
                                <?php if (isset($order->info['tax_groups']) && count($order->info['tax_groups']) > 1) { ?>
                                    <th scope="col" id="ccTaxHeading" class="fs-sm text-end"><?= HEADING_TAX ?></th>
                                <?php } ?>
                                <th scope="col" id="ccTotalHeading" class="fs-sm text-end"><?= TABLE_HEADING_TOTAL ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php for ($i = 0, $n = count($order->products); $i < $n; $i++) { ?>
                                <tr class="<?= zen_output_string_protected((string)($order->products[$i]['rowClass'] ?? '')) ?>">
                                    <td class="cartQuantity text-nowrap"><?= (int)$order->products[$i]['qty'] ?>&nbsp;x</td>
                                    <td class="cartProductDisplay">
                                        <div class="fw-medium"><?= $order->products[$i]['name'] ?></div>
                                        <?php if (!empty($stock_check[$i])) {
                                            echo '<div class="text-danger fs-xs">' . $stock_check[$i] . '</div>';
                                        } ?>
                                        <?php if (!empty($order->products[$i]['attributes']) && is_array($order->products[$i]['attributes'])) { ?>
                                            <ul class="cartAttribsList list-unstyled fs-xs text-body-secondary mb-0 mt-1">
                                                <?php foreach ($order->products[$i]['attributes'] as $attr) { ?>
                                                    <li><?= zen_output_string_protected((string)$attr['option']) ?>: <?= nl2br(zen_output_string_protected((string)$attr['value']), false) ?></li>
                                                <?php } ?>
                                            </ul>
                                        <?php } ?>
                                    </td>
                                    <?php if (isset($order->info['tax_groups']) && count($order->info['tax_groups']) > 1) { ?>
                                        <td class="cartTotalDisplay text-end text-nowrap"><?= zen_display_tax_value($order->products[$i]['tax']) ?>%</td>
                                    <?php } ?>
                                    <td class="cartTotalDisplay text-end text-nowrap fw-semibold">
                                        <?= $currencies->display_price($order->products[$i]['final_price'], $order->products[$i]['tax'], $order->products[$i]['qty']) ?>
                                        <?php if (!empty($order->products[$i]['onetime_charges']) && $order->products[$i]['onetime_charges'] != 0) {
                                            echo '<br>' . $currencies->display_price($order->products[$i]['onetime_charges'], $order->products[$i]['tax'], 1);
                                        } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <aside class="col-lg-4">
            <div class="bg-body-tertiary rounded-4 p-4 sticky-top" style="top: 5.5rem;">
                <h2 class="h5 border-bottom pb-3 mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_ORDER_SUMMARY') ? TEXT_CZ8_ORDER_SUMMARY : 'Order summary') ?></h2>

                <?php if (!empty(zen_config('MODULE_ORDER_TOTAL_INSTALLED'))) {
                    $order_totals = $order_total_modules->process();
                ?>
                    <div id="orderTotals" class="mb-4"><?php $order_total_modules->output(); ?></div>
                <?php } ?>

                <?= zen_draw_form('checkout_confirmation', $form_action_url, 'post', 'id="checkout_confirmation" onsubmit="submitonce();"') ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>
                <div id="processButtonHolder"></div>
                <?php
                if (is_array($payment_modules->modules)) {
                    $processButtonOptions = $payment_modules->process_button_ajax();
                    if (!empty($processButtonOptions['ccFields']) && is_array($processButtonOptions['ccFields'])) {
                        foreach ($processButtonOptions['ccFields'] as $newField => $oldField) {
                ?>
                            <input type="hidden" name="<?= zen_output_string_protected((string)$newField) ?>" value="">
                            <?php if (!is_array($oldField)) { ?>
                                <script>
                                $(document).ready(function () {
                                    $(":input[name='<?= zen_output_string_protected((string)$newField) ?>']").val($(":input[name='<?= zen_output_string_protected((string)$oldField) ?>']").val());
                                });
                                </script>
                            <?php } else { ?>
                                <script>
                                $(document).ready(function () {
                                    var oldField = window[<?= json_encode((string)$oldField['name']) ?>](<?= $oldField['args'] ?>);
                                    $(":input[name='<?= zen_output_string_protected((string)$newField) ?>']").val(oldField);
                                });
                                </script>
                            <?php } ?>
                <?php
                        }
                    }
                    if (!empty($processButtonOptions['extraFields']) && is_array($processButtonOptions['extraFields'])) {
                        foreach ($processButtonOptions['extraFields'] as $fieldName => $fieldValue) {
                ?>
                            <input type="hidden" name="<?= zen_output_string_protected((string)$fieldName) ?>" value="<?= zen_output_string_protected((string)$fieldValue) ?>">
                <?php
                        }
                    }
                }
                if (isset($_SESSION['shipping']['extras']) && is_array($_SESSION['shipping']['extras'])) {
                    [$module, $method] = explode('_', (string)$_SESSION['shipping']['id']);
                    foreach ($_SESSION['shipping']['extras'] as $varname => $value) {
                        echo zen_draw_hidden_field($module . '_' . $varname, $value) . PHP_EOL;
                    }
                }
                ?>
                <div class="d-grid confirm-order mb-3">
                    <?= zen_image_submit(BUTTON_IMAGE_CONFIRM_ORDER, BUTTON_CONFIRM_ORDER_ALT, 'name="btn_submit" id="btn_submit" class="btn btn-lg btn-primary w-100"') ?>
                </div>
                <?= '</form>' ?>

                <div class="fs-xs text-body-secondary">
                    <strong><?= TITLE_CONTINUE_CHECKOUT_PROCEDURE ?></strong><br><?= TEXT_CONTINUE_CHECKOUT_PROCEDURE ?>
                </div>
            </div>
        </aside>
    </div>
</div>
