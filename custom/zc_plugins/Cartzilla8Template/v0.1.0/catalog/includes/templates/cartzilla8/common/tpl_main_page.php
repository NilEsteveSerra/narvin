<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Common Template - tpl_main_page.php
 *
 * Implements full-width default layout vs 3+9 listing filter sidebar discipline.
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$header_template = 'tpl_header.php';
$footer_template = 'tpl_footer.php';
$left_column_file = 'column_left.php';
$right_column_file = 'column_right.php';
$body_id = !empty($this_is_home_page) ? 'indexHome' : str_replace('_', '', (string)($_GET['main_page'] ?? 'index'));
$zv_onload = isset($zv_onload) ? rtrim((string)$zv_onload, '; ') : '';

$cz8Parts = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectiveParts() : [
    'header' => 'electronics',
    'footer' => 'electronics',
    'card' => 'electronics',
    'catalog' => 'electronics',
    'product_detail' => 'electronics',
    'show_theme_switcher' => true,
    'show_offcanvas_cart' => true,
    'free_shipping_threshold' => 100.0,
    'promo_topbar' => true,
];

$cz8IsListingWithFilters = (
    ($current_page_base === 'index' && (($category_depth ?? '') === 'products' || !empty($_GET['manufacturers_id'])))
    || in_array((string)$current_page_base, [
        'products_new',
        'products_all',
        'featured_products',
        'specials',
        'search_result',
    ], true)
);

if (
    (int)($tplSetting->COLUMN_LEFT_STATUS ?? 1) === 0
    || ((int)zen_config('CUSTOMERS_APPROVAL') === 1 && !zen_is_logged_in())
    || ((int)zen_config('CUSTOMERS_APPROVAL_AUTHORIZATION') === 1 && zen_config('CUSTOMERS_AUTHORIZATION_COLUMN_LEFT_OFF') === 'true' && (($_SESSION['customers_authorization'] ?? 0) != 0 || !zen_is_logged_in()))
) {
    $flag_disable_left = true;
}

$cz8ShowFilterSidebar = $cz8IsListingWithFilters && empty($flag_disable_left);
$cz8TemplateFsBase = dirname(__DIR__) . '/';
?>
<body id="<?= zen_output_string_protected($body_id . 'Body') ?>"<?= $zv_onload !== '' ? ' onload="' . zen_output_string_protected($zv_onload) . '"' : '' ?> class="<?= zen_output_string_protected('tpl_' . $template_dir) ?>">
<?php $zco_notifier->notify('NOTIFY_PAGE_BODY_BEGIN', $current_page ?? $current_page_base); ?>

<?php
if (!empty($tplSetting->SHOW_BANNERS_GROUP_SET1) && $banner = zen_banner_exists('dynamic', $tplSetting->SHOW_BANNERS_GROUP_SET1)) {
    if ($banner->RecordCount() > 0) {
?>
<div id="bannerOne" class="banners container py-2"><?= zen_display_banner('static', $banner) ?></div>
<?php
    }
}

if ((int)zen_config('CUSTOMERS_APPROVAL_AUTHORIZATION') === 1 && zen_config('CUSTOMERS_AUTHORIZATION_HEADER_OFF') === 'true' && (($_SESSION['customers_authorization'] ?? 0) != 0 || !zen_is_logged_in())) {
    $flag_disable_header = true;
}
require $template->get_template_dir('tpl_header.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_header.php';

require $cz8TemplateFsBase . 'partials/page_shell_start.php';

if ($tplSetting->DEFINE_BREADCRUMB_STATUS === '1' || ($tplSetting->DEFINE_BREADCRUMB_STATUS === '2' && empty($this_is_home_page))) {
    require $cz8TemplateFsBase . 'partials/breadcrumb.php';
}

if (!empty($tplSetting->SHOW_BANNERS_GROUP_SET3) && $banner = zen_banner_exists('dynamic', $tplSetting->SHOW_BANNERS_GROUP_SET3)) {
    if ($banner->RecordCount() > 0) {
?>
<div id="bannerThree" class="banners container py-2"><?= zen_display_banner('static', $banner) ?></div>
<?php
    }
}
?>

<?php if ($messageStack->size('upload') > 0 || $messageStack->size('main_content') > 0) { ?>
<div class="container pt-3">
    <?php if ($messageStack->size('upload') > 0) {
        echo $messageStack->output('upload');
    } ?>
    <?php if ($messageStack->size('main_content') > 0) {
        echo $messageStack->output('main_content');
    } ?>
</div>
<?php } ?>

<?php if ($cz8ShowFilterSidebar) { ?>
<section class="container pb-5 mb-2 mb-sm-3 mb-lg-4 mb-xl-5">
    <div class="row">
        <aside class="col-lg-3">
            <div class="offcanvas-lg offcanvas-start" id="shopFilters" tabindex="-1" aria-labelledby="shopFiltersLabel">
                <div class="offcanvas-header py-3">
                    <h5 class="offcanvas-title" id="shopFiltersLabel"><?= zen_output_string_protected(defined('TEXT_CZ8_FILTERS') ? TEXT_CZ8_FILTERS : 'Filters') ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#shopFilters" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_CLOSE') ? TEXT_CZ8_CLOSE : 'Close') ?>"></button>
                </div>
                <div class="offcanvas-body flex-column pt-2 py-lg-0">
                    <?php require DIR_WS_MODULES . zen_get_module_directory('column_left.php'); ?>
                </div>
            </div>
        </aside>
        <div class="col-lg-9">
            <?php require $body_code; ?>
        </div>
    </div>
</section>
<?php } else { ?>
    <?php require $body_code; ?>
<?php } ?>

<?php
if (!empty($tplSetting->SHOW_BANNERS_GROUP_SET4) && $banner = zen_banner_exists('dynamic', $tplSetting->SHOW_BANNERS_GROUP_SET4)) {
    if ($banner->RecordCount() > 0) {
?>
<div id="bannerFour" class="banners container py-2"><?= zen_display_banner('static', $banner) ?></div>
<?php
    }
}

require $cz8TemplateFsBase . 'partials/page_shell_end.php';

if ((int)zen_config('CUSTOMERS_APPROVAL_AUTHORIZATION') === 1 && zen_config('CUSTOMERS_AUTHORIZATION_FOOTER_OFF') === 'true' && (($_SESSION['customers_authorization'] ?? 0) != 0 || empty($_SESSION['customer_id']))) {
    $flag_disable_footer = true;
}
require $template->get_template_dir('tpl_footer.php', DIR_WS_TEMPLATE, $current_page_base, 'common') . '/tpl_footer.php';

if (!empty($tplSetting->SHOW_BANNERS_GROUP_SET6) && $banner = zen_banner_exists('dynamic', $tplSetting->SHOW_BANNERS_GROUP_SET6)) {
    if ($banner->RecordCount() > 0) {
?>
<div id="bannerSix" class="banners container py-2"><?= zen_display_banner('static', $banner) ?></div>
<?php
    }
}

if (!empty($cz8Parts['show_offcanvas_cart'])) {
    require $cz8TemplateFsBase . 'partials/offcanvas_cart.php';
}
require $cz8TemplateFsBase . 'partials/offcanvas_categories.php';
require $cz8TemplateFsBase . 'partials/quick_view_modal.php';

$zco_notifier->notify('NOTIFY_FOOTER_END', $current_page ?? $current_page_base);
?>
</body>
