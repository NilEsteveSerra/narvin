<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_account_history_info_default.php
 *
 * Used both standalone (account_history_info) and embedded inside tpl_checkout_success_default.php.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8CurrentPageVal = (string)($current_page ?? ($current_page_base ?? ''));
$cz8IsCheckoutSuccessEmbed = ($cz8CurrentPageVal === FILENAME_CHECKOUT_SUCCESS);
$cz8OrderIdSafe = zen_output_string_protected((string)($_GET['order_id'] ?? ($zv_orders_id ?? '')));

$extra_headings = [];
$zco_notifier->notify('NOTIFY_ACCOUNT_HISTORY_INFO_EXTRA_COLUMN_HEADING', $order, $extra_headings);
?>
<?php if (!$cz8IsCheckoutSuccessEmbed) { ?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="accountHistInfo">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>
        <div class="col-lg-9">
<?php } else { ?>
<div class="centerColumn" id="accountHistInfo">
<?php } ?>
            <div class="card border rounded-4 p-4 mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom pb-3 mb-4">
                    <?php if (!$cz8IsCheckoutSuccessEmbed) { ?>
                        <h1 id="orderHistoryDetailedOrder" class="h4 mb-0">
                            <?= HEADING_TITLE . ORDER_HEADING_DIVIDER . sprintf(HEADING_ORDER_NUMBER, $cz8OrderIdSafe) ?>
                        </h1>
                    <?php } else { ?>
                        <h2 class="h5 mb-0"><?= zen_output_string_protected(defined('TEXT_CZ8_ORDER_SUMMARY') ? TEXT_CZ8_ORDER_SUMMARY : 'Order summary') ?></h2>
                    <?php } ?>
                    <div class="fs-sm text-body-secondary">
                        <?= HEADING_ORDER_DATE . ' ' . zen_date_long($order->info['date_purchased']) ?>
                    </div>
                </div>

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
                                <?php if (is_array($extra_headings)) {
                                    foreach ($extra_headings as $heading_info) { ?>
                                        <th scope="col"<?= empty($heading_info['params']) ? '' : ' ' . $heading_info['params'] ?>><?= $heading_info['text'] ?></th>
                                    <?php }
                                } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order->products as $op) {
                                $extra_data = [];
                                $zco_notifier->notify('NOTIFY_ACCOUNT_HISTORY_INFO_EXTRA_COLUMN_DATA', ['order' => $order, 'orders_product' => $op], $extra_data);
                            ?>
                                <tr>
                                    <td class="accountQuantityDisplay text-nowrap"><?= (int)$op['qty'] . CART_QUANTITY_SUFFIX ?></td>
                                    <td class="accountProductDisplay">
                                        <a class="fw-medium text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(zen_get_info_page($op['id']), 'products_id=' . (int)$op['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                            <?= $op['name'] ?>
                                        </a>
                                        <?php if (!empty($op['attributes']) && is_array($op['attributes'])) { ?>
                                            <ul class="orderAttribsList list-unstyled fs-xs text-body-secondary mb-0 mt-1">
                                                <?php foreach ($op['attributes'] as $attr) { ?>
                                                    <li><?= zen_output_string_protected((string)$attr['option']) . TEXT_OPTION_DIVIDER . nl2br(zen_output_string_protected((string)$attr['value']), false) ?></li>
                                                <?php } ?>
                                            </ul>
                                        <?php } ?>
                                    </td>
                                    <?php if (isset($order->info['tax_groups']) && count($order->info['tax_groups']) > 1) { ?>
                                        <td class="accountTaxDisplay text-end text-nowrap"><?= zen_display_tax_value($op['tax']) ?>%</td>
                                    <?php } ?>
                                    <td class="accountTotalDisplay text-end text-nowrap fw-semibold">
                                        <?php
                                        $ppe = zen_round(zen_add_tax($op['final_price'], $op['tax']), $currencies->get_decimal_places($order->info['currency']));
                                        $ppt = $ppe * $op['qty'];
                                        echo $currencies->format($ppt, true, $order->info['currency'], $order->info['currency_value']);
                                        if (!empty($op['onetime_charges']) && $op['onetime_charges'] != 0) {
                                            echo '<br>' . $currencies->format(zen_add_tax($op['onetime_charges'], $op['tax']), true, $order->info['currency'], $order->info['currency_value']);
                                        }
                                        ?>
                                    </td>
                                    <?php if (!empty($extra_data) && is_array($extra_data)) {
                                        foreach ($extra_data as $data_info) { ?>
                                            <td<?= empty($data_info['params']) ? '' : ' ' . $data_info['params'] ?>><?= $data_info['text'] ?></td>
                                        <?php }
                                    } ?>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div id="orderTotals" class="bg-body-tertiary rounded-3 p-3 mb-4">
                    <?php foreach (($order->totals ?? []) as $ot) { ?>
                        <div class="d-flex justify-content-between py-1 fs-sm">
                            <span class="lineTitle text-body-secondary"><?= $ot['title'] ?></span>
                            <span class="amount fw-semibold"><?= $ot['text'] ?></span>
                        </div>
                    <?php } ?>
                </div>

                <?php if (zen_config('DOWNLOAD_ENABLED') === 'true') {
                    require $template->get_template_dir('tpl_modules_downloads.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_downloads.php';
                } ?>

                <?php
                $additional_content = false;
                $zco_notifier->notify('NOTIFY_INVOICE_ADDITIONAL_DATA_MIDDLE', $order, $additional_content);
                if ($additional_content !== false) {
                ?>
                    <table class="table mb-4">
                        <tr><td class="main additional_data" colspan="2"><?= $additional_content ?></td></tr>
                    </table>
                <?php } ?>

                <?php if (!empty($order->statuses)) { ?>
                    <h2 id="orderHistoryStatus" class="h5 mb-3"><?= HEADING_ORDER_HISTORY ?></h2>
                    <div class="table-responsive mb-4">
                        <table id="myAccountOrdersStatus" class="table table-sm align-middle mb-0">
                            <thead>
                                <tr class="tableHeading">
                                    <th scope="col" id="myAccountStatusDate" class="fs-sm"><?= TABLE_HEADING_STATUS_DATE ?></th>
                                    <th scope="col" id="myAccountStatus" class="fs-sm"><?= TABLE_HEADING_STATUS_ORDER_STATUS ?></th>
                                    <?php
                                    $extra_osh_headings = [];
                                    $zco_notifier->notify('NOTIFY_ACCOUNT_HISTORY_INFO_OSH_HEADINGS', $order, $extra_osh_headings);
                                    foreach ($extra_osh_headings as $next_heading) {
                                    ?>
                                        <th scope="col" class="fs-sm"><?= $next_heading ?></th>
                                    <?php } ?>
                                    <th scope="col" id="myAccountStatusComments" class="fs-sm"><?= TABLE_HEADING_STATUS_COMMENTS ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $protected = true;
                                foreach ($order->statuses as $statuses) {
                                ?>
                                    <tr>
                                        <td class="text-nowrap fs-sm"><?= zen_date_short($statuses['date_added']) ?></td>
                                        <td class="fs-sm"><span class="badge text-bg-secondary"><?= zen_output_string_protected((string)$statuses['orders_status_name']) ?></span></td>
                                        <?php
                                        $extra_osh_data = [];
                                        $zco_notifier->notify('NOTIFY_ACCOUNT_HISTORY_INFO_OSH_DATA', $statuses, $extra_osh_data);
                                        foreach ($extra_osh_data as $next_data) {
                                            if ($protected === true) {
                                                $next_data = zen_output_string_protected((string)$next_data);
                                            }
                                        ?>
                                            <td class="fs-sm"><?= $next_data ?></td>
                                        <?php } ?>
                                        <td class="fs-sm">
                                            <?php if (!empty($statuses['comments'])) {
                                                echo nl2br(zen_output_string($statuses['comments'], false, $protected), false);
                                            } ?>
                                        </td>
                                    </tr>
                                <?php
                                    $protected = false;
                                } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>

                <div class="row g-3 pt-3 border-top">
                    <div class="col-md-6">
                        <div id="myAccountShipInfo" class="bg-body-tertiary rounded-3 p-3 h-100">
                            <?php if (!empty($order->delivery['format_id'])) { ?>
                                <h3 class="h6 mb-2"><?= HEADING_DELIVERY_ADDRESS ?></h3>
                                <address class="fs-sm text-body-secondary mb-3"><?= zen_address_format($order->delivery['format_id'], $order->delivery, true, ' ', '<br>') ?></address>
                            <?php } ?>
                            <?php if (!empty($order->info['shipping_method'])) { ?>
                                <h4 class="fs-sm fw-semibold mb-1"><?= HEADING_SHIPPING_METHOD ?></h4>
                                <div class="fs-sm text-body-secondary"><?= $order->info['shipping_method'] ?></div>
                            <?php } else { ?>
                                <div class="fs-sm text-body-secondary"><?= TEXT_MISSING_SHIPPING_INFO ?></div>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div id="myAccountPaymentInfo" class="bg-body-tertiary rounded-3 p-3 h-100">
                            <h3 class="h6 mb-2"><?= HEADING_BILLING_ADDRESS ?></h3>
                            <address class="fs-sm text-body-secondary mb-3"><?= zen_address_format($order->billing['format_id'], $order->billing, true, ' ', '<br>') ?></address>
                            <h4 class="fs-sm fw-semibold mb-1"><?= HEADING_PAYMENT_METHOD ?></h4>
                            <div class="fs-sm text-body-secondary"><?= $order->info['payment_method'] ?></div>
                        </div>
                    </div>
                </div>
            </div>
<?php if (!$cz8IsCheckoutSuccessEmbed) { ?>
            <div class="mt-3">
                <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_HISTORY, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <i class="ci-arrow-left me-1" aria-hidden="true"></i>
                    <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                </a>
            </div>
        </div>
    </div>
</div>
<?php } else { ?>
</div>
<?php } ?>
