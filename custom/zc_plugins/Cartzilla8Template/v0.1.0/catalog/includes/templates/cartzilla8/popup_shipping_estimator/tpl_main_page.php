<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Popup Template - popup_shipping_estimator/tpl_main_page.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$closeLabel = strip_tags((string)(defined('TEXT_CURRENT_CLOSE_WINDOW') ? TEXT_CURRENT_CLOSE_WINDOW : (defined('TEXT_CZ8_CLOSE_WINDOW') ? TEXT_CZ8_CLOSE_WINDOW : 'Close window')));
?>
<body id="popupShippingEstimator" class="bg-body text-body p-3 p-md-4 tpl_cartzilla8">
<main class="container">
    <div class="card border rounded-4 shadow-sm p-4 shippingEstimatorWrapper">
        <div class="d-flex justify-content-end mb-3">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>

        <?php require DIR_WS_MODULES . zen_get_module_directory('shipping_estimator.php'); ?>

        <div class="d-flex justify-content-end mt-3">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>
    </div>
</main>
</body>
