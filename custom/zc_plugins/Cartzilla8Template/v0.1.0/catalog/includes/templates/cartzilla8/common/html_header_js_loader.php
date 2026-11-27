<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Clean JS Loader - html_header_js_loader.php
 */

use Zencart\PageLoader\PageLoader;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$pageLoader = PageLoader::getInstance();

$cz8JsWebBase = (defined('DIR_WS_CATALOG') ? rtrim((string)DIR_WS_CATALOG, '/') : '') . '/';
$cz8JsTemplateRel = ltrim((string)DIR_WS_TEMPLATE, '/');
$cz8JsAssetUrl = static function (string $subpath) use ($cz8JsWebBase, $cz8JsTemplateRel): string {
    $rel = $cz8JsTemplateRel . ltrim($subpath, '/');
    return $cz8JsWebBase . ltrim(zen_add_filemtime($rel), '/');
};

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
$cz8NeedsLegacyJquery = str_starts_with((string)$current_page_base, 'checkout_')
    || in_array((string)$current_page_base, [
        'login',
        'create_account',
        'account_edit',
        'address_book_process',
        'shopping_cart',
        'contact_us',
    ], true);

if ($cz8NeedsLegacyJquery && is_file(DIR_FS_CATALOG . 'includes/templates/template_default/jscript/jquery.min.js')) {
    $jqSrc = $cz8JsWebBase . ltrim(zen_add_filemtime('includes/templates/template_default/jscript/jquery.min.js'), '/');
    echo '<script src="' . zen_output_string_protected($jqSrc) . '"></script>' . "\n";
}
?>
<script src="<?= zen_output_string_protected($cz8JsAssetUrl('assets/vendor/simplebar/dist/simplebar.min.js')) ?>" defer></script>
<?php if ($cz8IsListingPage || !empty($this_is_home_page) || $cz8IsProductPage || $cz8IsPageBuilderPage || $current_page_base === 'shopping_cart') { ?>
<script src="<?= zen_output_string_protected($cz8JsAssetUrl('assets/vendor/swiper/swiper-bundle.min.js')) ?>" defer></script>
<?php } ?>
<?php if ($cz8IsListingPage || $cz8IsProductPage) { ?>
<script src="<?= zen_output_string_protected($cz8JsAssetUrl('assets/vendor/choices.js/public/assets/scripts/choices.min.js')) ?>" defer></script>
<?php } ?>
<?php if ($cz8IsListingPage) { ?>
<script src="<?= zen_output_string_protected($cz8JsAssetUrl('assets/vendor/nouislider/dist/nouislider.min.js')) ?>" defer></script>
<?php } ?>
<?php if ($cz8IsProductPage) { ?>
<script src="<?= zen_output_string_protected($cz8JsAssetUrl('assets/vendor/drift-zoom/dist/Drift.min.js')) ?>" defer></script>
<?php } ?>
<?php if ($cz8IsProductPage || $cz8IsReviewPage) { ?>
<script src="<?= zen_output_string_protected($cz8JsAssetUrl('assets/vendor/glightbox/dist/js/glightbox.min.js')) ?>" defer></script>
<?php } ?>
<?php if (!empty($this_is_home_page) || $current_page_base === 'specials' || $cz8IsPageBuilderPage) { ?>
<script src="<?= zen_output_string_protected($cz8JsAssetUrl('assets/vendor/timezz/dist/timezz.js')) ?>" defer></script>
<?php } ?>
<script src="<?= zen_output_string_protected($cz8JsAssetUrl('assets/js/theme.min.js')) ?>" defer></script>
<?php
$directory_array = $template->get_template_part(
    $template->get_template_dir('^jscript_.*\.js', DIR_WS_TEMPLATE, $current_page_base, 'jscript', includeDefaultDirs: false),
    '/^jscript_/',
    '.js',
    includeDefaultDirs: false
);
foreach ($directory_array as $value) {
    $jsDir = $template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'jscript', includeDefaultDirs: false);
    if ($jsDir === '') {
        continue;
    }
    $src = $cz8JsWebBase . ltrim(zen_add_filemtime($jsDir . '/' . $value), '/');
    echo '<script src="' . zen_output_string_protected($src) . '" defer></script>' . "\n";
}

$directory_array = $pageLoader->listModulePagesFiles('jscript_', '.js');
foreach ($directory_array as $value) {
    $src = $cz8JsWebBase . ltrim(zen_add_filemtime($value), '/');
    echo '<script src="' . zen_output_string_protected($src) . '" defer></script>' . "\n";
}

$directory_array = $template->get_template_part(
    $template->get_template_dir('^jscript_.*\.php', DIR_WS_TEMPLATE, $current_page_base, 'jscript', includeDefaultDirs: false),
    '/^jscript_/',
    '.php',
    includeDefaultDirs: false
);
foreach ($directory_array as $value) {
    $jsDir = $template->get_template_dir('^' . $value, DIR_WS_TEMPLATE, $current_page_base, 'jscript', includeDefaultDirs: false);
    if ($jsDir !== '') {
        require $jsDir . '/' . $value;
        echo "\n";
    }
}

$directory_array = $pageLoader->listModulePagesFiles('jscript_', '.php');
foreach ($directory_array as $value) {
    require $value;
    echo "\n";
}
