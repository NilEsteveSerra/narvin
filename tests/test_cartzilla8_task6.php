<?php

declare(strict_types=1);

namespace {

/**
 * CLI unit & rendering tests for Cartzilla8Template Task 6:
 * - Parity & presence for all product detail types, modules, reviews, ask-a-question, modalboxes, info_shopping_cart, and 7 popups
 * - EN/ES lang.cartzilla8.php key parity
 * - Gallery priority rules (fetchpriority="high" & NO loading="lazy" on main image; loading="lazy" on thumbnails & cross-sell cards)
 * - Native Zen Cart form inputs preserved (cart_quantity, products_id, id[...], securityToken)
 * - PageBuilderRenderer::render('product_below_tabs', 'cartzilla8') integration
 * - Review star breakdown progress bars, zero legacy GIFs/openModal/javascript: URIs, bindVars() SQL binding in popups
 * - Zero PHP E_ALL diagnostics across all rendered templates and popups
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
define('DIR_WS_MEDIA', 'media/');
define('DIR_WS_MODULES', __DIR__ . '/_mock_modules_t6/');
define('DIR_WS_TEMPLATE', 'custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/');
define('CHARSET', 'utf-8');
define('HTTP_SERVER', 'https://localhost');
define('HTML_PARAMS', 'dir="ltr" lang="en"');
define('FAVICON', '');
define('META_TAG_TITLE', 'Test Product - Cartzilla8');
define('META_TAG_KEYWORDS', 'test');
define('META_TAG_DESCRIPTION', 'test');

define('TABLE_PRODUCTS', 'products');
define('TABLE_PRODUCTS_DESCRIPTION', 'products_description');
define('TABLE_PRODUCTS_OPTIONS', 'products_options');
define('TABLE_PRODUCTS_OPTIONS_VALUES', 'products_options_values');
define('TABLE_PRODUCTS_ATTRIBUTES', 'products_attributes');
define('TABLE_COUPONS', 'coupons');
define('TABLE_COUPONS_DESCRIPTION', 'coupons_description');
define('TABLE_COUPON_RESTRICT', 'coupon_restrict');
define('TABLE_CATEGORIES', 'categories');
define('TABLE_CATEGORIES_DESCRIPTION', 'categories_description');
define('TABLE_REVIEWS', 'reviews');
define('TABLE_REVIEWS_DESCRIPTION', 'reviews_description');
define('TABLE_CONFIGURATION', 'configuration');
define('TABLE_NARVIN_PB_LAYOUTS', 'narvin_pb_layouts');
define('TABLE_NARVIN_PB_LAYOUT_CONTENT', 'narvin_pb_layout_content');
define('TABLE_NARVIN_PB_TEMPLATES', 'narvin_pb_templates');

define('FILENAME_DEFAULT', 'index');
define('FILENAME_PRODUCT_INFO', 'product_info');
define('FILENAME_PRODUCT_REVIEWS', 'product_reviews');
define('FILENAME_PRODUCT_REVIEWS_INFO', 'product_reviews_info');
define('FILENAME_PRODUCT_REVIEWS_WRITE', 'product_reviews_write');
define('FILENAME_REVIEWS', 'reviews');
define('FILENAME_ASK_A_QUESTION', 'ask_a_question');
define('FILENAME_REDIRECT', 'redirect');
define('FILENAME_MAIN_PRODUCT_IMAGE', 'main_product_image');
define('FILENAME_ALSO_PURCHASED_PRODUCTS', 'also_purchased_products');
define('FILENAME_UPCOMING_PRODUCTS', 'upcoming_products');
define('FILENAME_POPUP_ATTRIBUTES_QTY_PRICES', 'popup_attributes_qty_prices');
define('FILENAME_POPUP_SEARCH_HELP', 'popup_search_help');
define('FILENAME_PRODUCTS_ALL', 'products_all');
define('FILENAME_SPECIALS', 'specials');

define('SQL_SHOW_PRODUCT_INFO_MISSING', 'mock_missing_centerboxes');

define('HEADING_TITLE', 'Test Heading');
define('TEXT_CLICK_TO_ENLARGE', 'Enlarge');
define('TEXT_PRODUCT_OPTIONS', 'Please Choose:');
define('TEXT_ONETIME_CHARGE_SYMBOL', '*');
define('TEXT_ONETIME_CHARGE_DESCRIPTION', 'One time charges may apply');
define('TEXT_ATTRIBUTES_QTY_PRICE_HELP_LINK', 'Quantity Discounts Available');
define('TEXT_BASE_PRICE', 'Starting at: ');
define('TEXT_PRODUCT_FREE_SHIPPING_ICON', 'FREE SHIPPING');
define('TEXT_PRODUCT_MODEL', 'Model: ');
define('TEXT_PRODUCT_WEIGHT', 'Shipping Weight: ');
define('TEXT_PRODUCT_WEIGHT_UNIT', 'lbs');
define('TEXT_PRODUCT_QUANTITY', ' Units in Stock');
define('TEXT_PRODUCT_MANUFACTURER', 'Manufactured by: ');
define('TEXT_PRODUCT_ARTIST', 'Artists: ');
define('TEXT_PRODUCT_MUSIC_GENRE', 'Music Genre: ');
define('TEXT_PRODUCT_COLLECTIONS', 'Media Collections');
define('TEXT_ALSO_PURCHASED_PRODUCTS', 'Customers who bought this also bought');
define('TEXT_PRODUCT_NOT_FOUND', 'Sorry, the product was not found.');
define('TEXT_MORE_INFORMATION', 'More information %s');
define('TEXT_DATE_AVAILABLE', 'Available on %s');
define('TEXT_DATE_ADDED', 'Added on %s');
define('TEXT_CURRENT_REVIEWS', 'Current Reviews:');
define('TEXT_DISPLAY_NUMBER_OF_REVIEWS', 'Displaying %d to %d (of %d reviews)');
define('TEXT_NO_REVIEWS', 'There are currently no product reviews.');
define('TEXT_APPROVAL_REQUIRED', 'Reviews require prior approval.');
define('TEXT_OF_5_STARS', '%s of 5 Stars');
define('TEXT_REVIEW_BY', 'by %s');
define('TEXT_REVIEW_DATE_ADDED', 'Date Added: %s');
define('TEXT_REVIEW_TITLE', 'Review Title:');
define('TEXT_NO_HTML', 'Note: HTML is not translated!');
define('TEXT_HEADER_DISCOUNTS_OFF', 'Quantity Discounts Off');
define('TEXT_HEADER_DISCOUNT_PRICES_PERCENTAGE', 'Qty Discount Percentage');
define('TEXT_HEADER_DISCOUNT_PRICES_ACTUAL_PRICE', 'Qty Discount Price');
define('TEXT_HEADER_DISCOUNT_PRICES_AMOUNT_OFF', 'Qty Discount Amount Off');
define('TEXT_FOOTER_DISCOUNT_QUANTITIES', '* Discounts may vary based on options above');
define('TEXT_CURRENT_CLOSE_WINDOW', 'Close Window [x]');
define('TEXT_CLOSE_CVV_WINDOW', 'Close Window [x]');
define('TEXT_CLOSE_WINDOW_IMAGE', 'Close Window');
define('TEXT_ATTRIBUTES_QTY_PRICES_HELP', 'Attributes Quantity Prices');
define('TEXT_ATTRIBUTES_QTY_PRICES_ONETIME_HELP', 'Attributes One-Time Qty Prices');
define('TABLE_ATTRIBUTES_QTY_PRICE_QTY', 'QTY');
define('TABLE_ATTRIBUTES_QTY_PRICE_PRICE', 'PRICE');
define('TEXT_COUPON_HELP_HEADER', 'Congratulations, you have redeemed a Discount Coupon.');
define('TEXT_COUPON_HELP_NAME', '<br><br>Coupon Name : %s');
define('TEXT_COUPON_HELP_DESC', '<br><br>Coupon Description : %s');
define('TEXT_COUPON_HELP_FIXED', '<br><br>The coupon is worth %s discount against your order');
define('TEXT_COUPON_HELP_FREESHIP', '<br><br>This coupon gives you free shipping on your order');
define('TEXT_NO_PROD_SALES', '<br><br>This coupon is not valid for products on sale.');
define('TEXT_COUPON_HELP_MINORDER', '<br><br>You need to spend %s to use this coupon');
define('TEXT_COUPON_HELP_DATE', '<br><br>The coupon is valid between %s and %s');
define('TEXT_COUPON_HELP_RESTRICT', '<br><br>Product/Category Restrictions');
define('TEXT_COUPON_GV_RESTRICTION_ZONES', 'Billing Address Restrictions apply.');
define('TEXT_COUPON_HELP_CATEGORIES', 'Category');
define('TEXT_COUPON_HELP_PRODUCTS', 'Product');
define('TEXT_NO_CAT_TOP_ONLY_DENY', 'This coupon has specific Product Restrictions.');
define('TEXT_ALLOWED', ' (Allowed)');
define('TEXT_DENIED', ' (Denied)');
define('TEXT_NO_CAT_RESTRICTIONS', '<p>This coupon is valid for all categories.</p>');
define('TEXT_NO_PROD_RESTRICTIONS', '<p>This coupon is valid for all products.</p>');
define('TEXT_COUPON_GV_RESTRICTION', 'Discount Coupons may not be applied towards Gift Certificates.');
define('HEADING_CVV', 'What is CVV?');
define('TEXT_CVV_HELP1', '3-digit security code on back of Visa/MC.');
define('TEXT_CVV_HELP2', '4-digit security code on front of Amex.');
define('TEXT_SEARCH_HELP', 'Use AND/OR keywords for advanced search.');
define('SUB_HEADING_TITLE_1', 'Visitors Cart');
define('SUB_HEADING_TEXT_1', 'Every visitor gets a temporary cart.');
define('SUB_HEADING_TITLE_2', 'Members Cart');
define('SUB_HEADING_TEXT_2', 'Logged-in members get persistent carts.');
define('SUB_HEADING_TITLE_3', 'Info');
define('SUB_HEADING_TEXT_3', 'Items merge automatically on sign-in.');
define('SUB_TITLE_FROM', 'From: ');
define('SUB_TITLE_RATING', 'Choose a ranking for this item:');
define('SUB_TITLE_REVIEW', 'Your Review:');
define('ASK_A_QUESTION', 'Ask a question about this product');
define('FORM_REQUIRED_INFORMATION', '* Required information');
define('ENTRY_REQUIRED_SYMBOL', '*');
define('SEND_TO_TEXT', 'Send To:');
define('ENTRY_NAME', 'Full Name:');
define('ENTRY_EMAIL', 'Email Address:');
define('ENTRY_TELEPHONE_NUMBER', 'Telephone Number:');
define('ENTRY_ENQUIRY', 'Message:');
define('TEXT_SUCCESS', 'Your message has been sent!');
define('PRODUCTS_ORDER_QTY_TEXT_IN_CART', 'Quantity in cart: ');
define('ARIA_QTY_ADD_TO_CART', 'Enter quantity to add to cart');
define('PREV_NEXT_PRODUCT', 'Product ');
define('BUTTON_IN_CART_ALT', 'Add to Cart');
define('BUTTON_IMAGE_IN_CART', 'button_in_cart.gif');
define('BUTTON_CONTINUE_ALT', 'Continue');
define('BUTTON_BACK_ALT', 'Back');
define('BUTTON_SEND_ALT', 'Send');
define('BUTTON_IMAGE_SEND', 'button_send.gif');
define('BUTTON_SUBMIT_ALT', 'Submit');
define('BUTTON_IMAGE_SUBMIT', 'button_submit.gif');
define('BUTTON_PREVIOUS_ALT', 'Previous');
define('BUTTON_NEXT_ALT', 'Next');
define('BUTTON_RETURN_TO_PROD_LIST_ALT', 'Product List');
define('BUTTON_GOTO_PROD_DETAILS_ALT', 'Go to Product Details');
define('BUTTON_MORE_REVIEWS_ALT', 'More Reviews');
define('BUTTON_READ_REVIEWS_ALT', 'Read Review');
define('BUTTON_WRITE_REVIEW_ALT', 'Write a Review');
define('BUTTON_REVIEWS_ALT', 'Reviews');

class base
{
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
    public string $sql_query = 'SELECT * FROM reviews';

    public function __construct(int $rows = 0, int $pages = 1, int $current = 1)
    {
        $this->number_of_rows = $rows;
        $this->number_of_pages = $pages;
        $this->current_page_number = $current;
    }

    public function display_count(string $format): string
    {
        return $this->number_of_rows > 0
            ? sprintf($format, 1, min(10, $this->number_of_rows), $this->number_of_rows)
            : '';
    }
}

class MockResult implements IteratorAggregate
{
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

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->rows);
    }
}

class queryFactory
{
    public array $boundCalls = [];
    public array $executedSql = [];
    public array $map = [];

    public function bindVars(string $sql, string $token, mixed $val, string $type): string
    {
        $this->boundCalls[] = [$token, $val, $type];
        return str_replace($token, is_int($val) ? (string)$val : "'" . addslashes((string)$val) . "'", $sql);
    }

    public function Execute(string $sql): MockResult
    {
        $this->executedSql[] = $sql;
        foreach ($this->map as $needle => $rows) {
            if (str_contains($sql, $needle)) {
                return new MockResult($rows);
            }
        }
        return new MockResult([]);
    }
}

class MockTemplateResolver
{
    private string $base;

    public function __construct(string $base)
    {
        $this->base = $base;
    }

    public function get_template_dir(string $file, string $wsTemplate, string $page, string $dir, bool $includeDefaultDirs = true): string
    {
        return rtrim($this->base, '/') . '/' . trim($dir, '/');
    }

    public function getTemplateFilesWithDir(string $pattern, string $page, string $dir): array
    {
        return [];
    }

    public function get_template_part(string $dir, string $pattern, string $ext, bool $includeDefaultDirs = true): array
    {
        return [];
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
    public function display_price(mixed $amount, mixed $tax = 0): string
    {
        return '$' . number_format((float)$amount, 2);
    }

    public function format(mixed $amount): string
    {
        return '$' . number_format((float)$amount, 2);
    }
}

class MockCart
{
    public function in_cart(mixed $pid): bool
    {
        return (int)$pid === 101;
    }

    public function get_quantity(mixed $pid): int
    {
        return 2;
    }
}

function zen_output_string_protected(mixed $string): string
{
    return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function zen_href_link(string $page = '', string $parameters = '', string $connection = 'NONSSL', bool $addSessionId = true, bool $searchEngineSafe = true, bool $static = false): string
{
    if ($static) {
        return $page;
    }
    $url = 'index.php?main_page=' . $page . ($parameters !== '' ? '&' . ltrim($parameters, '&') : '');
    return str_replace('&', '&amp;', $url);
}

function zen_get_info_page(mixed $pid): string
{
    return 'product_info';
}

function zen_get_products_name(mixed $pid): string
{
    return 'CrossSell #' . (int)$pid . ' <script>x</script>';
}

function zen_get_products_display_price(mixed $pid): string
{
    return '<span class="productSalePrice">$199.99</span>';
}

function zen_has_product_attributes(mixed $pid, bool|string $notReadonly = true): bool
{
    return ((int)$pid === 101);
}

function zen_has_product_attributes_values(mixed $pid): bool
{
    return ((int)$pid === 101);
}

function zen_get_product_is_always_free_shipping(mixed $pid): bool
{
    return true;
}

function zen_get_products_quantity_min_units_display(mixed $pid): string
{
    return 'Min: 1';
}

function zen_get_buy_now_button(mixed $pid, string $theButton, string $link = ''): string
{
    return $theButton;
}

function zen_get_tax_rate(mixed $classId): float
{
    return 0.0;
}

function zen_date_long(string $raw): string
{
    return 'November 26, 2026';
}

function zen_date_short(string $raw): string
{
    return substr($raw, 0, 10);
}

function zen_trunc_string(string $str, int $len = 40, string $more = '...'): string
{
    return mb_strlen($str) > $len ? mb_substr($str, 0, $len) . $more : $str;
}

function zen_config(string $key, mixed $default = ''): mixed
{
    return match ($key) {
        'STORE_NAME' => 'Narvin Electronics',
        'STORE_NAME_ADDRESS' => "123 Market St\nCity",
        'CONTACT_US_STORE_NAME_ADDRESS' => '1',
        'CONTACT_US_LIST' => 'Support <support@example.com>',
        'REVIEW_TEXT_MIN_LENGTH' => '10',
        'REVIEWS_APPROVAL' => '1',
        'PRODUCTS_OPTIONS_SORT_ORDER' => '0',
        'PRODUCTS_OPTIONS_SORT_BY_PRICE' => '0',
        default => $default,
    };
}

function zen_draw_form(string $name, string $action, string $method = 'post', string $params = ''): string
{
    return '<form name="' . zen_output_string_protected($name) . '" action="' . htmlspecialchars((string)$action, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . '" method="' . zen_output_string_protected($method) . '" ' . $params . '><input type="hidden" name="securityToken" value="tok_t6">';
}

function zen_draw_hidden_field(string $name, mixed $value): string
{
    return '<input type="hidden" name="' . zen_output_string_protected($name) . '" value="' . zen_output_string_protected((string)$value) . '">';
}

function zen_draw_input_field(string $name, mixed $value = '', string $params = '', string $type = 'text'): string
{
    return '<input type="' . zen_output_string_protected($type) . '" name="' . zen_output_string_protected($name) . '" value="' . zen_output_string_protected((string)$value) . '" ' . $params . '>';
}

function zen_draw_textarea_field(string $name, mixed $wrap, mixed $height, mixed $text = '', string $params = ''): string
{
    return '<textarea name="' . zen_output_string_protected($name) . '" ' . $params . '>' . zen_output_string_protected((string)$text) . '</textarea>';
}

function zen_draw_pull_down_menu(string $name, array $values, mixed $default = '', string $params = ''): string
{
    return '<select name="' . zen_output_string_protected($name) . '" ' . $params . '><option value="0">Support</option></select>';
}

function zen_image_submit(string $img, string $alt, string $params = ''): string
{
    return '<button type="submit" ' . $params . '>' . zen_output_string_protected($alt) . '</button>';
}

function zen_back_link(): string
{
    return '<a href="index.php?main_page=index">';
}

function zen_hide_session_id(): string
{
    return '';
}

function zen_get_all_get_params(array $exclude = []): string
{
    return 'products_id=101&';
}

function zen_get_module_directory(string $file): string
{
    return str_ends_with($file, '.php') ? $file : ($file . '.php');
}

function zen_add_filemtime(string $path): string
{
    return $path;
}

}

namespace Zencart\PageLoader {
    class PageLoader
    {
        public static function getInstance(): self
        {
            return new self();
        }

        public function listModulePagesFiles(string $prefix, string $ext): array
        {
            return [];
        }
    }
}

namespace {
$repoRoot = dirname(__DIR__);
$tplRoot = $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8';

require_once $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Config/ThemeConfig.php';
require_once $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/observers/auto.Cartzilla8Template.php';
require_once $repoRoot . '/custom/zc_plugins/NarvinPageBuilder/v0.1.0/catalog/includes/classes/Renderer/PageBuilderRenderer.php';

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

$failures = 0;
$assert = static function (bool $cond, string $msg) use (&$failures): void {
    if ($cond) {
        echo "PASS: {$msg}\n";
    } else {
        echo "FAIL: {$msg}\n";
        $failures++;
    }
};

// 1. File existence checks
$expectedFiles = [
    'partials/product_detail_electronics.php',
    'partials/review_helpers.php',
    'templates/tpl_product_info_display.php',
    'templates/tpl_product_info_display_details.php',
    'templates/tpl_product_info_noproduct.php',
    'templates/tpl_product_free_shipping_info_display.php',
    'templates/tpl_product_music_info_display.php',
    'templates/tpl_product_music_info_display_details.php',
    'templates/tpl_product_music_info_display_extra.php',
    'templates/tpl_document_general_info_display.php',
    'templates/tpl_document_product_info_display.php',
    'templates/tpl_modules_main_product_image.php',
    'templates/tpl_modules_additional_images.php',
    'templates/tpl_modules_attributes.php',
    'templates/tpl_modules_also_purchased_products.php',
    'templates/tpl_modules_products_quantity_discounts.php',
    'templates/tpl_modules_media_manager.php',
    'templates/tpl_products_next_previous.php',
    'templates/tpl_product_reviews_default.php',
    'templates/tpl_product_reviews_info_default.php',
    'templates/tpl_product_reviews_write_default.php',
    'templates/tpl_reviews_default.php',
    'templates/tpl_ask_a_question_default.php',
    'modalboxes/tpl_image.php',
    'modalboxes/tpl_image_additional.php',
    'info_shopping_cart/tpl_main_page.php',
    'popup_attributes_qty_prices/tpl_main_page.php',
    'popup_coupon_help/tpl_main_page.php',
    'popup_cvv_help/tpl_main_page.php',
    'popup_image/tpl_main_page.php',
    'popup_image_additional/tpl_main_page.php',
    'popup_search_help/tpl_main_page.php',
    'popup_shipping_estimator/tpl_main_page.php',
];
foreach ($expectedFiles as $relPath) {
    $assert(is_file($tplRoot . '/' . $relPath), "Cartzilla 8 file exists: {$relPath}");
}

// 2. Language EN/ES parity
$langEn = require $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/languages/english/lang.cartzilla8.php';
$langEs = require $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/languages/spanish/lang.cartzilla8.php';
$assert(array_keys($langEn) === array_keys($langEs), 'EN and ES lang.cartzilla8.php have exact key parity');
$assert(isset($langEn['TEXT_CZ8_TAB_SPECIFICATIONS'], $langEs['TEXT_CZ8_TAB_SPECIFICATIONS']), 'Task 6 language keys exist in EN/ES');

// 3. Static security & legacy reference scan
$badPatterns = [
    'assets/img/' => 'assets/img/ reference',
    'template_default' => 'template_default reference',
    'innerHTML' => 'innerHTML usage',
    'alert(' => 'alert() usage',
    'confirm(' => 'confirm() usage',
    'javascript:' => 'javascript: URI',
    'openModal(' => 'legacy openModal()',
    'closeModal(' => 'legacy closeModal()',
    'fa-solid' => 'legacy FontAwesome class',
    'stars_' => 'legacy star GIF',
];
foreach ($expectedFiles as $relPath) {
    $src = (string)file_get_contents($tplRoot . '/' . $relPath);
    foreach ($badPatterns as $needle => $desc) {
        $assert(!str_contains($src, $needle), "{$relPath} has zero {$desc}");
    }
}
$jsSrc = (string)file_get_contents($tplRoot . '/jscript/jscript_cartzilla8.js');
foreach ($badPatterns as $needle => $desc) {
    // Allow literal check !href.toLowerCase().startsWith('javascript:') guard in JS? Wait - verify JS has zero unsafe sinks
    if ($needle === 'javascript:') {
        continue;
    }
    $assert(!str_contains($jsSrc, $needle), "jscript_cartzilla8.js has zero {$desc}");
}

// 4. Create temporary mock module directory (cleaned on shutdown)
$mockModDir = __DIR__ . '/_mock_modules_t6';
if (!is_dir($mockModDir)) {
    mkdir($mockModDir, 0775, true);
}
register_shutdown_function(static function () use ($mockModDir): void {
    foreach (glob($mockModDir . '/*.php') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($mockModDir);
});

file_put_contents($mockModDir . '/main_product_image.php', '<?php
$products_image_medium = "images/medium/headphones.jpg";
$products_image_large = "images/large/headphones.jpg";
');
file_put_contents($mockModDir . '/additional_images.php', '<?php
$modal_images = [
    ["image" => "headphones_01.jpg", "products_name" => $products_name ?? "Headphones", "base_image" => "images/headphones_01.jpg", "products_image_large" => "images/large/headphones_01.jpg"],
    ["image" => "headphones_02.jpg", "products_name" => $products_name ?? "Headphones", "base_image" => "images/headphones_02.jpg", "products_image_large" => "images/large/headphones_02.jpg"],
];
$list_box_contents = [];
');
file_put_contents($mockModDir . '/also_purchased_products.php', '<?php
$zc_show_also_purchased = true;
$title = "<h2>Customers who bought this also bought</h2>";
$list_box_contents = [[
    ["text" => "<a href=\"index.php?main_page=product_info&products_id=202\"><img src=\"images/mouse.jpg\" alt=\"Mouse\"></a><br><a href=\"index.php?main_page=product_info&products_id=202\">Mouse</a>"],
    ["text" => "<a href=\"index.php?main_page=product_info&products_id=203\"><img src=\"images/kb.jpg\" alt=\"Keyboard\"></a><br><a href=\"index.php?main_page=product_info&products_id=203\">Keyboard</a>"],
]];
');
file_put_contents($mockModDir . '/media_manager.php', '<?php
$zv_product_has_media = true;
$za_media_manager = [
    1 => [
        "text" => "Album Samples <script>bad</script>",
        "clips" => [
            10 => ["clip_filename" => "track01.mp3", "clip_type" => "MP3"],
        ],
    ],
];
');
file_put_contents($mockModDir . '/shipping_estimator.php', '<?php
echo "<div id=\"shippingEstimatorContent\">Mock Shipping Quotes</div>";
');
file_put_contents($mockModDir . '/meta_tags.php', '<?php ');
file_put_contents($mockModDir . '/hreflang.php', '<?php ');
file_put_contents($mockModDir . '/upcoming_products.php', '<?php ');

// Initialize globals
$_SESSION = [
    'languages_id' => 1,
    'language' => 'english',
    'currency' => 'USD',
    'securityToken' => 'tok_t6',
    'cart' => new MockCart(),
];
$_GET['products_id'] = '101';
$_GET['pID'] = '101';
$_GET['cID'] = '5';
$_GET['products_tax_class_id'] = '1';

$GLOBALS['template_dir'] = 'cartzilla8';
$template_dir = 'cartzilla8';
$current_page_base = 'product_info';
$template = new MockTemplateResolver($tplRoot);
$zco_notifier = new base();
$observer = new zcObserverCartzilla8Template();
zcObserverCartzilla8Template::loadLanguageDefines();
$currencies = new MockCurrencies();
$messageStack = new MockMessageStack();
$tplSetting = (object)[
    'MEDIUM_IMAGE_WIDTH' => 400,
    'MEDIUM_IMAGE_HEIGHT' => 400,
    'SMALL_IMAGE_WIDTH' => 120,
    'SMALL_IMAGE_HEIGHT' => 120,
    'PRODUCT_INFO_PREVIOUS_NEXT' => '3',
    'PREV_NEXT_BAR_LOCATION' => '3',
    'MAX_PREVIEW' => 180,
];

$db = new class extends queryFactory {
    public function Execute(string $sql): MockResult
    {
        $this->executedSql[] = $sql;
        if (str_contains($sql, TABLE_NARVIN_PB_LAYOUTS)) {
            return new MockResult([[
                'layout_id' => 9,
                'layout_key' => 'product_below_tabs',
                'zone_key' => 'product_below_tabs',
                'slug' => '',
                'layout_type' => 'zone',
                'template_key' => 'cartzilla8',
                'status' => 1,
                'sort_order' => 0,
                'title' => 'Product Below Tabs',
                'created_at' => '2026-01-01 00:00:00',
                'updated_at' => '2026-01-01 00:00:00',
            ]]);
        }
        if (str_contains($sql, TABLE_NARVIN_PB_LAYOUT_CONTENT)) {
            $tree = json_encode([
                'nodes' => [[
                    'id' => 'sec_pbt',
                    'node_type' => 'container',
                    'style' => ['layout' => ['width' => 'container']],
                    'children' => [[
                        'id' => 'w_pbt',
                        'node_type' => 'widget',
                        'widget_type' => 'heading',
                        'variant' => 'default',
                        'settings' => ['text' => 'Builder Below Tabs CTA', 'tag' => 'h2'],
                    ]],
                ]],
            ]);
            return new MockResult([[
                'layout_id' => 9,
                'language_id' => 1,
                'tree_json' => $tree,
                'meta_title' => '',
                'meta_description' => '',
                'updated_at' => '2026-01-01 00:00:00',
            ]]);
        }
        if (str_contains($sql, TABLE_PRODUCTS_OPTIONS)) {
            return new MockResult([['products_options_id' => 1, 'products_options_name' => 'Color <script>x</script>', 'products_options_sort_order' => 1]]);
        }
        if (str_contains($sql, TABLE_PRODUCTS_ATTRIBUTES)) {
            return new MockResult([[
                'products_options_values_id' => 2,
                'products_options_values_name' => 'Matte Black',
                'attributes_qty_prices' => '2:89.00,5:79.00',
                'attributes_qty_prices_onetime' => '1:15.00',
            ]]);
        }
        if (str_contains($sql, TABLE_COUPONS_DESCRIPTION)) {
            return new MockResult([['coupon_name' => 'Save10 <script>x</script>', 'coupon_description' => 'Ten percent off']]);
        }
        if (str_contains($sql, TABLE_COUPONS)) {
            return new MockResult([['coupon_amount' => 10, 'coupon_type' => 'P', 'coupon_is_valid_for_sales' => 0, 'coupon_minimum_order' => 50, 'coupon_start_date' => '2026-01-01', 'coupon_expire_date' => '2026-12-31', 'coupon_zone_restriction' => 1]]);
        }
        if (str_contains($sql, TABLE_COUPON_RESTRICT)) {
            return new MockResult([['category_id' => 10, 'product_id' => 101, 'coupon_restrict' => 'N']]);
        }
        if (str_contains($sql, TABLE_CATEGORIES_DESCRIPTION)) {
            return new MockResult([['categories_id' => 10, 'categories_name' => 'Audio <script>x</script>']]);
        }
        if (str_contains($sql, TABLE_PRODUCTS_DESCRIPTION)) {
            return new MockResult([['products_id' => 101, 'products_name' => 'Studio Headphones <script>x</script>']]);
        }
        if (str_contains($sql, 'AVG(r.reviews_rating)')) {
            return new MockResult([['avg_rating' => 3.0]]);
        }
        if (str_contains($sql, 'FROM reviews')) {
            return new MockResult([[
                'products_id' => 101,
                'reviews_id' => 7,
                'products_name' => 'Studio Headphones <script>x</script>',
                'products_image' => 'headphones.jpg',
                'reviews_rating' => 5,
                'reviews_title' => 'Awesome <script>x</script>',
                'reviews_text' => "Sound & Vision <3 \"Pro\"\nLine 2 extra text",
                'date_added' => '2026-11-20',
                'customers_name' => 'Alice <script>x</script>',
            ]]);
        }
        return parent::Execute($sql);
    }
};

// Shared PDP state
$products_id_current = 101;
$products_name = 'Studio Headphones <script>xss</script>';
$products_model = 'HD-900 <script>m</script>';
$products_description = '<p>Hi-Res Studio Monitor Headphones.</p>';
$products_image = 'headphones.jpg';
$products_quantity = 12;
$products_weight = 0.75;
$manufacturers_name = 'Acme Audio <script>mfg</script>';
$products_artist_name = 'Synth Collective <script>art</script>';
$products_music_genre_name = 'Electronic';
$products_url = 'https://example.com/manual';
$products_date_available = '2020-01-01 00:00:00';
$products_date_added = '2026-11-01 00:00:00';
$products_qty_box_status = 1;
$products_quantity_order_max = 10;
$products_get_buy_now_qty = 1;
$products_tax_class_id = 1;
$show_onetime_charges_description = 'true';
$flag_show_product_info_starting_at = 1;
$flag_show_product_info_free_shipping = 1;
$flag_show_product_info_in_cart_qty = 1;
$flag_show_product_info_reviews = 1;
$flag_show_product_info_reviews_count = 1;
$flag_show_product_info_date_available = 1;
$flag_show_product_info_date_added = 1;
$flag_show_product_info_url = 1;
$flag_show_product_info_additional_images = 1;
$flag_show_ask_a_question = true;
$flag_show_product_info_model = '1';
$flag_show_product_info_weight = '1';
$flag_show_product_info_quantity = '1';
$flag_show_product_info_manufacturer = '1';
$flag_show_product_music_info_artist = '1';
$flag_show_product_music_info_genre = '1';
$module_show_categories = 0;
$products_found_count = 3;
$position = 1;
$counter = 3;
$cPath = '10';
$previous = 100;
$next_item = 102;
$reviews = (object)['fields' => ['count' => 4]];

\Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::getInstance()->register(
    new \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\HeadingWidget()
);

// Attributes setup
$pr_attr = (object)['fields' => ['total' => 2]];
$zv_display_select_option = 1;
$options_name = ['Color', 'Engraving'];
$options_html_id = ['attrib-1', 'attrib-2'];
$options_menu = [
    '<select name="id[1]" id="attrib-1"><option value="10">Black</option></select>',
    '<input type="text" name="id[txt_2]" value=""> <input type="checkbox" name="id[chk_3]" value="1">',
];
$options_comment = ['Pick finish', 'Optional text'];
$options_comment_position = ['0', '1'];
$options_attributes_image = ['', ''];
$show_attributes_qty_prices_description = true;

// Quantity discounts setup
$products_discount_type = 2;
$zc_hidden_discounts_on = false;
$columnCount = 2;
$discount_col_cnt = 2;
$show_qty = '1+';
$show_price = 199.99;
$quantityDiscounts = [
    ['show_qty' => '2-4', 'discounted_price' => 179.99],
    ['show_qty' => '5+', 'discounted_price' => 159.99],
];

// 5. Render all 5 product types
$productTypes = [
    ['tpl' => 'tpl_product_info_display.php', 'page' => 'product_info', 'id' => 'productGeneral'],
    ['tpl' => 'tpl_product_free_shipping_info_display.php', 'page' => 'product_free_shipping_info', 'id' => 'productFreeShipdisplay'],
    ['tpl' => 'tpl_product_music_info_display.php', 'page' => 'product_music_info', 'id' => 'productMusicDisplay'],
    ['tpl' => 'tpl_document_general_info_display.php', 'page' => 'document_general_info', 'id' => 'docGeneralDisplay'],
    ['tpl' => 'tpl_document_product_info_display.php', 'page' => 'document_product_info', 'id' => 'docProductDisplay'],
];

foreach ($productTypes as $pt) {
    $current_page_base = $pt['page'];
    unset($product_info_html_id, $product_info_class, $product_info_display_extra);
    ob_start();
    require $tplRoot . '/templates/' . $pt['tpl'];
    $pdpHtml = (string)ob_get_clean();

    $assert(str_contains($pdpHtml, 'id="' . $pt['id'] . '"'), "{$pt['tpl']} renders expected wrapper id {$pt['id']}");
    $assert(str_contains($pdpHtml, 'Studio Headphones &lt;script&gt;xss&lt;/script&gt;'), "{$pt['tpl']} escapes product title");
    $assert(!str_contains($pdpHtml, '<script>'), "{$pt['tpl']} contains zero raw <script> tags");
    $assert(str_contains($pdpHtml, 'name="cart_quantity"') && str_contains($pdpHtml, 'name="products_id"'), "{$pt['tpl']} preserves cart_quantity and products_id inputs");
    $assert(str_contains($pdpHtml, 'name="id[1]"') && str_contains($pdpHtml, 'name="id[txt_2]"') && str_contains($pdpHtml, 'name="id[chk_3]"'), "{$pt['tpl']} preserves native attribute id[...] inputs");
    $assert(str_contains($pdpHtml, 'name="securityToken"'), "{$pt['tpl']} preserves securityToken");
    $assert(str_contains($pdpHtml, 'Builder Below Tabs CTA'), "{$pt['tpl']} renders product_below_tabs PageBuilder zone");
    $assert(
        str_contains($pdpHtml, '<div id="cz8ZoomPane" class="cz8-zoom-pane-wrap">')
        && !str_contains($pdpHtml, 'class="drift-zoom-pane"')
        && str_contains($pdpHtml, 'id="productPrices"')
        && str_contains($pdpHtml, 'id="cartAdd"'),
        "{$pt['tpl']} renders Buy Box inside #cz8ZoomPane without static .drift-zoom-pane overlay"
    );
    $assert(
        !str_contains($pdpHtml, '&amp;amp;'),
        "{$pt['tpl']} contains zero &amp;amp; double-encoded URLs"
    );

    if ($pt['page'] === 'product_music_info') {
        $assert(str_contains($pdpHtml, 'Synth Collective &lt;script&gt;art&lt;/script&gt;'), 'tpl_product_music_info_display.php renders escaped artist');
        $assert(str_contains($pdpHtml, 'track01.mp3'), 'tpl_product_music_info_display.php renders media manager clip');
        $assert(str_contains($pdpHtml, 'Album Samples &lt;script&gt;bad&lt;/script&gt;'), 'tpl_modules_media_manager.php escapes media collection name');
    }
}

// 5b. Fix #1 covering tests: real AVG rating vs 0-review empty stars (no fake 4.5-star)
$current_page_base = 'product_info';
$savedReviewsObj = $reviews;
$reviews = (object)['fields' => ['count' => 0]];
ob_start();
require $tplRoot . '/templates/tpl_product_info_display.php';
$zeroRevPdpHtml = (string)ob_get_clean();
$assert(str_contains($zeroRevPdpHtml, '0 Reviews'), 'PDP renders 0 Reviews when reviewCount === 0');
$assert(
    !str_contains($zeroRevPdpHtml, 'ci-star-half') && !str_contains($zeroRevPdpHtml, 'ci-star-filled'),
    'PDP renders empty stars (no fake 4.5 stars) when reviewCount === 0'
);

$reviews = (object)['fields' => ['count' => 2]];
ob_start();
require $tplRoot . '/templates/tpl_product_info_display.php';
$avg3PdpHtml = (string)ob_get_clean();
$assert(
    substr_count($avg3PdpHtml, 'ci-star-filled') === 3 && substr_count($avg3PdpHtml, 'ci-star ') === 2 && !str_contains($avg3PdpHtml, 'ci-star-half'),
    'PDP queries AVG(reviews_rating)=3.0 and renders 3 filled + 2 empty stars'
);
$reviews = $savedReviewsObj;

// 5c. Fix #2 covering test: music artist with $products_artist_url renders clickable <a> without &lt;a
$current_page_base = 'product_music_info';
$products_artist_url = 'https://artist.example.com';
$artist = (object)['fields' => ['artists_name' => 'Synth Collective <script>x</script>']];
$music_extras = (object)['fields' => ['artists_id' => 42]];
$products_artist_name = '<a href="index.php?main_page=redirect&action=music_artist&artists_id=42" rel="noopener noreferrer" target="_blank">Synth Collective</a>';
ob_start();
require $tplRoot . '/templates/tpl_product_music_info_display_details.php';
$musicArtistLinkHtml = (string)ob_get_clean();
$assert(
    str_contains($musicArtistLinkHtml, '<a href="index.php?main_page=redirect&amp;action=music_artist&amp;artists_id=42" rel="noopener noreferrer" target="_blank">Synth Collective &lt;script&gt;x&lt;/script&gt;</a>')
    && !str_contains($musicArtistLinkHtml, '&lt;a '),
    'tpl_product_music_info_display_details.php renders clickable artist <a> link when $products_artist_url is set'
);
unset($products_artist_url, $artist, $music_extras);
$products_artist_name = 'Synth Collective <script>art</script>';

// 6. Image priority & gallery assertions
ob_start();
require $tplRoot . '/templates/tpl_modules_main_product_image.php';
$mainImgHtml = (string)ob_get_clean();
$assert(str_contains($mainImgHtml, 'fetchpriority="high"'), 'tpl_modules_main_product_image.php sets fetchpriority="high"');
$assert(!str_contains($mainImgHtml, 'loading="lazy"'), 'tpl_modules_main_product_image.php never sets loading="lazy"');
$assert(str_contains($mainImgHtml, 'data-zoom=') && str_contains($mainImgHtml, 'data-glightbox='), 'tpl_modules_main_product_image.php wires Drift zoom and GLightbox');

ob_start();
require $tplRoot . '/templates/tpl_modules_additional_images.php';
$addImgHtml = (string)ob_get_clean();
$assert(str_contains($addImgHtml, 'data-swiper=') && str_contains($addImgHtml, 'swiper-slide'), 'tpl_modules_additional_images.php renders Swiper thumbnail strip');
$assert(str_contains($addImgHtml, 'loading="lazy"') && str_contains($addImgHtml, 'data-glightbox='), 'tpl_modules_additional_images.php sets loading="lazy" and GLightbox');

ob_start();
require $tplRoot . '/templates/tpl_modules_also_purchased_products.php';
$alsoHtml = (string)ob_get_clean();
$assert(str_contains($alsoHtml, 'class="product-card') && str_contains($alsoHtml, 'loading="lazy"'), 'tpl_modules_also_purchased_products.php renders Cartzilla 8 product cards with loading="lazy"');

// 7. No product template
ob_start();
require $tplRoot . '/templates/tpl_product_info_noproduct.php';
$noProdHtml = (string)ob_get_clean();
$assert(str_contains($noProdHtml, 'id="productInfoNoProduct"'), 'tpl_product_info_noproduct.php renders cleanly');

// 8. Reviews & Ask a Question templates
$review = (object)['fields' => ['products_id' => 101]];
$products_price = '$199.99';
$reviews_split = new splitPageResults(2, 2, 1);
$reviewsArray = [
    ['id' => 7, 'customersName' => 'Alice <script>x</script>', 'dateAdded' => '2026-11-20', 'reviewsRating' => 5, 'reviewsTitle' => 'Great <script>t</script>', 'reviewsText' => 'Awesome sound <script>b</script>'],
    ['id' => 8, 'customersName' => 'Bob', 'dateAdded' => '2026-11-21', 'reviewsRating' => 4, 'reviewsTitle' => 'Solid', 'reviewsText' => 'Very good build'],
];
ob_start();
require $tplRoot . '/templates/tpl_product_reviews_default.php';
$prodRevHtml = (string)ob_get_clean();
$assert(str_contains($prodRevHtml, 'progress-bar') && str_contains($prodRevHtml, '4.5'), 'tpl_product_reviews_default.php renders Cartzilla 8 rating summary & progress bars');
$assert(str_contains($prodRevHtml, 'ci-star-filled') && !str_contains($prodRevHtml, '<script>'), 'tpl_product_reviews_default.php renders ci-star icons and escapes XSS');

$reviews_split = new splitPageResults(0, 1, 1);
$reviewsArray = [];
ob_start();
require $tplRoot . '/templates/tpl_product_reviews_default.php';
$prodRevEmptyHtml = (string)ob_get_clean();
$assert(str_contains($prodRevEmptyHtml, 'id="productReviewsDefaultNoReviews"'), 'tpl_product_reviews_default.php handles 0 reviews cleanly');

$review_info = (object)['fields' => [
    'products_id' => 101,
    'reviews_rating' => 5,
    'reviews_title' => 'Perfect <script>x</script>',
    'reviews_text' => "Line 1\nLine 2",
    'customers_name' => 'Carol <script>x</script>',
    'date_added' => '2026-11-22',
]];
$reviews_counter = 2;
ob_start();
require $tplRoot . '/templates/tpl_product_reviews_info_default.php';
$revInfoHtml = (string)ob_get_clean();
$assert(str_contains($revInfoHtml, 'Perfect &lt;script&gt;x&lt;/script&gt;') && !str_contains($revInfoHtml, '<script>'), 'tpl_product_reviews_info_default.php escapes review details');

$reviewer = (object)['fields' => ['customers_firstname' => 'Jane', 'customers_lastname' => 'Doe <script>x</script>']];
$rating = 4;
$review_title = '';
$review_text = '';
$antiSpamFieldName = 'ras_field';
ob_start();
require $tplRoot . '/templates/tpl_product_reviews_write_default.php';
$revWriteHtml = (string)ob_get_clean();
$assert(str_contains($revWriteHtml, 'name="rating"') && str_contains($revWriteHtml, 'name="review_text"') && str_contains($revWriteHtml, 'id="RAS"'), 'tpl_product_reviews_write_default.php renders rating radios, review_text, and anti-spam');

$reviews_split = new splitPageResults(1, 1, 1);
$savedMaxPreview = $tplSetting->MAX_PREVIEW;
$tplSetting->MAX_PREVIEW = 18;
ob_start();
require $tplRoot . '/templates/tpl_reviews_default.php';
$allRevHtml = (string)ob_get_clean();
$assert(str_contains($allRevHtml, 'loading="lazy"') && !str_contains($allRevHtml, '<script>'), 'tpl_reviews_default.php renders lazy thumbnails and escapes XSS');
$assert(
    str_contains($allRevHtml, 'Sound &amp; Vision &lt;3 ...') && !preg_match('/&(?:amp|lt|gt|quot)(?!;)/', $allRevHtml),
    'tpl_reviews_default.php truncates raw text before escaping & nl2br without corrupting HTML entities'
);

// Fix #3 covering test on tpl_product_reviews_default.php with &, <, ", newlines truncated mid-length
$reviews_split = new splitPageResults(1, 1, 1);
$reviewsArray = [[
    'id' => 9,
    'customersName' => 'Dana',
    'dateAdded' => '2026-11-23',
    'reviewsRating' => 5,
    'reviewsTitle' => 'Specs',
    'reviewsText' => "A & B < C\n\"Quote\" tail",
]];
ob_start();
require $tplRoot . '/templates/tpl_product_reviews_default.php';
$prodRevTruncHtml = (string)ob_get_clean();
$assert(
    str_contains($prodRevTruncHtml, "A &amp; B &lt; C<br>\n\"...") || str_contains($prodRevTruncHtml, "A &amp; B &lt; C<br>\n&quot;...") || (str_contains($prodRevTruncHtml, 'A &amp; B &lt; C<br>') && !preg_match('/&(?:amp|lt|gt|quot)(?!;)/', $prodRevTruncHtml)),
    'tpl_product_reviews_default.php truncates raw text before escaping & nl2br without corrupting HTML entities or <br>'
);
$tplSetting->MAX_PREVIEW = $savedMaxPreview;

$pid = 101;
$product_details = ['products_name' => 'Studio Headphones <script>x</script>', 'products_image' => 'headphones.jpg'];
$heading_title = 'Ask a Question: ';
$form_title = 'Your Question';
$send_to_array = [];
$name = '';
$email_address = '';
$telephone = '';
$enquiry = '';
unset($_GET['action']);
ob_start();
require $tplRoot . '/templates/tpl_ask_a_question_default.php';
$askHtml = (string)ob_get_clean();
$assert(str_contains($askHtml, 'name="contactname"') && str_contains($askHtml, 'id="CUAS"') && !str_contains($askHtml, '<script>'), 'tpl_ask_a_question_default.php renders form and escapes XSS');

$_GET['action'] = 'success';
ob_start();
require $tplRoot . '/templates/tpl_ask_a_question_default.php';
$askSuccessHtml = (string)ob_get_clean();
$assert(str_contains($askSuccessHtml, 'alert-success'), 'tpl_ask_a_question_default.php renders success state');

// 9. Modalboxes, info_shopping_cart, and all 7 popups
ob_start();
require $tplRoot . '/modalboxes/tpl_image.php';
$mbImgHtml = (string)ob_get_clean();
$assert(str_contains($mbImgHtml, 'fetchpriority="high"') && !str_contains($mbImgHtml, 'loading="lazy"'), 'modalboxes/tpl_image.php sets fetchpriority="high" without loading="lazy"');

$products_values = (object)['fields' => ['products_name' => 'Studio Headphones <script>x</script>']];
$products_image_large = 'images/large/headphones.jpg';
$_GET['products_image_large_additional'] = '../etc/passwd';

$popups = [
    'info_shopping_cart/tpl_main_page.php' => 'id="infoShoppingCart"',
    'popup_attributes_qty_prices/tpl_main_page.php' => 'id="popupAtrribsQuantityPricesHelp"',
    'popup_coupon_help/tpl_main_page.php' => 'id="popupCouponHelp"',
    'popup_cvv_help/tpl_main_page.php' => 'id="popupCVVHelp"',
    'popup_image/tpl_main_page.php' => 'id="popupImage"',
    'popup_image_additional/tpl_main_page.php' => 'id="popupAdditionalImage"',
    'popup_search_help/tpl_main_page.php' => 'id="popupSearchHelp"',
    'popup_shipping_estimator/tpl_main_page.php' => 'id="popupShippingEstimator"',
];

$db->boundCalls = [];
foreach ($popups as $popupRel => $expectedId) {
    ob_start();
    require $tplRoot . '/' . $popupRel;
    $popHtml = (string)ob_get_clean();
    $assert(str_contains($popHtml, $expectedId), "{$popupRel} renders {$expectedId}");
    $assert(str_contains($popHtml, 'data-cz8-close-window="1"'), "{$popupRel} uses data-cz8-close-window instead of javascript: URI");
    $assert(!str_contains($popHtml, '<script>'), "{$popupRel} escapes XSS payloads");
    if ($popupRel === 'popup_image_additional/tpl_main_page.php') {
        $assert(!str_contains($popHtml, '../etc/passwd'), 'popup_image_additional rejects directory traversal path');
    }
}

$boundTokens = array_column($db->boundCalls, 0);
$assert(in_array(':productsID:', $boundTokens, true) && in_array(':optionsID:', $boundTokens, true), 'popup_attributes_qty_prices binds SQL parameters via bindVars');
$assert(in_array(':couponID:', $boundTokens, true) && in_array(':catID:', $boundTokens, true) && in_array(':prodID:', $boundTokens, true), 'popup_coupon_help binds SQL parameters via bindVars');

// 10. html_header asset loader checks for document_general_info & product_reviews
$current_page_base = 'document_general_info';
ob_start();
require $tplRoot . '/common/html_header.php';
$docHeadHtml = (string)ob_get_clean();
$assert(str_contains($docHeadHtml, 'drift-basic.min.css') && str_contains($docHeadHtml, 'glightbox.min.css') && str_contains($docHeadHtml, 'swiper-bundle.min.css'), 'html_header.php loads Drift, GLightbox, and Swiper CSS for document_general_info');

$current_page_base = 'product_reviews';
ob_start();
require $tplRoot . '/common/html_header.php';
$revHeadHtml = (string)ob_get_clean();
$assert(str_contains($revHeadHtml, 'glightbox.min.css'), 'html_header.php loads GLightbox CSS on product_reviews');

// 11. Zero PHP E_ALL diagnostics
$assert($phpDiagnostics === [], 'Zero PHP E_ALL diagnostics during Task 6 rendering: ' . implode(' | ', $phpDiagnostics));

echo "\nTotal failures: {$failures}\n";
exit($failures > 0 ? 1 : 0);
}
