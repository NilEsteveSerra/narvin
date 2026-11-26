<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_cookie_usage_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Cookie Usage'));
$badgeText = defined('TEXT_CZ8_COOKIE_NOTICE') ? TEXT_CZ8_COOKIE_NOTICE : 'Cookies Required';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="cookieUsageDefault">
    <div class="card border rounded-4 p-4 p-md-5 mx-auto" style="max-width: 52rem;">
        <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-4">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-info-subtle text-info flex-shrink-0" style="width: 2.75rem; height: 2.75rem;">
                <i class="ci-shield fs-5" aria-hidden="true"></i>
            </span>
            <div>
                <span class="badge text-bg-info bg-opacity-10 text-info mb-1"><?= zen_output_string_protected($badgeText) ?></span>
                <h1 id="cookieUsageDefaultHeading" class="h2 mb-0"><?= zen_output_string_protected($headingText) ?></h1>
            </div>
        </div>

        <div id="cookieUsageDefaultMainContent" class="content text-body mb-4">
            <?= (string)(defined('TEXT_INFORMATION') ? TEXT_INFORMATION : '') ?>
        </div>

        <fieldset class="bg-body-tertiary border rounded-4 p-4 mb-4">
            <legend class="h5 mb-2 float-none w-auto px-1"><?= (string)(defined('BOX_INFORMATION_HEADING') ? BOX_INFORMATION_HEADING : '') ?></legend>
            <div id="cookieUsageDefaultSecondaryContent" class="content fs-sm text-body-secondary mb-0">
                <?= (string)(defined('BOX_INFORMATION') ? BOX_INFORMATION : '') ?>
            </div>
        </fieldset>

        <div class="vstack gap-3 fs-sm text-body-secondary mb-4">
            <?php if (defined('TEXT_INFORMATION_2') && TEXT_INFORMATION_2 !== '') { ?>
                <div id="cookieUsageDefaultContent2" class="content"><?= (string)TEXT_INFORMATION_2 ?></div>
            <?php } ?>
            <?php if (defined('TEXT_INFORMATION_3') && TEXT_INFORMATION_3 !== '') { ?>
                <div id="cookieUsageDefaultContent3" class="content"><?= (string)TEXT_INFORMATION_3 ?></div>
            <?php } ?>
            <?php if (defined('TEXT_INFORMATION_4') && TEXT_INFORMATION_4 !== '') { ?>
                <div id="cookieUsageDefaultContent4" class="content"><?= (string)TEXT_INFORMATION_4 ?></div>
            <?php } ?>
            <?php if (defined('TEXT_INFORMATION_5') && TEXT_INFORMATION_5 !== '') { ?>
                <div id="cookieUsageDefaultContent5" class="content"><?= (string)TEXT_INFORMATION_5 ?></div>
            <?php } ?>
        </div>

        <div class="buttonRow back border-top pt-4">
            <?= zen_back_link() ?>
            <span class="btn btn-primary"><?= zen_output_string_protected(defined('BUTTON_CONTINUE_ALT') ? BUTTON_CONTINUE_ALT : 'Continue') ?></span>
            </a>
        </div>
    </div>
</div>
