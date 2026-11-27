<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_download_time_out_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Download Session Expired'));
$badgeText = defined('TEXT_CZ8_DOWNLOAD_EXPIRED_BADGE') ? TEXT_CZ8_DOWNLOAD_EXPIRED_BADGE : 'Session Expired';
$ctaHref = zen_is_logged_in() && defined('FILENAME_ACCOUNT')
    ? zen_href_link(FILENAME_ACCOUNT, '', 'SSL')
    : zen_href_link(FILENAME_DEFAULT);
$ctaLabel = zen_is_logged_in()
    ? (defined('TEXT_CZ8_MY_ACCOUNT') ? TEXT_CZ8_MY_ACCOUNT : 'Account')
    : (defined('TEXT_CZ8_CONTINUE_SHOPPING') ? TEXT_CZ8_CONTINUE_SHOPPING : 'Continue shopping');
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="downloadTimeOut">
    <div class="card border rounded-4 p-4 p-sm-5 text-center mx-auto" style="max-width: 40rem;">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning mx-auto mb-3" style="width: 4rem; height: 4rem;">
            <i class="ci-clock fs-2" aria-hidden="true"></i>
        </div>

        <span class="badge text-bg-warning bg-opacity-10 text-warning mx-auto mb-3">
            <?= zen_output_string_protected($badgeText) ?>
        </span>

        <h1 id="downloadTimeOutHeading" class="h2 mb-3"><?= zen_output_string_protected($headingText) ?></h1>

        <div id="downloadTimeOutMainContent" class="content text-body-secondary mb-4">
            <?= (string)(defined('TEXT_INFORMATION') ? TEXT_INFORMATION : '') ?>
        </div>

        <div class="d-flex justify-content-center">
            <a class="btn btn-primary" href="<?= htmlspecialchars((string)$ctaHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected($ctaLabel) ?>
            </a>
        </div>
    </div>
</div>
