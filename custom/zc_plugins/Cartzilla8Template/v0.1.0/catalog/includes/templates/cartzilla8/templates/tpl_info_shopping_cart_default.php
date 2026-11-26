<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_info_shopping_cart_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$closeLabel = strip_tags((string)(defined('TEXT_CURRENT_CLOSE_WINDOW') ? TEXT_CURRENT_CLOSE_WINDOW : (defined('TEXT_CZ8_CLOSE_WINDOW') ? TEXT_CZ8_CLOSE_WINDOW : 'Close Window')));
?>
<div class="centerColumn container py-4" id="shoppingCartInfo">
    <div class="card border rounded-4 p-4">
        <div class="d-flex align-items-center justify-content-between gap-3 border-bottom pb-3 mb-4">
            <h1 id="shoppingCartInfoHeading" class="h4 mb-0"><?= zen_output_string_protected(strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Visitors Cart / Members Cart'))) ?></h1>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>

        <div class="vstack gap-3 mb-4">
            <div>
                <h2 id="shoppingCartInfoSubHeading1" class="h6 fw-semibold mb-1"><?= zen_output_string_protected(strip_tags((string)(defined('SUB_HEADING_TITLE_1') ? SUB_HEADING_TITLE_1 : ''))) ?></h2>
                <p id="shoppingCartInfoContent1" class="content fs-sm text-body-secondary mb-0"><?= (string)(defined('SUB_HEADING_TEXT_1') ? SUB_HEADING_TEXT_1 : '') ?></p>
            </div>
            <div>
                <h2 id="shoppingCartInfoSubHeading2" class="h6 fw-semibold mb-1"><?= zen_output_string_protected(strip_tags((string)(defined('SUB_HEADING_TITLE_2') ? SUB_HEADING_TITLE_2 : ''))) ?></h2>
                <p id="shoppingCartInfoContent2" class="content fs-sm text-body-secondary mb-0"><?= (string)(defined('SUB_HEADING_TEXT_2') ? SUB_HEADING_TEXT_2 : '') ?></p>
            </div>
            <div>
                <h2 id="shoppingCartInfoSubHeading3" class="h6 fw-semibold mb-1"><?= zen_output_string_protected(strip_tags((string)(defined('SUB_HEADING_TITLE_3') ? SUB_HEADING_TITLE_3 : ''))) ?></h2>
                <p id="shoppingCartInfoContent3" class="content fs-sm text-body-secondary mb-0"><?= (string)(defined('SUB_HEADING_TEXT_3') ? SUB_HEADING_TEXT_3 : '') ?></p>
            </div>
        </div>

        <div class="text-end">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>
    </div>
</div>
