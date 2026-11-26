<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Popup Template - popup_attributes_qty_prices/tpl_main_page.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$pid = (int)($_GET['products_id'] ?? 0);
$langId = (int)($_SESSION['languages_id'] ?? 1);
$taxClassId = (int)($_GET['products_tax_class_id'] ?? 0);
$taxRate = function_exists('zen_get_tax_rate') ? zen_get_tax_rate($taxClassId) : 0;
$closeLabel = strip_tags((string)(defined('TEXT_CURRENT_CLOSE_WINDOW') ? TEXT_CURRENT_CLOSE_WINDOW : (defined('TEXT_CZ8_CLOSE_WINDOW') ? TEXT_CZ8_CLOSE_WINDOW : 'Close window')));
$optionsOrderBy = zen_config('PRODUCTS_OPTIONS_SORT_ORDER') === '0'
    ? " ORDER BY LPAD(popt.products_options_sort_order,11,'0')"
    : ' ORDER BY popt.products_options_name';
$valuesOrderBy = zen_config('PRODUCTS_OPTIONS_SORT_BY_PRICE') === '1'
    ? " ORDER BY LPAD(pa.products_options_sort_order,11,'0'), pov.products_options_values_name"
    : " ORDER BY LPAD(pa.products_options_sort_order,11,'0'), pa.options_values_price";

$renderAttrPriceTables = static function (string $fieldName) use ($db, $pid, $langId, $optionsOrderBy, $valuesOrderBy, $currencies, $taxRate): array {
    $tablesHtml = [];
    $hasOneTime = false;

    $optSql = "SELECT DISTINCT popt.products_options_id, popt.products_options_name, popt.products_options_sort_order
               FROM " . TABLE_PRODUCTS_OPTIONS . " popt, " . TABLE_PRODUCTS_ATTRIBUTES . " patrib
               WHERE patrib.products_id = :productsID:
               AND patrib.options_id = popt.products_options_id
               AND popt.language_id = :langID:" . $optionsOrderBy;
    $optSql = $db->bindVars($optSql, ':productsID:', $pid, 'integer');
    $optSql = $db->bindVars($optSql, ':langID:', $langId, 'integer');
    $optRes = $db->Execute($optSql);

    while ($optRes && !$optRes->EOF) {
        $optId = (int)($optRes->fields['products_options_id'] ?? 0);
        $optName = (string)($optRes->fields['products_options_name'] ?? '');

        $valSql = "SELECT pov.products_options_values_id, pov.products_options_values_name, pa.*
                   FROM " . TABLE_PRODUCTS_ATTRIBUTES . " pa, " . TABLE_PRODUCTS_OPTIONS_VALUES . " pov
                   WHERE pa.products_id = :productsID:
                   AND pa.options_id = :optionsID:
                   AND pa.options_values_id = pov.products_options_values_id
                   AND pov.language_id = :langID:" . $valuesOrderBy;
        $valSql = $db->bindVars($valSql, ':productsID:', $pid, 'integer');
        $valSql = $db->bindVars($valSql, ':optionsID:', $optId, 'integer');
        $valSql = $db->bindVars($valSql, ':langID:', $langId, 'integer');
        $valRes = $db->Execute($valSql);

        while ($valRes && !$valRes->EOF) {
            if (!empty($valRes->fields['attributes_qty_prices_onetime'])) {
                $hasOneTime = true;
            }
            $rawSpec = trim((string)($valRes->fields[$fieldName] ?? ''));
            if ($rawSpec !== '') {
                $costPairs = preg_split('/[:,]/', $rawSpec) ?: [];
                $size = count($costPairs);
                $qtyCells = '';
                $priceCells = '';
                $cntCols = 0;

                for ($i = 0; $i + 1 < $size; $i += 2) {
                    if ($fieldName === 'attributes_qty_prices_onetime') {
                        $dispQty = (string)$costPairs[$i];
                    } else {
                        $prevQty = $i >= 2 ? (int)$costPairs[$i - 2] : 0;
                        $currQty = (int)$costPairs[$i];
                        if ($i + 2 >= $size) {
                            $dispQty = ($i >= 2 ? ($prevQty + 1) : max(1, $currQty)) . '+';
                        } elseif ($i <= 1 && $currQty === 1) {
                            $dispQty = '1';
                        } elseif ($i <= 1) {
                            $dispQty = '1-' . $currQty;
                        } elseif ($prevQty + 1 !== $currQty) {
                            $dispQty = ($prevQty + 1) . '-' . $currQty;
                        } else {
                            $dispQty = (string)$currQty;
                        }
                    }

                    $qtyCells .= '<td>' . zen_output_string_protected($dispQty) . '</td>';
                    $priceCells .= '<td class="fw-semibold text-primary">' . $currencies->display_price((float)$costPairs[$i + 1], $taxRate) . '</td>';
                    $cntCols++;
                }

                if ($cntCols > 0) {
                    $valName = (string)($valRes->fields['products_options_values_name'] ?? '');
                    $qtyLabel = defined('TABLE_ATTRIBUTES_QTY_PRICE_QTY') ? TABLE_ATTRIBUTES_QTY_PRICE_QTY : 'Qty';
                    $priceLabel = defined('TABLE_ATTRIBUTES_QTY_PRICE_PRICE') ? TABLE_ATTRIBUTES_QTY_PRICE_PRICE : 'Price';
                    $tablesHtml[] = '<div class="table-responsive mb-3">'
                        . '<table class="table table-sm table-bordered table-striped align-middle text-center mb-0 fs-sm">'
                        . '<thead class="table-light"><tr><th colspan="' . ($cntCols + 1) . '">' . zen_output_string_protected(trim($optName . ' ' . $valName)) . '</th></tr></thead>'
                        . '<tbody>'
                        . '<tr><th scope="row" class="text-start">' . zen_output_string_protected(strip_tags((string)$qtyLabel)) . '</th>' . $qtyCells . '</tr>'
                        . '<tr><th scope="row" class="text-start">' . zen_output_string_protected(strip_tags((string)$priceLabel)) . '</th>' . $priceCells . '</tr>'
                        . '</tbody></table></div>';
                }
            }
            $valRes->MoveNext();
        }
        $optRes->MoveNext();
    }

    return ['tables' => $tablesHtml, 'hasOneTime' => $hasOneTime];
};

