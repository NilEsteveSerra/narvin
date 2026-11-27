<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_index_default.php
 *
 * Renders NarvinPageBuilder 'home_main' or 'home_main_<preset>' zone when active,
 * suppressing native centerboxes to avoid duplicate grids. Falls back cleanly
 * to a Cartzilla 8 hero card + styled Zen Cart native centerboxes if empty/disabled.
 */

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer\PageBuilderRenderer;

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8Preset = class_exists(ThemeConfig::class) ? ThemeConfig::getEffectivePreset() : 'electronics';
$cz8HomeHtml = '';
if (class_exists(PageBuilderRenderer::class)) {
    $cz8HomeHtml = trim((string)PageBuilderRenderer::render('home_main', 'cartzilla8'));
    if ($cz8HomeHtml === '') {
        $cz8HomeHtml = trim((string)PageBuilderRenderer::render('home_main_' . $cz8Preset, 'cartzilla8'));
    }
}

if ($cz8HomeHtml !== '') {
?>
<div class="centerColumn cz8-home-builder" id="indexDefault">
    <?= $cz8HomeHtml ?>
</div>
<?php
    return;
}

$cz8HeroTitle = (defined('HEADING_TITLE') && trim((string)HEADING_TITLE) !== '')
    ? (string)HEADING_TITLE
    : (string)zen_config('STORE_NAME', 'Storefront');
$cz8HeroSubtitle = defined('TEXT_CZ8_HERO_FALLBACK_SUBTITLE')
    ? TEXT_CZ8_HERO_FALLBACK_SUBTITLE
    : 'Discover curated products, fast delivery, and everyday great deals.';
$cz8ShopNowLabel = defined('TEXT_CZ8_SHOP_NOW') ? TEXT_CZ8_SHOP_NOW : 'Shop now';
$cz8SpecialsLabel = defined('TEXT_CZ8_NAV_SPECIALS') ? TEXT_CZ8_NAV_SPECIALS : 'Specials';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="indexDefault">
    <section class="cz8-hero-gradient rounded-4 p-4 p-sm-5 mb-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <h1 id="indexDefaultHeading" class="display-5 fw-bold mb-3"><?= zen_output_string_protected($cz8HeroTitle) ?></h1>
                <?php if ((int)($tplSetting->SHOW_CUSTOMER_GREETING ?? 0) === 1 && function_exists('zen_customer_greeting')) { ?>
                <div class="fs-lg text-body-emphasis mb-2 greeting"><?= zen_customer_greeting() ?></div>
                <?php } ?>
                <p class="fs-lg text-body-secondary mb-4"><?= zen_output_string_protected($cz8HeroSubtitle) ?></p>
                <div class="d-flex flex-wrap gap-3">
                    <a class="btn btn-primary btn-lg rounded-pill px-4" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCTS_ALL), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <span><?= zen_output_string_protected($cz8ShopNowLabel) ?></span>
                        <i class="ci-arrow-right ms-2" aria-hidden="true"></i>
                    </a>
                    <?php if (defined('FILENAME_SPECIALS')) { ?>
                    <a class="btn btn-outline-dark btn-lg rounded-pill px-4" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SPECIALS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <?= zen_output_string_protected($cz8SpecialsLabel) ?>
                    </a>
                    <?php } ?>
                </div>
            </div>
        </div>
    </section>

    <?php if ((int)($tplSetting->DEFINE_MAIN_PAGE_STATUS ?? 0) >= 1 && (int)($tplSetting->DEFINE_MAIN_PAGE_STATUS ?? 0) <= 2 && !empty($define_page) && is_file((string)$define_page)) { ?>
    <div id="indexDefaultMainContent" class="content mb-5">
        <?php require $define_page; ?>
    </div>
    <?php } ?>

    <?php
    if (defined('SQL_SHOW_PRODUCT_INFO_MAIN') && isset($db) && is_object($db)) {
        $show_display_category = $db->Execute(SQL_SHOW_PRODUCT_INFO_MAIN);
        while ($show_display_category && !$show_display_category->EOF) {
            $cfgKey = (string)($show_display_category->fields['configuration_key'] ?? '');
            if ($cfgKey === 'SHOW_PRODUCT_INFO_MAIN_FEATURED_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_featured_products.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_featured_products.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MAIN_SPECIALS_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_specials_default.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_specials_default.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MAIN_NEW_PRODUCTS') {
                require $template->get_template_dir('tpl_modules_whats_new.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_whats_new.php';
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MAIN_UPCOMING') {
                include DIR_WS_MODULES . zen_get_module_directory(FILENAME_UPCOMING_PRODUCTS);
            } elseif ($cfgKey === 'SHOW_PRODUCT_INFO_MAIN_FEATURED_CATEGORIES') {
                require $template->get_template_dir('tpl_modules_featured_categories.php', DIR_WS_TEMPLATE, $current_page_base, 'templates') . '/tpl_modules_featured_categories.php';
            }
            $show_display_category->MoveNext();
        }
    }
    ?>
</div>
