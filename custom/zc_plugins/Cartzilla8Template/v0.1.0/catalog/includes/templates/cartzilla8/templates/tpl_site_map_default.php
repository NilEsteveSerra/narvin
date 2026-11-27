<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_site_map_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Site Map'));
$defineStatus = isset($tplSetting) && is_object($tplSetting) ? (string)($tplSetting->DEFINE_SITE_MAP_STATUS ?? '0') : '0';
$showDefine = in_array($defineStatus, ['1', '2'], true) && !empty($define_page) && is_file((string)$define_page);
$showAccountLinks = isset($tplSetting) && is_object($tplSetting) && ($tplSetting->SHOW_ACCOUNT_LINKS_ON_SITE_MAP ?? '') === 'Yes';

$ezPagesItems = [];
if (isset($db) && is_object($db) && defined('TABLE_EZPAGES') && defined('TABLE_EZPAGES_CONTENT')) {
    $pagesSql = "SELECT e.*, ec.*
                   FROM " . TABLE_EZPAGES . " e
                  INNER JOIN " . TABLE_EZPAGES_CONTENT . " ec ON e.pages_id = ec.pages_id
                  WHERE ec.languages_id = :languagesID
                    AND (
                        (e.status_sidebox = 1 AND e.sidebox_sort_order > 0) OR
                        (e.status_header = 1 AND e.header_sort_order > 0) OR
                        (e.status_footer = 1 AND e.footer_sort_order > 0) OR
                        (e.status_visible = 1)
                    )
               ORDER BY e.sidebox_sort_order, ec.pages_title";
    $pagesSql = $db->bindVars($pagesSql, ':languagesID', (int)($_SESSION['languages_id'] ?? 1), 'integer');
    $pagesQuery = $db->Execute($pagesSql);
    if ($pagesQuery) {
        while (!$pagesQuery->EOF) {
            $row = $pagesQuery->fields;
            $altUrl = '';
            if (!empty($row['alt_url_external'])) {
                $altUrl = (string)$row['alt_url_external'];
            } elseif (!empty($row['alt_url'])) {
                $rawAlt = (string)$row['alt_url'];
                $altUrl = str_starts_with($rawAlt, 'http')
                    ? $rawAlt
                    : zen_href_link($rawAlt, '', 'SSL', true, true, true);
            }
            $href = $altUrl !== ''
                ? $altUrl
                : zen_href_link(FILENAME_EZPAGES, 'id=' . (int)$row['pages_id'] . ((int)($row['toc_chapter'] ?? 0) > 0 ? '&chapter=' . (int)$row['toc_chapter'] : ''), 'SSL');

            $ezPagesItems[] = [
                'name' => (string)($row['pages_title'] ?? ''),
                'href' => $href,
                'new_window' => ((string)($row['page_open_new_window'] ?? '0') === '1'),
            ];
            $pagesQuery->MoveNext();
        }
    }
}

