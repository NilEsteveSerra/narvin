<?php

declare(strict_types=1);

/**
 * CLI unit & rendering tests for Cartzilla8Template Task 5:
 * - Complete override coverage for Home, Catalog, Search, Brands, 10 Centerbox/Listing modules, and all 30 sideboxes
 * - PageBuilder active home_main / home_main_<preset> suppression vs Review Focus #5 empty-zone fallback
 * - Mobile #shopFilters offcanvas trigger, filter/sort toolbar, product_card_renderer integration, Bootstrap pagination
 * - Zero PHP E_ALL notices/warnings/deprecations across all templates (populated & 0-item empty states)
 * - XSS escaping of $box_id, $title, product/category/brand names, and zero legacy template_default / assets/img/ references
 */

error_reporting(E_ALL);
$phpDiagnostics = [];
set_error_handler(static function (int $severity, string $message, string $file, int $line) use (&$phpDiagnostics): bool {
    $phpDiagnostics[] = sprintf('[%d] %s (%s:%d)', $severity, $message, basename($file), $line);
    return true;
});

define('IS_ADMIN_FLAG', false);
define('IS_AJAX_REQUEST', false);
define('DIR_FS_CATALOG', dirname(__DIR__) . '/zencart/');
define('DIR_FS_ADMIN', dirname(__DIR__) . '/zencart/admin/');
define('DIR_WS_CATALOG', '/');
define('DIR_WS_IMAGES', 'images/');
define('DIR_WS_MODULES', __DIR__ . '/_mock_modules/');
define('DIR_WS_TEMPLATE', 'custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/');
define('CHARSET', 'utf-8');
define('TOPMOST_CATEGORY_PARENT_ID', 0);

define('TABLE_PRODUCTS', 'products');
define('TABLE_PRODUCTS_DESCRIPTION', 'products_description');
define('TABLE_PRODUCTS_TO_CATEGORIES', 'products_to_categories');
define('TABLE_CATEGORIES', 'categories');
define('TABLE_CATEGORIES_DESCRIPTION', 'categories_description');
define('TABLE_FEATURED', 'featured');
define('TABLE_FEATURED_CATEGORIES', 'featured_categories');
define('TABLE_SPECIALS', 'specials');
define('TABLE_MANUFACTURERS', 'manufacturers');
define('TABLE_BANNERS', 'banners');
define('TABLE_CONFIGURATION', 'configuration');
define('TABLE_NARVIN_PB_LAYOUTS', 'narvin_pb_layouts');
define('TABLE_NARVIN_PB_LAYOUT_CONTENT', 'narvin_pb_layout_content');
define('TABLE_NARVIN_PB_TEMPLATES', 'narvin_pb_templates');

define('FILENAME_DEFAULT', 'index');
define('FILENAME_PRODUCT_INFO', 'product_info');
define('FILENAME_PRODUCTS_ALL', 'products_all');
define('FILENAME_PRODUCTS_NEW', 'products_new');
define('FILENAME_SPECIALS', 'specials');
define('FILENAME_FEATURED_PRODUCTS', 'featured_products');
define('FILENAME_FEATURED_CATEGORIES', 'featured_categories');
define('FILENAME_BRANDS', 'brands');
define('FILENAME_SEARCH', 'search');
define('FILENAME_SEARCH_RESULT', 'search_result');
define('FILENAME_SHOPPING_CART', 'shopping_cart');
define('FILENAME_GV_SEND', 'gv_send');
define('FILENAME_REDIRECT', 'redirect');
define('FILENAME_POPUP_SEARCH_HELP', 'popup_search_help');
define('FILENAME_PRODUCT_REVIEWS_INFO', 'product_reviews_info');
define('FILENAME_PRODUCT_REVIEWS_WRITE', 'product_reviews_write');
define('FILENAME_PRODUCT_LISTING', 'product_listing');
define('FILENAME_FEATURED_PRODUCTS_MODULE', 'featured_products');
define('FILENAME_FEATURED_CATEGORIES_MODULE', 'featured_categories');
define('FILENAME_SPECIALS_INDEX', 'specials_index');
define('FILENAME_NEW_PRODUCTS', 'new_products');
define('FILENAME_UPCOMING_PRODUCTS', 'upcoming_products');
define('FILENAME_CATEGORIES_TABS', 'categories_tabs');
define('FILENAME_CATEGORY_ICON_DISPLAY', 'category_icon_display');
define('FILENAME_PRODUCT_LISTING_ALPHA_SORTER', 'product_listing_alpha_sorter');

define('SQL_SHOW_PRODUCT_INFO_MAIN', 'mock_main_centerboxes');
define('SQL_SHOW_PRODUCT_INFO_CATEGORY', 'mock_cat_centerboxes');
define('SQL_SHOW_PRODUCT_INFO_MISSING', 'mock_missing_centerboxes');
define('SQL_SHOW_PRODUCT_INFO_LISTING_BELOW', 'mock_below_centerboxes');

