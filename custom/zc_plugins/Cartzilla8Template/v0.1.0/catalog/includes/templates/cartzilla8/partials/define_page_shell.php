<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - define_page_shell.php
 *
 * Shared card layout for Zen Cart define/legal/information pages.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cfg = isset($cz8DefineCfg) && is_array($cz8DefineCfg) ? $cz8DefineCfg : [];
$centerId = (string)($cfg['center_id'] ?? 'definePage');
$headingId = (string)($cfg['heading_id'] ?? 'definePageHeading');
$contentId = (string)($cfg['content_id'] ?? 'definePageMainContent');
$statusProp = $cfg['status_prop'] ?? null;
$icon = (string)($cfg['icon'] ?? 'ci-file-text');

$showDefineContent = true;
if (is_string($statusProp) && $statusProp !== '') {
    $statusVal = isset($tplSetting) && is_object($tplSetting) ? (int)($tplSetting->{$statusProp} ?? 0) : 0;
    $showDefineContent = ($statusVal >= 1 && $statusVal <= 2);
}
$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : ''));
$backLabel = defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="<?= zen_output_string_protected($centerId) ?>">
    <div class="card border rounded-4 p-4 p-md-5">
        <div class="d-flex align-items-center gap-3 border-bottom pb-3 mb-4">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary flex-shrink-0" style="width: 2.75rem; height: 2.75rem;">
                <i class="<?= zen_output_string_protected($icon) ?> fs-5" aria-hidden="true"></i>
            </span>
            <h1 id="<?= zen_output_string_protected($headingId) ?>" class="h2 mb-0"><?= zen_output_string_protected($headingText) ?></h1>
        </div>

        <?php if ($showDefineContent && !empty($define_page) && is_file((string)$define_page)) { ?>
            <div id="<?= zen_output_string_protected($contentId) ?>" class="content fs-base lh-base">
                <?php require $define_page; ?>
            </div>
        <?php } ?>

        <div class="buttonRow back border-top pt-4 mt-4">
            <?= zen_back_link() ?>
            <span class="btn btn-outline-secondary"><?= zen_output_string_protected($backLabel) ?></span>
            </a>
        </div>
    </div>
</div>
