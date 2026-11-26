<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_order_status_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$display_payment = defined('ORDER_STATUS_DISPLAY_PAYMENT') && in_array(ORDER_STATUS_DISPLAY_PAYMENT, ['true', true], true);
$display_shipping = defined('ORDER_STATUS_DISPLAY_SHIPPING') && in_array(ORDER_STATUS_DISPLAY_SHIPPING, ['true', true], true);
$display_products = defined('ORDER_STATUS_DISPLAY_PRODUCTS') && in_array(ORDER_STATUS_DISPLAY_PRODUCTS, ['true', true], true);
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="orderStatus">
    <div class="mb-4">
        <h1 id="orderHistoryHeading" class="h2 mb-2"><?= HEADING_TITLE ?></h1>
        <p class="text-body-secondary mb-0"><?= zen_output_string_protected(defined('TEXT_CZ8_ORDER_LOOKUP_SUBTITLE') ? TEXT_CZ8_ORDER_LOOKUP_SUBTITLE : 'Track your order status using your order number and email address.') ?></p>
    </div>

    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('order_status') > 0) { ?>
        <div class="mb-3"><?= $messageStack->output('order_status') ?></div>
    <?php } ?>

    <?php if (isset($order)) {
        $cz8OrderIdDisplay = zen_output_string_protected((string)($_POST['order_id'] ?? ($orderID ?? '')));
    ?>
        <div class="card border rounded-4 p-4 mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom pb-3 mb-4">
                <h2 id="orderHistoryDetailedOrder" class="h5 mb-0">
                    <?= SUB_HEADING_TITLE . ORDER_HEADING_DIVIDER . sprintf(HEADING_ORDER_NUMBER, $cz8OrderIdDisplay) ?>
                </h2>
                <div class="fs-sm text-body-secondary">
                    <?= HEADING_ORDER_DATE . ' ' . zen_date_long($order->info['date_purchased']) ?>
                </div>
            </div>

            <?php if ($display_products === true) { ?>
                <div class="table-responsive mb-3">
                    <table id="orderHistoryHeading" class="table align-middle mb-0">
                        <thead>
                            <tr class="tableHeading">
                                <th scope="col" id="myAccountQuantity" class="fs-sm"><?= HEADING_QUANTITY ?></th>
                                <th scope="col" id="myAccountProducts" class="fs-sm"><?= HEADING_PRODUCTS ?></th>
                                <?php if (isset($order->info['tax_groups']) && count($order->info['tax_groups']) > 1) { ?>
                                    <th scope="col" id="myAccountTax" class="fs-sm text-end"><?= HEADING_TAX ?></th>
                                <?php } ?>
                                <th scope="col" id="myAccountTotal" class="fs-sm text-end"><?= HEADING_TOTAL ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $currency = $order->info['currency'];
                            $currency_value = $order->info['currency_value'];
                            foreach ($order->products as $current_product) {
                                $product_tax = $current_product['tax'];
                            ?>
                                <tr>
                                    <td class="accountQuantityDisplay text-nowrap"><?= (int)$current_product['qty'] . QUANTITY_SUFFIX ?></td>
                                    <td class="accountProductDisplay">
                                        <div class="fw-medium"><?= $current_product['name'] ?></div>
                                        <?php if (!empty($current_product['attributes']) && is_array($current_product['attributes'])) { ?>
                                            <ul id="orderAttribsList" class="list-unstyled fs-xs text-body-secondary mb-0 mt-1">
                                                <?php foreach ($current_product['attributes'] as $current_attribute) { ?>
                                                    <li><?= zen_output_string_protected((string)$current_attribute['option']) . TEXT_OPTION_DIVIDER . nl2br(zen_output_string_protected((string)$current_attribute['value']), false) ?></li>
                                                <?php } ?>
                                            </ul>
                                        <?php } ?>
                                    </td>
                                    <?php if (isset($order->info['tax_groups']) && count($order->info['tax_groups']) > 1) { ?>
                                        <td class="accountTaxDisplay text-end text-nowrap"><?= zen_display_tax_value($product_tax) ?>%</td>
                                    <?php } ?>
                                    <td class="accountTotalDisplay text-end text-nowrap fw-semibold">
                                        <?= $currencies->format(zen_add_tax($current_product['final_price'], $product_tax) * $current_product['qty'], true, $currency, $currency_value)
                                            . ($current_product['onetime_charges'] != 0 ? '<br>' . $currencies->format(zen_add_tax($current_product['onetime_charges'], $product_tax), true, $currency, $currency_value) : '') ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div id="orderTotals" class="bg-body-tertiary rounded-3 p-3 mb-4">
                    <?php foreach (($order->totals ?? []) as $current_ot) { ?>
                        <div class="d-flex justify-content-between py-1 fs-sm">
                            <span class="lineTitle text-body-secondary"><?= $current_ot['title'] ?></span>
                            <span class="amount fw-semibold"><?= $current_ot['text'] ?></span>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>

            <?php if (zen_config('DOWNLOAD_ENABLED') === 'true') {
                require $template->get_template_dir('tpl_modules_downloads.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_downloads.php';
            } ?>

            <?php if (!empty($statusArray)) { ?>
                <h3 id="orderHistoryStatus" class="h5 mb-3"><?= HEADING_ORDER_HISTORY ?></h3>
                <div class="table-responsive mb-4">
                    <table id="myAccountOrdersStatus" class="table table-sm align-middle mb-0">
                        <thead>
                            <tr class="tableHeading">
                                <th scope="col" id="myAccountStatusDate" class="fs-sm"><?= TABLE_HEADING_STATUS_DATE ?></th>
                                <th scope="col" id="myAccountStatus" class="fs-sm"><?= TABLE_HEADING_STATUS_ORDER_STATUS ?></th>
                                <th scope="col" id="myAccountStatusComments" class="fs-sm"><?= TABLE_HEADING_STATUS_COMMENTS ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $protected = true;
                            foreach ($statusArray as $statuses) {
                            ?>
                                <tr>
                                    <td class="text-nowrap fs-sm"><?= zen_date_short($statuses['date_added']) ?></td>
                                    <td class="fs-sm"><span class="badge text-bg-secondary"><?= zen_output_string_protected((string)$statuses['orders_status_name']) ?></span></td>
                                    <td class="fs-sm"><?= empty($statuses['comments']) ? '&nbsp;' : nl2br(zen_output_string($statuses['comments'], false, $protected), false) ?></td>
                                </tr>
                            <?php
                                $protected = false;
                            } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>

            <?php if ($display_shipping === true || $display_payment === true) { ?>
                <div class="row g-3 pt-3 border-top">
                    <?php if ($display_shipping === true) { ?>
                        <div class="col-md-6">
                            <div id="myAccountShipInfo" class="bg-body-tertiary rounded-3 p-3 h-100">
                                <?php if (!empty($order->info['shipping_method'])) { ?>
                                    <h4 class="h6 mb-2"><?= HEADING_SHIPPING_METHOD ?></h4>
                                    <div class="fs-sm text-body-secondary"><?= $order->info['shipping_method'] ?></div>
                                <?php } else { ?>
                                    <div class="fs-sm text-warning"><?= zen_output_string_protected(defined('TEXT_MISSING_SHIPPING_INFO') ? TEXT_MISSING_SHIPPING_INFO : 'Missing Shipping Information') ?></div>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                    <?php if ($display_payment === true) { ?>
                        <div class="col-md-6">
                            <div id="myAccountPaymentInfo" class="bg-body-tertiary rounded-3 p-3 h-100">
                                <h4 class="h6 mb-2"><?= HEADING_PAYMENT_METHOD ?></h4>
                                <div class="fs-sm text-body-secondary"><?= $order->info['payment_method'] ?></div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } ?>

    <div class="card border rounded-4 p-4" style="max-width: 36rem;">
        <?= zen_draw_form('order_status', zen_href_link(FILENAME_ORDER_STATUS, 'action=status'), 'post') ?>
        <?php if (function_exists('zen_hide_session_id')) {
            echo zen_hide_session_id();
        } ?>
        <fieldset class="border-0 p-0 m-0">
            <legend class="h5 mb-2 w-auto"><?= HEADING_TITLE ?></legend>
            <p class="fs-sm text-body-secondary mb-3"><?= TEXT_LOOKUP_INSTRUCTIONS ?></p>

            <div class="mb-3">
                <label class="form-label fw-medium" for="order_id"><?= ENTRY_ORDER_NUMBER ?></label>
                <?= zen_draw_input_field('order_id', ($orderID ?? ''), 'id="order_id" class="form-control" required', 'number') ?>
            </div>

            <div class="mb-3">
                <label class="form-label fw-medium" for="query_email_address"><?= ENTRY_EMAIL ?></label>
                <?= zen_draw_input_field('query_email_address', ($query_email_address ?? ''), 'size="35" id="query_email_address" class="form-control" required', 'email') ?>
            </div>

            <?= zen_draw_input_field(($spam_input_name ?? 'anti_spam'), '', 'size="40" id="CUAS" class="d-none" autocomplete="off" tabindex="-1"') ?>
            <?= $extra_validation_html ?? '' ?>

            <div class="d-flex justify-content-end pt-2">
                <?= zen_image_submit(BUTTON_IMAGE_CONTINUE, BUTTON_CONTINUE_ALT, 'class="btn btn-primary"') ?>
            </div>
        </fieldset>
        <?= '</form>' ?>
    </div>
</div>
