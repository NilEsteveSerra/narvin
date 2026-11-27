<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - headers/header_electronics.php
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;
use Zencart\Plugins\Catalog\Cartzilla8Template\Shipping\ShippingProgress;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!class_exists(ShippingProgress::class)) {
    $shippingProgressFile = dirname(__DIR__, 4) . '/classes/Shipping/ShippingProgress.php';
    if (is_file($shippingProgressFile)) {
        require_once $shippingProgressFile;
    }
}

$cz8Parts = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectiveParts() : [
    'show_theme_switcher' => true,
    'show_offcanvas_cart' => true,
    'promo_topbar' => true,
];

$cz8Cart = $_SESSION['cart'] ?? null;
$cz8Shipping = ShippingProgress::resolve(
    is_object($cz8Cart) ? $cz8Cart : null,
    isset($currencies) && is_object($currencies) ? $currencies : null,
    isset($zco_notifier) && is_object($zco_notifier) ? $zco_notifier : null,
    'cartzilla8'
);

$cz8CartCount = is_object($cz8Cart) ? (int)$cz8Cart->count_contents() : 0;
$cz8WebCatalog = (defined('DIR_WS_CATALOG') ? rtrim((string)DIR_WS_CATALOG, '/') : '') . '/';
$cz8ImgPrefix = $cz8WebCatalog . (defined('DIR_WS_IMAGES') ? ltrim((string)DIR_WS_IMAGES, '/') : 'images/');

// Fetch active categories for mega-menu in a single bound query
$cz8TopCategories = [];
$cz8SubCategories = [];
if (isset($db) && is_object($db) && method_exists($db, 'bindVars') && defined('TABLE_CATEGORIES')) {
    $langId = (int)($_SESSION['languages_id'] ?? 1);
    $sql = 'SELECT c.categories_id, c.parent_id, c.categories_image, cd.categories_name '
        . 'FROM ' . TABLE_CATEGORIES . ' c '
        . 'INNER JOIN ' . TABLE_CATEGORIES_DESCRIPTION . ' cd '
        . '  ON cd.categories_id = c.categories_id AND cd.language_id = :langId: '
        . 'WHERE c.categories_status = 1 '
        . 'ORDER BY c.parent_id ASC, c.sort_order ASC, cd.categories_name ASC';
    $sql = $db->bindVars($sql, ':langId:', $langId, 'integer');
    $res = $db->Execute($sql);
    if ($res !== false) {
        foreach ($res as $row) {
            $cid = (int)$row['categories_id'];
            $pid = (int)$row['parent_id'];
            $item = [
                'id' => $cid,
                'name' => (string)$row['categories_name'],
                'image' => trim((string)($row['categories_image'] ?? '')),
            ];
            if ($pid === 0) {
                $cz8TopCategories[$cid] = $item;
            } else {
                $cz8SubCategories[$pid][] = $item;
            }
        }
    }
}

$cz8Languages = function_exists('zen_get_languages') ? zen_get_languages() : [];
$cz8CurrentLangCode = (string)($_SESSION['languages_code'] ?? 'en');
$cz8Currencies = (isset($currencies) && is_object($currencies) && is_array($currencies->currencies ?? null))
    ? $currencies->currencies
    : [];
$cz8CurrentCurrency = (string)($_SESSION['currency'] ?? 'USD');
$cz8CurrentPage = (string)($current_page_base ?? FILENAME_DEFAULT);
$cz8KeepParams = function_exists('zen_get_all_get_params')
    ? trim(zen_get_all_get_params(['language', 'currency', 'main_page']), '&')
    : '';
$cz8ParamPrefix = $cz8KeepParams !== '' ? $cz8KeepParams . '&' : '';
?>
<div id="top"></div>
<?php if (!empty($cz8Parts['promo_topbar']) && !empty($cz8Shipping['enabled']) && $cz8Shipping['topbar_message'] !== '') { ?>
<div class="alert alert-dismissible bg-dark text-white rounded-0 py-2 px-0 m-0 fade show border-bottom border-secondary border-opacity-25" data-bs-theme="dark">
    <div class="container position-relative d-flex align-items-center justify-content-center fs-xs py-1">
        <span class="badge bg-primary me-2"><?= zen_output_string_protected(defined('TEXT_CZ8_PROMO_BADGE') ? TEXT_CZ8_PROMO_BADGE : 'Special Offer') ?></span>
        <span class="text-truncate">
            <?= zen_output_string_protected((string)$cz8Shipping['topbar_message']) ?>
        </span>
    </div>
</div>
<?php } ?>

