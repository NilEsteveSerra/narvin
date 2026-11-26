<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_categories_tabs.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

include DIR_WS_MODULES . zen_get_module_directory(FILENAME_CATEGORIES_TABS);

if ((int)($tplSetting->CATEGORIES_TABS_STATUS ?? 0) !== 1 || (empty($links_list) && empty($links_list_by_category))) {
    return;
}

$cz8Tabs = $links_list_by_category ?? $links_list ?? [];
?>
<nav id="navCatTabsWrapper" class="container py-2" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_ALL_CATEGORIES') ? TEXT_CZ8_ALL_CATEGORIES : 'Categories') ?>">
    <div id="navCatTabs">
        <ul class="nav nav-pills flex-wrap gap-2 mb-0">
            <?php foreach ($cz8Tabs as $link_val) { ?>
            <li class="nav-item"><?= $link_val ?></li>
            <?php } ?>
        </ul>
    </div>
</nav>
