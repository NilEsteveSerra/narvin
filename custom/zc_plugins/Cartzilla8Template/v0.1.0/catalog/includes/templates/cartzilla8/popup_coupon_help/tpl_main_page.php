<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Popup Template - popup_coupon_help/tpl_main_page.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$couponId = (int)($_GET['cID'] ?? 0);
$langId = (int)($_SESSION['languages_id'] ?? 1);
$closeLabel = strip_tags((string)(defined('TEXT_CURRENT_CLOSE_WINDOW') ? TEXT_CURRENT_CLOSE_WINDOW : (defined('TEXT_CZ8_CLOSE_WINDOW') ? TEXT_CZ8_CLOSE_WINDOW : 'Close window')));

$sql = 'SELECT * FROM ' . TABLE_COUPONS . ' WHERE coupon_id = :couponID:';
$sql = $db->bindVars($sql, ':couponID:', $couponId, 'integer');
$coupon = $db->Execute($sql);

$sqlDesc = 'SELECT * FROM ' . TABLE_COUPONS_DESCRIPTION . ' WHERE coupon_id = :couponID: AND language_id = :langID:';
$sqlDesc = $db->bindVars($sqlDesc, ':couponID:', $couponId, 'integer');
$sqlDesc = $db->bindVars($sqlDesc, ':langID:', $langId, 'integer');
$couponDesc = $db->Execute($sqlDesc);

$couponFields = ($coupon && !$coupon->EOF) ? $coupon->fields : [];
$descFields = ($couponDesc && !$couponDesc->EOF) ? $couponDesc->fields : [];

$couponHelpHtml = '<div class="fw-semibold mb-2">' . (defined('TEXT_COUPON_HELP_HEADER') ? TEXT_COUPON_HELP_HEADER : '') . '</div>';
if (!empty($descFields['coupon_name']) && defined('TEXT_COUPON_HELP_NAME')) {
    $couponHelpHtml .= '<p class="mb-2">' . sprintf(TEXT_COUPON_HELP_NAME, zen_output_string_protected((string)$descFields['coupon_name'])) . '</p>';
}
if (!empty($descFields['coupon_description']) && defined('TEXT_COUPON_HELP_DESC')) {
    $couponHelpHtml .= '<p class="mb-2">' . sprintf(TEXT_COUPON_HELP_DESC, zen_output_string_protected((string)$descFields['coupon_description'])) . '</p>';
}

$couponAmount = (float)($couponFields['coupon_amount'] ?? 0);
$couponType = (string)($couponFields['coupon_type'] ?? '');
switch ($couponType) {
    case 'F':
        $couponHelpHtml .= '<p class="mb-2">' . sprintf(TEXT_COUPON_HELP_FIXED, $currencies->format($couponAmount)) . '</p>';
        break;
    case 'P':
        $couponHelpHtml .= '<p class="mb-2">' . sprintf(TEXT_COUPON_HELP_FIXED, number_format($couponAmount, 2) . '%') . '</p>';
        break;
    case 'S':
        $couponHelpHtml .= '<p class="mb-2">' . TEXT_COUPON_HELP_FREESHIP . '</p>';
        break;
    case 'E':
        $couponHelpHtml .= '<p class="mb-2">' . TEXT_COUPON_HELP_FREESHIP . sprintf(TEXT_COUPON_HELP_FIXED, number_format($couponAmount, 2) . '%') . '</p>';
        break;
    case 'O':
        $couponHelpHtml .= '<p class="mb-2">' . TEXT_COUPON_HELP_FREESHIP . sprintf(TEXT_COUPON_HELP_FIXED, $currencies->format($couponAmount)) . '</p>';
        break;
}

if (isset($couponFields['coupon_is_valid_for_sales']) && (int)$couponFields['coupon_is_valid_for_sales'] === 0 && defined('TEXT_NO_PROD_SALES')) {
    $couponHelpHtml .= '<p class="mb-2">' . TEXT_NO_PROD_SALES . '</p>';
}
if ((float)($couponFields['coupon_minimum_order'] ?? 0) > 0 && defined('TEXT_COUPON_HELP_MINORDER')) {
    $couponHelpHtml .= '<p class="mb-2">' . sprintf(TEXT_COUPON_HELP_MINORDER, $currencies->format((float)$couponFields['coupon_minimum_order'])) . '</p>';
}
if (!empty($couponFields['coupon_start_date']) && !empty($couponFields['coupon_expire_date']) && defined('TEXT_COUPON_HELP_DATE')) {
    $couponHelpHtml .= '<p class="mb-3">' . sprintf(TEXT_COUPON_HELP_DATE, zen_date_short((string)$couponFields['coupon_start_date']), zen_date_short((string)$couponFields['coupon_expire_date'])) . '</p>';
}

$couponHelpHtml .= '<h2 class="h6 fw-semibold mt-3 mb-2">' . (defined('TEXT_COUPON_HELP_RESTRICT') ? TEXT_COUPON_HELP_RESTRICT : '') . '</h2>';
if ((int)($couponFields['coupon_zone_restriction'] ?? 0) > 0 && defined('TEXT_COUPON_GV_RESTRICTION_ZONES')) {
    $couponHelpHtml .= '<p class="fs-sm text-body-secondary mb-2">' . TEXT_COUPON_GV_RESTRICTION_ZONES . '</p>';
}

$catSql = "SELECT * FROM " . TABLE_COUPON_RESTRICT . " WHERE coupon_id = :couponID: AND category_id != '0'";
$catSql = $db->bindVars($catSql, ':couponID:', $couponId, 'integer');
$catRestrict = $db->Execute($catSql);

