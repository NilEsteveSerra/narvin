<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - tpl_box_default_single.php
 */

$safeTitle = zen_output_string_protected((string)($title ?? ''));
$boxHeading = $safeTitle;
if (!empty($title_link)) {
    $boxHeading = '<a class="text-body-emphasis text-decoration-none d-flex align-items-center justify-content-between" href="' . htmlspecialchars((string)zen_href_link($title_link), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '"><span>' . $safeTitle . '</span>' . (defined('BOX_HEADING_LINKS') ? '<span class="fs-xs fw-normal text-primary">' . BOX_HEADING_LINKS . '</span>' : '') . '</a>';
}
$domBoxId = str_replace('_', '-', (string)($box_id ?? 'sidebox'));
?>
<div class="w-100 border rounded p-3 p-xl-4 mb-3 mb-xl-4 cz8-filter-box singleBoxContainer" id="<?= zen_output_string_protected($domBoxId) ?>">
    <h3 class="h6 mb-3 singleBoxHeading" id="<?= zen_output_string_protected($domBoxId . 'Heading') ?>"><?= $boxHeading ?></h3>
    <div class="fs-sm"><?= $content ?></div>
</div>
