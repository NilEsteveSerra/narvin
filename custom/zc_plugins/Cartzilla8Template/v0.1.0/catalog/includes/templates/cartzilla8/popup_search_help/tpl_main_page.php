<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Popup Template - popup_search_help/tpl_main_page.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$closeLabel = strip_tags((string)(defined('TEXT_CURRENT_CLOSE_WINDOW') ? TEXT_CURRENT_CLOSE_WINDOW : (defined('TEXT_CZ8_CLOSE_WINDOW') ? TEXT_CZ8_CLOSE_WINDOW : 'Close window')));
?>
<body id="popupSearchHelp" class="bg-body text-body p-3 p-md-4 tpl_cartzilla8">
<main class="container">
    <div class="card border rounded-4 shadow-sm p-4">
        <div class="d-flex align-items-center justify-content-between gap-3 border-bottom pb-3 mb-3">
            <h1 class="h5 mb-0"><?= zen_output_string_protected(strip_tags(defined('HEADING_TITLE') ? HEADING_TITLE : 'Search Help')) ?></h1>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>

        <div class="fs-sm mb-4"><?= (string)(defined('TEXT_SEARCH_HELP') ? TEXT_SEARCH_HELP : '') ?></div>

        <div class="text-end">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>
    </div>
</main>
</body>
