<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_account_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="accountDefault">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>

        <div class="col-lg-9">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <h1 id="accountDefaultHeading" class="h2 mb-0"><?= HEADING_TITLE ?></h1>
            </div>

            <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('account') > 0) { ?>
                <div class="mb-4"><?= $messageStack->output('account') ?></div>
            <?php } ?>

            <div class="card border rounded-4 p-4 mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 id="previous-orders" class="h5 mb-0"><?= OVERVIEW_PREVIOUS_ORDERS ?></h2>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_HISTORY, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <?= OVERVIEW_SHOW_ALL_ORDERS ?>
                    </a>
                </div>

                <?php if (!empty($ordersArray)) { ?>
                    <div class="table-responsive">
                        <table id="prevOrders" class="table align-middle mb-0">
                            <thead>
                                <tr class="tableHeading">
                                    <th scope="col" class="fs-sm"><?= TABLE_HEADING_ORDER_NUMBER ?></th>
                                    <th scope="col" class="fs-sm"><?= TABLE_HEADING_DATE ?></th>
                                    <th scope="col" class="fs-sm"><?= TABLE_HEADING_SHIPPED_TO ?></th>
                                    <th scope="col" class="fs-sm"><?= TABLE_HEADING_STATUS ?></th>
                                    <th scope="col" class="fs-sm text-end"><?= TABLE_HEADING_TOTAL ?></th>
                                    <th scope="col" class="fs-sm text-end"><?= TABLE_HEADING_VIEW ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ordersArray as $orders) { ?>
                                    <tr>
                                        <td class="accountOrderId fw-semibold"><?= TEXT_NUMBER_SYMBOL . (int)$orders['orders_id'] ?></td>
                                        <td class="accountOrderDate text-nowrap fs-sm"><?= zen_date_short($orders['date_purchased']) ?></td>
                                        <td class="accountAddress fs-sm text-body-secondary">
                                            <address class="mb-0"><?= zen_output_string_protected((string)$orders['order_name']) ?><br><?= zen_output_string_protected((string)$orders['order_country']) ?></address>
                                        </td>
                                        <td class="accountOrderStatus">
                                            <span class="badge text-bg-secondary"><?= zen_output_string_protected((string)$orders['orders_status_name']) ?></span>
                                        </td>
                                        <td class="accountOrderTotal text-end fw-semibold text-nowrap"><?= $orders['order_total'] ?></td>
                                        <td class="accountOrderViewButton text-end text-nowrap">
                                            <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_HISTORY_INFO, 'order_id=' . (int)$orders['orders_id'], 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                                <?= zen_output_string_protected(defined('BUTTON_VIEW_SMALL_ALT') ? BUTTON_VIEW_SMALL_ALT : 'View') ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } else { ?>
                    <p class="fs-sm text-body-secondary mb-0">
                        <?= zen_output_string_protected(defined('TEXT_CZ8_NO_ORDERS_YET') ? TEXT_CZ8_NO_ORDERS_YET : 'You have not placed any orders yet.') ?>
                    </p>
                <?php } ?>
            </div>

            <div id="accountLinksWrapper" class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card border rounded-4 p-4 h-100">
                        <h2 class="h5 mb-3"><?= MY_ACCOUNT_TITLE ?></h2>
                        <ul id="myAccountGen" class="list list-unstyled d-flex flex-column gap-2 mb-0">
                            <li>
                                <a class="text-decoration-none d-inline-flex align-items-center gap-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_EDIT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-edit text-primary" aria-hidden="true"></i><span><?= MY_ACCOUNT_INFORMATION ?></span>
                                </a>
                            </li>
                            <li>
                                <a class="text-decoration-none d-inline-flex align-items-center gap-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-map-pin text-primary" aria-hidden="true"></i><span><?= MY_ACCOUNT_ADDRESS_BOOK ?></span>
                                </a>
                            </li>
                            <li>
                                <a class="text-decoration-none d-inline-flex align-items-center gap-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_PASSWORD, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-lock text-primary" aria-hidden="true"></i><span><?= MY_ACCOUNT_PASSWORD ?></span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <?php if ((int)zen_config('ACCOUNT_NEWSLETTER_STATUS') > 0 || zen_config('CUSTOMERS_PRODUCTS_NOTIFICATION_STATUS') !== '0') { ?>
                    <div class="col-md-6">
                        <div class="card border rounded-4 p-4 h-100">
                            <h2 class="h5 mb-3"><?= EMAIL_NOTIFICATIONS_TITLE ?></h2>
                            <ul id="myAccountNotify" class="list list-unstyled d-flex flex-column gap-2 mb-0">
                                <?php if ((int)zen_config('ACCOUNT_NEWSLETTER_STATUS') > 0) { ?>
                                    <li>
                                        <a class="text-decoration-none d-inline-flex align-items-center gap-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_NEWSLETTERS, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                            <i class="ci-mail text-primary" aria-hidden="true"></i><span><?= EMAIL_NOTIFICATIONS_NEWSLETTERS ?></span>
                                        </a>
                                    </li>
                                <?php } ?>
                                <?php if (zen_config('CUSTOMERS_PRODUCTS_NOTIFICATION_STATUS') === '1') { ?>
                                    <li>
                                        <a class="text-decoration-none d-inline-flex align-items-center gap-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_NOTIFICATIONS, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                            <i class="ci-bell text-primary" aria-hidden="true"></i><span><?= EMAIL_NOTIFICATIONS_PRODUCTS ?></span>
                                        </a>
                                    </li>
                                <?php } ?>
                            </ul>
                        </div>
                    </div>
                <?php } ?>
            </div>

            <?php if (!empty($customer_has_gv_balance)) { ?>
                <div id="sendSpendWrapper" class="card border rounded-4 p-4">
                    <?php require $template->get_template_dir('tpl_modules_send_or_spend.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_send_or_spend.php'; ?>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
