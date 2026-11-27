<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_down_for_maintenance_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Down For Maintenance'));
$badgeText = defined('TEXT_CZ8_MAINTENANCE_BADGE') ? TEXT_CZ8_MAINTENANCE_BADGE : 'Scheduled Maintenance';
$maintImg = (defined('DIR_WS_TEMPLATE_IMAGES') && defined('OTHER_IMAGE_DOWN_FOR_MAINTENANCE') && OTHER_IMAGE_DOWN_FOR_MAINTENANCE !== '')
    ? (string)DIR_WS_TEMPLATE_IMAGES . (string)OTHER_IMAGE_DOWN_FOR_MAINTENANCE
    : '';
$maintImgFs = defined('DIR_FS_CATALOG') ? (string)DIR_FS_CATALOG . ltrim($maintImg, '/') : '';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="maintenanceDefault">
    <div class="card border rounded-4 p-4 p-sm-5 text-center mx-auto" style="max-width: 42rem;">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning mx-auto mb-3" style="width: 4rem; height: 4rem;">
            <i class="ci-settings fs-2" aria-hidden="true"></i>
        </div>

        <span class="badge text-bg-warning bg-opacity-10 text-warning mx-auto mb-3">
            <?= zen_output_string_protected($badgeText) ?>
        </span>

        <h1 id="maintenanceDefaultHeading" class="h2 mb-3"><?= zen_output_string_protected($headingText) ?></h1>

        <?php if ($maintImg !== '' && $maintImgFs !== '' && is_file($maintImgFs)) { ?>
            <div class="mb-3">
                <?= zen_image($maintImg, defined('OTHER_DOWN_FOR_MAINTENANCE_ALT') ? OTHER_DOWN_FOR_MAINTENANCE_ALT : $headingText) ?>
            </div>
        <?php } ?>

        <h2 id="maintenanceDefaultMainContent" class="h5 fw-normal text-body-secondary mb-4">
            <?= (string)(defined('DOWN_FOR_MAINTENANCE_TEXT_INFORMATION') ? DOWN_FOR_MAINTENANCE_TEXT_INFORMATION : '') ?>
        </h2>

        <?php if (zen_config('DISPLAY_MAINTENANCE_TIME') === 'true' || zen_config('DISPLAY_MAINTENANCE_PERIOD') === 'true') { ?>
            <div class="bg-body-tertiary rounded-3 p-3 mb-4 vstack gap-2 fs-sm">
                <?php if (zen_config('DISPLAY_MAINTENANCE_TIME') === 'true') { ?>
                    <div id="maintenanceDefaultTime" class="fw-medium">
                        <?= (string)(defined('TEXT_MAINTENANCE_ON_AT_TIME') ? TEXT_MAINTENANCE_ON_AT_TIME : '') ?>
                        <span class="text-body-secondary"><?= zen_output_string_protected((string)(defined('TEXT_DATE_TIME') ? TEXT_DATE_TIME : '')) ?></span>
                    </div>
                <?php } ?>
                <?php if (zen_config('DISPLAY_MAINTENANCE_PERIOD') === 'true') { ?>
                    <div id="maintenanceDefaultPeriod" class="fw-medium">
                        <?= (string)(defined('TEXT_MAINTENANCE_PERIOD') ? TEXT_MAINTENANCE_PERIOD : '') ?>
                        <span class="text-body-secondary"><?= zen_output_string_protected((string)zen_config('TEXT_MAINTENANCE_PERIOD_TIME')) ?></span>
                    </div>
                <?php } ?>
            </div>
        <?php } ?>

        <?php if (defined('DOWN_FOR_MAINTENANCE_STATUS_TEXT') && trim((string)DOWN_FOR_MAINTENANCE_STATUS_TEXT) !== '') { ?>
            <p class="fs-sm text-body-secondary mb-4"><?= (string)DOWN_FOR_MAINTENANCE_STATUS_TEXT ?></p>
        <?php } ?>

        <div class="d-flex justify-content-center">
            <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('BUTTON_CONTINUE_ALT') ? BUTTON_CONTINUE_ALT : 'Continue') ?>
            </a>
        </div>
    </div>
</div>
