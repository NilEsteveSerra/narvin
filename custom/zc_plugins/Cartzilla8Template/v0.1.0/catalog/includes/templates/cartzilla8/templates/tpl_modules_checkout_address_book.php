<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_checkout_address_book.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory('checkout_address_book.php');
?>
<div class="d-flex flex-column gap-3">
    <?php foreach (($addresses ?? []) as $address) {
        $selected = ($address['address_book_id'] == ($_SESSION['sendto'] ?? null));
        if (($current_page_base ?? '') === FILENAME_CHECKOUT_PAYMENT_ADDRESS) {
            $selected = ($address['address_book_id'] == ($_SESSION['billto'] ?? null));
        }
        $radioId = 'name-' . (int)$address['address_book_id'];
    ?>
        <div<?= $selected ? ' id="defaultSelected"' : '' ?> class="border rounded-3 p-3 <?= $selected ? 'moduleRowSelected border-primary bg-primary-subtle bg-opacity-10' : 'moduleRow' ?>">
            <div class="form-check mb-2">
                <?= zen_draw_radio_field('address', $address['address_book_id'], $selected, 'id="' . $radioId . '" class="form-check-input"') ?>
                <label class="form-check-label fw-semibold" for="<?= $radioId ?>">
                    <?= zen_output_string_protected($address['firstname'] . ' ' . $address['lastname']) ?>
                </label>
            </div>
            <address class="fs-sm text-body-secondary mb-0 ps-4">
                <?= zen_address_format(zen_get_address_format_id((int)$address['country_id']), $address['address'], true, ' ', '<br>') ?>
            </address>
        </div>
    <?php } ?>
</div>