$catalogLinks = [];
if ($showAccountLinks) {
    $catalogLinks[] = ['href' => zen_href_link(FILENAME_SHOPPING_CART), 'label' => PAGE_SHOPPING_CART];
    $catalogLinks[] = ['href' => zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL'), 'label' => PAGE_CHECKOUT_SHIPPING];
}
$catalogLinks[] = ['href' => zen_href_link(FILENAME_SEARCH), 'label' => PAGE_ADVANCED_SEARCH];
$catalogLinks[] = ['href' => zen_href_link(FILENAME_PRODUCTS_ALL), 'label' => PAGE_PRODUCTS_ALL];
$catalogLinks[] = ['href' => zen_href_link(FILENAME_PRODUCTS_NEW), 'label' => PAGE_PRODUCTS_NEW];
$catalogLinks[] = ['href' => zen_href_link(FILENAME_SPECIALS), 'label' => PAGE_SPECIALS];
$catalogLinks[] = ['href' => zen_href_link(FILENAME_FEATURED_PRODUCTS), 'label' => PAGE_FEATURED];
$catalogLinks[] = ['href' => zen_href_link(FILENAME_REVIEWS), 'label' => PAGE_REVIEWS];

$infoLinks = [];
if (!empty($flag_show_about_us_sidebox_link) && defined('FILENAME_ABOUT_US')) {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_ABOUT_US), 'label' => BOX_INFORMATION_ABOUT_US, 'new_window' => false];
}
if ((string)($tplSetting->DEFINE_SHIPPINGINFO_STATUS ?? '1') <= '1') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_SHIPPING), 'label' => BOX_INFORMATION_SHIPPING, 'new_window' => false];
}
if ((string)($tplSetting->DEFINE_PRIVACY_STATUS ?? '1') <= '1') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_PRIVACY), 'label' => BOX_INFORMATION_PRIVACY, 'new_window' => false];
}
if ((string)($tplSetting->DEFINE_CONDITIONS_STATUS ?? '1') <= '1') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_CONDITIONS), 'label' => BOX_INFORMATION_CONDITIONS, 'new_window' => false];
}
if (!empty($flag_show_accessibility_sidebox_link) && defined('FILENAME_ACCESSIBILITY')) {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_ACCESSIBILITY), 'label' => BOX_INFORMATION_ACCESSIBILITY, 'new_window' => false];
}
if ((string)($tplSetting->DEFINE_CONTACT_US_STATUS ?? '1') <= '1') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_CONTACT_US, '', 'SSL'), 'label' => BOX_INFORMATION_CONTACT, 'new_window' => false];
}
if (!empty($external_bb_url) && !empty($external_bb_text)) {
    $infoLinks[] = ['href' => (string)$external_bb_url, 'label' => (string)$external_bb_text, 'new_window' => true];
}
if (zen_config('MODULE_ORDER_TOTAL_GV_STATUS') === 'true') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_GV_FAQ), 'label' => BOX_INFORMATION_GV, 'new_window' => false];
}
if (zen_config('MODULE_ORDER_TOTAL_COUPON_STATUS') === 'true') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_DISCOUNT_COUPON), 'label' => BOX_INFORMATION_DISCOUNT_COUPONS, 'new_window' => false];
}
if (zen_config('SHOW_NEWSLETTER_UNSUBSCRIBE_LINK') === 'true') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_UNSUBSCRIBE), 'label' => BOX_INFORMATION_UNSUBSCRIBE, 'new_window' => false];
}
if ((string)($tplSetting->DEFINE_PAGE_2_STATUS ?? '1') <= '1') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_PAGE_2), 'label' => BOX_INFORMATION_PAGE_2, 'new_window' => false];
}
if ((string)($tplSetting->DEFINE_PAGE_3_STATUS ?? '1') <= '1') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_PAGE_3), 'label' => BOX_INFORMATION_PAGE_3, 'new_window' => false];
}
if ((string)($tplSetting->DEFINE_PAGE_4_STATUS ?? '1') <= '1') {
    $infoLinks[] = ['href' => zen_href_link(FILENAME_PAGE_4), 'label' => BOX_INFORMATION_PAGE_4, 'new_window' => false];
}
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="siteMap">
    <h1 id="siteMapHeading" class="h2 mb-4"><?= zen_output_string_protected($headingText) ?></h1>

    <?php if ($showDefine) { ?>
        <div id="siteMapMainContent" class="content card border rounded-4 p-4 mb-4">
            <?php require $define_page; ?>
        </div>
    <?php } ?>

    <div id="siteMapList" class="row g-4">
        <div class="col-lg-4">
            <div class="card border rounded-4 p-4 h-100">
                <h2 class="h5 d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                    <i class="ci-grid text-primary" aria-hidden="true"></i>
                    <span><?= zen_output_string_protected(defined('TEXT_CZ8_SITEMAP_CATEGORIES') ? TEXT_CZ8_SITEMAP_CATEGORIES : 'Catalog Categories') ?></span>
                </h2>
                <div class="cz8-sitemap-tree fs-sm">
                    <?= isset($zen_SiteMapTree) && is_object($zen_SiteMapTree) ? $zen_SiteMapTree->buildTree() : '' ?>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card border rounded-4 p-4 h-100">
                <h2 class="h5 d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                    <i class="ci-shopping-bag text-primary" aria-hidden="true"></i>
                    <span><?= zen_output_string_protected(defined('TEXT_CZ8_SITEMAP_SHOP_ACCOUNT') ? TEXT_CZ8_SITEMAP_SHOP_ACCOUNT : 'Shop & Account') ?></span>
                </h2>
                <ul class="list-unstyled vstack gap-2 fs-sm mb-0">
                    <?php if ($showAccountLinks) { ?>
                        <li>
                            <a class="fw-medium text-decoration-none d-flex align-items-center gap-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <i class="ci-user fs-xs text-primary" aria-hidden="true"></i>
                                <span><?= zen_output_string_protected(strip_tags((string)PAGE_ACCOUNT)) ?></span>
                            </a>
                            <ul class="list-unstyled ps-4 mt-2 vstack gap-1">
                                <li><a class="text-body-secondary text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_EDIT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_ACCOUNT_EDIT)) ?></a></li>
                                <li><a class="text-body-secondary text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ADDRESS_BOOK, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_ADDRESS_BOOK)) ?></a></li>
                                <li><a class="text-body-secondary text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_HISTORY, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_ACCOUNT_HISTORY)) ?></a></li>
                                <li><a class="text-body-secondary text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_NEWSLETTERS, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_ACCOUNT_NOTIFICATIONS)) ?></a></li>
                            </ul>
                        </li>
                    <?php } ?>
                    <?php foreach ($catalogLinks as $item) { ?>
                        <li>
                            <a class="text-body text-decoration-none d-flex align-items-center gap-2" href="<?= htmlspecialchars((string)$item['href'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <i class="ci-chevron-right fs-xs text-body-tertiary" aria-hidden="true"></i>
                                <span><?= zen_output_string_protected(strip_tags((string)$item['label'])) ?></span>
                            </a>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card border rounded-4 p-4 h-100">
                <h2 class="h5 d-flex align-items-center gap-2 border-bottom pb-3 mb-3">
                    <i class="ci-info text-primary" aria-hidden="true"></i>
                    <span><?= zen_output_string_protected(defined('TEXT_CZ8_SITEMAP_INFO_PAGES') ? TEXT_CZ8_SITEMAP_INFO_PAGES : 'Information & Pages') ?></span>
                </h2>
                <ul class="list-unstyled vstack gap-2 fs-sm mb-0">
                    <?php foreach ($infoLinks as $item) {
                        $attrs = !empty($item['new_window']) ? ' rel="noreferrer noopener" target="_blank"' : '';
                    ?>
                        <li>
                            <a class="text-body text-decoration-none d-flex align-items-center gap-2" href="<?= htmlspecialchars((string)$item['href'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"<?= $attrs ?>>
                                <i class="ci-chevron-right fs-xs text-body-tertiary" aria-hidden="true"></i>
                                <span><?= zen_output_string_protected((string)$item['label']) ?></span>
                            </a>
                        </li>
                    <?php } ?>
                </ul>

                <?php if ($ezPagesItems !== []) { ?>
                    <h3 class="h6 border-top pt-3 mt-4 mb-2"><?= zen_output_string_protected(strip_tags((string)(defined('BOX_HEADING_EZPAGES') ? BOX_HEADING_EZPAGES : 'EZ-Pages'))) ?></h3>
                    <ul class="list-unstyled vstack gap-2 fs-sm mb-0">
                        <?php foreach ($ezPagesItems as $ezItem) {
                            $attrs = $ezItem['new_window'] ? ' rel="noreferrer noopener" target="_blank"' : '';
                        ?>
                            <li>
                                <a class="text-body text-decoration-none d-flex align-items-center gap-2" href="<?= htmlspecialchars((string)$ezItem['href'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"<?= $attrs ?>>
                                    <i class="ci-chevron-right fs-xs text-body-tertiary" aria-hidden="true"></i>
                                    <span><?= zen_output_string_protected($ezItem['name']) ?></span>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        </div>
    </div>

    <div class="buttonRow back mt-4">
        <?= zen_back_link() ?>
        <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
        </a>
    </div>
</div>