$regularResult = $renderAttrPriceTables('attributes_qty_prices');
$showOneTime = $regularResult['hasOneTime'];
$oneTimeResult = $showOneTime ? $renderAttrPriceTables('attributes_qty_prices_onetime') : ['tables' => []];
?>
<body id="popupAtrribsQuantityPricesHelp" class="bg-body text-body p-3 p-md-4 tpl_cartzilla8">
<main class="container">
    <div class="card border rounded-4 shadow-sm p-4">
        <div class="d-flex align-items-center justify-content-between gap-3 border-bottom pb-3 mb-4">
            <h1 class="h5 mb-0 pageHeading"><?= zen_output_string_protected(strip_tags(defined('TEXT_ATTRIBUTES_QTY_PRICES_HELP') ? TEXT_ATTRIBUTES_QTY_PRICES_HELP : 'Attributes Quantity Prices')) ?></h1>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>

        <div class="popupattributeqty">
            <?= implode("\n", $regularResult['tables']) ?>
        </div>

        <?php if ($showOneTime && $oneTimeResult['tables'] !== []) { ?>
            <h2 class="h6 mt-3 mb-2 pageHeading"><?= zen_output_string_protected(strip_tags(defined('TEXT_ATTRIBUTES_QTY_PRICES_ONETIME_HELP') ? TEXT_ATTRIBUTES_QTY_PRICES_ONETIME_HELP : 'One-Time Charges')) ?></h2>
            <div class="popupQtyOneTime">
                <?= implode("\n", $oneTimeResult['tables']) ?>
            </div>
        <?php } ?>

        <div class="text-end mt-3">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>
    </div>
</main>
</body>
