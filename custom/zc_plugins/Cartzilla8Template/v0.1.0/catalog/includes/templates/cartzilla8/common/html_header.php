<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - html_header.php
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$zco_notifier->notify('NOTIFY_HTML_HEAD_START', $current_page_base, $template_dir);

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
}

require DIR_WS_MODULES . zen_get_module_directory('meta_tags.php');

if (!class_exists(ThemeConfig::class)) {
    $themeConfigFile = dirname(__DIR__, 3) . '/classes/Config/ThemeConfig.php';
    if (is_file($themeConfigFile)) {
        require_once $themeConfigFile;
    }
}

if (class_exists('zcObserverCartzilla8Template')) {
    zcObserverCartzilla8Template::loadLanguageDefines();
}

$paginateAsUL = true;

$cz8Config = class_exists(ThemeConfig::class) ? ThemeConfig::getConfig() : [];
$cz8Preset = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectivePreset($cz8Config) : 'electronics';
$cz8Parts = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectiveParts($cz8Config) : [
    'color_mode' => 'auto',
    'show_theme_switcher' => true,
    'show_offcanvas_cart' => true,
    'promo_topbar' => true,
];
$cz8ColorMode = (string)($cz8Parts['color_mode'] ?? 'auto');
$cz8InitialBsTheme = $cz8ColorMode === 'dark' ? 'dark' : 'light';
$cz8MetaColorScheme = $cz8ColorMode === 'auto' ? 'light dark' : $cz8InitialBsTheme;

$cz8WebBase = (defined('DIR_WS_CATALOG') ? rtrim((string)DIR_WS_CATALOG, '/') : '') . '/';
$cz8TemplateRel = ltrim((string)DIR_WS_TEMPLATE, '/');
$cz8AssetUrl = static function (string $subpath) use ($cz8WebBase, $cz8TemplateRel): string {
    $rel = $cz8TemplateRel . ltrim($subpath, '/');
    return $cz8WebBase . ltrim(zen_add_filemtime($rel), '/');
};

$cz8IsRtl = (defined('TEXT_DIRECTION') && strtolower((string)TEXT_DIRECTION) === 'rtl')
    || (defined('HTML_PARAMS') && stripos((string)HTML_PARAMS, 'dir="rtl"') !== false);

$cz8IsProductPage = (str_starts_with((string)$current_page_base, 'product_') || str_starts_with((string)$current_page_base, 'document_'))
    && str_ends_with((string)$current_page_base, '_info');