<header class="navbar navbar-expand-lg navbar-dark bg-dark d-block z-fixed p-0" data-sticky-navbar='{"offset": 200}' data-bs-theme="dark">
    <div class="container d-block py-1 py-lg-3">
        <div class="navbar-stuck-hide pt-1"></div>
        <div class="row flex-nowrap align-items-center g-0">
            <div class="col col-lg-3 d-flex align-items-center">
                <button type="button" class="navbar-toggler me-4 me-lg-0" data-bs-toggle="offcanvas" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_MENU') ? TEXT_CZ8_MENU : 'Menu') ?>">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <a href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" class="navbar-brand me-0 d-flex align-items-center gap-2">
                    <span class="d-none d-sm-inline-flex flex-shrink-0 text-primary">
                        <i class="ci-zap fs-4"></i>
                    </span>
                    <span class="fw-bold text-truncate"><?= zen_output_string_protected(zen_config('STORE_NAME')) ?></span>
                </a>
            </div>

            <div class="col col-lg-9 d-flex align-items-center justify-content-end">
                <!-- Desktop live search -->
                <div class="position-relative flex-fill d-none d-lg-block pe-4 pe-xl-5 cz8-search-wrapper">
                    <form action="<?= htmlspecialchars((string)zen_href_link(FILENAME_SEARCH_RESULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" method="get" class="position-relative">
                        <input type="hidden" name="main_page" value="<?= zen_output_string_protected(FILENAME_SEARCH_RESULT) ?>">
                        <i class="ci-search position-absolute top-50 translate-middle-y d-flex fs-lg text-white ms-3"></i>
                        <input type="search"
                               name="keyword"
                               value="<?= zen_output_string_protected((string)($_GET['keyword'] ?? '')) ?>"
                               class="form-control form-control-lg form-icon-start border-white border-opacity-25 rounded-pill"
                               placeholder="<?= zen_output_string_protected(defined('TEXT_CZ8_SEARCH_PLACEHOLDER') ? TEXT_CZ8_SEARCH_PLACEHOLDER : 'Search the products...') ?>"
                               aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_SEARCH_LABEL') ? TEXT_CZ8_SEARCH_LABEL : 'Search products') ?>"
                               autocomplete="off"
                               data-cz8-live-search="1">
                    </form>
                    <div class="cz8-search-dropdown" data-cz8-search-results hidden></div>
                </div>

                <!-- Header utility actions -->
                <div class="d-flex align-items-center gap-1 gap-sm-2">
                    <!-- Mobile search toggle -->
                    <button type="button" class="btn btn-icon btn-lg fs-xl btn-outline-secondary border-0 rounded-circle animate-shake d-lg-none" data-bs-toggle="collapse" data-bs-target="#searchBar" aria-expanded="false" aria-controls="searchBar" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_SEARCH_LABEL') ? TEXT_CZ8_SEARCH_LABEL : 'Search products') ?>">
                        <i class="ci-search animate-target"></i>
                    </button>

                    <!-- Theme switcher (light / dark / auto) -->
                    <?php if (!empty($cz8Parts['show_theme_switcher'])) { ?>
                    <div class="dropdown">
                        <button type="button" class="theme-switcher btn btn-icon btn-lg btn-outline-secondary fs-lg border-0 rounded-circle animate-scale" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_THEME_TOGGLE') ? TEXT_CZ8_THEME_TOGGLE : 'Toggle theme') ?>">
                            <span class="theme-icon-active d-flex animate-target">
                                <i class="ci-sun"></i>
                            </span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" style="--cz-dropdown-min-width: 9rem">
                            <li>
                                <button type="button" class="dropdown-item" data-bs-theme-value="light" aria-pressed="false">
                                    <span class="theme-icon d-flex fs-base me-2"><i class="ci-sun"></i></span>
                                    <span class="theme-label"><?= zen_output_string_protected(defined('TEXT_CZ8_THEME_LIGHT') ? TEXT_CZ8_THEME_LIGHT : 'Light') ?></span>
                                    <i class="item-active-indicator ci-check ms-auto"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item" data-bs-theme-value="dark" aria-pressed="false">
                                    <span class="theme-icon d-flex fs-base me-2"><i class="ci-moon"></i></span>
                                    <span class="theme-label"><?= zen_output_string_protected(defined('TEXT_CZ8_THEME_DARK') ? TEXT_CZ8_THEME_DARK : 'Dark') ?></span>
                                    <i class="item-active-indicator ci-check ms-auto"></i>
                                </button>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item" data-bs-theme-value="auto" aria-pressed="false">
                                    <span class="theme-icon d-flex fs-base me-2"><i class="ci-auto"></i></span>
                                    <span class="theme-label"><?= zen_output_string_protected(defined('TEXT_CZ8_THEME_AUTO') ? TEXT_CZ8_THEME_AUTO : 'Auto') ?></span>
                                    <i class="item-active-indicator ci-check ms-auto"></i>
                                </button>
                            </li>
                        </ul>
                    </div>
                    <?php } ?>

                    <!-- Account dropdown / login -->
                    <?php if (zen_is_logged_in() && !zen_in_guest_checkout()) { ?>
                    <div class="dropdown">
                        <button type="button" class="btn btn-icon btn-lg btn-outline-secondary fs-lg border-0 rounded-circle animate-shake" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_MY_ACCOUNT') ? TEXT_CZ8_MY_ACCOUNT : 'Account') ?>">
                            <i class="ci-user animate-target"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-user opacity-75 me-2"></i><?= zen_output_string_protected(defined('TEXT_CZ8_MY_ACCOUNT') ? TEXT_CZ8_MY_ACCOUNT : 'Account') ?>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_HISTORY, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-layers opacity-75 me-2"></i><?= zen_output_string_protected(defined('TEXT_CZ8_ORDER_HISTORY') ? TEXT_CZ8_ORDER_HISTORY : 'Order history') ?>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_LOGOFF, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <i class="ci-log-out opacity-75 me-2"></i><?= zen_output_string_protected(defined('TEXT_CZ8_SIGN_OUT') ? TEXT_CZ8_SIGN_OUT : 'Sign out') ?>
                                </a>
                            </li>
                        </ul>
                    </div>
                    <?php } elseif (zen_config('STORE_STATUS') === '0') { ?>
                    <a class="btn btn-icon btn-lg fs-lg btn-outline-secondary border-0 rounded-circle animate-shake" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_LOGIN, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_SIGN_IN') ? TEXT_CZ8_SIGN_IN : 'Sign in') ?>">
                        <i class="ci-user animate-target"></i>
                    </a>
                    <?php } ?>

                    <!-- Cart button -->
                    <?php if (!empty($cz8Parts['show_offcanvas_cart'])) { ?>
                    <button type="button" class="btn btn-icon btn-lg btn-secondary position-relative rounded-circle ms-1" data-bs-toggle="offcanvas" data-bs-target="#shoppingCart" aria-controls="shoppingCart" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_SHOPPING_CART') ? TEXT_CZ8_SHOPPING_CART : 'Shopping cart') ?>">
                        <span class="position-absolute top-0 start-100 mt-n1 ms-n3 badge text-bg-success border border-3 border-dark rounded-pill<?= $cz8CartCount <= 0 ? ' d-none' : '' ?>" style="--cz-badge-padding-x: .42em; --cz-badge-padding-y: .22em" data-cz8-cart-count>
                            <?= $cz8CartCount ?>
                        </span>
                        <span class="position-absolute top-0 start-0 d-flex align-items-center justify-content-center w-100 h-100 rounded-circle animate-slide-end fs-lg">
                            <i class="ci-shopping-cart animate-target ms-n1"></i>
                        </span>
                    </button>
                    <?php } else { ?>
                    <a class="btn btn-icon btn-lg btn-secondary position-relative rounded-circle ms-1" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SHOPPING_CART), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_SHOPPING_CART') ? TEXT_CZ8_SHOPPING_CART : 'Shopping cart') ?>">
                        <span class="position-absolute top-0 start-100 mt-n1 ms-n3 badge text-bg-success border border-3 border-dark rounded-pill<?= $cz8CartCount <= 0 ? ' d-none' : '' ?>" data-cz8-cart-count>
                            <?= $cz8CartCount ?>
                        </span>
                        <i class="ci-shopping-cart fs-lg"></i>
                    </a>
                    <?php } ?>
                </div>
            </div>
        </div>
        <div class="navbar-stuck-hide pb-1"></div>
    </div>

    <!-- Mobile live search collapse -->
    <div class="collapse d-lg-none" id="searchBar">
        <div class="container pt-2 pb-3 cz8-search-wrapper">
            <form action="<?= htmlspecialchars((string)zen_href_link(FILENAME_SEARCH_RESULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" method="get" class="position-relative">
                <input type="hidden" name="main_page" value="<?= zen_output_string_protected(FILENAME_SEARCH_RESULT) ?>">
                <i class="ci-search position-absolute top-50 translate-middle-y d-flex fs-lg text-white ms-3"></i>
                <input type="search"
                       name="keyword"
                       value="<?= zen_output_string_protected((string)($_GET['keyword'] ?? '')) ?>"
                       class="form-control form-icon-start border-white border-opacity-25 rounded-pill"
                       placeholder="<?= zen_output_string_protected(defined('TEXT_CZ8_SEARCH_PLACEHOLDER') ? TEXT_CZ8_SEARCH_PLACEHOLDER : 'Search the products...') ?>"
                       aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_SEARCH_LABEL') ? TEXT_CZ8_SEARCH_LABEL : 'Search products') ?>"
                       autocomplete="off"
                       data-cz8-live-search="1">
            </form>
            <div class="cz8-search-dropdown" data-cz8-search-results hidden></div>
        </div>
    </div>

    <!-- Main navigation bar -->
    <div class="container position-relative d-flex justify-content-between z-1">
        <nav class="offcanvas offcanvas-start" id="navbarNav" tabindex="-1" aria-labelledby="navbarNavLabel">
            <div class="offcanvas-header py-3">
                <h5 class="offcanvas-title" id="navbarNavLabel"><?= zen_output_string_protected(defined('TEXT_CZ8_MENU') ? TEXT_CZ8_MENU : 'Menu') ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_CLOSE') ? TEXT_CZ8_CLOSE : 'Close') ?>"></button>
            </div>
            <div class="offcanvas-body navbar-stuck-hide pt-2 pb-4 py-lg-0 px-lg-0">
                <div class="navbar-nav align-items-lg-center w-100">
                    <!-- Categories dropdown / drawer trigger -->
                    <div class="dropdown me-lg-3 mb-2 mb-lg-0">
                        <a class="nav-link dropdown-toggle fs-base bg-body-tertiary bg-opacity-10 rounded-top px-3 py-2 py-lg-3 d-none d-lg-inline-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                            <i class="ci-grid fs-lg opacity-75 me-2"></i>
                            <?= zen_output_string_protected(defined('TEXT_CZ8_ALL_CATEGORIES') ? TEXT_CZ8_ALL_CATEGORIES : 'Categories') ?>
                        </a>
                        <button type="button" class="btn btn-outline-secondary w-100 d-lg-none justify-content-between" data-bs-toggle="offcanvas" data-bs-target="#cz8CategoriesOffcanvas">
                            <span><i class="ci-grid me-2"></i><?= zen_output_string_protected(defined('TEXT_CZ8_ALL_CATEGORIES') ? TEXT_CZ8_ALL_CATEGORIES : 'Categories') ?></span>
                            <i class="ci-chevron-right"></i>
                        </button>
                        <ul class="dropdown-menu rounded-top-0 p-3" style="min-width: 18rem">
                            <?php foreach (array_slice($cz8TopCategories, 0, 12, true) as $cid => $cat) {
                                $children = $cz8SubCategories[$cid] ?? [];
                            ?>
                            <li class="<?= $children !== [] ? 'dropend' : '' ?>">
                                <a class="dropdown-item d-flex align-items-center justify-content-between rounded py-2" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cid), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                    <span class="d-flex align-items-center gap-2">
                                        <?php if ($cat['image'] !== '') { ?>
                                            <img src="<?= zen_output_string_protected($cz8ImgPrefix . ltrim($cat['image'], '/')) ?>" width="24" height="24" alt="" class="rounded object-fit-contain" fetchpriority="low" loading="lazy">
                                        <?php } ?>
                                        <span><?= zen_output_string_protected($cat['name']) ?></span>
                                    </span>
                                    <?php if ($children !== []) { ?>
                                        <i class="ci-chevron-right fs-xs ms-2"></i>
                                    <?php } ?>
                                </a>
                                <?php if ($children !== []) { ?>
                                <ul class="dropdown-menu p-3" style="min-width: 15rem">
                                    <?php foreach (array_slice($children, 0, 10) as $child) { ?>
                                    <li>
                                        <a class="dropdown-item rounded py-1" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cid . '_' . $child['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                            <?= zen_output_string_protected($child['name']) ?>
                                        </a>
                                    </li>
                                    <?php } ?>
                                </ul>
                                <?php } ?>
                            </li>
                            <?php } ?>
                        </ul>
                    </div>

                    <!-- Storefront navigation links -->
                    <ul class="navbar-nav flex-lg-row gap-lg-1 me-lg-auto">
                        <li class="nav-item">
                            <a class="nav-link<?= !empty($this_is_home_page) ? ' active' : '' ?>" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected(defined('TEXT_CZ8_NAV_HOME') ? TEXT_CZ8_NAV_HOME : 'Home') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $cz8CurrentPage === FILENAME_PRODUCTS_NEW ? ' active' : '' ?>" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCTS_NEW), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected(defined('TEXT_CZ8_NAV_NEW') ? TEXT_CZ8_NAV_NEW : 'New Arrivals') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $cz8CurrentPage === FILENAME_SPECIALS ? ' active' : '' ?>" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SPECIALS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected(defined('TEXT_CZ8_NAV_SPECIALS') ? TEXT_CZ8_NAV_SPECIALS : 'Specials') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $cz8CurrentPage === FILENAME_FEATURED_PRODUCTS ? ' active' : '' ?>" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_FEATURED_PRODUCTS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected(defined('TEXT_CZ8_NAV_FEATURED') ? TEXT_CZ8_NAV_FEATURED : 'Featured') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $cz8CurrentPage === FILENAME_PRODUCTS_ALL ? ' active' : '' ?>" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCTS_ALL), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected(defined('TEXT_CZ8_NAV_ALL') ? TEXT_CZ8_NAV_ALL : 'All Products') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link<?= $cz8CurrentPage === FILENAME_CONTACT_US ? ' active' : '' ?>" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CONTACT_US, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                <?= zen_output_string_protected(defined('TEXT_CZ8_NAV_CONTACT') ? TEXT_CZ8_NAV_CONTACT : 'Contact Us') ?>
                            </a>
                        </li>
                    </ul>

                    <!-- Language & Currency switchers -->
                    <?php if (count($cz8Languages) > 1 || count($cz8Currencies) > 1) { ?>
                    <ul class="navbar-nav flex-row gap-3 mt-3 mt-lg-0 pt-2 pt-lg-0 border-top border-lg-0 border-secondary border-opacity-25">
                        <?php if (count($cz8Languages) > 1) { ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle fs-sm" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_LANGUAGE') ? TEXT_CZ8_LANGUAGE : 'Language') ?>">
                                <i class="ci-globe me-1 opacity-75"></i><?= zen_output_string_protected(strtoupper($cz8CurrentLangCode)) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" style="--cz-dropdown-min-width: 8rem">
                                <?php foreach ($cz8Languages as $langCode => $langInfo) { ?>
                                <li>
                                    <a class="dropdown-item<?= $langCode === $cz8CurrentLangCode ? ' active' : '' ?>" href="<?= htmlspecialchars((string)zen_href_link($cz8CurrentPage, $cz8ParamPrefix . 'language=' . $langCode), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                        <?= zen_output_string_protected((string)$langInfo['name']) ?>
                                    </a>
                                </li>
                                <?php } ?>
                            </ul>
                        </li>
                        <?php } ?>

                        <?php if (count($cz8Currencies) > 1) { ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle fs-sm" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_CURRENCY') ? TEXT_CZ8_CURRENCY : 'Currency') ?>">
                                <?= zen_output_string_protected($cz8CurrentCurrency) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" style="--cz-dropdown-min-width: 8rem">
                                <?php foreach ($cz8Currencies as $code => $curInfo) { ?>
                                <li>
                                    <a class="dropdown-item<?= $code === $cz8CurrentCurrency ? ' active' : '' ?>" href="<?= htmlspecialchars((string)zen_href_link($cz8CurrentPage, $cz8ParamPrefix . 'currency=' . $code), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                                        <?= zen_output_string_protected($code . ' (' . trim((string)($curInfo['symbol_left'] ?: $curInfo['symbol_right'])) . ')') ?>
                                    </a>
                                </li>
                                <?php } ?>
                            </ul>
                        </li>
                        <?php } ?>
                    </ul>
                    <?php } ?>
                </div>
            </div>
        </nav>
    </div>
</header>
