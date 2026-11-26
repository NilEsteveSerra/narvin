<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - quick_view_modal.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}
?>
<div class="modal fade" id="cz8QuickViewModal" tabindex="-1" aria-labelledby="cz8QuickViewTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_CLOSE') ? TEXT_CZ8_CLOSE : 'Close') ?>"></button>
            </div>
            <div class="modal-body pt-0 pb-4 px-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-5 text-center">
                        <img src="" alt="" class="img-fluid rounded bg-body-tertiary p-3 cz8-product-thumb d-none" data-cz8-qv-image>
                    </div>
                    <div class="col-md-7">
                        <div class="fs-xs text-body-secondary mb-1" data-cz8-qv-model></div>
                        <h3 class="h5 mb-2" id="cz8QuickViewTitle" data-cz8-qv-title></h3>
                        <span class="badge mb-3" data-cz8-qv-stock></span>
                        <div class="h4 mb-3" data-cz8-qv-price></div>
                        <p class="fs-sm text-body-secondary mb-4" data-cz8-qv-description></p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="#" class="btn btn-primary" data-cz8-qv-add-btn>
                                <?= zen_output_string_protected(defined('TEXT_CZ8_ADD_TO_CART') ? TEXT_CZ8_ADD_TO_CART : 'Add to cart') ?>
                            </a>
                            <a href="#" class="btn btn-outline-secondary" data-cz8-qv-link>
                                <?= zen_output_string_protected(defined('TEXT_CZ8_VIEW_PRODUCT') ? TEXT_CZ8_VIEW_PRODUCT : 'View full details') ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
