<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_checkout_shipping_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8TemplateBase = dirname(__DIR__) . '/';
$cz8CheckoutStep = 'shipping';
$show_contact_us_instead_of_continue = $show_contact_us_instead_of_continue ?? false;
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="checkoutShipping">
    <?php require $cz8TemplateBase . 'partials/checkout_steps.php'; ?>

    <?= zen_draw_form('checkout_address', zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL')) . zen_draw_hidden_field('action', 'process') ?>
    <?php if (function_exists('zen_hide_session_id')) {
        echo zen_hide_session_id();
    } ?>

    <h1 id="checkoutShippingHeading" class="h2 mb-4"><?= HEADING_TITLE ?></h1>

    <?php if (isset($messageStack) && is_object($messageStack) && $messageStack->size('checkout_shipping') > 0) { ?>
        <div class="mb-3"><?= $messageStack->output('checkout_shipping') ?></div>
    <?php } ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="card border rounded-4 p-4 mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 id="checkoutShippingHeadingAddress" class="h5 mb-0"><?= TITLE_SHIPPING_ADDRESS ?></h2>
                    <?php if (!empty($displayAddressEdit)) { ?>
                        <div class="buttonRow">
                            <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars((string)(string)$editShippingButtonLink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <i class="ci-edit me-1" aria-hidden="true"></i>
                                <?= zen_output_string_protected(defined('BUTTON_CHANGE_ADDRESS_ALT') ? BUTTON_CHANGE_ADDRESS_ALT : 'Change Address') ?>
                            </a>
                        </div>
                    <?php } ?>
                </div>
                <div id="checkoutShipto" class="bg-body-tertiary rounded-3 p-3 mb-2">
                    <address class="mb-0 fs-sm"><?= zen_address_label($_SESSION['customer_id'], $_SESSION['sendto'], true, ' ', '<br>') ?></address>
                </div>
                <p class="fs-xs text-body-secondary mb-0"><?= TEXT_CHOOSE_SHIPPING_DESTINATION ?></p>
            </div>

            <div class="card border rounded-4 p-4 mb-4">
                <?php if (zen_count_shipping_modules() > 0) { ?>
                    <h2 id="checkoutShippingHeadingMethod" class="h5 mb-2"><?= HEADING_SHIPPING_METHOD ?></h2>
                    <?php if (isset($quotes) && is_array($quotes) && count($quotes) > 1 && count($quotes[0] ?? []) > 1) { ?>
                        <p id="checkoutShippingContentChoose" class="fs-sm text-body-secondary mb-3"><?= TEXT_CHOOSE_SHIPPING_METHOD ?></p>
                    <?php } elseif (empty($free_shipping)) { ?>
                        <p id="checkoutShippingContentChoose" class="fs-sm text-body-secondary mb-3"><?= TEXT_ENTER_SHIPPING_INFORMATION ?></p>
                    <?php } ?>

                    <?php if (!empty($free_shipping)) { ?>
                        <div id="freeShip" class="alert alert-success rounded-3 mb-2 fw-semibold">
                            <?= FREE_SHIPPING_TITLE . (isset($quotes[0]['icon']) ? '&nbsp;' . $quotes[0]['icon'] : '') ?>
                        </div>
                        <div id="defaultSelected" class="fs-sm text-body-secondary">
                            <?= sprintf(FREE_SHIPPING_DESCRIPTION, $currencies->format(zen_config('MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING_OVER'))) . zen_draw_hidden_field('shipping', 'free_free') ?>
                        </div>
                    <?php } else {
                        $radio_buttons = 0;
                        $n = is_array($quotes ?? null) ? count($quotes) : 0;
                        for ($i = 0; $i < $n; $i++) {
                            if (empty($quotes[$i]['module'])) {
                                continue;
                            }
                    ?>
                        <fieldset class="border rounded-3 p-3 mb-3">
                            <legend class="float-none w-auto px-2 fs-sm fw-semibold mb-2">
                                <?= $quotes[$i]['module'] ?><?= !empty($quotes[$i]['icon']) ? '&nbsp;' . $quotes[$i]['icon'] : '' ?>
                            </legend>
                            <?php if (isset($quotes[$i]['error'])) { ?>
                                <div class="text-danger fs-sm"><?= $quotes[$i]['error'] ?></div>
                            <?php } else {
                                $n2 = is_array($quotes[$i]['methods'] ?? null) ? count($quotes[$i]['methods']) : 0;
                                for ($j = 0; $j < $n2; $j++) {
                                    $methodId = (string)$quotes[$i]['methods'][$j]['id'];
                                    $shipVal = $quotes[$i]['id'] . '_' . $methodId;
                                    $shipInputId = 'ship-' . $quotes[$i]['id'] . '-' . str_replace(' ', '-', $methodId);
                                    $checked = isset($_SESSION['shipping']['id']) && ($shipVal === $_SESSION['shipping']['id']);
                                    $costHtml = $currencies->format(zen_add_tax($quotes[$i]['methods'][$j]['cost'], $quotes[$i]['tax'] ?? 0));
                            ?>
                                <div class="d-flex align-items-center justify-content-between py-2<?= $j > 0 ? ' border-top' : '' ?>">
                                    <div class="form-check mb-0">
                                        <?= zen_draw_radio_field('shipping', $shipVal, $checked, 'id="' . zen_output_string_protected($shipInputId) . '" class="form-check-input"') ?>
                                        <label for="<?= zen_output_string_protected($shipInputId) ?>" class="form-check-label checkboxLabel">
                                            <?= $quotes[$i]['methods'][$j]['title'] ?>
                                        </label>
                                    </div>
                                    <div class="fw-semibold text-nowrap ms-3">
                                        <?= $costHtml ?>
                                        <?php if ($n <= 1 && $n2 <= 1) {
                                            echo zen_draw_hidden_field('shipping', $shipVal);
                                        } ?>
                                    </div>
                                </div>
                            <?php
                                    $radio_buttons++;
                                }
                            } ?>
                        </fieldset>
                    <?php
                        }
                    } ?>
                <?php } else { ?>
                    <h2 id="checkoutShippingHeadingMethod" class="h5 mb-2"><?= TITLE_NO_SHIPPING_AVAILABLE ?></h2>
                    <div id="checkoutShippingContentChoose" class="alert alert-warning rounded-3 mb-0"><?= TEXT_NO_SHIPPING_AVAILABLE ?></div>
                <?php } ?>
            </div>

            <div class="card border rounded-4 p-4">
                <fieldset class="shipping border-0 p-0 m-0" id="comments">
                    <legend class="h5 mb-3 w-auto"><?= HEADING_ORDER_COMMENTS ?></legend>
                    <?= zen_draw_textarea_field('comments', '45', '3', (string)($comments ?? ''), 'class="form-control" rows="3" aria-label="' . zen_output_string_protected(HEADING_ORDER_COMMENTS) . '"') ?>
                </fieldset>
            </div>
        </div>

        <aside class="col-lg-4">
            <div class="bg-body-tertiary rounded-4 p-4 sticky-top" style="top: 5.5rem;">
                <?php if (empty($show_contact_us_instead_of_continue) || zen_count_shipping_modules() > 0) { ?>
                    <h2 class="h6 mb-2"><?= TITLE_CONTINUE_CHECKOUT_PROCEDURE ?></h2>
                    <p class="fs-sm text-body-secondary mb-4"><?= TEXT_CONTINUE_CHECKOUT_PROCEDURE ?></p>
                    <div class="d-grid">
                        <?= zen_image_submit(BUTTON_IMAGE_CONTINUE_CHECKOUT, BUTTON_CONTINUE_ALT, 'class="btn btn-lg btn-primary w-100"') ?>
                    </div>
                <?php } else { ?>
                    <h2 class="h6 mb-2"><?= TITLE_NO_SHIPPING_AVAILABLE ?></h2>
                    <p class="fs-sm text-body-secondary mb-4"><?= TEXT_NO_SHIPPING_AVAILABLE ?></p>
                    <div class="d-grid">
                        <a class="btn btn-lg btn-outline-primary w-100" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CONTACT_US, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" id="linkContactUs">
                            <?= zen_output_string_protected(defined('BUTTON_CONTACT_US_TEXT') ? BUTTON_CONTACT_US_TEXT : 'Contact Us') ?>
                        </a>
                    </div>
                <?php } ?>
            </div>
        </aside>
    </div>

    <?= '</form>' ?>
</div>