define('HEADING_TITLE', 'Welcome to Cartzilla8');
define('HEADING_TITLE_1', 'Advanced Search');
define('HEADING_TITLE_NESTED', 'Browse Categories');
define('TEXT_DISPLAY_NUMBER_OF_PRODUCTS', 'Displaying %d to %d (of %d products)');
define('TEXT_NO_PRODUCTS', 'There are no products to list in this category.');
define('TEXT_NO_FEATURED_CATEGORIES', 'No featured categories available.');
define('NO_BRANDS_AVAILABLE', 'No brands available.');
define('FEATURED_BRANDS', 'Featured Brands');
define('OTHER_BRANDS', 'All Brands');
define('TEXT_SHOW', 'Filter:');
define('TEXT_INFO_SORT_BY', 'Sort by:');
define('TEXT_INFO_SORT_BY_RECOMMENDED', 'Recommended');
define('TEXT_INFO_SORT_BY_PRODUCTS_NAME', 'Name (A-Z)');
define('TEXT_INFO_SORT_BY_PRODUCTS_NAME_DESC', 'Name (Z-A)');
define('TEXT_INFO_SORT_BY_PRODUCTS_PRICE', 'Price: Low to High');
define('TEXT_INFO_SORT_BY_PRODUCTS_PRICE_DESC', 'Price: High to Low');
define('TEXT_INFO_SORT_BY_PRODUCTS_MODEL', 'Model');
define('TEXT_INFO_SORT_BY_PRODUCTS_DATE_DESC', 'Newest');
define('TEXT_INFO_SORT_BY_PRODUCTS_DATE', 'Oldest');
define('TEXT_ALL_CATEGORIES', 'All Categories');
define('TEXT_ALL_MANUFACTURERS', 'All Manufacturers');
define('PLEASE_SELECT', 'Please select');
define('KEYWORD_FORMAT_STRING', 'keywords');
define('HEADING_SEARCH_CRITERIA', 'Search Criteria');
define('TEXT_SEARCH_HELP_LINK', 'Search Help');
define('TEXT_SEARCH_IN_DESCRIPTION', 'Search In Product Descriptions');
define('ENTRY_CATEGORIES', 'Category');
define('ENTRY_INCLUDE_SUBCATEGORIES', 'Include Subcategories');
define('ENTRY_MANUFACTURERS', 'Brand');
define('ENTRY_PRICE_RANGE', 'Price Range');
define('ENTRY_PRICE_FROM', 'From');
define('ENTRY_PRICE_TO', 'To');
define('ENTRY_DATE_RANGE', 'Date Range');
define('ENTRY_DATE_FROM', 'From');
define('ENTRY_DATE_TO', 'To');
define('DOB_FORMAT_STRING', 'mm/dd/yyyy');
define('BUTTON_SEARCH_ALT', 'Search');
define('BUTTON_BACK_ALT', 'Back');
define('BUTTON_ADD_PRODUCTS_TO_CART_ALT', 'Add Selected Products to Cart');
define('BUTTON_IMAGE_ADD_PRODUCTS_TO_CART', 'button_add_selected.gif');
define('TABLE_HEADING_UPCOMING_PRODUCTS', 'Upcoming Products');
define('CAPTION_UPCOMING_PRODUCTS', 'Arriving soon');
define('TABLE_HEADING_PRODUCTS', 'Product Name');
define('TABLE_HEADING_DATE_EXPECTED', 'Expected');
define('PRODUCT_IMAGE_NO_IMAGE', 'no_picture.gif');
define('BOX_HEADING_LINKS', '&nbsp;&nbsp;[more]');
define('BOX_HEADING_MANUFACTURERS', 'Manufacturers');
define('BOX_HEADING_MUSIC_GENRES', 'Music Genres');
define('BOX_HEADING_RECORD_COMPANY', 'Record Companies');
define('BOX_MANUFACTURER_INFO_HOMEPAGE', '%s Homepage');
define('BOX_MANUFACTURER_INFO_OTHER_PRODUCTS', 'Other Products');
define('BOX_NOTIFICATIONS_NOTIFY', 'Notify me of updates to %s');
define('BOX_NOTIFICATIONS_NOTIFY_REMOVE', 'Do not notify me of updates to %s');
define('BOX_REVIEWS_NO_REVIEWS', 'There are currently no product reviews.');
define('BOX_REVIEWS_WRITE_REVIEW', 'Write a review on this product!');
define('BOX_REVIEWS_TEXT_OF_5_STARS', '%s of 5 Stars!');
define('SEARCH_DEFAULT_TEXT', 'Search here...');
define('HEADER_SEARCH_DEFAULT_TEXT', 'Search...');
define('HEADER_SEARCH_BUTTON', 'Search');
define('BOX_SEARCH_ADVANCED_SEARCH', 'Advanced Search');
define('BOX_SHOPPING_CART_EMPTY', 'Your cart is empty.');
define('CART_QUANTITY_SUFFIX', 'x ');
define('VOUCHER_BALANCE', 'Voucher Balance: ');
define('BUTTON_SEND_A_GIFT_CERT_ALT', 'Send Gift Certificate');
define('ICON_TINYCART_ALT', 'Add to Cart');
define('CATEGORIES_BOX_HEADING_SPECIALS', 'Specials ...');
define('CATEGORIES_BOX_HEADING_WHATS_NEW', 'New Products ...');
define('CATEGORIES_BOX_HEADING_FEATURED_PRODUCTS', 'Featured Products ...');
define('CATEGORIES_BOX_HEADING_FEATURED_CATEGORIES', 'Featured Categories ...');
define('CATEGORIES_BOX_HEADING_PRODUCTS_ALL', 'All Products ...');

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
            if (method_exists($obs, 'update')) {
                $obs->update($this, $eventID, $param1, $param2, $param3);
            }
        }
    }
}

class splitPageResults
{
    public int $number_of_rows;
    public int $number_of_pages;
    public int $current_page_number;
    public string $sql_query = '';

    public function __construct(int $rows = 0, int $pages = 1, int $current = 1)
    {
        $this->number_of_rows = $rows;
        $this->number_of_pages = $pages;
        $this->current_page_number = $current;
    }

    public function display_count(string $format): string
    {
        if ($this->number_of_rows <= 0) {
            return '';
        }
        return sprintf($format, 1, min(12, $this->number_of_rows), $this->number_of_rows);
    }
}

class Product
{
    private int $id;

    public function __construct(int $id)
    {
        $this->id = $id;
    }

    public function withDefaultLanguage(): self
    {
        return $this;
    }

    public function getData(): array
    {
        return [
            'products_id' => $this->id,
            'products_name' => 'Test Product #' . $this->id . ' <script>alert(1)</script>',
            'products_image' => 'prod_' . $this->id . '.jpg',
            'master_categories_id' => 10,
        ];
    }
}

class Category
{
    private int $id;

    public function __construct(int $id)
    {
        $this->id = $id;
    }

    public function withDefaultLanguage(): self
    {
        return $this;
    }

    public function getData(): array
    {
        return [
            'categories_id' => $this->id,
            'categories_name' => 'Cat #' . $this->id . ' <b>X</b>',
            'categories_image' => 'cat_' . $this->id . '.jpg',
        ];
    }
}

class MockResult implements IteratorAggregate
{
    /** @var array<int, array<string, mixed>> */
    public array $rows;
    private int $idx = 0;
    public array $fields = [];
    public bool $EOF = true;

    public function __construct(array $rows)
    {
        $this->rows = array_values($rows);
        $this->sync();
    }

    private function sync(): void
    {
        $this->EOF = !isset($this->rows[$this->idx]);
        $this->fields = $this->EOF ? [] : $this->rows[$this->idx];
    }

    public function RecordCount(): int
    {
        return count($this->rows);
    }

    public function MoveNext(): void
    {
        $this->idx++;
        $this->sync();
    }

    public function MoveNextRandom(): void
    {
        $this->MoveNext();
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->rows);
    }
}

class queryFactory
{
    public array $map = [];

    public function bindVars(string $sql, string $token, mixed $val, string $type): string
    {
        return str_replace($token, is_int($val) ? (string)$val : "'" . addslashes((string)$val) . "'", $sql);
    }

    public function Execute(string $sql): MockResult
    {
        foreach ($this->map as $needle => $rows) {
            if (str_contains($sql, $needle)) {
                return new MockResult($rows);
            }
        }
        return new MockResult([]);
    }
}

class MockDb extends queryFactory {}

class MockTemplateResolver
{
    private string $base;

    public function __construct(string $base)
    {
        $this->base = $base;
    }

