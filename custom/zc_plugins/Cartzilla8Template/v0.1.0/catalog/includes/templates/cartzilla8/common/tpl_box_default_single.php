<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - tpl_box_default_single.php
 */

$boxHeading = $title;
if (!empty($title_link)) {
    $boxHeading = '<a class="text-body-emphasis text-decoration-none" href="' . zen_href_link($title_link) . '">' . $title . (defined('BOX_HEADING_LINKS') ? BOX_HEADING_LINKS : '') . '</a>';
}
$domBoxId = str_replace('_', '-', (string)$box_id);
?>
<div class="w-100 border rounded p-3 p-xl-4 mb-3 mb-xl-4 cz8-filter-box singleBoxContainer" id="<?= zen_output_string_protected($domBoxId) ?>">
    <h3 class="h6 mb-3 singleBoxHeading" id="<?= zen_output_string_protected($domBoxId . 'Heading') ?>"><?= $boxHeading ?></h3>
    <div class="fs-sm"><?= $content ?></div>
</div>
