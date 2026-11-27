<?php

declare(strict_types=1);

/**
 * CLI unit & security tests for Cartzilla8Template Task 4:
 * - 5 custom Cartzilla 8 widgets registration & schema/sanitization
 * - LCP & below-the-fold image priority discipline (fetchpriority / loading="lazy")
 * - 5 core widget overrides under cartzilla8/templates/pagebuilder/widgets/
 * - Custom view path fallback when template_key is empty (Admin preview)
 * - ScriptedInstaller idempotent seeding (cz8_home_electronics + home_main_electronics),
 *   validateUpgrade(), and executeUninstall() cleanup
 */

namespace Zencart\ResourceLoaders {
    class TemplateResolver
    {
        public function getTemplateInheritanceChain(string $templateKey): array
        {
            if ($templateKey === 'cartzilla8') {
                return ['cartzilla8', 'template_default'];
            }
            return [$templateKey];
        }

        public function getTemplateFilesystemPath(string $templateKey): ?string
        {
            $root = dirname(__DIR__, 1);
            if ($templateKey === 'cartzilla8') {
                return $root . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8';
            }
            if ($templateKey === 'template_default') {
                return $root . '/zencart/includes/templates/template_default';
            }
            return null;
        }
    }
}

namespace {
    define('IS_ADMIN_FLAG', false);
    define('IS_AJAX_REQUEST', false);
    define('DIR_FS_CATALOG', dirname(__DIR__) . '/zencart/');
    define('DIR_FS_ADMIN', dirname(__DIR__) . '/zencart/admin/');
    define('DIR_WS_CATALOG', '/');
    define('DIR_WS_IMAGES', 'images/');
    define('DIR_WS_TEMPLATE', 'includes/templates/template_default/');
    define('CHARSET', 'utf-8');

    define('TABLE_PRODUCTS', 'products');
    define('TABLE_PRODUCTS_DESCRIPTION', 'products_description');
    define('TABLE_PRODUCTS_TO_CATEGORIES', 'products_to_categories');
    define('TABLE_CATEGORIES', 'categories');
    define('TABLE_CATEGORIES_DESCRIPTION', 'categories_description');
    define('TABLE_FEATURED', 'featured');
    define('TABLE_SPECIALS', 'specials');
    define('TABLE_MANUFACTURERS', 'manufacturers');
    define('TABLE_LANGUAGES', 'languages');
    define('TABLE_CONFIGURATION', 'configuration');
    define('TABLE_CONFIGURATION_GROUP', 'configuration_group');
    define('TABLE_PLUGIN_CONTROL', 'plugin_control');
    define('TABLE_NARVIN_PB_LAYOUTS', 'narvin_pb_layouts');
    define('TABLE_NARVIN_PB_LAYOUT_CONTENT', 'narvin_pb_layout_content');
    define('TABLE_NARVIN_PB_TEMPLATES', 'narvin_pb_templates');
    define('FILENAME_DEFAULT', 'index');
    define('FILENAME_PRODUCT_INFO', 'product_info');
    define('FILENAME_CARTZILLA8_THEME', 'cartzilla8_theme');
    define('DEFAULT_LANGUAGE', 'en');
    define('TEXT_CZ8_ADD_TO_CART', 'Add to cart');
    define('TEXT_CZ8_VIEW_OPTIONS', 'Select options');
    define('TEXT_CZ8_QUICK_VIEW', 'Quick view');

    if (!class_exists('base')) {
        class base
        {
            /** @var array<string, list<object>> */
            public static array $listeners = [];

            public function attach(object $observer, array $events): void
            {
                foreach ($events as $event) {
                    self::$listeners[$event][] = $observer;
                }
            }

            public function notify(string $eventID, mixed $param1 = [], mixed &$param2 = null, mixed &$param3 = null): void
            {
                foreach (self::$listeners[$eventID] ?? [] as $obs) {
                    $snake = strtolower($eventID);
                    if (method_exists($obs, $snake)) {
                        $obs->{$snake}($this, $eventID, $param1, $param2, $param3);
                        continue;
                    }
                    if (method_exists($obs, 'update')) {
                        $obs->update($this, $eventID, $param1, $param2, $param3);
                    }
                }
            }
        }
    }

