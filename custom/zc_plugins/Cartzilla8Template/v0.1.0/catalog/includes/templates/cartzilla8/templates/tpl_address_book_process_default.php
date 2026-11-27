<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_address_book_process_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8IsDelete = isset($_GET['delete']);
$cz8IsEdit = isset($_GET['edit']) && is_numeric($_GET['edit']);
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="addressBookProcessDefault">
    <div class="row pt-md-2 pt-lg-3 pb-sm-2 pb-md-3 pb-lg-4">
        <?php require $cz8TemplateBase . 'partials/account_sidebar.php'; ?>

        <div class="col-lg-9">
            <div class="card border rounded-4 p-4 p-sm-5">
                <h1 id="addressBookProcessDefaultHeading" class="h3 mb-3">
                    <?php
                    if (isset($_GET['edit'])) {
                        echo HEADING_TITLE_MODIFY_ENTRY;
                    } elseif ($cz8IsDelete) {
                        echo HEADING_TITLE_DELETE_ENTRY;
                    } else {
                        echo HEADING_TITLE_ADD_ENTRY;
                    }
                    ?>
                </h1>

                <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('addressbook') > 0) { ?>
                    <div class="mb-3"><?= $messageStack->output('addressbook') ?></div>
                <?php } ?>

                <?php if ($cz8IsDelete) {
                    $deleteId = (int)$_GET['delete'];
                ?>
                    <div class="alert alert-warning rounded-3 mb-3"><?= DELETE_ADDRESS_DESCRIPTION ?></div>
                    <address class="bg-body-tertiary rounded-3 p-3 fs-sm mb-4"><?= zen_address_label($_SESSION['customer_id'], $deleteId, true, ' ', '<br>') ?></address>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 border-top">
                        <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                            <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                        </a>
                        <div>
                            <?= zen_draw_form('delete_address', zen_href_link(FILENAME_ADDRESS_BOOK_PROCESS, 'action=deleteconfirm', 'SSL'), 'post') ?>
                            <?php if (function_exists('zen_hide_session_id')) {
                                echo zen_hide_session_id();
                            } ?>
                            <?= zen_draw_hidden_field('delete', $deleteId) ?>
                            <?= zen_image_submit(BUTTON_IMAGE_DELETE, BUTTON_DELETE_ALT, 'class="btn btn-danger"') ?>
                            <?= '</form>' ?>
                        </div>
                    </div>
                <?php } else {
                    $editQuery = $cz8IsEdit ? ('edit=' . (int)$_GET['edit']) : '';
                ?>
                    <?= zen_draw_form('addressbook', zen_href_link(FILENAME_ADDRESS_BOOK_PROCESS, $editQuery, 'SSL'), 'post', 'onsubmit="return check_form(addressbook);"') ?>
                    <?php if (function_exists('zen_hide_session_id')) {
                        echo zen_hide_session_id();
                    } ?>
                    <?php require $template->get_template_dir('tpl_modules_address_book_details.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_address_book_details.php'; ?>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4 pt-3 border-top">
                        <?php if ($cz8IsEdit) { ?>
                            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                            </a>
                            <div>
                                <?= zen_draw_hidden_field('action', 'update') . zen_draw_hidden_field('edit', (int)$_GET['edit']) . zen_image_submit(BUTTON_IMAGE_UPDATE, BUTTON_UPDATE_ALT, 'class="btn btn-primary"') ?>
                            </div>
                        <?php } else { ?>
                            <div class="buttonRow back">
                                <?= zen_back_link() ?>
                                <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
                                </a>
                            </div>
                            <div>
                                <?= zen_draw_hidden_field('action', 'process') . zen_image_submit(BUTTON_IMAGE_SUBMIT, BUTTON_SUBMIT_ALT, 'class="btn btn-primary"') ?>
                            </div>
                        <?php } ?>
                    </div>
                    <?= '</form>' ?>
                <?php } ?>
            </div>
        </div>
    </div>
</div>
