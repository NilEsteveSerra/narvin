<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_category_icon_display.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory(FILENAME_CATEGORY_ICON_DISPLAY);

$cz8Align = (string)($align ?? 'left');
$cz8AlignClass = match ($cz8Align) {
    'center' => 'justify-content-center',
    'right' => 'justify-content-end',
    default => 'justify-content-start',
};
$cz8Cpath = (string)($_GET['cPath'] ?? '');
$cz8Href = zen_href_link(FILENAME_DEFAULT, $cz8Cpath !== '' ? 'cPath=' . $cz8Cpath : '', 'NONSSL');
?>
<div id="categoryIcon" class="categoryIcon d-flex <?= zen_output_string_protected($cz8AlignClass) ?> mb-3">
    <a href="<?= htmlspecialchars((string)$cz8Href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"
       class="d-inline-flex align-items-center gap-2 border rounded-pill px-3 py-1 bg-body-tertiary text-body-emphasis text-decoration-none fs-sm">
        <?= (string)($category_icon_display_image ?? '') ?>
        <span><?= zen_output_string_protected((string)($category_icon_display_name ?? '')) ?></span>
    </a>
</div>
