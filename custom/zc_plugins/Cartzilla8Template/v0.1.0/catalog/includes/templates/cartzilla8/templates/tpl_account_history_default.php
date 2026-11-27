<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_account_history_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="accountHistoryDefault">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>

        <div class="col-lg-9">
            <h1 id="accountHistoryDefaultHeading" class="h2 mb-4"><?= HEADING_TITLE ?></h1>

            <?php if (!empty($accountHistory)) { ?>
                <div class="d-flex flex-column gap-3 mb-4">
                    <?php foreach ($accountHistory as $history) {
                        $viewUrl = zen_href_link(
                            FILENAME_ACCOUNT_HISTORY_INFO,
                            (isset($_GET['page']) ? 'page=' . (int)$_GET['page'] . '&' : '') . 'order_id=' . (int)$history['orders_id'],
                            'SSL'
                        );
                    ?>
                        <div class="card border rounded-4 p-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom pb-3 mb-3">
                                <div class="fw-semibold fs-lg"><?= TEXT_ORDER_NUMBER . (int)$history['orders_id'] ?></div>
                                <span class="badge text-bg-secondary"><?= TEXT_ORDER_STATUS . zen_output_string_protected((string)$history['orders_status_name']) ?></span>
                            </div>
                            <div class="row g-3 align-items-center">
                                <div class="col-md-5 fs-sm text-body-secondary">
                                    <div><strong><?= TEXT_ORDER_DATE ?></strong> <?= zen_date_long($history['date_purchased']) ?></div>
                                    <div><strong><?= zen_output_string_protected((string)$history['order_type']) ?></strong> <?= zen_output_string_protected((string)$history['order_name']) ?></div>
                                </div>
                                <div class="col-md-4 fs-sm">
                                    <div><strong><?= TEXT_ORDER_PRODUCTS ?></strong> <?= (int)$history['product_count'] ?></div>
                                    <div><strong><?= TEXT_ORDER_COST ?></strong> <?= strip_tags((string)$history['order_total']) ?></div>
                                </div>
                                <div class="col-md-3 text-md-end">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= htmlspecialchars((string)$viewUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                        <?= zen_output_string_protected(defined('BUTTON_VIEW_SMALL_ALT') ? BUTTON_VIEW_SMALL_ALT : 'View') ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>

                <?php if (isset($history_split) && is_object($history_split)) { ?>
                    <div class="navSplitPagesResult fs-sm text-body-secondary text-center mb-2">
                        <?= $history_split->display_count(TEXT_DISPLAY_NUMBER_OF_ORDERS) ?>
                    </div>
                    <?php
                    $cz8Split = $history_split;
                    $cz8SplitParams = zen_get_all_get_params(['page', 'info', 'x', 'y', 'main_page']);
                    require $cz8TemplateBase . 'partials/pagination.php';
                    ?>
                <?php } ?>
            <?php } else { ?>
                <div class="card border rounded-4 p-5 text-center" id="noAcctHistoryDefault">
                    <div class="mb-3 text-body-secondary"><i class="ci-shopping-bag fs-1" aria-hidden="true"></i></div>
                    <p class="mb-0 text-body-secondary"><?= TEXT_NO_PURCHASES ?></p>
                </div>
            <?php } ?>

            <div class="mt-4">
                <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <i class="ci-arrow-left me-1" aria-hidden="true"></i>
                    <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                </a>
            </div>
        </div>
    </div>
</div>
