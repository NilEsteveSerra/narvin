<?php

declare(strict_types=1);

/**
 * CLI unit & security tests for Cartzilla8Template Task 3:
 * - zcAjaxCartzilla8 CSRF fail-closed (Review Focus #3)
 * - zcAjaxCartzilla8 attribute guard (Review Focus #4)
 * - zcAjaxCartzilla8 SQL injection safety via bindVars
 * - zcObserverCartzilla8Template button observer & widget registration
 * - render_cartzilla8_product_card() & html_header_css_loader.php safety
 * - EN/ES language array parity
 */

define('IS_ADMIN_FLAG', false);
define('IS_AJAX_REQUEST', true);
define('DIR_FS_CATALOG', dirname(__DIR__) . '/zencart/');
define('DIR_WS_CATALOG', '/');
define('DIR_WS_IMAGES', 'images/');
define('DIR_WS_TEMPLATE', 'zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/');
define('TABLE_PRODUCTS', 'products');
define('TABLE_PRODUCTS_DESCRIPTION', 'products_description');
define('TABLE_PRODUCTS_TO_CATEGORIES', 'products_to_categories');
define('TABLE_CATEGORIES', 'categories');
define('TABLE_CATEGORIES_DESCRIPTION', 'categories_description');
define('TABLE_MANUFACTURERS', 'manufacturers');
define('TABLE_SPECIALS', 'specials');
define('TABLE_REVIEWS', 'reviews');
define('TABLE_CONFIGURATION', 'configuration');
define('FILENAME_DEFAULT', 'index');
define('FILENAME_PRODUCT_INFO', 'product_info');
define('CHARSET', 'utf-8');

$pluginRoot = dirname(__DIR__) . '/custom/zc_plugins/Cartzilla8Template/v0.1.0';
$themeConfigPath = $pluginRoot . '/catalog/includes/classes/Config/ThemeConfig.php';
if (is_file($themeConfigPath)) {
    require_once $themeConfigPath;
}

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

define('TEXT_PREFIX', 'txt_');
define('PRODUCTS_OPTIONS_VALUES_TEXT_ID', 0);

// Mock Zen Cart helper functions for isolated CLI execution
$GLOBALS['__mock_products_with_attrs'] = [42 => true, 7 => false, 99 => false];
$GLOBALS['__mock_allow_add_to_cart'] = [42 => 'Y', 7 => 'Y', 99 => 'N'];

if (!function_exists('zen_get_products_allow_add_to_cart')) {
    function zen_get_products_allow_add_to_cart(mixed $product_id): string
    {
        return $GLOBALS['__mock_allow_add_to_cart'][(int)$product_id] ?? 'Y';
    }
}
if (!function_exists('zen_get_uprid')) {
    function zen_get_uprid(mixed $prid, mixed $params): string
    {
        $base = (string)(int)$prid;
        if (!is_array($params) || $params === []) {
            return $base;
        }
        return $base . ':' . md5(serialize($params));
    }
}

