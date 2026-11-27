<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_unsubscribe_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Unsubscribe'));
$action = (string)($_GET['action'] ?? '');
$addr = (string)($unsubscribe_address ?? '');
$statusDisplay = (string)($status_display ?? '');
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="unsubDefault">
    <div class="card border rounded-4 p-4 p-sm-5 text-center mx-auto" style="max-width: 40rem;">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary mx-auto mb-3" style="width: 4rem; height: 4rem;">
            <i class="ci-mail fs-2" aria-hidden="true"></i>
        </div>

        <h1 id="unsubDefaultHeading" class="h2 mb-3"><?= zen_output_string_protected($headingText) ?></h1>

        <?php if ($action === 'unsubscribe') { ?>
            <div class="alert alert-info rounded-3 text-start mb-4" role="status">
                <?= zen_output_string_protected(strip_tags($statusDisplay)) ?>
            </div>
            <div class="buttonRow forward d-flex justify-content-center">
                <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <?= zen_output_string_protected(defined('BUTTON_CONTINUE_SHOPPING_ALT') ? BUTTON_CONTINUE_SHOPPING_ALT : 'Continue Shopping') ?>
                </a>
            </div>
        <?php } else { ?>
            <div class="content text-body-secondary mb-4">
                <?= $addr === ''
                    ? (string)(defined('UNSUBSCRIBE_TEXT_NO_ADDRESS_GIVEN') ? UNSUBSCRIBE_TEXT_NO_ADDRESS_GIVEN : '')
                    : (string)(defined('UNSUBSCRIBE_TEXT_INFORMATION') ? UNSUBSCRIBE_TEXT_INFORMATION : '') ?>
            </div>
            <div class="buttonRow forward d-flex justify-content-center">
                <a class="btn btn-outline-danger" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_UNSUBSCRIBE, 'addr=' . rawurlencode($addr) . '&action=unsubscribe', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <?= zen_output_string_protected(defined('BUTTON_UNSUBSCRIBE') ? BUTTON_UNSUBSCRIBE : 'Unsubscribe') ?>
                </a>
            </div>
        <?php } ?>
    </div>
</div>