    if (!function_exists('zen_output_string_protected')) {
        function zen_output_string_protected(mixed $string): string
        {
            return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }
    if (!function_exists('zen_href_link')) {
        function zen_href_link(string $page = '', string $parameters = '', string $connection = 'NONSSL'): string
        {
            return 'index.php?main_page=' . $page . ($parameters !== '' ? '&' . ltrim($parameters, '&') : '');
        }
    }
    if (!function_exists('zen_get_info_page')) {
        function zen_get_info_page(mixed $pid): string
        {
            return 'product_info';
        }
    }
    if (!function_exists('zen_get_products_display_price')) {
        function zen_get_products_display_price(mixed $pid): string
        {
            return '$' . number_format(((int)$pid) * 10 + 9.99, 2);
        }
    }
    if (!function_exists('zen_has_product_attributes')) {
        function zen_has_product_attributes(mixed $pid, bool|string $notReadonly = true): bool
        {
            return (int)$pid === 202;
        }
    }
    if (!function_exists('zen_config')) {
        function zen_config(string $key, mixed $default = ''): mixed
        {
            return $default;
        }
    }
    if (!function_exists('zen_deregister_admin_pages')) {
        function zen_deregister_admin_pages(array $pages): void {}
    }
    if (!function_exists('zen_register_admin_page')) {
        function zen_register_admin_page(string $pageKey, string $langKey, string $mainPage, string $pageParams, string $menuKey, string $displayOnMenu, int $sortOrder): void {}
    }
    if (!function_exists('zen_record_admin_activity')) {
        function zen_record_admin_activity(string $message, string $severity = 'info'): void {}
    }

    // Load NarvinPageBuilder classes
    $npbClasses = dirname(__DIR__) . '/custom/zc_plugins/NarvinPageBuilder/v0.1.0/catalog/includes/classes';
    foreach ([
        $npbClasses . '/Schema/HtmlSanitizer.php',
        $npbClasses . '/Schema/StyleSanitizer.php',
        $npbClasses . '/Schema/CssCompiler.php',
        $npbClasses . '/Schema/TreeSanitizer.php',
        $npbClasses . '/Widgets/WidgetInterface.php',
        $npbClasses . '/Widgets/AbstractWidget.php',
        $npbClasses . '/Widgets/Core/HeadingWidget.php',
        $npbClasses . '/Widgets/Core/TextWidget.php',
        $npbClasses . '/Widgets/Core/ImageWidget.php',
        $npbClasses . '/Widgets/Core/ButtonWidget.php',
        $npbClasses . '/Widgets/Core/HtmlWidget.php',
        $npbClasses . '/Widgets/Core/SpacerDividerWidget.php',
        $npbClasses . '/Widgets/Core/SliderWidget.php',
        $npbClasses . '/Widgets/Core/BannerCountdownWidget.php',
        $npbClasses . '/Widgets/Core/ProductGridWidget.php',
        $npbClasses . '/Widgets/Core/CategoryGridWidget.php',
        $npbClasses . '/Widgets/Core/GlobalTemplateWidget.php',
        $npbClasses . '/Widgets/WidgetRegistry.php',
    ] as $file) {
        require_once $file;
    }

    $cz8Root = dirname(__DIR__) . '/custom/zc_plugins/Cartzilla8Template/v0.1.0';
    require_once $cz8Root . '/catalog/includes/classes/Config/ThemeConfig.php';

    // Load Cartzilla8 custom widgets (must exist!)
    foreach ([
        'HeroSliderWidget.php',
        'BentoPromoWidget.php',
        'BenefitsBarWidget.php',
        'BrandStripWidget.php',
        'DealCountdownWidget.php',
    ] as $wFile) {
        $path = $cz8Root . '/catalog/includes/classes/Widgets/' . $wFile;
        if (!is_file($path)) {
            fwrite(STDERR, "FAIL: Missing widget class file: {$path}\n");
            exit(1);
        }
        require_once $path;
    }

    require_once $cz8Root . '/catalog/includes/classes/observers/auto.Cartzilla8Template.php';

    $failures = 0;
    $assert = static function (bool $cond, string $msg) use (&$failures): void {
        if (!$cond) {
            fwrite(STDERR, "FAIL: {$msg}\n");
            $failures++;
        } else {
            echo "PASS: {$msg}\n";
        }
    };

    // Mock $GLOBALS['zco_notifier'] & observer
    $GLOBALS['zco_notifier'] = new base();
    $GLOBALS['template_dir'] = 'cartzilla8';
    $observer = new zcObserverCartzilla8Template();

    // -------------------------------------------------------------------------
    // 1. WidgetRegistry exports all 5 custom Cartzilla 8 widgets + variants
    // -------------------------------------------------------------------------
    \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::reset();
    $registry = \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::getInstance();
    $exported = $registry->exportForEditor();
    $byType = [];
    foreach ($exported as $item) {
        $byType[$item['type']] = $item;
    }

    $expectedCustomTypes = ['cz8_hero_slider', 'cz8_bento_promo', 'cz8_benefits_bar', 'cz8_brand_strip', 'cz8_deal_countdown'];
    foreach ($expectedCustomTypes as $t) {
        $assert(isset($byType[$t]), "exportForEditor() includes {$t}");
        $assert(($byType[$t]['owner'] ?? '') === 'Cartzilla8Template', "{$t} owner is Cartzilla8Template");
    }

    $pgVariants = array_column($byType['product_grid']['variants'] ?? [], 'key');
    $assert(in_array('electronics', $pgVariants, true), 'product_grid includes electronics variant');

    // -------------------------------------------------------------------------
    // 2. cz8_hero_slider LCP & lazy-loading + XSS sanitization
    // -------------------------------------------------------------------------
    $heroWidget = $registry->get('cz8_hero_slider');
    $assert($heroWidget !== null, 'cz8_hero_slider widget resolved from registry');
    if ($heroWidget !== null) {
        $sanitizedHero = $heroWidget->sanitizeSettings([
            'is_lcp' => true,
            'slides' => [
                [
                    'image' => 'images/hero-1.webp',
                    'alt' => 'Headphones <script>alert(1)</script>',
                    'eyebrow' => 'New Arrival',
                    'title' => 'Wireless Audio Pro',
                    'subtitle' => 'Studio-grade sound',
                    'cta_label' => 'Shop Now',
                    'cta_url' => 'index.php?main_page=products_new',
                ],
                [
                    'image' => 'images/hero-2.webp',
                    'alt' => 'Smartwatch',
                    'eyebrow' => 'Trending',
                    'title' => 'Series 8 Watch',
                    'subtitle' => 'Health & Fitness',
                    'cta_label' => 'Explore',
                    'cta_url' => 'javascript:alert(1)',
                ],
            ],
        ]);
        $assert($sanitizedHero['slides'][1]['cta_url'] === '', 'cz8_hero_slider strips javascript: URLs');
        $assert(!str_contains($sanitizedHero['slides'][0]['alt'], '<script>'), 'cz8_hero_slider strips script tags in alt');

        $heroHtml = $heroWidget->render([
            'id' => 'node_hero_1',
            'node_type' => 'widget',
            'widget_type' => 'cz8_hero_slider',
            'variant' => 'electronics',
            'settings' => $sanitizedHero,
        ], ['template_key' => 'cartzilla8']);

        preg_match_all('/<img\b[^>]*>/i', $heroHtml, $imgMatches);
        $imgs = $imgMatches[0] ?? [];
        $assert(count($imgs) === 2, 'cz8_hero_slider rendered 2 slide <img> tags');
        if (count($imgs) === 2) {
            $assert(str_contains($imgs[0], 'fetchpriority="high"'), 'cz8_hero_slider slide 1 has fetchpriority="high"');
            $assert(!str_contains($imgs[0], 'loading="lazy"'), 'cz8_hero_slider slide 1 has NO loading="lazy"');
            $assert(str_contains($imgs[1], 'fetchpriority="low"'), 'cz8_hero_slider slide 2 has fetchpriority="low"');
            $assert(str_contains($imgs[1], 'loading="lazy"'), 'cz8_hero_slider slide 2 has loading="lazy"');
        }

        // Non-LCP mode
        $nonLcpSettings = $sanitizedHero;
        $nonLcpSettings['is_lcp'] = false;
        $heroNonLcpHtml = $heroWidget->render([
            'id' => 'node_hero_nonlcp',
            'node_type' => 'widget',
            'widget_type' => 'cz8_hero_slider',
            'settings' => $nonLcpSettings,
        ], ['template_key' => '']);
        $assert(!str_contains($heroNonLcpHtml, 'fetchpriority="high"'), 'cz8_hero_slider with is_lcp=false omits fetchpriority="high" and renders via customViewPath');
    }

    // -------------------------------------------------------------------------
    // 3. Mock $db for product_grid, category_grid, cz8_brand_strip, cz8_deal_countdown
    // -------------------------------------------------------------------------
    class MockResultSet implements IteratorAggregate
    {
        public bool $EOF;
        public array $fields = [];
        /** @var list<array<string, mixed>> */
        private array $rows;

        /** @param list<array<string, mixed>> $rows */
        public function __construct(array $rows)
        {
            $this->rows = $rows;
            $this->EOF = ($rows === []);
            $this->fields = $rows[0] ?? [];
        }

        public function getIterator(): Traversable
        {
            return new ArrayIterator($this->rows);
        }
    }

    class MockQueryFactory
    {
        public bool $emptyCatalog = false;
        /** @var list<string> */
        public array $executedSqls = [];
        public function bindVars(string $sql, string $param, mixed $val, string $type): string
        {
            if ($type === 'integer') {
                return str_replace($param, (string)(int)$val, $sql);
            }
            return str_replace($param, "'" . addslashes((string)$val) . "'", $sql);
        }

        public function Execute(string $sql, int|string|bool|null $limit = null): MockResultSet
        {
            $limitInt = (int)$limit;
            if ($limitInt) {
                $sql .= ' LIMIT ' . $limitInt;
            }
            $this->executedSqls[] = $sql;
            if ($this->emptyCatalog) {
                if (str_contains($sql, 'COUNT(*)')) {
                    return new MockResultSet([['total' => 0]]);
                }
                return new MockResultSet([]);
            }
            if (str_contains($sql, 'COUNT(*)')) {
                return new MockResultSet([['total' => 12]]);
            }
            if (str_contains($sql, TABLE_PRODUCTS)) {
                $rows = [
                    [
                        'products_id' => 101,
                        'products_image' => 'prod-101.webp',
                        'products_price' => '199.00',
                        'products_tax_class_id' => 0,
                        'products_model' => 'EL-101',
                        'products_quantity' => 5,
                        'master_categories_id' => 1,
                        'products_name' => 'Noise Cancelling Headphones',
                    ],
                    [
                        'products_id' => 202,
                        'products_image' => '',
                        'products_price' => '299.00',
                        'products_tax_class_id' => 0,
                        'products_model' => 'EL-202',
                        'products_quantity' => 8,
                        'master_categories_id' => 2,
                        'products_name' => 'Pro Smartphone',
                    ],
                ];
                if (str_contains($sql, TABLE_SPECIALS)) {
                    // Simulate duplicate join row for product 101 to verify PHP deduplication
                    $rows[] = $rows[0];
                }
                return new MockResultSet($rows);
            }
            if (str_contains($sql, TABLE_CATEGORIES)) {
                return new MockResultSet([
                    ['categories_id' => 1, 'categories_image' => 'cat-audio.webp', 'categories_name' => 'Audio'],
                    ['categories_id' => 2, 'categories_image' => '', 'categories_name' => 'Smartphones'],
                ]);
            }
            if (str_contains($sql, TABLE_MANUFACTURERS)) {
                return new MockResultSet([
                    ['manufacturers_id' => 1, 'manufacturers_name' => 'SonicTech', 'manufacturers_image' => 'brand-sonic.webp'],
                    ['manufacturers_id' => 2, 'manufacturers_name' => 'NovaGear', 'manufacturers_image' => ''],
                ]);
            }
            return new MockResultSet([]);
        }
    }

    $mockDb = new MockQueryFactory();
    $GLOBALS['db'] = $mockDb;

    // -------------------------------------------------------------------------
    // 4. product_grid override with template_key = 'cartzilla8' (N and 0 products)
    // -------------------------------------------------------------------------
    $pgWidget = $registry->get('product_grid');
    $assert($pgWidget !== null, 'product_grid widget exists');
    if ($pgWidget !== null) {
        $pgHtml = $pgWidget->render([
            'id' => 'node_pg_1',
            'node_type' => 'widget',
            'widget_type' => 'product_grid',
            'variant' => 'electronics',
            'settings' => [
                'title' => 'Trending Electronics',
                'source' => 'new',
                'limit' => 4,
                'display_mode' => 'grid',
                'columns_desktop' => '4',
                'show_price' => true,
                'show_add_to_cart' => true,
            ],
        ], ['template_key' => 'cartzilla8', 'language_id' => 1]);

        $assert(str_contains($pgHtml, 'product-card'), 'product_grid cartzilla8 view renders .product-card');
        $assert(str_contains($pgHtml, 'Noise Cancelling Headphones'), 'product_grid renders product 101 name');
        $assert(str_contains($pgHtml, 'data-cz8-add-to-cart="1"'), 'product_grid renders AJAX add-to-cart button for simple product');
        $assert(str_contains($pgHtml, 'Select options'), 'product_grid renders attribute link for product 202 with attributes');
        $assert(str_contains($pgHtml, 'loading="lazy"'), 'product_grid images use loading="lazy"');
        $assert(!str_contains($pgHtml, 'fetchpriority="high"'), 'product_grid never emits fetchpriority="high"');

        // Carousel mode
        $pgCarouselHtml = $pgWidget->render([
            'id' => 'node_pg_car',
            'node_type' => 'widget',
            'widget_type' => 'product_grid',
            'variant' => 'electronics',
            'settings' => ['display_mode' => 'carousel', 'columns_desktop' => '4'],
        ], ['template_key' => 'cartzilla8', 'language_id' => 1]);
        $assert(str_contains($pgCarouselHtml, 'data-swiper='), 'product_grid carousel mode uses Cartzilla 8 Swiper');

        // 0 products
        $mockDb->emptyCatalog = true;
        $pgEmptyHtml = $pgWidget->render([
            'id' => 'node_pg_empty',
            'node_type' => 'widget',
            'widget_type' => 'product_grid',
            'variant' => 'electronics',
            'settings' => ['title' => 'Empty Grid', 'display_mode' => 'grid'],
        ], ['template_key' => 'cartzilla8', 'language_id' => 1]);
        $assert(str_contains($pgEmptyHtml, 'Empty Grid') && str_contains($pgEmptyHtml, 'npb-widget-product_grid'), 'product_grid handles 0 products cleanly');
        $mockDb->emptyCatalog = false;
    }

    // -------------------------------------------------------------------------
    // 5. Remaining 4 Core Widget Overrides (slider, category_grid, banner_countdown, button)
    // -------------------------------------------------------------------------
    $sliderWidget = $registry->get('slider');
    $sliderHtml = $sliderWidget->render([
        'id' => 'node_core_slider',
        'node_type' => 'widget',
        'widget_type' => 'slider',
        'variant' => 'electronics_hero',
        'settings' => [
            'is_lcp' => true,
            'slides' => [
                ['image' => 'images/s1.webp', 'alt' => 'S1', 'title' => 'Slide 1', 'cta_label' => 'Go', 'cta_url' => 'index.php'],
                ['image' => 'images/s2.webp', 'alt' => 'S2', 'title' => 'Slide 2', 'cta_label' => 'Go', 'cta_url' => 'index.php'],
            ],
        ],
    ], ['template_key' => 'cartzilla8']);
    preg_match_all('/<img\b[^>]*>/i', $sliderHtml, $coreSliderImgs);
    $assert(count($coreSliderImgs[0] ?? []) === 2, 'core slider cartzilla8 override renders 2 slide images');
    $assert(str_contains($coreSliderImgs[0][0] ?? '', 'fetchpriority="high"') && !str_contains($coreSliderImgs[0][0] ?? '', 'loading="lazy"'), 'core slider slide 1 LCP priority OK');
    $assert(str_contains($coreSliderImgs[0][1] ?? '', 'fetchpriority="low"') && str_contains($coreSliderImgs[0][1] ?? '', 'loading="lazy"'), 'core slider slide 2 lazy priority OK');

    $catWidget = $registry->get('category_grid');
    $catHtml = $catWidget->render([
        'id' => 'node_cat_1',
        'node_type' => 'widget',
        'widget_type' => 'category_grid',
        'variant' => 'electronics',
        'settings' => ['title' => 'Browse Categories', 'show_counts' => true],
    ], ['template_key' => 'cartzilla8', 'language_id' => 1]);
    $assert(str_contains($catHtml, 'Audio') && str_contains($catHtml, 'loading="lazy"'), 'category_grid cartzilla8 override renders categories with lazy loading');

    $bannerWidget = $registry->get('banner_countdown');
    $bannerHtml = $bannerWidget->render([
        'id' => 'node_bc_1',
        'node_type' => 'widget',
        'widget_type' => 'banner_countdown',
        'variant' => 'electronics_deals',
        'settings' => [
            'image' => 'images/promo.webp',
            'alt' => 'Deal Banner',
            'loading_priority' => 'lazy',
            'title' => 'Weekend Flash Sale',
            'end_datetime' => '2027-12-31T23:59:59',
            'cta_label' => 'Shop Deals',
            'cta_url' => 'index.php?main_page=specials',
        ],
    ], ['template_key' => 'cartzilla8']);
    $assert(str_contains($bannerHtml, 'loading="lazy"') && str_contains($bannerHtml, 'data-countdown-date='), 'banner_countdown cartzilla8 override renders Timezz countdown and lazy image');

    $btnWidget = $registry->get('button');
    $btnHtml = $btnWidget->render([
        'id' => 'node_btn_1',
        'node_type' => 'widget',
        'widget_type' => 'button',
        'variant' => 'pill',
        'settings' => ['label' => 'View All', 'url' => 'https://example.com', 'target' => '_blank', 'style' => 'primary'],
    ], ['template_key' => 'cartzilla8']);
    $assert(str_contains($btnHtml, 'rounded-pill') && str_contains($btnHtml, 'rel="noopener noreferrer"'), 'button cartzilla8 override renders pill variant and safe target=_blank');

    // -------------------------------------------------------------------------
    // 6. Remaining 4 Custom Cartzilla 8 Widgets
    // -------------------------------------------------------------------------
    $bentoWidget = $registry->get('cz8_bento_promo');
    $bentoHtml = $bentoWidget->render([
        'id' => 'node_bento_1',
        'node_type' => 'widget',
        'widget_type' => 'cz8_bento_promo',
        'variant' => 'electronics',
        'settings' => $bentoWidget->getDefaults(),
    ], ['template_key' => '']);
    $assert(str_contains($bentoHtml, 'npb-widget-cz8_bento_promo') && str_contains($bentoHtml, 'row'), 'cz8_bento_promo renders cleanly via customViewPath');

    $benefitsWidget = $registry->get('cz8_benefits_bar');
    $cleanBenefits = $benefitsWidget->sanitizeSettings([
        'columns_desktop' => '4',
        'items' => [
            ['icon' => 'ci-evil-xss" onclick="alert(1)', 'title' => 'Fast Delivery', 'description' => 'Over $50'],
        ],
    ]);
    $assert($cleanBenefits['items'][0]['icon'] === 'ci-delivery', 'cz8_benefits_bar allow-lists icon classes');
    $benefitsHtml = $benefitsWidget->render([
        'id' => 'node_ben_1',
        'node_type' => 'widget',
        'widget_type' => 'cz8_benefits_bar',
        'settings' => $cleanBenefits,
    ], ['template_key' => 'cartzilla8']);
    $assert(str_contains($benefitsHtml, 'ci-delivery') && str_contains($benefitsHtml, 'Fast Delivery'), 'cz8_benefits_bar renders icon & text');

    $brandWidget = $registry->get('cz8_brand_strip');
    $brandHtml = $brandWidget->render([
        'id' => 'node_brd_1',
        'node_type' => 'widget',
        'widget_type' => 'cz8_brand_strip',
        'variant' => 'grid',
        'settings' => ['title' => 'Top Brands', 'source' => 'manufacturers', 'limit' => 6],
    ], ['template_key' => 'cartzilla8']);
    $assert(str_contains($brandHtml, 'SonicTech') && str_contains($brandHtml, 'loading="lazy"'), 'cz8_brand_strip renders manufacturers with lazy logos');

    $dealWidget = $registry->get('cz8_deal_countdown');
    $mockDb->executedSqls = [];
    $dealHtml = $dealWidget->render([
        'id' => 'node_deal_1',
        'node_type' => 'widget',
        'widget_type' => 'cz8_deal_countdown',
        'variant' => 'electronics',
        'settings' => [
            'title' => 'Special offers for you',
            'end_datetime' => '2027-12-31T23:59:59',
            'source' => 'specials',
            'limit' => 4,
        ],
    ], ['template_key' => 'cartzilla8', 'language_id' => 1]);
    $assert(str_contains($dealHtml, 'data-countdown-date=') && str_contains($dealHtml, 'product-card') && str_contains($dealHtml, 'data-days'), 'cz8_deal_countdown renders Timezz countdown and reuses product cards');
    $dealSql = $mockDb->executedSqls[0] ?? '';
    $assert(!str_contains(strtoupper($dealSql), 'SELECT DISTINCT'), 'cz8_deal_countdown avoids SELECT DISTINCT with non-selected ORDER BY columns');
    $assert(substr_count($dealHtml, 'class="product-card ') === 2, 'cz8_deal_countdown deduplicates duplicate product IDs in PHP');

    // -------------------------------------------------------------------------
    // 7. ScriptedInstaller seeding, idempotency, validateUpgrade, uninstall
    // -------------------------------------------------------------------------
    class MockErrorContainer
    {
        public array $errors = [];
        public function addError(int $code, string $msg, bool $isSql, string $publicMsg): void
        {
            $this->errors[] = $publicMsg;
        }
    }

    class MockInstallerDb
    {
        public bool $pageBuilderEnabled = true;
        public int $error_number = 0;
        public string $error_text = '';
        public bool $dieOnErrors = false;
        private int $nextId = 1;
        private int $lastInsertId = 0;
        public array $configGroups = ['Cartzilla 8 Template' => 55];
        public array $configs = [];
        public array $templates = [];
        public array $layouts = [];
        public array $layoutContent = [];
        public array $languages = [
            ['languages_id' => 1, 'code' => 'en'],
            ['languages_id' => 2, 'code' => 'es'],
        ];
        public array $deletedConfigGroups = [];
        /** @var list<string> */
        public array $executedSqls = [];

        public function prepare_input(string $v): string
        {
            return addslashes($v);
        }

        public function bindVars(string $sql, string $param, mixed $val, string $type): string
        {
            if ($type === 'integer') {
                return str_replace($param, (string)(int)$val, $sql);
            }
            return str_replace($param, "'" . addslashes((string)$val) . "'", $sql);
        }

        public function insert_ID(): int
        {
            return $this->lastInsertId;
        }

        public function affectedRows(): int
        {
            return 1;
        }

        public function Execute(string $sql, int|string|bool|null $limit = null): MockResultSet
        {
            $limitInt = (int)$limit;
            if ($limitInt) {
                $sql .= ' LIMIT ' . $limitInt;
            }
            $s = trim($sql);
            $this->executedSqls[] = $s;

            if (preg_match('/^SHOW\s+TABLES\s+LIKE\b.*\bLIMIT\b/i', $s) === 1) {
                throw new \RuntimeException('Invalid SQL: SHOW TABLES LIKE must not include LIMIT: ' . $s);
            }
            if (preg_match('/\bLIMIT\s+\d+\s+LIMIT\s+\d+/i', $s) === 1) {
                throw new \RuntimeException('Invalid SQL: duplicate LIMIT clause: ' . $s);
            }

            if (stripos($s, 'SHOW TABLES LIKE') === 0) {
                return new MockResultSet([['table' => 'exists']]);
            }
            if (str_contains($s, TABLE_PLUGIN_CONTROL)) {
                return $this->pageBuilderEnabled
                    ? new MockResultSet([['status' => 1]])
                    : new MockResultSet([]);
            }
            if (str_contains($s, TABLE_CONFIGURATION_GROUP)) {
                if (stripos($s, 'SELECT') === 0) {
                    return new MockResultSet([['configuration_group_id' => 55]]);
                }
                if (stripos($s, 'DELETE') === 0) {
                    $this->deletedConfigGroups[] = $s;
                    return new MockResultSet([]);
                }
            }
            if (str_contains($s, TABLE_LANGUAGES)) {
                return new MockResultSet($this->languages);
            }
            if (str_contains($s, TABLE_NARVIN_PB_TEMPLATES)) {
                if (stripos($s, 'SELECT') === 0) {
                    if (preg_match("/template_key\s*=\s*'([^']+)'/", $s, $m)) {
                        foreach ($this->templates as $row) {
                            if ($row['template_key'] === $m[1]) {
                                return new MockResultSet([$row]);
                            }
                        }
                        return new MockResultSet([]);
                    }
                    return new MockResultSet($this->templates);
                }
                if (stripos($s, 'DELETE') === 0) {
                    $this->templates = array_values(array_filter(
                        $this->templates,
                        static fn(array $r): bool => ($r['source_plugin'] ?? '') !== 'Cartzilla8Template'
                    ));
                    return new MockResultSet([]);
                }
            }
            if (str_contains($s, TABLE_NARVIN_PB_LAYOUT_CONTENT)) {
                if (stripos($s, 'SELECT') === 0 && preg_match('/layout_id\s*=\s*(\d+)\s+AND\s+language_id\s*=\s*(\d+)/', $s, $m)) {
                    foreach ($this->layoutContent as $row) {
                        if ((int)$row['layout_id'] === (int)$m[1] && (int)$row['language_id'] === (int)$m[2]) {
                            return new MockResultSet([$row]);
                        }
                    }
                    return new MockResultSet([]);
                }
                if (stripos($s, 'DELETE') === 0 && preg_match('/layout_id\s+IN\s*\(([^)]+)\)/i', $s, $m)) {
                    $ids = array_map('intval', explode(',', $m[1]));
                    $this->layoutContent = array_values(array_filter(
                        $this->layoutContent,
                        static fn(array $r): bool => !in_array((int)$r['layout_id'], $ids, true)
                    ));
                }
            }
            if (str_contains($s, TABLE_NARVIN_PB_LAYOUTS)) {
                if (stripos($s, 'SELECT') === 0) {
                    $rows = array_values(array_filter(
                        $this->layouts,
                        static fn(array $r): bool => ($r['layout_key'] ?? '') === 'home_main_electronics' && ($r['template_key'] ?? '') === 'cartzilla8'
                    ));
                    return new MockResultSet($rows);
                }
                if (stripos($s, 'DELETE') === 0) {
                    $this->layouts = array_values(array_filter(
                        $this->layouts,
                        static fn(array $r): bool => !(($r['layout_key'] ?? '') === 'home_main_electronics' && ($r['template_key'] ?? '') === 'cartzilla8')
                    ));
                }
            }
            return new MockResultSet([]);
        }

        public function perform(string $table, array $data, string $action = 'INSERT', string $where = ''): void
        {
            $row = [];
            foreach ($data as $field) {
                $row[$field['fieldName']] = $field['value'];
            }
            if ($table === TABLE_NARVIN_PB_TEMPLATES && $action === 'INSERT') {
                $this->lastInsertId = $this->nextId++;
                $row['template_id'] = $this->lastInsertId;
                $this->templates[] = $row;
            } elseif ($table === TABLE_NARVIN_PB_LAYOUTS && $action === 'INSERT') {
                $this->lastInsertId = $this->nextId++;
                $row['layout_id'] = $this->lastInsertId;
                $this->layouts[] = $row;
            } elseif ($table === TABLE_NARVIN_PB_LAYOUT_CONTENT && $action === 'INSERT') {
                $this->layoutContent[] = $row;
            } elseif ($table === TABLE_CONFIGURATION && $action === 'INSERT') {
                $this->configs[] = $row;
            }
        }
    }

    // Minimal ScriptedInstaller base stub if Zen Cart autoloader isn't booted
    if (!class_exists('Zencart\PluginSupport\ScriptedInstaller')) {
        eval('
            namespace Zencart\PluginSupport;
            class ScriptedInstaller {
                public function __construct(protected mixed $dbConn, protected mixed $errorContainer) {}
                protected function executeInstall() { return true; }
                protected function executeUpgrade($oldVersion) { return true; }
                protected function executeUninstall() { return true; }
                protected function executeInstallerSelectQuery(string $sql, int $limit = 0): mixed { return $this->dbConn->Execute($sql, $limit); }
                protected function executeInstallerSql(string $sql): bool { $this->dbConn->Execute($sql); return true; }
                protected function executeInstallerDbPerform(string $table, array $data, string $action = "INSERT", string $where = ""): void { $this->dbConn->perform($table, $data, $action, $where); }
                protected function getOrCreateConfigGroupId(string $title, string $desc): int { return 55; }
                protected function addConfigurationKey(string $key, array $opts): void {}
                protected function deleteConfigurationKeys(array $keys): void {}
                protected function deleteConfigurationGroup(int|string $group, bool $cascade = false): int {
                    $this->dbConn->Execute("DELETE FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_title = \x27" . $group . "\x27");
                    return 1;
                }
            }
        ');
    }

    require_once $cz8Root . '/Installer/ScriptedInstaller.php';

    $installerDb = new MockInstallerDb();
    $errorContainer = new MockErrorContainer();
    $installer = new class($installerDb, $errorContainer) extends ScriptedInstaller {
        public function runValidateUpgrade(string $old): bool { return $this->validateUpgrade($old); }
        public function runInstall(): mixed { return $this->executeInstall(); }
        public function runUpgrade(string $old): mixed { return $this->executeUpgrade($old); }
        public function runUninstall(): mixed { return $this->executeUninstall(); }
    };

    $installerDb->pageBuilderEnabled = false;
    $assert($installer->runValidateUpgrade('0.1.0') === false, 'validateUpgrade() blocks when NarvinPageBuilder is disabled');
    $installerDb->pageBuilderEnabled = true;
    $assert($installer->runValidateUpgrade('0.1.0') === true, 'validateUpgrade() passes when NarvinPageBuilder is enabled');

    $installer->runInstall();
    $assert(count($installerDb->templates) === 1, 'executeInstall() seeds 1 template row (cz8_home_electronics)');
    $assert(($installerDb->templates[0]['template_key'] ?? '') === 'cz8_home_electronics', 'Seeded template_key is cz8_home_electronics');
    $assert(($installerDb->templates[0]['source_plugin'] ?? '') === 'Cartzilla8Template', 'Seeded source_plugin is Cartzilla8Template');
    $assert(count($installerDb->layouts) === 1, 'executeInstall() seeds 1 layout row (home_main_electronics)');
    $assert(($installerDb->layouts[0]['layout_key'] ?? '') === 'home_main_electronics' && ($installerDb->layouts[0]['template_key'] ?? '') === 'cartzilla8' && (int)($installerDb->layouts[0]['status'] ?? 0) === 1, 'Seeded active home_main_electronics zone for cartzilla8');
    $assert(count($installerDb->layoutContent) === 2, 'executeInstall() seeds layout content for EN and ES');

    // Sanitization round-trip check on seeded tree
    $seededTree = json_decode((string)($installerDb->templates[0]['tree_json'] ?? '{}'), true);
    $sanitizedSeeded = \Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\TreeSanitizer::sanitize($seededTree, $registry);
    $assert(count($sanitizedSeeded['nodes']) >= 5, 'TreeSanitizer preserves seeded cz8_home_electronics section tree');

    // Idempotency check
    $installer->runUpgrade('0.1.0');
    $assert(count($installerDb->templates) === 1, 'executeUpgrade() is idempotent for cz8_home_electronics');
    $assert(count($installerDb->layouts) === 1, 'executeUpgrade() is idempotent for home_main_electronics');
    $assert(count($installerDb->layoutContent) === 2, 'executeUpgrade() is idempotent for layout content');

    // Uninstall cleanup
    $installer->runUninstall();
    $assert(count($installerDb->deletedConfigGroups) === 1, 'executeUninstall() deletes Cartzilla 8 Template config group');
    $assert(count($installerDb->templates) === 0, 'executeUninstall() removes Cartzilla8Template template seeds');
    $assert(count($installerDb->layouts) === 0 && count($installerDb->layoutContent) === 0, 'executeUninstall() removes home_main_electronics layout & content');

    $badLimitSql = array_filter($installerDb->executedSqls, static fn(string $sql): bool =>
        preg_match('/^SHOW\s+TABLES\s+LIKE\b.*\bLIMIT\b/i', $sql) === 1
        || preg_match('/\bLIMIT\s+\d+\s+LIMIT\s+\d+/i', $sql) === 1
    );
    $assert($badLimitSql === [] && count($installerDb->executedSqls) > 0, 'ScriptedInstaller executes zero SHOW TABLES LIKE ... LIMIT or duplicate LIMIT ... LIMIT queries');

    // Verify Admin observer registers all 5 Cartzilla 8 widgets + variants cleanly under IS_ADMIN_FLAG=true
    $adminObserverPath = $cz8Root . '/admin/includes/classes/observers/auto.Cartzilla8Admin.php';
    $pbPluginRoot = dirname(__DIR__) . '/custom/zc_plugins/NarvinPageBuilder/v0.1.0';
    $assert(is_file($adminObserverPath), 'Admin observer auto.Cartzilla8Admin.php exists');
    $adminProbeCode = 'define("IS_ADMIN_FLAG", true); define("DIR_FS_CATALOG", ' . var_export(dirname(__DIR__) . '/zencart/', true) . ');'
        . ' $GLOBALS["zco_notifier"] = new class { public array $l = []; public function attach($o, $e){ foreach($e as $ev) $this->l[$ev][]=$o; } public function notify($ev, $p1=[], &$p2=null){ foreach($this->l[$ev]??[] as $o) $o->notify_narvin_pb_register_widgets($this, $ev, $p1, $p2); } };'
        . ' class base { public function attach($o, $e){ $GLOBALS["zco_notifier"]->attach($o, $e); } }'
        . ' require_once ' . var_export($pbPluginRoot . '/catalog/includes/classes/Schema/HtmlSanitizer.php', true) . ';'
        . ' require_once ' . var_export($pbPluginRoot . '/catalog/includes/classes/Widgets/WidgetInterface.php', true) . ';'
        . ' require_once ' . var_export($pbPluginRoot . '/catalog/includes/classes/Widgets/AbstractWidget.php', true) . ';'
        . ' foreach (glob(' . var_export($pbPluginRoot . '/catalog/includes/classes/Widgets/Core/*.php', true) . ') as $f) require_once $f;'
        . ' require_once ' . var_export($pbPluginRoot . '/catalog/includes/classes/Widgets/WidgetRegistry.php', true) . ';'
        . ' require_once ' . var_export($adminObserverPath, true) . ';'
        . ' new zcObserverCartzilla8Admin();'
        . ' $reg = \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::getInstance();'
        . ' echo json_encode(["types" => array_column($reg->exportForEditor(), "type"), "pg" => array_column($reg->getVariantsFor("product_grid"), "key")]);';
    $adminProbeOut = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($adminProbeCode));
    $adminProbeData = is_string($adminProbeOut) ? json_decode($adminProbeOut, true) : null;
    $adminTypes = is_array($adminProbeData['types'] ?? null) ? $adminProbeData['types'] : [];
    foreach (['cz8_hero_slider', 'cz8_bento_promo', 'cz8_benefits_bar', 'cz8_brand_strip', 'cz8_deal_countdown'] as $wType) {
        $assert(in_array($wType, $adminTypes, true), 'Admin observer registers ' . $wType . ' in WidgetRegistry');
    }
    $assert(
        in_array('electronics', is_array($adminProbeData['pg'] ?? null) ? $adminProbeData['pg'] : [], true),
        'Admin observer registers Cartzilla 8 product_grid electronics variant'
    );

    // Verify Admin theme customizer prefixes color inputs to avoid Zen Cart core info sanitizer stripping #
    $adminThemeSrc = (string)file_get_contents($cz8Root . '/admin/cartzilla8_theme.php');
    $assert(
        str_contains($adminThemeSrc, 'name="cz8_color_')
        && !preg_match('/<input[^>]+name="<\?=\s*zen_output_string_protected\(\$cKey\)\s*\?>"/', $adminThemeSrc),
        'admin/cartzilla8_theme.php prefixes color POST field names with cz8_color_'
    );

    // Verify cz8_deal_countdown compact variant renders tighter spacing and smaller heading on storefront
    $dealCompactHtml = $dealWidget->render([
        'id' => 'node_deal_compact',
        'node_type' => 'widget',
        'widget_type' => 'cz8_deal_countdown',
        'variant' => 'compact',
        'settings' => [
            'title' => 'Compact Deals',
            'source' => 'specials',
            'limit' => 4,
        ],
    ], ['template_key' => 'cartzilla8', 'language_id' => 1]);
    $assert(
        str_contains($dealCompactHtml, 'h4 mb-0') && str_contains($dealCompactHtml, 'pb-2 mb-3') && str_contains($dealCompactHtml, 'g-3'),
        'cz8_deal_countdown compact variant uses tighter header and grid spacing'
    );
    $assert(
        str_contains($dealHtml, 'h3 mb-0') && str_contains($dealHtml, 'pb-3 mb-4') && str_contains($dealHtml, 'g-4'),
        'cz8_deal_countdown electronics variant preserves default heading and grid spacing'
    );

    // Verify Page Builder admin JS has dedicated cz8_deal_countdown canvas renderer separated from banner_countdown
    $pbAdminJs = (string)file_get_contents($pbPluginRoot . '/admin/includes/javascript/narvin_page_builder.js');
    $assert(
        !str_contains($pbAdminJs, "node.widget_type === 'banner_countdown' || node.widget_type === 'cz8_deal_countdown'")
        && str_contains($pbAdminJs, "node.widget_type === 'cz8_deal_countdown'")
        && str_contains($pbAdminJs, 'npb-w-deal-section')
        && str_contains($pbAdminJs, 'npb-w-deal-countdown')
        && str_contains($pbAdminJs, 'view_all_label')
        && str_contains($pbAdminJs, 'show_price')
        && str_contains($pbAdminJs, 'show_add_to_cart'),
        'Page Builder admin JS renders dedicated countdown header + product grid canvas preview for cz8_deal_countdown'
    );

    echo "\nTotal failures: {$failures}\n";
    exit($failures === 0 ? 0 : 1);
}
