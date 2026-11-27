<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_create_account_success_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="createAcctSuccess">
    <div class="mx-auto" style="max-width: 44rem;">
        <div class="card border rounded-4 p-4 p-sm-5 text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mx-auto mb-3" style="width: 4rem; height: 4rem;">
                <i class="ci-check fs-2" aria-hidden="true"></i>
            </div>
            <h1 id="createAcctSuccessHeading" class="h2 mb-3"><?= HEADING_TITLE ?></h1>
            <div id="createAcctSuccessMainContent" class="content text-body-secondary mb-0"><?= TEXT_ACCOUNT_CREATED ?></div>
        </div>

        <div class="card border rounded-4 p-4 mb-4">
            <fieldset class="border-0 p-0 m-0">
                <legend class="h5 mb-3 w-auto"><?= PRIMARY_ADDRESS_TITLE ?></legend>
                <div class="d-flex flex-column gap-3">
                    <?php foreach (($addressArray ?? []) as $addresses) { ?>
                        <div class="border rounded-3 p-3">
                            <h3 class="addressBookDefaultName h6 mb-2"><?= zen_output_string_protected($addresses['firstname'] . ' ' . $addresses['lastname']) ?></h3>
                            <address class="fs-sm text-body-secondary mb-3"><?= zen_address_format($addresses['format_id'], $addresses['address'], true, ' ', '<br>') ?></address>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK_PROCESS, 'edit=' . (int)$addresses['address_book_id'], 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-edit me-1" aria-hidden="true"></i>
                                    <?= zen_output_string_protected(defined('BUTTON_EDIT_SMALL_ALT') ? BUTTON_EDIT_SMALL_ALT : 'Edit') ?>
                                </a>
                                <a class="btn btn-sm btn-outline-danger" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK_PROCESS, 'delete=' . (int)$addresses['address_book_id'], 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-trash me-1" aria-hidden="true"></i>
                                    <?= zen_output_string_protected(defined('BUTTON_DELETE_ALT') ? BUTTON_DELETE_ALT : 'Delete') ?>
                                </a>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </fieldset>
        </div>

        <div class="d-flex justify-content-end">
            <a class="btn btn-lg btn-primary" href="<?= htmlspecialchars((string)(string)$origin_href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <?= zen_output_string_protected(defined('BUTTON_CONTINUE_ALT') ? BUTTON_CONTINUE_ALT : 'Continue') ?>
                <i class="ci-chevron-right ms-1" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</div>
