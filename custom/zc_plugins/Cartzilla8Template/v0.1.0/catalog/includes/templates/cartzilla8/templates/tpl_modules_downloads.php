<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_downloads.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory('downloads.php');

if (!empty($downloadsNotAvailableYet)) {
    ?>
    <div class="alert alert-warning rounded-3 my-3"><?= DOWNLOADS_CONTROLLER_ON_HOLD_MSG ?></div>
    <?php
    return;
}

if (empty($numberOfDownloads) || (int)$numberOfDownloads < 1) {
    return;
}
?>
<div class="card border rounded-4 p-4 my-4">
    <h4 id="headingDownloads" class="h5 mb-3">
        <i class="ci-download me-2 text-primary" aria-hidden="true"></i><?= HEADING_DOWNLOAD ?>
    </h4>
    <div class="table-responsive">
        <table id="downloads" class="table align-middle mb-0">
            <thead>
                <tr class="tableHeading">
                    <th scope="col" id="dlFileNameHeading" class="fs-sm"><?= TABLE_HEADING_PRODUCT_NAME ?></th>
                    <th scope="col" id="dlByteSize" class="fs-sm text-nowrap"><?= TABLE_HEADING_BYTE_SIZE ?></th>
                    <th scope="col" id="dlFilenameHeading" class="fs-sm"><?= TABLE_HEADING_DOWNLOAD_FILENAME ?></th>
                    <th scope="col" id="dlDateHeading" class="fs-sm text-nowrap"><?= TABLE_HEADING_DOWNLOAD_DATE ?></th>
                    <th scope="col" id="dlCountHeading" class="fs-sm text-center"><?= TABLE_HEADING_DOWNLOAD_COUNT ?></th>
                    <th scope="col" id="dlButtonHeading" class="text-end">&nbsp;</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($downloads ?? []) as $file) { ?>
                    <tr class="tableRow">
                        <?php if (!empty($file['is_downloadable'])) { ?>
                            <td class="downloadProductNameLink fw-medium">
                                <a href="<?= htmlspecialchars((string)(string)$file['link_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" download="<?= zen_output_string_protected((string)$file['filename']) ?>">
                                    <?= zen_output_string_protected((string)$file['products_name']) ?>
                                </a>
                            </td>
                        <?php } else { ?>
                            <td class="downloadProductName fw-medium"><?= zen_output_string_protected((string)$file['products_name']) ?></td>
                        <?php } ?>
                        <td class="downloadFilesize text-nowrap fs-sm"><?= zen_output_string_protected((string)$file['filesize'] . (string)$file['filesize_units']) ?></td>
                        <td class="downloadFilename fs-sm text-body-secondary"><?= zen_output_string_protected((string)$file['filename']) ?></td>
                        <td class="downloadExpiry text-nowrap fs-sm"><?= !empty($file['unlimited_downloads']) ? TEXT_DOWNLOADS_UNLIMITED : zen_date_short($file['expiry']) ?></td>
                        <td class="downloadCounts text-center fs-sm"><?= !empty($file['unlimited_downloads']) ? TEXT_DOWNLOADS_UNLIMITED_COUNT : (int)$file['download_count'] ?></td>
                        <td class="downloadButton text-end text-nowrap">
                            <?php if (!empty($file['is_downloadable'])) { ?>
                                <a class="btn btn-sm btn-primary"
                                   href="<?= htmlspecialchars((string)(string)$file['link_url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"
                                   download="<?= zen_output_string_protected((string)$file['filename']) ?>">
                                    <i class="ci-download me-1" aria-hidden="true"></i>
                                    <?= zen_output_string_protected(defined('BUTTON_DOWNLOAD_ALT') ? BUTTON_DOWNLOAD_ALT : 'Download') ?>
                                </a>
                            <?php } else { ?>
                                &nbsp;
                            <?php } ?>
                        </td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($show_footer_link_to_my_account)) { ?>
        <p class="fs-sm text-body-secondary mt-3 mb-0">
            <?php printf(FOOTER_DOWNLOAD, '<a href="' . htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '">' . HEADER_TITLE_MY_ACCOUNT . '</a>'); ?>
        </p>
    <?php } ?>
</div>
