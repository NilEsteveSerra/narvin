<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_products_next_previous.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$foundCount = (int)($products_found_count ?? 0);
if ($foundCount <= 1) {
    return;
}

$pos = (int)($position ?? 0);
$cnt = (int)($counter ?? $foundCount);
$pathParam = 'cPath=' . ($cPath ?? '');
$prevId = (int)($previous ?? 0);
$nextId = (int)($next_item ?? 0);
$prevLabel = defined('BUTTON_PREVIOUS_ALT') ? BUTTON_PREVIOUS_ALT : 'Previous';
$nextLabel = defined('BUTTON_NEXT_ALT') ? BUTTON_NEXT_ALT : 'Next';
$returnLabel = defined('BUTTON_RETURN_TO_PROD_LIST_ALT') ? BUTTON_RETURN_TO_PROD_LIST_ALT : 'Product List';
?>
<div class="navNextPrevWrapper d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 mb-3 border-bottom">
    <p class="navNextPrevCounter fs-sm text-body-secondary mb-0">
        <?= zen_output_string_protected((defined('PREV_NEXT_PRODUCT') ? PREV_NEXT_PRODUCT : 'Product ') . ($pos + 1) . '/' . $cnt) ?>
    </p>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($prevId > 0) { ?>
            <div class="navNextPrevList">
                <a class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                   href="<?= htmlspecialchars((string)zen_href_link(zen_get_info_page($prevId), $pathParam . '&products_id=' . $prevId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <i class="ci-chevron-left" aria-hidden="true"></i>
                    <span><?= zen_output_string_protected($prevLabel) ?></span>
                </a>
            </div>
        <?php } ?>

        <div class="navNextPrevList">
            <a class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
               href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, $pathParam), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                <i class="ci-grid" aria-hidden="true"></i>
                <span><?= zen_output_string_protected($returnLabel) ?></span>
            </a>
        </div>

        <?php if ($nextId > 0) { ?>
            <div class="navNextPrevList">
                <a class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1"
                   href="<?= htmlspecialchars((string)zen_href_link(zen_get_info_page($nextId), $pathParam . '&products_id=' . $nextId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <span><?= zen_output_string_protected($nextLabel) ?></span>
                    <i class="ci-chevron-right" aria-hidden="true"></i>
                </a>
            </div>
        <?php } ?>
    </div>
</div>
