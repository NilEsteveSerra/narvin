<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Module Template - tpl_modules_upcoming_products.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8Expected = isset($expectedItems) && is_array($expectedItems) ? $expectedItems : [];
if ($cz8Expected === []) {
    return;
}
$cz8CatMap = isset($productsInCategory) && is_array($productsInCategory) ? $productsInCategory : [];
?>
<section id="upcoming-products" class="mb-5">
    <div class="d-flex align-items-center justify-content-between border-bottom pb-3 mb-4">
        <h2 class="h3 mb-0"><?= zen_output_string_protected(defined('TABLE_HEADING_UPCOMING_PRODUCTS') ? TABLE_HEADING_UPCOMING_PRODUCTS : 'Upcoming Products') ?></h2>
    </div>
    <div class="card border rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table id="upcomingProductsTable" class="table table-hover align-middle mb-0">
                <?php if (defined('CAPTION_UPCOMING_PRODUCTS') && CAPTION_UPCOMING_PRODUCTS !== '') { ?>
                <caption class="px-3 py-2 fs-sm text-body-secondary"><?= zen_output_string_protected(CAPTION_UPCOMING_PRODUCTS) ?></caption>
                <?php } ?>
                <thead class="table-light">
                    <tr>
                        <th scope="col" id="upProductsHeading"><?= zen_output_string_protected(defined('TABLE_HEADING_PRODUCTS') ? TABLE_HEADING_PRODUCTS : 'Product') ?></th>
                        <th scope="col" id="upDateHeading" class="text-end"><?= zen_output_string_protected(defined('TABLE_HEADING_DATE_EXPECTED') ? TABLE_HEADING_DATE_EXPECTED : 'Date Expected') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cz8Expected as $item) {
                        $pid = (int)($item['products_id'] ?? 0);
                        $pName = (string)($item['products_name'] ?? '');
                        $cPathStr = (string)($cz8CatMap[$pid] ?? '');
                        $params = $cPathStr !== '' ? ('cPath=' . $cPathStr . '&products_id=' . $pid) : ('products_id=' . $pid);
                        $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
                        $href = zen_href_link($infoPage, $params);
                        $dateText = function_exists('zen_date_short')
                            ? (string)zen_date_short((string)($item['date_expected'] ?? ''))
                            : (string)($item['date_expected'] ?? '');
                    ?>
                    <tr>
                        <td>
                            <a class="fw-medium text-decoration-none text-body-emphasis" href="<?= htmlspecialchars((string)$href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected($pName) ?>
                            </a>
                        </td>
                        <td class="text-end text-body-secondary fs-sm">
                            <span class="badge bg-body-secondary text-body-emphasis rounded-pill"><?= zen_output_string_protected($dateText) ?></span>
                        </td>
                    </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
