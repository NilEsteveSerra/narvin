<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Popup Template - popup_cvv_help/tpl_main_page.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$closeLabel = strip_tags((string)(defined('TEXT_CLOSE_CVV_WINDOW') ? TEXT_CLOSE_CVV_WINDOW : (defined('TEXT_CZ8_CLOSE_WINDOW') ? TEXT_CZ8_CLOSE_WINDOW : 'Close window')));
?>
<body id="popupCVVHelp" class="bg-body text-body p-3 p-md-4 tpl_cartzilla8">
<main class="container">
    <div class="card border rounded-4 shadow-sm p-4">
        <div class="d-flex align-items-center justify-content-between gap-3 border-bottom pb-3 mb-3">
            <h1 class="h5 mb-0"><?= zen_output_string_protected(strip_tags(defined('HEADING_CVV') ? HEADING_CVV : 'CVV Help')) ?></h1>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>

        <div class="fs-sm mb-3"><?= (string)(defined('TEXT_CVV_HELP1') ? TEXT_CVV_HELP1 : '') ?></div>
        <div class="fs-sm text-body-secondary mb-4"><?= (string)(defined('TEXT_CVV_HELP2') ? TEXT_CVV_HELP2 : '') ?></div>

        <div class="text-end">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>
    </div>
</main>
</body>
