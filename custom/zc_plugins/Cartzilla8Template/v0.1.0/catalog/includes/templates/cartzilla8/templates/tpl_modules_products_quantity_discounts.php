<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_products_quantity_discounts.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$taxRate = (isset($products_tax_class_id) && function_exists('zen_get_tax_rate'))
    ? zen_get_tax_rate($products_tax_class_id)
    : 0;
$colCount = max(1, (int)($columnCount ?? 1));
$discRowLimit = max(1, (int)($discount_col_cnt ?? $colCount));
$discList = isset($quantityDiscounts) && is_array($quantityDiscounts) ? $quantityDiscounts : [];
$pidCurrent = (int)($products_id_current ?? ($_GET['products_id'] ?? 0));
?>
<div id="productQuantityDiscounts" class="mb-4">
    <?php if (!empty($zc_hidden_discounts_on)) { ?>
        <div class="card border rounded-3 overflow-hidden">
            <div class="table-responsive">
                <table id="quantityDiscountsDetails" class="table table-sm table-bordered align-middle text-center mb-0">
                    <thead>
                        <tr>
                            <th><?= zen_output_string_protected(defined('TEXT_HEADER_DISCOUNTS_OFF') ? TEXT_HEADER_DISCOUNTS_OFF : 'Quantity Discounts') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= (string)($zc_hidden_discounts_text ?? '') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    <?php } else {
        $discountHeading = match ((string)($products_discount_type ?? '1')) {
            '1' => defined('TEXT_HEADER_DISCOUNT_PRICES_PERCENTAGE') ? TEXT_HEADER_DISCOUNT_PRICES_PERCENTAGE : 'Qty Discount Price',
            '2' => defined('TEXT_HEADER_DISCOUNT_PRICES_ACTUAL_PRICE') ? TEXT_HEADER_DISCOUNT_PRICES_ACTUAL_PRICE : 'Qty Discount Price',
            '3' => defined('TEXT_HEADER_DISCOUNT_PRICES_AMOUNT_OFF') ? TEXT_HEADER_DISCOUNT_PRICES_AMOUNT_OFF : 'Qty Discount Amount Off',
            default => defined('TEXT_CZ8_QTY_DISCOUNTS') ? TEXT_CZ8_QTY_DISCOUNTS : 'Quantity discounts',
        };
        $disc_cnt = 0;
        $totalDiscounts = count($discList);
    ?>
        <div class="card border rounded-3 overflow-hidden">
            <div class="table-responsive">
                <table id="quantityDiscountsDetails" class="table table-sm table-bordered table-striped align-middle text-center mb-0 fs-sm">
                    <thead class="table-light">
                        <tr>
                            <th colspan="<?= $colCount + 1 ?>"><?= zen_output_string_protected(strip_tags((string)$discountHeading)) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= zen_output_string_protected((string)($show_qty ?? '')) ?></div>
                                <div class="text-body-secondary"><?= $currencies->display_price($show_price ?? 0, $taxRate) ?></div>
                            </td>
                            <?php
                            $iter = 0;
                            foreach ($discList as $quantityDiscount) {
                                $iter++;
                            ?>
                                <td>
                                    <div class="fw-semibold"><?= zen_output_string_protected((string)($quantityDiscount['show_qty'] ?? '')) ?></div>
                                    <div class="text-primary fw-semibold"><?= $currencies->display_price($quantityDiscount['discounted_price'] ?? 0, $taxRate) ?></div>
                                </td>
                            <?php
                                $disc_cnt++;
                                if ($disc_cnt >= $discRowLimit && $iter < $totalDiscounts) {
                                    $disc_cnt = 0;
                                    echo '</tr><tr>';
                                }
                            }
                            if ($disc_cnt < $colCount) {
                                $remaining = ($colCount + 1) - ($disc_cnt + 1);
                                if ($remaining > 0) {
                                    echo '<td colspan="' . $remaining . '">&nbsp;</td>';
                                }
                            }
                            ?>
                        </tr>
                    </tbody>
                    <?php if ($pidCurrent > 0 && function_exists('zen_has_product_attributes') && zen_has_product_attributes($pidCurrent)) { ?>
                        <tfoot>
                            <tr>
                                <td colspan="<?= $colCount + 1 ?>" class="fs-xs text-body-secondary">
                                    <?= (string)(defined('TEXT_FOOTER_DISCOUNT_QUANTITIES') ? TEXT_FOOTER_DISCOUNT_QUANTITIES : '') ?>
                                </td>
                            </tr>
                        </tfoot>
                    <?php } ?>
                </table>
            </div>
        </div>
    <?php } ?>
</div>
