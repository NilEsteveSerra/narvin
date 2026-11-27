<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - offcanvas_categories.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8CatRows = [];
if (isset($db) && is_object($db) && method_exists($db, 'bindVars') && defined('TABLE_CATEGORIES')) {
    $langId = (int)($_SESSION['languages_id'] ?? 1);
    $sql = 'SELECT c.categories_id, c.parent_id, cd.categories_name '
        . 'FROM ' . TABLE_CATEGORIES . ' c '
        . 'INNER JOIN ' . TABLE_CATEGORIES_DESCRIPTION . ' cd '
        . '  ON cd.categories_id = c.categories_id AND cd.language_id = :langId: '
        . 'WHERE c.categories_status = 1 '
        . 'ORDER BY c.parent_id ASC, c.sort_order ASC, cd.categories_name ASC';
    $sql = $db->bindVars($sql, ':langId:', $langId, 'integer');
    $res = $db->Execute($sql);
    if ($res !== false) {
        foreach ($res as $row) {
            $cz8CatRows[] = $row;
        }
    }
}

$cz8TopCats = [];
$cz8ChildCats = [];
foreach ($cz8CatRows as $row) {
    $cid = (int)$row['categories_id'];
    $pid = (int)$row['parent_id'];
    if ($pid === 0) {
        $cz8TopCats[$cid] = (string)$row['categories_name'];
    } else {
        $cz8ChildCats[$pid][] = ['id' => $cid, 'name' => (string)$row['categories_name']];
    }
}
?>
<div class="offcanvas offcanvas-start" id="cz8CategoriesOffcanvas" tabindex="-1" aria-labelledby="cz8CategoriesOffcanvasLabel">
    <div class="offcanvas-header py-3">
        <h5 class="offcanvas-title" id="cz8CategoriesOffcanvasLabel"><?= zen_output_string_protected(defined('TEXT_CZ8_BROWSE_CATEGORIES') ? TEXT_CZ8_BROWSE_CATEGORIES : 'Browse categories') ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_CLOSE') ? TEXT_CZ8_CLOSE : 'Close') ?>"></button>
    </div>
    <div class="offcanvas-body pt-0">
        <div class="accordion accordion-alt-icon" id="cz8CategoriesAccordion">
            <?php foreach ($cz8TopCats as $cid => $cname) {
                $children = $cz8ChildCats[$cid] ?? [];
                $collapseId = 'cz8CatCollapse' . $cid;
            ?>
            <div class="accordion-item border-bottom">
                <?php if ($children !== []) { ?>
                <h6 class="accordion-header">
                    <button type="button" class="accordion-button collapsed py-3" data-bs-toggle="collapse" data-bs-target="#<?= $collapseId ?>" aria-expanded="false" aria-controls="<?= $collapseId ?>">
                        <span class="me-2"><?= zen_output_string_protected($cname) ?></span>
                    </button>
                </h6>
                <div class="accordion-collapse collapse" id="<?= $collapseId ?>" data-bs-parent="#cz8CategoriesAccordion">
                    <div class="accordion-body pt-0 pb-3">
                        <ul class="nav flex-column gap-2 fs-sm">
                            <li>
                                <a class="nav-link fw-semibold p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cid), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <?= zen_output_string_protected($cname) ?>
                                </a>
                            </li>
                            <?php foreach ($children as $child) { ?>
                            <li>
                                <a class="nav-link p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cid . '_' . $child['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <?= zen_output_string_protected($child['name']) ?>
                                </a>
                            </li>
                            <?php } ?>
                        </ul>
                    </div>
                </div>
                <?php } else { ?>
                <div class="py-3">
                    <a class="d-flex align-items-center justify-content-between fw-medium text-body-emphasis text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cid), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <span><?= zen_output_string_protected($cname) ?></span>
                        <i class="ci-chevron-right fs-sm"></i>
                    </a>
                </div>
                <?php } ?>
            </div>
            <?php } ?>
        </div>
    </div>
</div>
