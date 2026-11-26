<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_shipping_estimator.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!isset($_SESSION['cart']) || !is_object($_SESSION['cart']) || $_SESSION['cart']->count_contents() === 0) {
    return;
}

$extra = empty($extra) ? '' : ' class="' . zen_output_string_protected((string)$extra) . '"';
$cz8EstShowIn = (string)($show_in ?? FILENAME_SHOPPING_CART);
?>
<div id="shippingEstimatorContent" class="card border rounded-4 p-4">
    <h2 class="h5 mb-3"><?= CART_SHIPPING_OPTIONS ?></h2>

    <?= zen_draw_form('estimator', zen_href_link($cz8EstShowIn . '#seView'), 'post') ?>
    <?php if (function_exists('zen_hide_session_id')) {
        echo zen_hide_session_id();
    } ?>
    <?php if (isset($selected_shipping) && is_array($selected_shipping)) {
        echo zen_draw_hidden_field('scid', $selected_shipping['id']);
    } ?>
    <?= zen_draw_hidden_field('action', 'submit') ?>

    <?php if (!empty($totalsDisplay)) { ?>
        <div class="cartTotalsDisplay alert alert-info rounded-3 fs-sm mb-3"><?= $totalsDisplay ?></div>
    <?php } ?>

    <?php if (zen_is_logged_in() && !zen_in_guest_checkout()) { ?>
        <div class="se-address-container mb-3">
            <?php if (isset($addresses) && is_object($addresses) && $addresses->RecordCount() > 1) { ?>
                <div class="mb-3">
                    <label class="form-label fw-medium" for="seAddressPulldown"><?= CART_SHIPPING_METHOD_ADDRESS ?></label>
                    <?= zen_draw_pull_down_menu('address_id', $addresses_array, $selected_address, 'onchange="return shipincart_submit();" id="seAddressPulldown" class="form-select"') ?>
                </div>
            <?php } ?>
            <div class="se-address bg-body-tertiary rounded-3 p-3 fs-sm">
                <div class="fw-semibold mb-1" id="seShipTo"><?= CART_SHIPPING_METHOD_TO ?></div>
                <address class="mb-0">
                    <?= zen_address_format($order->delivery['format_id'], $order->delivery, true, ' ', '<br>') ?>
                </address>
            </div>
        </div>
    <?php } elseif ($_SESSION['cart']->get_content_type() !== 'virtual') {
        $flag_show_pulldown_states = (zen_config('ACCOUNT_STATE_DRAW_INITIAL_DROPDOWN') === 'true');
    ?>
        <a id="seView"></a>
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-medium" for="country"><?= ENTRY_COUNTRY ?></label>
                <?= zen_get_country_list('zone_country_id', $selected_country, 'id="country" class="form-select"' . ($flag_show_pulldown_states ? ' onchange="update_zone(this.form);"' : '')) ?>
            </div>
            <div class="col-md-6">
                <?php if ($flag_show_pulldown_states) { ?>
                    <label class="form-label fw-medium" for="stateZone" id="zoneLabel"><?= ENTRY_STATE ?></label>
                    <?= zen_draw_pull_down_menu('zone_id', zen_prepare_country_zones_pull_down($selected_country), $state_zone_id, 'id="stateZone" class="form-select"') ?>
                    <span class="alert p-0 mb-0 border-0 text-danger fs-xs"><?= (defined('ENTRY_STATE_TEXT') && !empty(ENTRY_STATE_TEXT) && (int)zen_config('ENTRY_STATE_MIN_LENGTH') > 0) ? ENTRY_STATE_TEXT : '' ?></span>
                    <br class="d-none" id="stBreak">
                <?php } ?>
                <label class="form-label fw-medium" for="state" id="stateLabel"><?= ($state_field_label ?? ($flag_show_pulldown_states ? '' : ENTRY_STATE)) ?></label>
                <?= zen_draw_input_field('state', ($selectedState ?? ''), zen_set_field_length(TABLE_ADDRESS_BOOK, 'entry_state', '40') . ' id="state" class="form-control"') ?>
            </div>
            <?php if (defined('CART_SHIPPING_METHOD_ZIP_REQUIRED') && CART_SHIPPING_METHOD_ZIP_REQUIRED === 'true') { ?>
                <div class="col-md-6">
                    <label class="form-label fw-medium" for="postcode"><?= ENTRY_POST_CODE ?></label>
                    <?= zen_draw_input_field('postcode', ($postcode ?? ''), 'size="7" id="postcode" class="form-control"') ?>
                </div>
            <?php } ?>
        </div>
        <div class="d-flex justify-content-end mb-3">
            <?= zen_image_submit(BUTTON_IMAGE_UPDATE, BUTTON_UPDATE_ALT, 'class="btn btn-outline-primary"') ?>
        </div>
    <?php } ?>
    <?= '</form>' ?>

    <?php if ($_SESSION['cart']->get_content_type() === 'virtual') { ?>
        <div class="alert alert-success rounded-3 mb-0">
            <?= CART_SHIPPING_METHOD_FREE_TEXT . ' ' . CART_SHIPPING_METHOD_ALL_DOWNLOADS ?>
        </div>
    <?php } elseif (!empty($free_shipping) && (int)$free_shipping === 1) { ?>
        <div class="alert alert-success rounded-3 mb-0">
            <?= sprintf(FREE_SHIPPING_DESCRIPTION, $currencies->format(zen_config('MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING_OVER'))) ?>
        </div>
    <?php } else { ?>
        <?php if (!empty($quotes) && is_array($quotes)) { ?>
            <div class="table-responsive">
                <table id="seQuoteResults" class="table table-sm align-middle mb-0">
                    <?php if (!zen_is_logged_in() || zen_in_guest_checkout()) { ?>
                        <tr>
                            <td colspan="2" class="seDisplayedAddressLabel fs-xs text-body-secondary bg-body-tertiary rounded-2 p-2">
                                <?= CART_SHIPPING_QUOTE_CRITERIA ?>
                                <span class="seDisplayedAddressInfo fw-medium">
                                    <?= zen_output_string_protected(trim(
                                        zen_get_zone_name((int)($selected_country ?? 0), (int)($state_zone_id ?? 0), '')
                                        . (($selectedState ?? '') !== '' ? ' ' . $selectedState : '') . ' '
                                        . ($order->delivery['postcode'] ?? '') . ' '
                                        . zen_get_country_name($order->delivery['country_id'] ?? 0)
                                    )) ?>
                                </span>
                            </td>
                        </tr>
                    <?php } ?>
                    <thead>
                        <tr>
                            <th scope="col" id="seProductsHeading" class="fs-sm"><?= CART_SHIPPING_METHOD_TEXT ?></th>
                            <th scope="col" id="seTotalHeading" class="fs-sm text-end"><?= CART_SHIPPING_METHOD_RATES ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quotes as $next_module) {
                            if (empty($next_module['module'])) {
                                continue;
                            }
                            if (!empty($next_module['error'])) {
                        ?>
                            <tr<?= $extra ?>>
                                <td colspan="2" class="text-danger fs-sm">
                                    <?= $next_module['module'] ?>
                                    <?= !empty($next_module['icon']) ? $next_module['icon'] : '' ?>
                                    <?= $next_module['error'] ?>
                                </td>
                            </tr>
                        <?php
                                continue;
                            }
                            if (empty($next_module['methods']) || !is_array($next_module['methods'])) {
                                continue;
                            }
                            foreach ($next_module['methods'] as $next_method) {
                                $thisquoteid = $next_module['id'] . '_' . $next_method['id'];
                                $extra_class = (($selected_shipping['id'] ?? '') === $thisquoteid) ? 'fw-semibold text-primary' : '';
                        ?>
                            <tr<?= $extra ?>>
                                <td class="<?= $extra_class ?>"><?= $next_module['module'] ?> (<?= $next_method['title'] ?>)</td>
                                <td class="cartTotalDisplay text-end <?= $extra_class ?>"><?= $currencies->format(zen_add_tax($next_method['cost'], $next_module['tax'] ?? 0)) ?></td>
                            </tr>
                        <?php
                            }
                        } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>

        <?php if (empty($quotes)) { ?>
            <div id="noShippingAvailable" class="alert alert-warning rounded-3 mb-0">
                <?= TEXT_NO_SHIPPING_AVAILABLE_ESTIMATOR ?>
            </div>
        <?php } ?>
    <?php } ?>
</div>
