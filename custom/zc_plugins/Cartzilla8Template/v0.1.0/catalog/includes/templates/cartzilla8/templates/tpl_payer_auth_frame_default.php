<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_payer_auth_frame_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8AuthUrl = (string)($_SESSION['3Dsecure_auth_url'] ?? '');
$cz8DirFsCatalog = defined('DIR_FS_CATALOG') ? (string)DIR_FS_CATALOG : '';
$cz8DirWsImages = defined('DIR_WS_IMAGES') ? (string)DIR_WS_IMAGES : 'images/';
?>
<div class="container py-4">
    <div class="card border rounded-4 p-4 mx-auto" style="max-width: 620px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 border-bottom pb-3 mb-3">
            <div class="d-flex align-items-center gap-2 fw-semibold">
                <i class="ci-shield text-primary fs-5" aria-hidden="true"></i>
                <span><?= zen_output_string_protected(defined('TEXT_CZ8_3DS_SECURITY_LABEL') ? TEXT_CZ8_3DS_SECURITY_LABEL : '3-D Secure Verification') ?></span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($cz8DirFsCatalog !== '' && is_file($cz8DirFsCatalog . $cz8DirWsImages . '3ds/vbv.gif')) { ?>
                    <?= zen_image($cz8DirWsImages . '3ds/vbv.gif', 'Verified by Visa') ?>
                <?php } ?>
                <?php if ($cz8DirFsCatalog !== '' && is_file($cz8DirFsCatalog . $cz8DirWsImages . '3ds/mcsc.gif')) { ?>
                    <?= zen_image($cz8DirWsImages . '3ds/mcsc.gif', 'Mastercard SecureCode') ?>
                <?php } ?>
            </div>
        </div>

        <p class="fs-sm fw-medium text-body-secondary mb-3"><?= TEXT_3DS_PAYER_AUTH_FRAME_TITLE_MESSAGE ?></p>

        <div class="ratio ratio-1x1 bg-body-tertiary rounded-3 overflow-hidden" style="max-height: 520px;">
            <iframe name="auth_frame"
                    id="authFrame"
                    class="authFrame w-100 h-100 border-0"
                    title="<?= zen_output_string_protected(defined('TEXT_CZ8_3DS_SECURITY_LABEL') ? TEXT_CZ8_3DS_SECURITY_LABEL : '3-D Secure Verification') ?>"
                    src="<?= zen_output_string_protected($cz8AuthUrl) ?>"
                    height="500"></iframe>
        </div>
    </div>
</div>
