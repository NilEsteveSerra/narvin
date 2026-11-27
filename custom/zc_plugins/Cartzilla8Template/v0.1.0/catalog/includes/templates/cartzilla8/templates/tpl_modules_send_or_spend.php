<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_send_or_spend.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

include DIR_WS_MODULES . zen_get_module_directory('send_or_spend.php');
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <h2 class="h5 mb-1">
            <i class="ci-gift me-2 text-primary" aria-hidden="true"></i><?= BOX_HEADING_GIFT_VOUCHER ?>
        </h2>
        <p class="fs-sm text-body-secondary mb-1"><?= TEXT_SEND_OR_SPEND ?></p>
        <p class="fs-sm fw-semibold mb-0"><?= TEXT_BALANCE_IS . ($customer_gv_balance ?? '') ?></p>
    </div>
    <div class="buttonRow forward">
        <a class="btn btn-outline-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_GV_SEND, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
            <?= zen_output_string_protected(defined('BUTTON_SEND_A_GIFT_CERT_ALT') ? BUTTON_SEND_A_GIFT_CERT_ALT : 'Send a Gift Certificate') ?>
        </a>
    </div>
</div>
