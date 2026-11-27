<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_logoff_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="logoffDefault">
    <div class="card border rounded-4 p-4 p-sm-5 text-center mx-auto" style="max-width: 36rem;">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary mx-auto mb-3" style="width: 4rem; height: 4rem;">
            <i class="ci-log-out fs-2" aria-hidden="true"></i>
        </div>
        <h1 id="logoffDefaultHeading" class="h2 mb-3"><?= HEADING_TITLE ?></h1>
        <div id="logoffDefaultMainContent" class="content text-body-secondary mb-4"><?= TEXT_MAIN ?></div>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('TEXT_CZ8_CONTINUE_SHOPPING') ? TEXT_CZ8_CONTINUE_SHOPPING : 'Continue shopping') ?>
            </a>
            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_LOGIN, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('TEXT_CZ8_SIGN_IN') ? TEXT_CZ8_SIGN_IN : 'Sign in') ?>
            </a>
        </div>
    </div>
</div>