$cz8IsReviewPage = in_array((string)$current_page_base, ['product_reviews', 'product_reviews_info', 'product_reviews_write'], true);
$cz8IsListingPage = in_array((string)$current_page_base, [
    'index',
    'products_new',
    'products_all',
    'featured_products',
    'specials',
    'search_result',
], true);
$cz8IsPageBuilderPage = ((string)$current_page_base === 'pb_page');
?>
<!DOCTYPE html>
<html <?= HTML_PARAMS ?> data-bs-theme="<?= zen_output_string_protected($cz8InitialBsTheme) ?>" data-cz8-preset="<?= zen_output_string_protected($cz8Preset) ?>">
<head>
<?php $zco_notifier->notify('NOTIFY_HTML_HEAD_TAG_START', $current_page_base); ?>
<meta charset="<?= CHARSET ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, minimum-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="<?= zen_output_string_protected($cz8MetaColorScheme) ?>">
<script>
try {
  var cz8Def = <?= json_encode($cz8ColorMode) ?>;
  var cz8Mode = window.localStorage ? window.localStorage.getItem('theme') : null;
  if (cz8Mode !== 'light' && cz8Mode !== 'dark' && cz8Mode !== 'auto') {
    cz8Mode = cz8Def;
  }
  var cz8Dark = cz8Mode === 'dark' || (cz8Mode === 'auto' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
  var cz8Resolved = cz8Dark ? 'dark' : 'light';
  document.documentElement.setAttribute('data-bs-theme', cz8Resolved);
  var cz8Meta = document.querySelector('meta[name="color-scheme"]');
  if (cz8Meta) {
    cz8Meta.setAttribute('content', cz8Mode === 'auto' ? 'light dark' : cz8Resolved);
  }
} catch (e) {}
</script>
<title><?= META_TAG_TITLE ?></title>
<meta name="keywords" content="<?= META_TAG_KEYWORDS ?>">
<meta name="description" content="<?= META_TAG_DESCRIPTION ?>">
<meta name="author" content="<?= zen_output_string_protected(zen_config('STORE_NAME')) ?>">
<meta name="generator" content="shopping cart program by Zen Cart&reg;, https://www.zen-cart.com eCommerce">
<?php if ((defined('ROBOTS_PAGES_TO_SKIP') && in_array($current_page_base, explode(',', (string)constant('ROBOTS_PAGES_TO_SKIP')), true)) || $current_page_base === 'down_for_maintenance' || !empty($robotsNoIndex)) { ?>
<meta name="robots" content="noindex, nofollow">
<?php } ?>
<base href="<?= HTTP_SERVER . DIR_WS_CATALOG ?>">
<?php if (isset($canonicalLink) && $canonicalLink !== '') { ?>
<link rel="canonical" href="<?= htmlspecialchars((string)$canonicalLink, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php } ?>
<?php require DIR_WS_MODULES . zen_get_module_directory('hreflang.php'); ?>
<?php if (defined('FAVICON') && FAVICON !== '') { ?>
<link rel="icon" href="<?= htmlspecialchars((string)FAVICON, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php } ?>
<?php
$cz8GoogleFontsHref = class_exists(ThemeConfig::class) ? ThemeConfig::getGoogleFontsHref($cz8Config) : null;
if ($cz8GoogleFontsHref !== null) {
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8GoogleFontsHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php } ?>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8AssetUrl('assets/icons/cartzilla-icons.min.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php if ($cz8IsListingPage || !empty($this_is_home_page) || $cz8IsProductPage || $cz8IsPageBuilderPage || $current_page_base === 'shopping_cart') { ?>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8AssetUrl('assets/vendor/swiper/swiper-bundle.min.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php } ?>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8AssetUrl('assets/vendor/simplebar/dist/simplebar.min.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php if ($cz8IsListingPage || $cz8IsProductPage) { ?>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8AssetUrl('assets/vendor/choices.js/public/assets/styles/choices.min.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php } ?>
<?php if ($cz8IsListingPage) { ?>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8AssetUrl('assets/vendor/nouislider/dist/nouislider.min.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php } ?>
<?php if ($cz8IsProductPage) { ?>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8AssetUrl('assets/vendor/drift-zoom/dist/drift-basic.min.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php } ?>
<?php if ($cz8IsProductPage || $cz8IsReviewPage) { ?>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8AssetUrl('assets/vendor/glightbox/dist/css/glightbox.min.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php } ?>
<link rel="stylesheet" href="<?= htmlspecialchars((string)$cz8AssetUrl($cz8IsRtl ? 'assets/css/theme.rtl.min.css' : 'assets/css/theme.min.css'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
<?php
$zco_notifier->notify('NOTIFY_HTML_HEAD_CSS_BEGIN', $current_page_base);

require $template->get_template_dir('html_header_css_loader.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/html_header_css_loader.php';

$cz8CompiledTokensCss = class_exists(ThemeConfig::class) ? ThemeConfig::compileThemeCss($cz8Config) : '';
$cz8CompiledUserCss = class_exists(ThemeConfig::class) ? ThemeConfig::compileUserCss($cz8Config) : '';
?>
<?php if ($cz8CompiledTokensCss !== '') { ?>
<style id="cz8-theme-tokens">
<?= $cz8CompiledTokensCss . "\n" ?>
</style>
<?php } ?>
<?php if ($cz8CompiledUserCss !== '') { ?>
<style id="cz8-user-theme">
<?= $cz8CompiledUserCss . "\n" ?>
</style>
<?php } ?>
<?php
$cz8ClientConfig = [
    'ajaxUrl' => $cz8WebBase . 'ajax.php',
    'securityToken' => is_string($_SESSION['securityToken'] ?? null) ? $_SESSION['securityToken'] : '',
    'colorMode' => $cz8ColorMode,
    'showOffcanvasCart' => (bool)($cz8Parts['show_offcanvas_cart'] ?? true),
    'strings' => [
        'addToCart' => defined('TEXT_CZ8_ADD_TO_CART') ? TEXT_CZ8_ADD_TO_CART : 'Add to cart',
        'adding' => defined('TEXT_CZ8_ADDING') ? TEXT_CZ8_ADDING : 'Adding...',
        'added' => defined('TEXT_CZ8_ADDED') ? TEXT_CZ8_ADDED : 'Added',
        'viewOptions' => defined('TEXT_CZ8_VIEW_OPTIONS') ? TEXT_CZ8_VIEW_OPTIONS : 'Select options',
        'emptyCart' => defined('TEXT_CZ8_CART_EMPTY') ? TEXT_CZ8_CART_EMPTY : 'Your shopping cart is empty.',
        'emptyCartHint' => defined('TEXT_CZ8_CART_EMPTY_HINT') ? TEXT_CZ8_CART_EMPTY_HINT : 'Explore our catalog and add items to your cart.',
        'freeShippingUnlocked' => defined('TEXT_CZ8_FREE_SHIPPING_UNLOCKED') ? TEXT_CZ8_FREE_SHIPPING_UNLOCKED : 'Congratulations! You have unlocked Free Shipping!',
        'freeShippingAway' => defined('TEXT_CZ8_FREE_SHIPPING_AWAY') ? TEXT_CZ8_FREE_SHIPPING_AWAY : 'Add %s more to qualify for Free Shipping!',
        'searchNoResults' => defined('TEXT_CZ8_SEARCH_NO_RESULTS') ? TEXT_CZ8_SEARCH_NO_RESULTS : 'No matching products found.',
        'searchViewAll' => defined('TEXT_CZ8_SEARCH_VIEW_ALL') ? TEXT_CZ8_SEARCH_VIEW_ALL : 'View all results',
        'inStock' => defined('TEXT_CZ8_IN_STOCK') ? TEXT_CZ8_IN_STOCK : 'In stock',
        'outOfStock' => defined('TEXT_CZ8_OUT_OF_STOCK') ? TEXT_CZ8_OUT_OF_STOCK : 'Out of stock',
        'remove' => defined('TEXT_CZ8_REMOVE') ? TEXT_CZ8_REMOVE : 'Remove',
        'decreaseQty' => defined('TEXT_CZ8_DECREASE_QTY') ? TEXT_CZ8_DECREASE_QTY : 'Decrease quantity',
        'increaseQty' => defined('TEXT_CZ8_INCREASE_QTY') ? TEXT_CZ8_INCREASE_QTY : 'Increase quantity',
    ],
];
?>
<meta name="cz8-config" content="<?= zen_output_string_protected((string)json_encode($cz8ClientConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
<?php
$zco_notifier->notify('NOTIFY_HTML_HEAD_JS_BEGIN', $current_page_base);

require $template->get_template_dir('html_header_js_loader.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/html_header_js_loader.php';

$zco_notifier->notify('NOTIFY_HTML_HEAD_END', $current_page_base);
?>
</head>
<?php // NOTE: Blank line following is intended: ?>
