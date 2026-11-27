<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_address_book_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8MaxEntries = (int)zen_config('MAX_ADDRESS_BOOK_ENTRIES');
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="addressBookDefault">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>

        <div class="col-lg-9">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <h1 id="addressBookDefaultHeading" class="h2 mb-0"><?= HEADING_TITLE ?></h1>
                <?php if (count($addressArray ?? []) < $cz8MaxEntries) { ?>
                    <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK_PROCESS, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <i class="ci-plus me-1" aria-hidden="true"></i>
                        <?= zen_output_string_protected(defined('BUTTON_ADD_ADDRESS_ALT') ? BUTTON_ADD_ADDRESS_ALT : 'Add Address') ?>
                    </a>
                <?php } ?>
            </div>

            <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('addressbook') > 0) { ?>
                <div class="mb-4"><?= $messageStack->output('addressbook') ?></div>
            <?php } ?>

            <div class="card border rounded-4 p-4 mb-4">
                <h2 id="addressBookDefaultPrimary" class="h5 mb-2"><?= PRIMARY_ADDRESS_TITLE ?></h2>
                <p class="instructions fs-sm text-body-secondary mb-3"><?= PRIMARY_ADDRESS_DESCRIPTION ?></p>
                <address class="bg-body-tertiary rounded-3 p-3 fs-sm mb-0"><?= zen_address_label($_SESSION['customer_id'], $_SESSION['customer_default_address_id'], true, ' ', '<br>') ?></address>
            </div>

            <div class="card border rounded-4 p-4 mb-4">
                <fieldset class="border-0 p-0 m-0">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <legend class="h5 mb-0 w-auto"><?= ADDRESS_BOOK_TITLE ?></legend>
                        <span class="fs-xs text-body-secondary"><?= sprintf(TEXT_MAXIMUM_ENTRIES, $cz8MaxEntries) ?></span>
                    </div>

                    <div class="row g-3">
                        <?php foreach (($addressArray ?? []) as $addresses) {
                            $isPrimary = ((int)$addresses['address_book_id'] === (int)$_SESSION['customer_default_address_id']);
                        ?>
                            <div class="col-md-6">
                                <div class="border rounded-3 p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                            <h3 class="addressBookDefaultName h6 mb-0">
                                                <?= zen_output_string_protected($addresses['firstname'] . ' ' . $addresses['lastname']) ?>
                                            </h3>
                                            <?php if ($isPrimary) { ?>
                                                <span class="badge text-bg-primary"><?= zen_output_string_protected(defined('TEXT_CZ8_PRIMARY_BADGE') ? TEXT_CZ8_PRIMARY_BADGE : strip_tags((string)PRIMARY_ADDRESS)) ?></span>
                                            <?php } ?>
                                        </div>
                                        <address class="fs-sm text-body-secondary mb-3"><?= zen_address_format($addresses['format_id'], $addresses['address'], true, ' ', '<br>') ?></address>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK_PROCESS, 'edit=' . (int)$addresses['address_book_id'], 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                            <i class="ci-edit me-1" aria-hidden="true"></i>
                                            <?= zen_output_string_protected(defined('BUTTON_EDIT_SMALL_ALT') ? BUTTON_EDIT_SMALL_ALT : 'Edit') ?>
                                        </a>
                                        <a class="btn btn-sm btn-outline-danger" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK_PROCESS, 'delete=' . (int)$addresses['address_book_id'], 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                            <i class="ci-trash me-1" aria-hidden="true"></i>
                                            <?= zen_output_string_protected(defined('BUTTON_DELETE_SMALL_ALT') ? BUTTON_DELETE_SMALL_ALT : 'Delete') ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                </fieldset>
            </div>

            <div>
                <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <i class="ci-arrow-left me-1" aria-hidden="true"></i>
                    <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                </a>
            </div>
        </div>
    </div>
</div>