if (!function_exists('zen_has_product_attributes')) {
    function zen_has_product_attributes(mixed $product_id, bool|string $not_readonly = true): bool
    {
        return !empty($GLOBALS['__mock_products_with_attrs'][(int)$product_id]);
    }
}
if (!function_exists('zen_get_info_page')) {
    function zen_get_info_page(mixed $product_id): string
    {
        return 'product_info';
    }
}
if (!function_exists('zen_href_link')) {
    function zen_href_link(string $page = '', string $parameters = '', string $connection = 'NONSSL'): string
    {
        $qs = $parameters !== '' ? '&' . ltrim($parameters, '&') : '';
        return str_replace('&', '&amp;', 'index.php?main_page=' . $page . $qs);
    }
}
if (!function_exists('zen_output_string_protected')) {
    function zen_output_string_protected(mixed $string): string
    {
        return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
if (!function_exists('zen_get_products_display_price')) {
    function zen_get_products_display_price(mixed $product_id): string
    {
        return '$199.00';
    }
}
if (!function_exists('zen_get_products_base_price')) {
    function zen_get_products_base_price(mixed $product_id, bool $force_retail_price = false): float
    {
        return 199.00;
    }
}
if (!function_exists('zen_get_products_special_price')) {
    function zen_get_products_special_price(mixed $product_id, bool $specials_price_only = false): float|false
    {
        return false;
    }
}
if (!function_exists('zen_add_filemtime')) {
    function zen_add_filemtime(string $relative_path, ?string $absolute_path = null): string
    {
        return $relative_path;
    }
}

class MockQueryResult implements IteratorAggregate
{
    public bool $EOF;
    /** @var array<string, mixed> */
    public array $fields = [];
    /** @var list<array<string, mixed>> */
    private array $rows;

    /** @param list<array<string, mixed>> $rows */
    public function __construct(array $rows = [])
    {
        $this->rows = $rows;
        $this->EOF = ($rows === []);
        if ($rows !== []) {
            $this->fields = $rows[0];
        }
    }

    public function RecordCount(): int
    {
        return count($this->rows);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->rows);
    }
}

class MockDb
{
    /** @var list<string> */
    public array $executedSql = [];

    public function bindVars(string $sql, string $param, mixed $value, string $type): string
    {
        if ($type === 'integer') {
            return str_replace($param, (string)(int)$value, $sql);
        }
        $escaped = addslashes((string)$value);
        return str_replace($param, "'" . $escaped . "'", $sql);
    }

    public function Execute(string $sql, int|string $limit = ''): MockQueryResult
    {
        $this->executedSql[] = $sql;
        if (str_contains($sql, TABLE_CONFIGURATION)) {
            return new MockQueryResult([]);
        }
        if (str_contains($sql, 'OR 1=1') && !str_contains($sql, "\\' OR 1=1")) {
            throw new RuntimeException('Unescaped SQL injection detected in query: ' . $sql);
        }
        if (preg_match('/\bproducts_id\s*=\s*42\b/', $sql)) {
            return new MockQueryResult([[
                'products_id' => 42,
                'products_name' => 'Gaming Laptop',
                'products_model' => 'GL-42',
                'products_image' => 'laptop.jpg',
                'products_price' => '999.00',
                'products_quantity' => 5,
                'products_description' => 'Fast gaming laptop.',
                'manufacturers_name' => 'TechBrand',
            ]]);
        }
        if (preg_match('/\bproducts_id\s*=\s*7\b/', $sql)) {
            return new MockQueryResult([[
                'products_id' => 7,
                'products_name' => 'USB-C Hub',
                'products_model' => 'HUB-7',
                'products_image' => 'hub.jpg',
                'products_price' => '49.00',
                'products_quantity' => 12,
                'products_description' => '7-in-1 USB-C hub.',
                'manufacturers_name' => 'TechBrand',
            ]]);
        }
        if (preg_match('/\bproducts_id\s*=\s*99\b/', $sql)) {
            return new MockQueryResult([[
                'products_id' => 99,
                'products_name' => 'Catalog Only Item',
                'products_model' => 'CAT-99',
                'products_image' => 'cat.jpg',
                'products_price' => '199.00',
                'products_quantity' => 3,
                'products_description' => 'Call for price.',
                'manufacturers_name' => 'TechBrand',
            ]]);
        }
        return new MockQueryResult([]);
    }
}

class MockCart
{
    /** @var array<string, array<string, mixed>> */
    public array $contents = [];
    public float $subtotal = 0.0;

    public function add_cart(int|string $pid, float|int|string $qty = 1, array $attributes = [], bool $notify = true): void
    {
        $uprid = zen_get_uprid($pid, $attributes);
        if ($this->in_cart($uprid)) {
            // Mirror real shopping_cart.php:295-296 (update_quantity replaces qty!)
            $this->update_quantity($uprid, $qty, $attributes);
            return;
        }
        $this->update_quantity($uprid, $qty, $attributes);
    }

    public function update_quantity(mixed $uprid, float|int|string $quantity = 0, array $attributes = []): ?bool
    {
        $key = (string)$uprid;
        if ((int)$quantity <= 0) {
            unset($this->contents[$key]);
            $this->recalcSubtotal();
            return true;
        }
        // Mirror real shopping_cart.php:444-488 (wipes and rebuilds attributes & attributes_values)
        $this->contents[$key] = ['qty' => (int)$quantity];
        foreach ($attributes as $option => $value) {
            if (is_string($option) && str_starts_with($option, TEXT_PREFIX)) {
                $optNum = (int)substr($option, strlen(TEXT_PREFIX));
                $this->contents[$key]['attributes_values'][$optNum] = (string)$value;
                $this->contents[$key]['attributes'][$optNum] = PRODUCTS_OPTIONS_VALUES_TEXT_ID;
                continue;
            }
            $optInt = (int)$option;
            if (is_array($value)) {
                foreach ($value as $val) {
                    $vInt = (int)$val;
                    $this->contents[$key]['attributes'][$optInt . '_chk' . $vInt] = $vInt;
                }
            } else {
                $this->contents[$key]['attributes'][$optInt] = (int)$value;
            }
        }
        $this->recalcSubtotal();
        return true;
    }

    public function get_quantity(int|string $uprid): int
    {
        return (int)($this->contents[(string)$uprid]['qty'] ?? 0);
    }

    public function remove(int|string $uprid): void
    {
        unset($this->contents[(string)$uprid]);
        $this->recalcSubtotal();
    }

    private function recalcSubtotal(): void
    {
        $this->subtotal = 0.0;
        foreach ($this->contents as $item) {
            $this->subtotal += 49.0 * (int)$item['qty'];
        }
    }

    public function in_cart(mixed $uprid): bool
    {
        return isset($this->contents[(string)$uprid]);
    }

    public function count_contents(): int
    {
        $sum = 0;
        foreach ($this->contents as $item) {
            $sum += (int)$item['qty'];
        }
        return $sum;
    }

    public function show_total(): float
    {
        return $this->subtotal;
    }

    public function get_products(): array
    {
        $out = [];
        foreach ($this->contents as $uprid => $item) {
            $out[] = [
                'id' => $uprid,
                'name' => 'Product ' . $uprid,
                'model' => 'M-' . $uprid,
                'image' => 'hub.jpg',
                'quantity' => $item['qty'],
                'final_price' => 49.0,
                'price' => 49.0,
                'tax_class_id' => 0,
            ];
        }
        return $out;
    }
}

class MockCurrencies
{
    public array $currencies = [
        'USD' => ['title' => 'US Dollar', 'symbol_left' => '$', 'symbol_right' => '', 'decimal_point' => '.', 'thousands_point' => ',', 'decimal_places' => 2, 'value' => '1.0'],
    ];

    public function format(mixed $number, bool $calc = true, string $code = ''): string
    {
        return '$' . number_format((float)$number, 2);
    }
}

$db = new MockDb();
$currencies = new MockCurrencies();
$zco_notifier = new base();
$_SESSION = [
    'languages_id' => 1,
    'language' => 'english',
    'currency' => 'USD',
    'securityToken' => 'valid_csrf_token_abc123',
    'cart' => new MockCart(),
];

ob_start();
$messages = [];
$failures = 0;
$assert = static function (bool $condition, string $message) use (&$failures, &$messages): void {
    if (!$condition) {
        $messages[] = "FAIL: {$message}";
        $failures++;
    } else {
        $messages[] = "PASS: {$message}";
    }
};

// --- Load Task 3 files under test ---
$ajaxFile = $pluginRoot . '/catalog/includes/classes/ajax/zcAjaxCartzilla8.php';
$observerFile = $pluginRoot . '/catalog/includes/classes/observers/auto.Cartzilla8Template.php';

if (!is_file($ajaxFile)) {
    fwrite(STDERR, "FAIL: Missing zcAjaxCartzilla8.php at {$ajaxFile}\n");
    exit(1);
}
if (!is_file($observerFile)) {
    fwrite(STDERR, "FAIL: Missing auto.Cartzilla8Template.php at {$observerFile}\n");
    exit(1);
}

require_once $ajaxFile;
require_once $observerFile;

// 1. CSRF fail-closed checks (GET and missing/invalid token)
$ajax = new zcAjaxCartzilla8();
$_SERVER['REQUEST_METHOD'] = 'GET';
$_POST = ['products_id' => 7, 'securityToken' => 'valid_csrf_token_abc123'];
http_response_code(200);
$resGet = $ajax->cartAdd();
$assert($resGet['ok'] === false && http_response_code() === 403, 'cartAdd via GET fails closed with ok=false and HTTP 403');

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['products_id' => 7]; // missing token
http_response_code(200);
$resNoToken = $ajax->cartAdd();
$assert($resNoToken['ok'] === false && http_response_code() === 403, 'cartAdd without securityToken fails closed with ok=false and HTTP 403');

$_POST = ['products_id' => 7, 'securityToken' => 'wrong_token'];
http_response_code(200);
$resBadToken = $ajax->cartAdd();
$assert($resBadToken['ok'] === false && http_response_code() === 403, 'cartAdd with invalid securityToken fails closed with HTTP 403');

$_POST = ['uprid' => '7', 'qty' => 2];
http_response_code(200);
$resUpdateNoToken = $ajax->cartUpdate();
$assert($resUpdateNoToken['ok'] === false && http_response_code() === 403, 'cartUpdate without securityToken fails closed with HTTP 403');

http_response_code(200);
$resRemoveNoToken = $ajax->cartRemove();
$assert($resRemoveNoToken['ok'] === false && http_response_code() === 403, 'cartRemove without securityToken fails closed with HTTP 403');

// 2. Product with attributes guard (Review Focus #4)
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['products_id' => 42, 'cart_quantity' => 1, 'securityToken' => 'valid_csrf_token_abc123'];
http_response_code(200);
$resAttr = $ajax->cartAdd();
$assert(
    $resAttr['ok'] === false
    && ($resAttr['requires_attributes'] ?? false) === true
    && !empty($resAttr['redirect_url'])
    && !str_contains((string)$resAttr['redirect_url'], '&amp;')
    && $_SESSION['cart']->count_contents() === 0,
    'cartAdd on product with attributes returns requires_attributes=true + clean & redirect_url without adding to cart'
);

// 2a-ii. Crafted invalid attribute keys (e.g. id[invalid]=1) must still trigger requires_attributes guard
$_POST = [
    'products_id' => 42,
    'cart_quantity' => 1,
    'id' => ['invalid' => '1', 'txt_bad' => 'hack', 0 => '99'],
    'securityToken' => 'valid_csrf_token_abc123',
];
http_response_code(200);
$resInvalidAttr = $ajax->cartAdd();
$assert(
    $resInvalidAttr['ok'] === false
    && ($resInvalidAttr['requires_attributes'] ?? false) === true
    && !empty($resInvalidAttr['redirect_url'])
    && $_SESSION['cart']->count_contents() === 0,
    'cartAdd on product with attributes and crafted invalid id[...] keys triggers requires_attributes guard without adding to cart'
);

// 2b. Simple product without attributes adds cleanly and is additive on repeated adds
$_POST = ['products_id' => 7, 'cart_quantity' => 2, 'securityToken' => 'valid_csrf_token_abc123'];
$resSimple = $ajax->cartAdd();
$assert(
    $resSimple['ok'] === true
    && ($resSimple['cart']['count'] ?? 0) === 2
    && isset($resSimple['shipping_progress']['threshold']),
    'cartAdd on simple product adds to cart and returns cart + shipping_progress'
);

$_POST = ['products_id' => 7, 'cart_quantity' => 3, 'securityToken' => 'valid_csrf_token_abc123'];
$resAdditive = $ajax->cartAdd();
$assert(
    $resAdditive['ok'] === true && ($resAdditive['cart']['count'] ?? 0) === 5,
    'cartAdd increments existing cart item quantity additively (2 + 3 = 5) instead of resetting'
);

// 2b-ii. zen_get_products_allow_add_to_cart !== 'Y' is rejected
$_POST = ['products_id' => 99, 'cart_quantity' => 1, 'securityToken' => 'valid_csrf_token_abc123'];
http_response_code(200);
$resDisallowed = $ajax->cartAdd();
$assert(
    $resDisallowed['ok'] === false && http_response_code() === 400,
    'cartAdd rejects product when zen_get_products_allow_add_to_cart() !== Y'
);

// 2c. cartUpdate & cartRemove with valid CSRF token
$_POST = ['uprid' => '7', 'qty' => 3, 'securityToken' => 'valid_csrf_token_abc123'];
$resUpdate = $ajax->cartUpdate();
$assert($resUpdate['ok'] === true && ($resUpdate['cart']['count'] ?? 0) === 3, 'cartUpdate updates item quantity with valid CSRF token');

// 2d. cartUpdate preserves text attributes (TEXT_PREFIX) and checkbox (_chk) attributes
$_POST = [
    'products_id' => 42,
    'cart_quantity' => 1,
    'id' => [1 => 10, 'txt_5' => 'Engraved Text', 3 => [12, 14]],
    'securityToken' => 'valid_csrf_token_abc123',
];
$resAttrAdd = $ajax->cartAdd();
$attrUprid = '';
foreach (array_keys($_SESSION['cart']->contents) as $k) {
    if (str_starts_with((string)$k, '42:')) {
        $attrUprid = (string)$k;
        break;
    }
}
$assert($resAttrAdd['ok'] === true && $attrUprid !== '', 'cartAdd with submitted text + checkbox attributes adds item');

$_POST = ['uprid' => $attrUprid, 'qty' => 2, 'securityToken' => 'valid_csrf_token_abc123'];
$resAttrUpdate = $ajax->cartUpdate();
$updatedItem = $_SESSION['cart']->contents[$attrUprid] ?? [];
$assert(
    $resAttrUpdate['ok'] === true
    && ($updatedItem['qty'] ?? 0) === 2
    && ($updatedItem['attributes_values'][5] ?? '') === 'Engraved Text'
    && ($updatedItem['attributes']['3_chk12'] ?? 0) === 12
    && ($updatedItem['attributes']['3_chk14'] ?? 0) === 14
    && ($updatedItem['attributes'][1] ?? 0) === 10,
    'cartUpdate preserves TEXT_PREFIX attributes_values and _chk checkbox attribute keys'
);
$_SESSION['cart']->remove($attrUprid);

$_POST = ['uprid' => '7', 'securityToken' => 'valid_csrf_token_abc123'];
$resRemove = $ajax->cartRemove();
$assert($resRemove['ok'] === true && ($resRemove['cart']['count'] ?? -1) === 0, 'cartRemove removes item with valid CSRF token');

// 3. SQLi safety in liveSearch
$_GET = ['q' => "' OR 1=1 --"];
$_POST = [];
$resSqli = $ajax->liveSearch();
$assert(
    $resSqli['ok'] === true && ($resSqli['results'] ?? null) === [],
    'liveSearch with SQLi payload returns ok=true and empty results without SQL errors'
);

// 3b. quickView returns product or 404
$_GET = ['products_id' => 42];
$resQv = $ajax->quickView();
$assert(
    $resQv['ok'] === true
    && ($resQv['product']['id'] ?? 0) === 42
    && !str_contains((string)($resQv['product']['url'] ?? ''), '&amp;'),
    'quickView returns product metadata and non-HTML-encoded URL for valid product_id'
);

// 4. Button Observer checks
$GLOBALS['template_dir'] = 'cartzilla8';
base::$listeners = [];
$observer = new zcObserverCartzilla8Template();

$submitHtml = '';
$zco_notifier->notify(
    'NOTIFY_ZEN_CSS_BUTTON_SUBMIT',
    [
        'button_name' => 'button_in_cart',
        'text' => 'Add to Cart',
        'sec_class' => ' button_in_cart',
        'parameters' => ' name="add_x"',
    ],
    $submitHtml
);
$assert(
    str_starts_with($submitHtml, '<button')
    && str_contains($submitHtml, 'class="btn ')
    && !str_contains($submitHtml, 'onmouseover')
    && !str_contains($submitHtml, 'onmouseout'),
    'NOTIFY_ZEN_CSS_BUTTON_SUBMIT produces <button class="btn ..."> with zero inline mouse handlers'
);

$buttonHtml = '';
$zco_notifier->notify(
    'NOTIFY_ZEN_CSS_BUTTON_BUTTON',
    [
        'button_name' => 'button_back',
        'text' => 'Back',
        'sec_class' => ' button_back',
        'parameters' => '',
    ],
    $buttonHtml
);
$assert(
    str_starts_with($buttonHtml, '<span')
    && str_contains($buttonHtml, 'class="btn ')
    && !str_contains($buttonHtml, 'onmouseover')
    && !str_contains($buttonHtml, 'onmouseout'),
    'NOTIFY_ZEN_CSS_BUTTON_BUTTON produces <span class="btn ..."> with zero inline mouse handlers'
);

// 4b. NOTIFY_NARVIN_PB_REGISTER_WIDGETS registers Cartzilla8 variants
$mockRegistry = new class {
    /** @var list<array{type: string, key: string, label: string, owner: string}> */
    public array $registered = [];
    public function registerVariant(string $widgetType, string $variantKey, string $label, string $ownerPlugin = 'Custom'): void
    {
        $this->registered[] = ['type' => $widgetType, 'key' => $variantKey, 'label' => $label, 'owner' => $ownerPlugin];
    }
};
$zco_notifier->notify('NOTIFY_NARVIN_PB_REGISTER_WIDGETS', $mockRegistry, $mockRegistry);
$assert(
    count($mockRegistry->registered) >= 2 && $mockRegistry->registered[0]['owner'] === 'Cartzilla8Template',
    'NOTIFY_NARVIN_PB_REGISTER_WIDGETS registers Cartzilla8Template variants on WidgetRegistry'
);

// 5. Product card renderer check
$rendererPath = $pluginRoot . '/catalog/includes/templates/cartzilla8/partials/cards/product_card_renderer.php';
$assert(is_file($rendererPath), 'product_card_renderer.php exists');
if (is_file($rendererPath)) {
    require_once $rendererPath;
    $cardHtml = render_cartzilla8_product_card([
        'id' => 7,
        'name' => 'Test <Gadget>',
        'image' => 'images/hub.jpg',
        'url' => 'index.php?main_page=product_info&products_id=7',
        'price_html' => '$49.00',
        'has_attributes' => false,
    ]);
    $assert(
        str_contains($cardHtml, 'product-card')
        && str_contains($cardHtml, 'loading="lazy"')
        && str_contains($cardHtml, 'Test &lt;Gadget&gt;')
        && str_contains($cardHtml, 'data-cz8-add-to-cart'),
        'render_cartzilla8_product_card renders escaped Electronics card with lazy image and AJAX hook'
    );
}

// 6. html_header_css_loader.php skips template_default/css/*
$cssLoaderPath = $pluginRoot . '/catalog/includes/templates/cartzilla8/common/html_header_css_loader.php';
$assert(is_file($cssLoaderPath), 'html_header_css_loader.php exists');
if (is_file($cssLoaderPath)) {
    $template = new class {
        public function getTemplateFilesWithDir(string $part, string $page, string $sub): array
        {
            $candidates = [
                'includes/templates/template_default/css/stylesheet.css',
                'zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/css/stylesheet_cartzilla8_bridge.css',
            ];
            return array_values(array_filter(
                $candidates,
                static fn(string $p): bool => preg_match('@' . $part . '$@', basename($p)) === 1
            ));
        }
    };
    $current_page_base = 'index';
    $this_is_home_page = true;
    $cPath = '';
    ob_start();
    require $cssLoaderPath;
    $cssOut = (string)ob_get_clean();
    $assert(
        !str_contains($cssOut, 'template_default/css')
        && str_contains($cssOut, 'stylesheet_cartzilla8_bridge.css'),
        'html_header_css_loader.php excludes template_default/css/* and loads cartzilla8 bridge CSS'
    );
}

// 7. Bilingual EN/ES lang.cartzilla8.php parity
$enLang = $pluginRoot . '/catalog/includes/languages/english/lang.cartzilla8.php';
$esLang = $pluginRoot . '/catalog/includes/languages/spanish/lang.cartzilla8.php';
$assert(is_file($enLang) && is_file($esLang), 'EN and ES lang.cartzilla8.php files exist');
if (is_file($enLang) && is_file($esLang)) {
    $enArr = require $enLang;
    $esArr = require $esLang;
    $assert(
        is_array($enArr) && is_array($esArr) && $enArr !== []
        && array_diff_key($enArr, $esArr) === [] && array_diff_key($esArr, $enArr) === [],
        'EN and ES lang.cartzilla8.php return matching non-empty arrays'
    );
}

// 8. Render smoke-tests for common/* and partials/* without warnings
define('FILENAME_SEARCH_RESULT', 'search_result');
define('FILENAME_ACCOUNT', 'account');
define('FILENAME_ACCOUNT_HISTORY', 'account_history');
define('FILENAME_LOGOFF', 'logoff');
define('FILENAME_LOGIN', 'login');
define('FILENAME_SHOPPING_CART', 'shopping_cart');
define('FILENAME_PRODUCTS_NEW', 'products_new');
define('FILENAME_SPECIALS', 'specials');
define('FILENAME_FEATURED_PRODUCTS', 'featured_products');
define('FILENAME_PRODUCTS_ALL', 'products_all');
define('FILENAME_CONTACT_US', 'contact_us');
define('FILENAME_CHECKOUT_SHIPPING', 'checkout_shipping');
define('FILENAME_SHIPPING', 'shippinginfo');
define('FILENAME_PRIVACY', 'privacy');
define('FILENAME_CONDITIONS', 'conditions');
define('FILENAME_SITE_MAP', 'site_map');
define('DIR_WS_MODULES', DIR_FS_CATALOG . 'includes/modules/');

if (!function_exists('zen_config')) {
    function zen_config(string $key, mixed $default = ''): mixed
    {
        return match ($key) {
            'STORE_NAME' => 'Narvin Test Store',
            'STORE_STATUS' => '0',
            default => $default,
        };
    }
}
if (!function_exists('zen_is_logged_in')) {
    function zen_is_logged_in(): bool { return false; }
}
if (!function_exists('zen_in_guest_checkout')) {
    function zen_in_guest_checkout(): bool { return false; }
}
if (!function_exists('zen_get_languages')) {
    function zen_get_languages(): array { return ['en' => ['name' => 'English'], 'es' => ['name' => 'Español']]; }
}
if (!function_exists('zen_get_all_get_params')) {
    function zen_get_all_get_params(array $exclude = []): string { return ''; }
}

$messageStack = new class {
    public function size(string $class): int { return 0; }
    public function output(string $class): string { return ''; }
};
$tplSetting = new class {
    public string $SHOW_BANNERS_GROUP_SET5 = '';
    public string $SHOW_FOOTER_IP = '0';
};
$breadcrumb = new class {
    public function getTrail(): array {
        return [
            ['title' => 'Home', 'link' => 'index.php'],
            ['title' => 'Electronics', 'link' => ''],
        ];
    }
};
$cz8Split = new class {
    public int $current_page_number = 2;
    public int $number_of_pages = 4;
};
$current_page_base = 'index';
$this_is_home_page = true;

$tplDir = $pluginRoot . '/catalog/includes/templates/cartzilla8';
ob_start();
require $tplDir . '/common/tpl_header.php';
$headerOut = (string)ob_get_clean();
$assert(
    str_contains($headerOut, 'data-cz8-live-search')
    && str_contains($headerOut, 'data-bs-theme-value="dark"')
    && str_contains($headerOut, 'data-cz8-search-item-template')
    && str_contains($headerOut, 'data-cz8-search-empty-template')
    && str_contains($headerOut, 'data-cz8-search-all-template')
    && !str_contains($headerOut, 'src=""'),
    'tpl_header.php renders Electronics header, theme switcher, and live search <template> hooks without src=""'
);

ob_start();
require $tplDir . '/partials/breadcrumb.php';
$bcOut = (string)ob_get_clean();
$assert(str_contains($bcOut, 'aria-current="page">Electronics</li>'), 'breadcrumb.php renders Bootstrap breadcrumb');

ob_start();
require $tplDir . '/partials/pagination.php';
$pgOut = (string)ob_get_clean();
$assert(str_contains($pgOut, 'pagination-lg') && str_contains($pgOut, 'aria-current="page"'), 'pagination.php renders Bootstrap pagination');

ob_start();
require $tplDir . '/partials/offcanvas_cart.php';
$ocCartOut = (string)ob_get_clean();
$assert(
    str_contains($ocCartOut, 'id="shoppingCart"')
    && str_contains($ocCartOut, 'data-cz8-cart-items')
    && str_contains($ocCartOut, 'data-cz8-cart-item-template')
    && str_contains($ocCartOut, 'data-cz8-cart-empty-template')
    && str_contains($ocCartOut, 'data-cz8-item-name')
    && str_contains($ocCartOut, 'data-cz8-item-price')
    && str_contains($ocCartOut, 'data-cz8-item-image')
    && str_contains($ocCartOut, 'data-cz8-item-placeholder')
    && !str_contains($ocCartOut, 'src=""'),
    'offcanvas_cart.php renders mini-cart drawer and <template> hooks without src=""'
);

// Render offcanvas_cart with a non-empty cart and confirm zero .count-input class
$_SESSION['cart']->add_cart(7, 2);
ob_start();
require $tplDir . '/partials/offcanvas_cart.php';
$ocCartNonEmptyOut = (string)ob_get_clean();
$_SESSION['cart']->remove('7');
$jsSource = (string)file_get_contents($tplDir . '/jscript/jscript_cartzilla8.js');
$assert(
    str_contains($ocCartNonEmptyOut, 'cz8-count-input')
    && str_contains($ocCartNonEmptyOut, 'data-cz8-item-name')
    && str_contains($ocCartNonEmptyOut, 'data-cz8-item-price')
    && !str_contains($ocCartNonEmptyOut, 'src=""')
    && !preg_match('/\bclass="[^"]*(?<![-\w])count-input(?![-\w])/', $ocCartNonEmptyOut)
    && !str_contains($jsSource, "'count-input")
    && !str_contains($jsSource, '"count-input')
    && !str_contains($jsSource, '.count-input')
    && str_contains($jsSource, 'cloneNode(true)')
    && str_contains($jsSource, '[data-cz8-cart-item-template]')
    && str_contains($jsSource, '[data-cz8-search-item-template]')
    && str_contains($jsSource, 'data-cz8-shipping-box')
    && str_contains($jsSource, 'shipping.message')
    && !str_contains($jsSource, 'document.createElement('),
    'offcanvas_cart.php and jscript_cartzilla8.js hydrate PHP <template> markup and dynamic shipping progress box'
);

// 10. ShippingProgress + NOTIFY_NARVIN_SHIPPING_PROGRESS & removal of free_shipping_threshold
require_once $pluginRoot . '/catalog/includes/classes/Shipping/ShippingProgress.php';
$themeDefaults = \Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig::getDefaults();
$adminThemeSrc = (string)file_get_contents($pluginRoot . '/admin/cartzilla8_theme.php');
$assert(
    !array_key_exists('free_shipping_threshold', $themeDefaults)
    && !str_contains($adminThemeSrc, 'free_shipping_threshold'),
    'free_shipping_threshold removed from ThemeConfig defaults and Admin Customizer UI'
);

$spDisabled = \Zencart\Plugins\Catalog\Cartzilla8Template\Shipping\ShippingProgress::resolve(
    $_SESSION['cart'],
    $GLOBALS['currencies'],
    $GLOBALS['zco_notifier'],
    'cartzilla8'
);
$assert(
    $spDisabled['enabled'] === false && $spDisabled['threshold'] === 0.0 && $spDisabled['message'] === '',
    'ShippingProgress returns enabled=false when ot_shipping is disabled and no observer responds'
);

$shippingObserver = new class {
    public function notify_narvin_shipping_progress(object $class, string $eventID, array $context, array &$progress): void
    {
        if (($context['template_key'] ?? '') === 'cartzilla8') {
            $progress['enabled'] = true;
            $progress['threshold'] = 75.0;
            $progress['message'] = 'Envio gratis Peninsula desde 75 EUR';
            $progress['topbar_message'] = 'Portes gratis Peninsula > 75 EUR';
        }
    }
};
$GLOBALS['zco_notifier']->attach($shippingObserver, [\Zencart\Plugins\Catalog\Cartzilla8Template\Shipping\ShippingProgress::NOTIFIER_EVENT]);

$spOverride = \Zencart\Plugins\Catalog\Cartzilla8Template\Shipping\ShippingProgress::resolve(
    $_SESSION['cart'],
    $GLOBALS['currencies'],
    $GLOBALS['zco_notifier'],
    'cartzilla8'
);
$assert(
    $spOverride['enabled'] === true
    && $spOverride['threshold'] === 75.0
    && $spOverride['message'] === 'Envio gratis Peninsula desde 75 EUR'
    && $spOverride['topbar_message'] === 'Portes gratis Peninsula > 75 EUR',
    'NOTIFY_NARVIN_SHIPPING_PROGRESS observer overrides enabled, threshold, and messages'
);

$_POST = ['products_id' => 7, 'cart_quantity' => 1, 'securityToken' => 'valid_csrf_token_abc123'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$ajaxSp = $ajax->cartAdd();
$assert(
    ($ajaxSp['shipping_progress']['enabled'] ?? false) === true
    && ($ajaxSp['shipping_progress']['message'] ?? '') === 'Envio gratis Peninsula desde 75 EUR',
    'zcAjaxCartzilla8::cartAdd propagates NOTIFY_NARVIN_SHIPPING_PROGRESS payload'
);
$_SESSION['cart']->remove('7');

ob_start();
require $tplDir . '/partials/offcanvas_cart.php';
$ocShippingOut = (string)ob_get_clean();
$assert(
    str_contains($ocShippingOut, 'data-cz8-shipping-box')
    && str_contains($ocShippingOut, 'Envio gratis Peninsula desde 75 EUR')
    && !str_contains($ocShippingOut, 'w-100 d-none" data-cz8-shipping-box'),
    'offcanvas_cart.php shows shipping box with observer message when enabled'
);

ob_start();
require $tplDir . '/common/tpl_header.php';
$headerShippingOut = (string)ob_get_clean();
$assert(
    str_contains($headerShippingOut, 'Portes gratis Peninsula &gt; 75 EUR'),
    'header_electronics.php renders escaped NOTIFY_NARVIN_SHIPPING_PROGRESS topbar message'
);

base::$listeners[\Zencart\Plugins\Catalog\Cartzilla8Template\Shipping\ShippingProgress::NOTIFIER_EVENT] = [];

ob_start();
require $tplDir . '/partials/offcanvas_categories.php';
$ocCatOut = (string)ob_get_clean();
$assert(str_contains($ocCatOut, 'id="cz8CategoriesOffcanvas"'), 'offcanvas_categories.php renders categories drawer');

ob_start();
require $tplDir . '/partials/quick_view_modal.php';
$qvOut = (string)ob_get_clean();
$assert(str_contains($qvOut, 'id="cz8QuickViewModal"') && str_contains($qvOut, 'data-cz8-qv-add-btn'), 'quick_view_modal.php renders quick view modal');

$list_box_contents = [
    'row0' => [
        'params' => 'class="customRow"',
        ['text' => 'Cell A'],
        ['text' => 'Cell B'],
    ],
];
$title = 'Test Grid';
ob_start();
require $tplDir . '/common/tpl_columnar_display.php';
$colOut = (string)ob_get_clean();
$assert(
    str_contains($colOut, 'row-cols-2') && str_contains($colOut, 'customRow') && str_contains($colOut, 'Cell A'),
    'tpl_columnar_display.php merges custom row classes with Bootstrap grid classes'
);

$list_box_contents = [[['text' => 'Cell A'], ['text' => 'Cell B']]];
ob_start();
require $tplDir . '/common/tpl_tabular_display.php';
$tabOut = (string)ob_get_clean();
$assert(str_contains($tabOut, 'table-responsive') && str_contains($tabOut, '<th'), 'tpl_tabular_display.php renders responsive Bootstrap table');

ob_end_clean();
foreach ($messages as $line) {
    echo $line . "\n";
}
if ($failures > 0) {
    fwrite(STDERR, "\nTotal failures: {$failures}\n");
    exit(1);
}
echo "\nAll Task 3 assertions passed.\n";
