<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_gv_redeem_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Gift Certificate Redemption'));
$safeGvNo = zen_output_string_protected((string)($_GET['gv_no'] ?? ''));
$formattedMsg = sprintf((string)($message ?? ''), $safeGvNo);
$continueHref = (($_GET['goback'] ?? '') === 'true')
    ? zen_href_link(FILENAME_GV_FAQ)
    : zen_href_link(FILENAME_DEFAULT);
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="gvRedeemDefault">
    <div class="card border rounded-4 p-4 p-sm-5 text-center mx-auto" style="max-width: 42rem;">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary mx-auto mb-3" style="width: 4rem; height: 4rem;">
            <i class="ci-gift fs-2" aria-hidden="true"></i>
        </div>

        <h1 id="gvRedeemDefaultHeading" class="h2 mb-3"><?= zen_output_string_protected($headingText) ?></h1>

        <div id="gvRedeemDefaultMessage" class="alert alert-info rounded-3 text-start mb-3" role="status">
            <?= $formattedMsg ?>
        </div>

        <div id="gvRedeemDefaultMainContent" class="content text-body-secondary mb-4">
            <?= (string)(defined('TEXT_INFORMATION') ? TEXT_INFORMATION : '') ?>
        </div>

        <div class="buttonRow forward d-flex justify-content-center">
            <a class="btn btn-primary" href="<?= htmlspecialchars((string)$continueHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('BUTTON_CONTINUE_ALT') ? BUTTON_CONTINUE_ALT : 'Continue') ?>
            </a>
        </div>
    </div>
</div>