    public function get_template_dir(string $file, string $wsTemplate, string $page, string $dir): string
    {
        return rtrim($this->base, '/') . '/' . trim($dir, '/');
    }
}

class MockMessageStack
{
    public function size(string $class): int
    {
        return 0;
    }

    public function output(string $class): string
    {
        return '';
    }
}

class MockCurrencies
{
    public function format(mixed $amount): string
    {
        return '$' . number_format((float)$amount, 2);
    }
}

class MockCart
{
    public array $items;

    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    public function count_contents(): int
    {
        return count($this->items);
    }

    public function get_products(): array
    {
        return $this->items;
    }

    public function show_total(): float
    {
        return 199.90;
    }
}

class MockLanguageList
{
    public function get_languages_by_code(): array
    {
        return [
            'en' => ['name' => 'English', 'directory' => 'english', 'image' => 'icon.gif'],
            'es' => ['name' => 'Español <xss>', 'directory' => 'spanish', 'image' => 'icon.gif'],
        ];
    }
}

function zen_output_string_protected(mixed $string): string
{
    return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function zen_href_link(string $page = '', string $parameters = '', string $connection = 'NONSSL', bool $addSessionId = true, bool $searchEngineSafe = true): string
{
    return 'index.php?main_page=' . $page . ($parameters !== '' ? '&' . ltrim($parameters, '&') : '');
}

function zen_get_info_page(mixed $pid): string
{
    return 'product_info';
}

function zen_get_products_name(mixed $pid): string
{
    return 'Product ' . (int)$pid . ' <script>x</script>';
}

function zen_get_products_display_price(mixed $pid): string
{
    return '<span class="productSalePrice">$' . number_format(((int)$pid) * 10 + 9.99, 2) . '</span>';
}

function zen_has_product_attributes(mixed $pid, bool|string $notReadonly = true): bool
{
    return ((int)$pid === 202);
}

function zen_get_generated_category_path_rev(mixed $cid): string
{
    return (string)$cid;
}

function zen_get_path(mixed $cid): string
{
    return 'cPath=' . (int)$cid;
}

function zen_get_categories_image(mixed $cid): string
{
    return (int)$cid > 0 ? 'cat_banner.jpg' : '';
}

function zen_get_category_name(mixed $cid): string
{
    return 'Category ' . (int)$cid . ' <img src=x>';
}

function zen_get_product_types_to_category(string $path): int
{
    return 0;
}

function zen_get_new_date_range(): string
{
    return '';
}

function zen_trunc_string(string $str, int $len = 40, string $more = '...'): string
{
    return mb_strlen($str) > $len ? mb_substr($str, 0, $len) . $more : $str;
}

function zen_date_short(string $raw): string
{
    return substr($raw, 0, 10);
}

function zen_config(string $key, mixed $default = ''): mixed
{
    return match ($key) {
        'STORE_NAME' => 'Narvin Electronics <test>',
        'SHOW_COUNTS' => 'true',
        default => $default,
    };
}

function zen_customer_greeting(): string
{
    return 'Welcome Guest!';
}

function zen_draw_form(string $name, string $action, string $method = 'post', string $params = ''): string
{
    return '<form name="' . zen_output_string_protected($name) . '" action="' . zen_output_string_protected($action) . '" method="' . zen_output_string_protected($method) . '"' . ($params !== '' ? ' ' . $params : '') . '>';
}

function zen_draw_hidden_field(string $name, mixed $value): string
{
    return '<input type="hidden" name="' . zen_output_string_protected($name) . '" value="' . zen_output_string_protected((string)$value) . '">';
}

function zen_draw_pull_down_menu(string $name, array $values, mixed $default = '', string $params = ''): string
{
    $html = '<select name="' . zen_output_string_protected($name) . '" ' . $params . '>';
    foreach ($values as $v) {
        $id = (string)($v['id'] ?? '');
        $txt = (string)($v['text'] ?? '');
        $sel = ((string)$default === $id) ? ' selected' : '';
        $html .= '<option value="' . zen_output_string_protected($id) . '"' . $sel . '>' . zen_output_string_protected($txt) . '</option>';
    }
    return $html . '</select>';
}

function zen_hide_session_id(): string
{
    return '';
}

function zen_get_all_get_params(array $exclude = []): string
{
    return 'cPath=10&';
}

function zen_post_all_get_params(array $exclude = []): string
{
    return '<input type="hidden" name="main_page" value="products_all">';
}

function zen_get_categories(array $arr = [], string $parent = '0', string $indent = '', string $status = ''): array
{
    return array_merge($arr, [['id' => '10', 'text' => 'Laptops']]);
}

function zen_get_manufacturers(array $arr = [], mixed $status = ''): array
{
    return array_merge($arr, [['id' => '5', 'text' => 'Sony']]);
}

function zen_image_submit(string $img, string $alt, string $params = ''): string
{
    return '<button type="submit" class="btn btn-primary" ' . $params . '>' . zen_output_string_protected($alt) . '</button>';
}

function zen_banner_exists(string $action, string $group): object|false
{
    return $group !== '' ? (object)['banners_id' => 1] : false;
}

function zen_display_banner(string $action, mixed $banner): string
{
    return '<a href="index.php?main_page=index"><img src="images/banner.jpg" alt="Banner" loading="lazy"></a>';
}

function zen_build_banners_group(string $group): string
{
    return " AND banners_group = 'sidebox'";
}

function zen_get_module_directory(string $file): string
{
    return str_ends_with($file, '.php') ? $file : ($file . '.php');
}

// Create lightweight mock module stubs in /tmp/cz8_mock_modules? Wait: avoid writing outside workspace!
// Let's override zen_get_module_directory to point to an in-repo scratch or use stream wrapper? Even simpler:
// let's check our globals and create a small temporary dir inside tests/ that we clean up in finally/shutdown!

$repoRoot = dirname(__DIR__);
$tplRoot = $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8';

require_once $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Config/ThemeConfig.php';
require_once $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/observers/auto.Cartzilla8Template.php';
require_once $repoRoot . '/custom/zc_plugins/NarvinPageBuilder/v0.1.0/catalog/includes/classes/Renderer/PageBuilderRenderer.php';

// Wait: let's define mock PageBuilderRenderer? No, the real PageBuilderRenderer is loaded!
// Let's also load NarvinPageBuilder dependencies if needed, OR test real PageBuilderRenderer with MockDb!
$npbClasses = $repoRoot . '/custom/zc_plugins/NarvinPageBuilder/v0.1.0/catalog/includes/classes';
foreach ([
    '/Schema/HtmlSanitizer.php',
    '/Schema/StyleSanitizer.php',
    '/Schema/CssCompiler.php',
    '/Schema/TreeSanitizer.php',
    '/Widgets/WidgetInterface.php',
    '/Widgets/AbstractWidget.php',
    '/Widgets/WidgetRegistry.php',
    '/Database/LayoutRepository.php',
] as $rel) {
    require_once $npbClasses . $rel;
}
foreach (glob($npbClasses . '/Widgets/Core/*.php') ?: [] as $coreWidgetFile) {
    require_once $coreWidgetFile;
}

// Register a simple mock PageBuilder tree helper via MockDb? Wait: LayoutRepository extends queryFactory typehint,
// let's check if LayoutRepository requires queryFactory instance!
// Let's check LayoutRepository constructor before running.

$failures = 0;
$assert = static function (bool $cond, string $msg) use (&$failures): void {
    if ($cond) {
        echo "PASS: {$msg}\n";
    } else {
        echo "FAIL: {$msg}\n";
        $failures++;
    }
};

// 1. Parity checks
$defaultSideboxes = glob($repoRoot . '/zencart/includes/templates/template_default/sideboxes/tpl_*.php') ?: [];
$assert(count($defaultSideboxes) === 30, 'template_default/sideboxes/ contains 30 sideboxes');
foreach ($defaultSideboxes as $sbPath) {
    $base = basename($sbPath);
    $assert(is_file($tplRoot . '/sideboxes/' . $base), "Cartzilla 8 overrides sidebox {$base}");
}

$requiredTemplates = [
    'tpl_index_default.php',
    'tpl_index_categories.php',
    'tpl_index_product_list.php',
    'tpl_products_all_default.php',
    'tpl_products_new_default.php',
    'tpl_specials_default.php',
    'tpl_featured_products_default.php',
    'tpl_featured_categories_default.php',
    'tpl_brands_default.php',
    'tpl_search_default.php',
    'tpl_search_result_default.php',
    'tpl_modules_product_listing.php',
    'tpl_modules_category_row.php',
    'tpl_modules_category_icon_display.php',
    'tpl_modules_listing_display_order.php',
    'tpl_modules_featured_products.php',
    'tpl_modules_featured_categories.php',
    'tpl_modules_specials_default.php',
    'tpl_modules_whats_new.php',
    'tpl_modules_upcoming_products.php',
    'tpl_modules_categories_tabs.php',
];
foreach ($requiredTemplates as $tplFile) {
    $assert(is_file($tplRoot . '/templates/' . $tplFile), "Cartzilla 8 overrides template {$tplFile}");
}

// 2. Static security & legacy asset audit on Task 5 files
$scanDirs = [
    $tplRoot . '/templates',
    $tplRoot . '/sideboxes',
    $tplRoot . '/partials/listing_toolbar.php',
    $tplRoot . '/partials/centerbox_product_grid.php',
    $tplRoot . '/partials/sidebox_helpers.php',
];
$badPatterns = [
    'assets/img/' => 'assets/img/ reference',
    'template_default' => 'template_default reference',
    'innerHTML' => 'innerHTML usage',
    'alert(' => 'alert() usage',
    'confirm(' => 'confirm() usage',
    'javascript:' => 'javascript: URI',
];
foreach ($scanDirs as $target) {
    $files = is_file($target) ? [$target] : (glob($target . '/*.php') ?: []);
    foreach ($files as $file) {
        $src = (string)file_get_contents($file);
        foreach ($badPatterns as $needle => $desc) {
            $assert(!str_contains($src, $needle), basename($file) . " has zero {$desc}");
        }
    }
}

// 3. Runtime rendering tests under E_ALL
// Create temporary mock module directory inside sys_get_temp_dir() for clean include tests?
// Wait: instruction says write files only in workspace or scratch; let's use a temp dir inside tests/_mock_modules and remove it via register_shutdown_function!
$mockModDir = __DIR__ . '/_mock_modules';
if (!is_dir($mockModDir)) {
    mkdir($mockModDir, 0775, true);
}
register_shutdown_function(static function () use ($mockModDir): void {
    foreach (glob($mockModDir . '/*.php') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($mockModDir);
});

file_put_contents($mockModDir . '/product_listing.php', '<?php
$listing_split = $GLOBALS["__mock_listing_split"] ?? new splitPageResults(0, 1, 1);
$records = $GLOBALS["__mock_records"] ?? [];
$product_listing_layout_style = $GLOBALS["__mock_layout_style"] ?? "columns";
$show_top_submit_button = false;
$show_bottom_submit_button = false;
$error_categories = ($listing_split->number_of_rows <= 0);
$list_box_contents = [];
');
file_put_contents($mockModDir . '/category_row.php', '<?php
$categories = $GLOBALS["__mock_categories"] ?? [];
$list_box_contents = [];
');
file_put_contents($mockModDir . '/category_icon_display.php', '<?php
$align = "left";
$category_icon_display_image = "";
$category_icon_display_name = "Audio & Hi-Fi";
');
file_put_contents($mockModDir . '/featured_products.php', '<?php
$zc_show_featured = true;
$title = "<h2>Featured Products</h2>";
$list_box_contents = [];
$p = ["products_id" => 101, "products_name" => "Headphones Pro", "products_image" => "hp.jpg", "master_categories_id" => 10];
$pr = "$99.00";
$zco_notifier->notify("NOTIFY_MODULES_FEATURED_PRODUCTS_B4_LIST_BOX", [], $p, $pr);
');
file_put_contents($mockModDir . '/featured_categories.php', '<?php
$zc_show_featured = true;
$title = "<h2>Featured Categories</h2>";
$list_box_contents = [[["params" => "class=\"col\"", "text" => "<a href=\"#\">Laptops</a>"]]];
');
file_put_contents($mockModDir . '/specials_index.php', '<?php
$zc_show_specials = true;
$title = "<h2>Monthly Specials</h2>";
$list_box_contents = [];
$p = ["products_id" => 202, "products_name" => "Smart Watch <xss>", "products_image" => "sw.jpg", "master_categories_id" => 12];
$pr = "$149.00";
$zco_notifier->notify("NOTIFY_MODULES_SPECIALS_INDEX_B4_LIST_BOX", [], $p, $pr);
');
file_put_contents($mockModDir . '/new_products.php', '<?php
$zc_show_new_products = true;
$title = "<h2>New Arrivals</h2>";
$list_box_contents = [];
$p = ["products_id" => 303, "products_name" => "USB-C Hub", "products_image" => "hub.jpg", "master_categories_id" => 14];
$pr = "$39.00";
$zco_notifier->notify("NOTIFY_MODULES_NEW_PRODUCTS_B4_LIST_BOX", [], $p, $pr);
');
file_put_contents($mockModDir . '/upcoming_products.php', '<?php
$expectedItems = [["products_id" => 404, "products_name" => "NextGen Tablet <script>", "date_expected" => "2026-12-15"]];
$productsInCategory = [404 => "10"];
require $template->get_template_dir("tpl_modules_upcoming_products.php", DIR_WS_TEMPLATE, $current_page_base, "templates") . "/tpl_modules_upcoming_products.php";
');
file_put_contents($mockModDir . '/categories_tabs.php', '<?php
$links_list = ["<a class=\"nav-link\" href=\"index.php?cPath=10\">Audio</a>"];
');
file_put_contents($mockModDir . '/product_listing_alpha_sorter.php', '<?php
echo "<select name=\"alpha_filter_id\" class=\"form-select form-select-sm w-auto\"><option value=\"\">All</option></select>";
');

// Initialize globals
$_SESSION = [
    'languages_id' => 1,
    'languages_code' => 'en',
    'language' => 'english',
    'currency' => 'USD',
    'cart' => new MockCart([['id' => 101, 'quantity' => 2, 'name' => 'Headphones <b>X</b>']]),
];
$GLOBALS['template_dir'] = 'cartzilla8';
$template_dir = 'cartzilla8';
$current_page_base = 'index';
$template = new MockTemplateResolver($tplRoot);
$zco_notifier = new base();
$observer = new zcObserverCartzilla8Template();
$currencies = new MockCurrencies();
$messageStack = new MockMessageStack();
$lng = new MockLanguageList();
$PHP_SELF = 'index.php';
$cPath = '10';
$current_category_id = 10;
$current_categories_name = 'Electronics & Audio';
$current_categories_description = '<p>Top electronics.</p>';
$tplSetting = (object)[
    'SHOW_CUSTOMER_GREETING' => 1,
    'DEFINE_MAIN_PAGE_STATUS' => 0,
    'PRODUCT_LIST_CATEGORIES_IMAGE_STATUS_TOP' => 'true',
    'PRODUCT_LIST_CATEGORIES_IMAGE_STATUS' => 'true',
    'PRODUCT_LIST_CATEGORY_ROW_STATUS' => 1,
    'PRODUCT_LIST_ALPHA_SORTER' => 'true',
    'PREV_NEXT_BAR_LOCATION' => '3',
    'PRODUCTS_IMAGE_NO_IMAGE' => 'no_picture.gif',
    'CATEGORIES_TABS_STATUS' => 1,
    'SHOW_BANNERS_GROUP_SET_ALL' => 'sidebox',
    'BEST_SELLERS_TRUNCATE' => 30,
    'BEST_SELLERS_TRUNCATE_MORE' => '...',
    'MAX_MANUFACTURERS_LIST' => 1,
    'SHOW_CATEGORIES_SUBCATEGORIES_ALWAYS' => 1,
    'CATEGORIES_COUNT_ZERO' => '1',
    'SHOW_CATEGORIES_BOX_SPECIALS' => 'true',
    'SHOW_CATEGORIES_BOX_PRODUCTS_NEW' => 'true',
    'SHOW_CATEGORIES_BOX_FEATURED_PRODUCTS' => 'true',
    'SHOW_CATEGORIES_BOX_FEATURED_CATEGORIES' => 'true',
    'SHOW_CATEGORIES_BOX_PRODUCTS_ALL' => 'true',
];

$db = new MockDb();
$db->map['mock_main_centerboxes'] = [
    ['configuration_key' => 'SHOW_PRODUCT_INFO_MAIN_FEATURED_PRODUCTS'],
    ['configuration_key' => 'SHOW_PRODUCT_INFO_MAIN_SPECIALS_PRODUCTS'],
    ['configuration_key' => 'SHOW_PRODUCT_INFO_MAIN_NEW_PRODUCTS'],
    ['configuration_key' => 'SHOW_PRODUCT_INFO_MAIN_UPCOMING'],
    ['configuration_key' => 'SHOW_PRODUCT_INFO_MAIN_FEATURED_CATEGORIES'],
];
$db->map['mock_cat_centerboxes'] = [
    ['configuration_key' => 'SHOW_PRODUCT_INFO_CATEGORY_FEATURED_PRODUCTS'],
];
$db->map['mock_missing_centerboxes'] = [
    ['configuration_key' => 'SHOW_PRODUCT_INFO_MISSING_NEW_PRODUCTS'],
];
$db->map['mock_below_centerboxes'] = [
    ['configuration_key' => 'SHOW_PRODUCT_INFO_LISTING_BELOW_SPECIALS_PRODUCTS'],
];
$db->map['FROM banners'] = [['banners_id' => 1]];
$db->map['FROM specials'] = [['products_id' => 202]];
$db->map['FROM featured'] = [['products_id' => 101]];
$db->map['FROM featured_categories'] = [['categories_id' => 10]];
$db->map['FROM products'] = [['products_id' => 303]];

// 3a. Render tpl_index_default.php in Review Focus #5 fallback mode (no active DB layout)
ob_start();
require $tplRoot . '/templates/tpl_index_default.php';
$homeFallbackHtml = (string)ob_get_clean();
$assert(str_contains($homeFallbackHtml, 'cz8-hero-gradient'), 'tpl_index_default.php renders Cartzilla 8 hero fallback when PageBuilder zone is empty');
$assert(str_contains($homeFallbackHtml, 'Welcome Guest!'), 'tpl_index_default.php fallback renders customer greeting');
$assert(str_contains($homeFallbackHtml, 'class="product-card'), 'tpl_index_default.php fallback renders Cartzilla 8 .product-card centerboxes');
$assert(str_contains($homeFallbackHtml, 'NextGen Tablet &lt;script&gt;'), 'tpl_modules_upcoming_products.php escapes product names');

// 3b. Render tpl_index_default.php when PageBuilder zone IS active
$pbDb = new class extends queryFactory {
    public function Execute(string $sql): MockResult
    {
        if (str_contains($sql, TABLE_NARVIN_PB_LAYOUTS)) {
            return new MockResult([[
                'layout_id' => 1,
                'layout_key' => 'home_main',
                'zone_key' => 'home_main',
                'slug' => '',
                'layout_type' => 'zone',
                'template_key' => 'cartzilla8',
                'status' => 1,
                'sort_order' => 0,
                'title' => 'Home Main',
                'created_at' => '2026-01-01 00:00:00',
                'updated_at' => '2026-01-01 00:00:00',
            ]]);
        }
        if (str_contains($sql, TABLE_NARVIN_PB_LAYOUT_CONTENT)) {
            $tree = json_encode([
                'nodes' => [[
                    'id' => 'sec1',
                    'node_type' => 'container',
                    'style' => ['layout' => ['width' => 'container']],
                    'children' => [[
                        'id' => 'h1',
                        'node_type' => 'widget',
                        'widget_type' => 'heading',
                        'variant' => 'default',
                        'settings' => ['text' => 'PB Active Hero', 'tag' => 'h2'],
                    ]],
                ]],
            ]);
            return new MockResult([[
                'layout_id' => 1,
                'language_id' => 1,
                'tree_json' => $tree,
                'meta_title' => '',
                'meta_description' => '',
                'updated_at' => '2026-01-01 00:00:00',
            ]]);
        }
        return parent::Execute($sql);
    }
};
$savedDb = $db;
$db = $pbDb;
$GLOBALS['db'] = $pbDb;
\Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::getInstance()->register(
    new \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\HeadingWidget()
);
ob_start();
require $tplRoot . '/templates/tpl_index_default.php';
$homeActiveHtml = (string)ob_get_clean();
$assert(str_contains($homeActiveHtml, 'PB Active Hero'), 'tpl_index_default.php renders PageBuilder home_main content when active');
$assert(!str_contains($homeActiveHtml, 'Welcome Guest!') && !str_contains($homeActiveHtml, 'featuredProducts'), 'tpl_index_default.php suppresses native greeting & centerboxes when PageBuilder is active');
$db = $savedDb;
$GLOBALS['db'] = $savedDb;

// 3c. Render Catalog, Listing, Search & Brand templates (both populated and 0-item empty fallback)
$GLOBALS['__mock_categories'] = [
    ['categories_id' => 11, 'categories_name' => 'Laptops & PCs', 'categories_image' => 'laptops.jpg'],
    ['categories_id' => 12, 'categories_name' => 'No Image Cat', 'categories_image' => 'pixel_trans.gif'],
];
ob_start();
require $tplRoot . '/templates/tpl_index_categories.php';
$catHtml = (string)ob_get_clean();
$assert(str_contains($catHtml, 'Laptops &amp; PCs') && str_contains($catHtml, 'loading="lazy"'), 'tpl_index_categories.php renders category cards with lazy loading and escaped titles');

// Populated listing with #shopFilters sidebar
$cz8ShowFilterSidebar = true;
$do_filter_list = true;
$options = [['id' => '', 'text' => 'All'], ['id' => '5', 'text' => 'Sony']];
$listing_sql = 'mock_listing';
$GLOBALS['__mock_listing_split'] = new splitPageResults(24, 3, 2);
$GLOBALS['__mock_records'] = [
    ['products_id' => 101, 'products_name' => 'Headphones', 'products_image' => 'hp.jpg', 'master_categories_id' => 10],
    ['products_id' => 202, 'products_name' => 'Watch', 'products_image' => '', 'master_categories_id' => 10, 'specials_new_products_price' => '99.00'],
];

foreach ([
    'tpl_index_product_list.php',
    'tpl_products_all_default.php',
    'tpl_products_new_default.php',
    'tpl_specials_default.php',
    'tpl_featured_products_default.php',
    'tpl_search_result_default.php',
] as $listingTpl) {
    $_GET['main_page'] = 'products_new';
    $_GET['sale_category'] = '10';
    $current_page_base = str_replace(['tpl_', '_default.php', '.php'], '', $listingTpl);
    ob_start();
    require $tplRoot . '/templates/' . $listingTpl;
    $out = (string)ob_get_clean();
    $assert(str_contains($out, 'data-bs-target="#shopFilters"'), "{$listingTpl} includes mobile #shopFilters offcanvas trigger");
    $assert(str_contains($out, 'id="disp-order-sorter"'), "{$listingTpl} includes sort dropdown");
    $assert(str_contains($out, 'class="product-card'), "{$listingTpl} renders Cartzilla 8 product cards");
    $assert(str_contains($out, '<ul class="pagination'), "{$listingTpl} renders Bootstrap pagination");
}

// Empty 0-product listing fallback
$GLOBALS['__mock_listing_split'] = new splitPageResults(0, 0, 1);
$GLOBALS['__mock_records'] = [];
ob_start();
require $tplRoot . '/templates/tpl_index_product_list.php';
$emptyListHtml = (string)ob_get_clean();
$assert(str_contains($emptyListHtml, TEXT_NO_PRODUCTS), 'tpl_index_product_list.php renders clean empty-state message when 0 products');

// Featured categories (populated + empty)
$listing = [['categories_id' => 11, 'categories_name' => 'Audio <x>', 'categories_image' => 'audio.jpg']];
ob_start();
require $tplRoot . '/templates/tpl_featured_categories_default.php';
$fcHtml = (string)ob_get_clean();
$assert(str_contains($fcHtml, 'Audio &lt;x&gt;') && str_contains($fcHtml, 'loading="lazy"'), 'tpl_featured_categories_default.php renders escaped category cards');
$listing = [];
ob_start();
require $tplRoot . '/templates/tpl_featured_categories_default.php';
$fcEmptyHtml = (string)ob_get_clean();
$assert(str_contains($fcEmptyHtml, TEXT_NO_FEATURED_CATEGORIES), 'tpl_featured_categories_default.php handles 0 categories cleanly');

// Brands (populated + empty)
$brands = [
    'featured' => [['manufacturers_id' => 5, 'manufacturers_name' => 'Sony <script>', 'manufacturers_image' => 'sony.png']],
    'other' => [['manufacturers_id' => 6, 'manufacturers_name' => 'Bose', 'manufacturers_image' => '']],
];
ob_start();
require $tplRoot . '/templates/tpl_brands_default.php';
$brandsHtml = (string)ob_get_clean();
$assert(str_contains($brandsHtml, 'Sony &lt;script&gt;') && str_contains($brandsHtml, 'ci-tag'), 'tpl_brands_default.php escapes brand names and falls back to ci-tag icon');
$brands = ['featured' => [], 'other' => []];
ob_start();
require $tplRoot . '/templates/tpl_brands_default.php';
$brandsEmptyHtml = (string)ob_get_clean();
$assert(str_contains($brandsEmptyHtml, NO_BRANDS_AVAILABLE), 'tpl_brands_default.php handles 0 brands cleanly');

// Search form
$sData = ['keyword' => 'laptop "pro"', 'search_in_description' => 1, 'categories_id' => 10, 'inc_subcat' => 1, 'manufacturers_id' => 5, 'pfrom' => '10', 'pto' => '500', 'dfrom' => '', 'dto' => ''];
$skip_manufacturers = false;
ob_start();
require $tplRoot . '/templates/tpl_search_default.php';
$searchFormHtml = (string)ob_get_clean();
$assert(str_contains($searchFormHtml, 'laptop &quot;pro&quot;') && str_contains($searchFormHtml, 'form-select'), 'tpl_search_default.php renders Bootstrap search form with escaped keyword');

// Category icon display & categories tabs
ob_start();
require $tplRoot . '/templates/tpl_modules_category_icon_display.php';
$catIconHtml = (string)ob_get_clean();
$assert(str_contains($catIconHtml, 'Audio &amp; Hi-Fi'), 'tpl_modules_category_icon_display.php renders escaped category icon badge');

ob_start();
require $tplRoot . '/templates/tpl_modules_categories_tabs.php';
$catTabsHtml = (string)ob_get_clean();
$assert(str_contains($catTabsHtml, 'nav nav-pills'), 'tpl_modules_categories_tabs.php renders Bootstrap nav-pills');

// 3d. Render ALL 30 sideboxes + common box wrapper with XSS payloads
$banner_box_group = 'sidebox';
$bestsellers_list = [['id' => 101, 'name' => 'Top Seller <script>alert(1)</script>']];
$brands_array = [['id' => 5, 'text' => 'Sony <xss>']];
$_GET['manufacturers_id'] = 5;
$_GET['products_id'] = 101;
$box_categories_array = [
    ['name' => 'Computers', 'path' => 'cPath=10', 'top' => 'true', 'current' => true, 'has_sub_cat' => true, 'count' => 12],
    ['name' => '|&nbsp;_Laptops <xss>', 'path' => 'cPath=10_11', 'top' => 'false', 'current' => false, 'has_sub_cat' => false, 'count' => 4],
];
$currencies_array = [['id' => 'USD', 'text' => 'US Dollar']];
$hidden_get_variables = '';
$var_linksList = [1 => ['link' => 'index.php?main_page=page&id=1', 'name' => 'About <xss>']];
$random_featured_product = new MockResult([['products_id' => 101]]);
$random_featured_categories = new MockResult([['categories_id' => 10]]);
$random_specials_sidebox_product = new MockResult([['products_id' => 202, 'products_name' => 'Watch', 'master_categories_id' => 10]]);
$random_whats_new_sidebox_product = new MockResult([['products_id' => 303]]);
$information = ['<a href="index.php?main_page=shipping">Shipping</a>'];
$more_information = ['<a href="index.php?main_page=page_2">Page 2</a>'];
$manufacturer_info_sidebox = (object)['fields' => ['manufacturers_id' => 5, 'manufacturers_name' => 'Sony <x>', 'manufacturers_image' => 'sony.png', 'manufacturers_url' => 'https://sony.example']];
$manufacturer_sidebox_array = [['id' => '', 'text' => 'Please Select'], ['id' => '5', 'text' => 'Sony']];
$music_genres_array = [['id' => '', 'text' => 'Please Select'], ['id' => '1', 'text' => 'Jazz']];
$record_company_array = [['id' => '', 'text' => 'Please Select'], ['id' => '1', 'text' => 'BlueNote']];
$default_selection = '';
$required = '';
$customer_orders = [['id' => 101, 'name' => 'Ordered Item <xss>']];
$random_review_sidebox_product = new MockResult([['products_id' => 101, 'reviews_id' => 9, 'reviews_rating' => 4, 'products_image' => 'hp.jpg', 'reviews_text' => 'Great sound <script>alert(1)</script>!']]);
$gv_balance = 25.00;
$whos_online = ['There currently are 3 guests online <xss>.'];

foreach ($defaultSideboxes as $sbPath) {
    $sbBase = basename($sbPath);
    $box_id = 'test_<script>' . str_replace('.php', '', $sbBase);
    $title = 'Box Title <script>' . $sbBase;
    $title_link = 'products_new';
    $content = '';

    require $tplRoot . '/sideboxes/' . $sbBase;

    ob_start();
    require $tplRoot . '/common/tpl_box_default_left.php';
    $boxedHtml = (string)ob_get_clean();

    $assert($content !== '', "Sidebox {$sbBase} produced non-empty \$content");
    $assert(!str_contains($boxedHtml, '<script>'), "Sidebox {$sbBase} + wrapper escaped all <script> payloads");
    $assert(!str_contains($boxedHtml, 'template_default'), "Sidebox {$sbBase} contains zero template_default references");
}

// Specific sidebox feature assertions
$box_id = 'categories';
require $tplRoot . '/sideboxes/tpl_categories.php';
$assert(str_contains($content, 'accordion-collapse') && str_contains($content, 'Laptops &lt;xss&gt;'), 'tpl_categories.php renders Bootstrap accordion with escaped subcategories');

$box_id = 'reviews';
$random_review_sidebox_product = new MockResult([['products_id' => 101, 'reviews_id' => 9, 'reviews_rating' => 4, 'products_image' => 'hp.jpg', 'reviews_text' => 'Great sound!']]);
require $tplRoot . '/sideboxes/tpl_reviews_random.php';
$assert(str_contains($content, 'ci-star-filled') && !str_contains($content, 'stars_4.gif'), 'tpl_reviews_random.php uses ci-star-filled icons instead of legacy GIFs');

$box_id = 'shopping_cart';
$_SESSION['cart'] = new MockCart([]);
$gv_balance = 0;
require $tplRoot . '/sideboxes/tpl_shopping_cart.php';
$assert(str_contains($content, BOX_SHOPPING_CART_EMPTY), 'tpl_shopping_cart.php handles empty cart state cleanly');

// 3f. Regression checks for Review Findings 1-3 (core output formats & leaf cPath binding)
$box_id = 'ezpages';
$var_linksList = [
    1 => ['link' => 'https://example.com/promo" rel="noreferrer noopener" target="_blank', 'name' => 'External Promo'],
    2 => ['link' => 'index.php?main_page=page&id=2', 'name' => 'Internal Page'],
];
require $tplRoot . '/sideboxes/tpl_ezpages.php';
$assert(
    str_contains($content, 'href="https://example.com/promo" rel="noreferrer noopener" target="_blank"'),
    'tpl_ezpages.php strips core new-window suffix from URL and emits clean rel/target attributes'
);
$assert(
    !str_contains($content, '&quot;'),
    'tpl_ezpages.php does not corrupt href with &quot; on new-window links'
);

$box_id = 'whos_online';
$whos_online = ['There currently are&nbsp;2&nbsp;guests&nbsp;and&nbsp;<br>1&nbsp;member&nbsp;online. <script>x</script>'];
require $tplRoot . '/sideboxes/tpl_whos_online.php';
$assert(
    str_contains($content, 'There currently are 2 guests and<br>1 member online. &lt;script&gt;x&lt;/script&gt;'),
    'tpl_whos_online.php normalizes &nbsp; and <br> while escaping XSS segments'
);

$spyDb = new class extends queryFactory {
    public array $queries = [];
    public function Execute(string $sql): MockResult
    {
        $this->queries[] = $sql;
        if (str_contains($sql, 'WHERE categories_id = 10')) {
            return new MockResult([['categories_id' => 10]]);
        }
        return parent::Execute($sql);
    }
};
$savedDbForCpath = $db;
$db = $spyDb;
$cPath = '1_10';
$current_category_id = 0;
$GLOBALS['__mock_listing_split'] = new splitPageResults(0, 0, 1);
$GLOBALS['__mock_records'] = [];
ob_start();
require $tplRoot . '/templates/tpl_index_product_list.php';
ob_end_clean();
$catQueries = array_values(array_filter($spyDb->queries, static fn (string $q): bool => str_contains($q, 'FROM ' . TABLE_CATEGORIES)));
$assert(
    count($catQueries) === 1 && str_contains($catQueries[0], 'WHERE categories_id = 10') && $cPath === '1_10',
    'tpl_index_product_list.php binds leaf category ID 10 from cPath=1_10 via bindVars()'
);
$db = $savedDbForCpath;

// 3e. Regression check: common/main_template_vars.php passes $body_code by reference to base::notify()
$strictNotifier = new class extends base {
    public array $events = [];

    public function notify(string $eventID, mixed $param1 = [], mixed &$param2 = null, mixed &$param3 = null): void
    {
        $this->events[] = [$eventID, $param1, $param2];
        parent::notify($eventID, $param1, $param2, $param3);
    }
};
$savedNotifier = $zco_notifier;
$zco_notifier = $strictNotifier;
$tplSetting->MAX_DISPLAY_PAGE_LINKS = 5;
$tplSetting->MAX_DISPLAY_PAGE_LINKS_MOBILE = 3;
unset($body_code, $pageLoader);
require $tplRoot . '/common/main_template_vars.php';
$assert($body_code === '', 'main_template_vars.php initializes $body_code when $pageLoader is absent and passes it by reference');
$pageLoader = new class {
    public function getBodyCode(): string
    {
        return 'templates/tpl_index_default.php';
    }
};
unset($body_code);
require $tplRoot . '/common/main_template_vars.php';
$assert($body_code === 'templates/tpl_index_default.php', 'main_template_vars.php populates $body_code from $pageLoader->getBodyCode()');
$endEvents = array_values(array_filter($strictNotifier->events, static fn (array $e): bool => $e[0] === 'NOTIFY_MAIN_TEMPLATE_VARS_END'));
$assert(count($endEvents) === 2 && $endEvents[1][2] === 'templates/tpl_index_default.php', 'NOTIFY_MAIN_TEMPLATE_VARS_END receives $body_code by reference without PHP 8 Fatal Error');
$zco_notifier = $savedNotifier;

// 3f. Verify template_settings.php defaults product listings to fluid card grid without legacy multi-add
$loadedTplSettings = (static function (string $file): array {
    $tpl_settings = [];
    require $file;
    return $tpl_settings;
})($tplRoot . '/template_settings.php');
$assert(
    ($loadedTplSettings['PRODUCT_LISTING_COLUMNS_PER_ROW'] ?? null) === 0
    && ($loadedTplSettings['PRODUCT_LISTING_MULTIPLE_ADD_TO_CART'] ?? null) === 0,
    'template_settings.php defaults PRODUCT_LISTING_COLUMNS_PER_ROW and PRODUCT_LISTING_MULTIPLE_ADD_TO_CART to 0 for card grid listings'
);

// 3g. Regression check: common/tpl_main_page.php collapses listing sidebar when column_left.php renders no visible sideboxes
if (!defined('FILENAME_CHECKOUT_SHIPPING')) {
    define('FILENAME_CHECKOUT_SHIPPING', 'checkout_shipping');
}
file_put_contents($mockModDir . '/column_left.php', '<?php echo $GLOBALS["__mock_column_left_html"] ?? "";');
file_put_contents($mockModDir . '/footer.php', '<?php');
file_put_contents($mockModDir . '/main_body_stub.php', '<?php echo "<div class=\"" . (empty($cz8ShowFilterSidebar) ? "centerColumn container" : "centerColumn") . "\">Listing Body</div>";');
$savedMainPageState = [
    'current_page_base' => $current_page_base,
    'category_depth' => $category_depth ?? null,
    'body_code' => $body_code ?? null,
    'flag_disable_left' => $flag_disable_left ?? null,
    'flag_disable_header' => $flag_disable_header ?? null,
    'flag_disable_footer' => $flag_disable_footer ?? null,
    'breadcrumb_status' => $tplSetting->DEFINE_BREADCRUMB_STATUS ?? null,
    'col_left_status' => $tplSetting->COLUMN_LEFT_STATUS ?? null,
];
$current_page_base = 'index';
$category_depth = 'products';
$body_code = $mockModDir . '/main_body_stub.php';
$flag_disable_left = false;
$flag_disable_header = true;
$flag_disable_footer = true;
$tplSetting->DEFINE_BREADCRUMB_STATUS = '0';
$tplSetting->COLUMN_LEFT_STATUS = 1;

foreach (['empty' => '', 'comment-only' => "<!-- bof left -->\n  <!-- eof left -->"] as $colState => $colOutput) {
    $GLOBALS['__mock_column_left_html'] = $colOutput;
    ob_start();
    require $tplRoot . '/common/tpl_main_page.php';
    $mainHtml = (string)ob_get_clean();
    $assert(
        $cz8ShowFilterSidebar === false
        && !str_contains($mainHtml, 'id="shopFilters"')
        && !str_contains($mainHtml, '<aside class="col-lg-3">')
        && str_contains($mainHtml, 'class="centerColumn container">Listing Body</div>'),
        "tpl_main_page.php collapses to full-width container when column_left.php output is {$colState}"
    );
}

$GLOBALS['__mock_column_left_html'] = '<div class="cz8-filter-box" id="categories">Categories</div>';
ob_start();
require $tplRoot . '/common/tpl_main_page.php';
$mainWithSidebarHtml = (string)ob_get_clean();
$assert(
    $cz8ShowFilterSidebar === true
    && str_contains($mainWithSidebarHtml, '<aside class="col-lg-3">')
    && str_contains($mainWithSidebarHtml, 'id="shopFilters"')
    && str_contains($mainWithSidebarHtml, '<div class="col-lg-9">')
    && substr_count($mainWithSidebarHtml, 'id="categories"') === 1,
    'tpl_main_page.php renders 3+9 sidebar layout once when column_left.php outputs active sidebox HTML'
);

$current_page_base = $savedMainPageState['current_page_base'];
$category_depth = $savedMainPageState['category_depth'];
$body_code = $savedMainPageState['body_code'];
$flag_disable_left = $savedMainPageState['flag_disable_left'];
$flag_disable_header = $savedMainPageState['flag_disable_header'];
$flag_disable_footer = $savedMainPageState['flag_disable_footer'];
$tplSetting->DEFINE_BREADCRUMB_STATUS = $savedMainPageState['breadcrumb_status'];
$tplSetting->COLUMN_LEFT_STATUS = $savedMainPageState['col_left_status'];
unset($GLOBALS['__mock_column_left_html']);

// 4. Verify zero PHP E_ALL notices/warnings/deprecations
$assert($phpDiagnostics === [], 'Zero PHP E_ALL diagnostics during rendering: ' . implode(' | ', $phpDiagnostics));

echo "\nTotal failures: {$failures}\n";
exit($failures > 0 ? 1 : 0);
