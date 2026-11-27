<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_customers_authorization_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="customerAuthDefault">
    <div class="card border rounded-4 p-4 p-sm-5 text-center mx-auto" style="max-width: 40rem;">
        <div id="customerAuthDefaultImage" class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning mx-auto mb-3" style="width: 4rem; height: 4rem;">
            <i class="ci-shield fs-2" aria-hidden="true"></i>
        </div>

        <span class="badge text-bg-warning bg-opacity-10 text-warning mx-auto mb-3">
            <?= zen_output_string_protected(defined('TEXT_CZ8_AUTH_PENDING_BADGE') ? TEXT_CZ8_AUTH_PENDING_BADGE : 'Account Verification') ?>
        </span>

        <h1 id="customerAuthDefaultHeading" class="h2 mb-3"><?= $customer_authorization_heading_title ?></h1>

        <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('account') > 0) { ?>
            <div class="mb-3 text-start"><?= $messageStack->output('account') ?></div>
        <?php } ?>

        <div id="customerAuthDefaultMainContent" class="content text-body-secondary mb-3"><?= $main_content ?></div>

        <div id="customerAuthDefaultSecondaryContent" class="content fs-sm text-body-secondary mb-4"><?= CUSTOMERS_AUTHORIZATION_STATUS_TEXT ?></div>

        <div class="d-flex justify-content-center">
            <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(zen_config('CUSTOMERS_AUTHORIZATION_FILENAME', ''), '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('BUTTON_CONTINUE_ALT') ? BUTTON_CONTINUE_ALT : 'Continue') ?>
            </a>
        </div>
    </div>
</div>