$cats = [];
if ($catRestrict && $catRestrict->RecordCount() === 1 && (string)($catRestrict->fields['category_id'] ?? '') === '-1') {
    $cats[] = ['name' => (string)(defined('TEXT_NO_CAT_TOP_ONLY_DENY') ? TEXT_NO_CAT_TOP_ONLY_DENY : '')];
} else {
    while ($catRestrict && !$catRestrict->EOF) {
        $restrictLabel = ((string)($catRestrict->fields['coupon_restrict'] ?? '') === 'N')
            ? (defined('TEXT_ALLOWED') ? TEXT_ALLOWED : ' (Allowed)')
            : (defined('TEXT_DENIED') ? TEXT_DENIED : ' (Denied)');
        $catId = (int)($catRestrict->fields['category_id'] ?? 0);
        if ($catId > 0) {
            $cQuery = 'SELECT c.categories_id, cd.categories_name FROM ' . TABLE_CATEGORIES . ' c, ' . TABLE_CATEGORIES_DESCRIPTION . ' cd WHERE c.categories_id = cd.categories_id AND cd.language_id = :langID: AND c.categories_id = :catID:';
            $cQuery = $db->bindVars($cQuery, ':langID:', $langId, 'integer');
            $cQuery = $db->bindVars($cQuery, ':catID:', $catId, 'integer');
            $cRes = $db->Execute($cQuery);
            if ($cRes && !$cRes->EOF) {
                $cats[] = ['name' => zen_output_string_protected((string)($cRes->fields['categories_name'] ?? '')) . $restrictLabel];
            }
        }
        $catRestrict->MoveNext();
    }
    if ($cats === []) {
        $cats[] = ['name' => (string)(defined('TEXT_NO_CAT_RESTRICTIONS') ? TEXT_NO_CAT_RESTRICTIONS : '')];
    }
}
sort($cats);
$catItemsHtml = '';
foreach ($cats as $c) {
    $catItemsHtml .= '<li class="list-group-item py-2 px-3">' . $c['name'] . '</li>';
}

$prodSql = "SELECT * FROM " . TABLE_COUPON_RESTRICT . " WHERE coupon_id = :couponID: AND product_id != '0'";
$prodSql = $db->bindVars($prodSql, ':couponID:', $couponId, 'integer');
$prodRestrict = $db->Execute($prodSql);

$prods = [];
while ($prodRestrict && !$prodRestrict->EOF) {
    $restrictLabel = ((string)($prodRestrict->fields['coupon_restrict'] ?? '') === 'N')
        ? (defined('TEXT_ALLOWED') ? TEXT_ALLOWED : ' (Allowed)')
        : (defined('TEXT_DENIED') ? TEXT_DENIED : ' (Denied)');
    $prodId = (int)($prodRestrict->fields['product_id'] ?? 0);
    if ($prodId > 0) {
        $pQuery = 'SELECT p.products_id, pd.products_name FROM ' . TABLE_PRODUCTS . ' p, ' . TABLE_PRODUCTS_DESCRIPTION . ' pd WHERE p.products_id = pd.products_id AND pd.language_id = :langID: AND p.products_id = :prodID:';
        $pQuery = $db->bindVars($pQuery, ':langID:', $langId, 'integer');
        $pQuery = $db->bindVars($pQuery, ':prodID:', $prodId, 'integer');
        $pRes = $db->Execute($pQuery);
        if ($pRes && !$pRes->EOF) {
            $prods[] = ['name' => zen_output_string_protected((string)($pRes->fields['products_name'] ?? '')) . $restrictLabel];
        }
    }
    $prodRestrict->MoveNext();
}
if ($prods === []) {
    $prods[] = ['name' => (string)(defined('TEXT_NO_PROD_RESTRICTIONS') ? TEXT_NO_PROD_RESTRICTIONS : '')];
}
sort($prods);
$prodItemsHtml = '';
foreach ($prods as $p) {
    $prodItemsHtml .= '<li class="list-group-item py-2 px-3">' . $p['name'] . '</li>';
}
?>
<body id="popupCouponHelp" class="bg-body text-body p-3 p-md-4 tpl_cartzilla8">
<main class="container">
    <div class="card border rounded-4 shadow-sm p-4">
        <div class="d-flex align-items-center justify-content-between gap-3 border-bottom pb-3 mb-3">
            <h1 class="h5 mb-0"><?= zen_output_string_protected(strip_tags((string)(defined('TEXT_COUPON_HELP_HEADER') ? TEXT_COUPON_HELP_HEADER : 'Coupon Help'))) ?></h1>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>

        <div class="fs-sm mb-3"><?= $couponHelpHtml ?></div>

        <h3 class="h6 fw-semibold mb-2"><?= (string)(defined('TEXT_COUPON_HELP_CATEGORIES') ? TEXT_COUPON_HELP_CATEGORIES : '') ?></h3>
        <ul id="couponCatRestrictions" class="list-group list-group-flush border rounded-3 mb-3 fs-sm"><?= $catItemsHtml ?></ul>

        <h3 class="h6 fw-semibold mb-2"><?= (string)(defined('TEXT_COUPON_HELP_PRODUCTS') ? TEXT_COUPON_HELP_PRODUCTS : '') ?></h3>
        <ul id="couponProdRestrictions" class="list-group list-group-flush border rounded-3 mb-3 fs-sm"><?= $prodItemsHtml ?></ul>

        <?php if (defined('TEXT_COUPON_GV_RESTRICTION')) { ?>
            <p class="fs-xs text-body-secondary mb-3"><?= TEXT_COUPON_GV_RESTRICTION ?></p>
        <?php } ?>

        <div class="text-end">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-cz8-close-window="1">
                <?= zen_output_string_protected($closeLabel) ?>
            </button>
        </div>
    </div>
</main>
</body>
