<?php

declare(strict_types=1);

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;
use Zencart\Plugins\Catalog\Cartzilla8Template\Shipping\ShippingProgress;

if (!defined('IS_ADMIN_FLAG') && !defined('IS_AJAX_REQUEST')) {
    die('Illegal Access');
}

if (!class_exists(ThemeConfig::class)) {
    $themeConfigFile = dirname(__DIR__) . '/Config/ThemeConfig.php';
    if (is_file($themeConfigFile)) {
        require_once $themeConfigFile;
    }
}
if (!class_exists(ShippingProgress::class)) {
    $shippingProgressFile = dirname(__DIR__) . '/Shipping/ShippingProgress.php';
    if (is_file($shippingProgressFile)) {
        require_once $shippingProgressFile;
    }
}

/**
 * Storefront AJAX controller for Cartzilla 8 Template.
 *
 * Dispatched via Zen Cart's ajax.php?act=ajaxCartzilla8&method=<method>.
 */
class zcAjaxCartzilla8 extends base
{
    /** @var list<string> */
    public const ALLOWED_METHODS = [
        'cartSummary',
        'cartAdd',
        'cartUpdate',
        'cartRemove',
        'liveSearch',
        'quickView',
    ];

    /**
     * Return current cart items, totals, and free-shipping progress.
     *
     * @return array<string, mixed>
     */
    public function cartSummary(): array
    {
        return array_merge(['ok' => true], $this->buildCartPayload());
    }

    /**
     * Add a product to the shopping cart (POST + CSRF required).
     *
     * @return array<string, mixed>
     */
    public function cartAdd(): array
    {
        $authError = $this->guardMutatingRequest();
        if ($authError !== null) {
            return $authError;
        }

        $pid = (int)($_POST['products_id'] ?? 0);
        if ($pid <= 0) {
            return $this->fail('Invalid product ID.', 400);
        }

        if (!$this->productExistsAndActive($pid)) {
            return $this->fail('Product not found.', 404);
        }

        if (function_exists('zen_get_products_allow_add_to_cart') && zen_get_products_allow_add_to_cart($pid) !== 'Y') {
            return $this->fail('Product cannot be added to cart.', 400);
        }

        $rawAttrs = isset($_POST['id']) && is_array($_POST['id']) ? $_POST['id'] : [];
        $sanitizedAttrs = $this->sanitizeAttributes($rawAttrs);
        if ($sanitizedAttrs === [] && function_exists('zen_has_product_attributes') && zen_has_product_attributes($pid)) {
            $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
            $redirectUrl = function_exists('zen_href_link')
                ? $this->normalizeJsonUrl((string)zen_href_link($infoPage, 'products_id=' . $pid))
                : ('index.php?main_page=' . $infoPage . '&products_id=' . $pid);

            return array_merge([
                'ok' => false,
                'requires_attributes' => true,
                'redirect_url' => $redirectUrl,
            ], $this->buildCartPayload());
        }

        $qty = (int)($_POST['cart_quantity'] ?? ($_POST['qty'] ?? 1));
        if ($qty < 1) {
            $qty = 1;
        }
        $qty = min(999, $qty);

        if (!isset($_SESSION['cart']) || !is_object($_SESSION['cart'])) {
            return $this->fail('Shopping cart is unavailable.', 500);
        }

        $uprid = function_exists('zen_get_uprid') ? (string)zen_get_uprid($pid, $sanitizedAttrs) : (string)$pid;
        $existingQty = method_exists($_SESSION['cart'], 'get_quantity')
            ? (int)$_SESSION['cart']->get_quantity($uprid)
            : (int)($_SESSION['cart']->contents[$uprid]['qty'] ?? 0);
        $newQty = min(999, $existingQty + $qty);

        $_SESSION['cart']->add_cart($pid, $newQty, $sanitizedAttrs, false);

        return array_merge(['ok' => true], $this->buildCartPayload());
    }

    /**
     * Update quantity for an existing cart uprid (POST + CSRF required).
     *
     * @return array<string, mixed>
     */
    public function cartUpdate(): array
    {
        $authError = $this->guardMutatingRequest();
        if ($authError !== null) {
            return $authError;
        }

        if (!isset($_SESSION['cart']) || !is_object($_SESSION['cart'])) {
            return $this->fail('Shopping cart is unavailable.', 500);
        }

        $uprid = trim((string)($_POST['uprid'] ?? ($_POST['products_id'] ?? '')));
        if ($uprid === '' || strlen($uprid) > 128) {
            return $this->fail('Invalid cart item identifier.', 400);
        }

        if (!$_SESSION['cart']->in_cart($uprid)) {
            return $this->fail('Cart item not found.', 404);
        }

        $qty = (int)($_POST['qty'] ?? ($_POST['cart_quantity'] ?? 0));
        $qty = min(999, $qty);

        if ($qty <= 0) {
            $_SESSION['cart']->remove($uprid);
        } else {
            $rebuiltAttrs = $this->rebuildCartAttributesForUpdate($uprid);
            $_SESSION['cart']->update_quantity($uprid, $qty, $rebuiltAttrs);
        }

        return array_merge(['ok' => true], $this->buildCartPayload());
    }

    /**
     * Remove a cart item by uprid (POST + CSRF required).
     *
     * @return array<string, mixed>
     */
    public function cartRemove(): array
    {
        $authError = $this->guardMutatingRequest();
        if ($authError !== null) {
            return $authError;
        }

        if (!isset($_SESSION['cart']) || !is_object($_SESSION['cart'])) {
            return $this->fail('Shopping cart is unavailable.', 500);
        }

        $uprid = trim((string)($_POST['uprid'] ?? ($_POST['products_id'] ?? '')));
        if ($uprid === '' || strlen($uprid) > 128) {
            return $this->fail('Invalid cart item identifier.', 400);
        }

        $_SESSION['cart']->remove($uprid);

        return array_merge(['ok' => true], $this->buildCartPayload());
    }

    /**
     * Search active catalog products safely using parameterized bindVars.
     *
     * @return array<string, mixed>
     */
    public function liveSearch(): array
    {
        global $db;

        $rawQuery = (string)($_GET['q'] ?? ($_POST['q'] ?? ($_GET['keyword'] ?? '')));
        $cleanQuery = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($rawQuery)) ?? '';
        $cleanQuery = mb_substr($cleanQuery, 0, 100);

        if (mb_strlen($cleanQuery) < 2 || !is_object($db) || !method_exists($db, 'bindVars')) {
            return [
                'ok' => true,
                'results' => [],
                'query' => $cleanQuery,
            ];
        }

        $langId = (int)($_SESSION['languages_id'] ?? 1);
        $catId = (int)($_GET['category_id'] ?? ($_POST['category_id'] ?? 0));
        $escapedLike = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $cleanQuery) . '%';

        $sql = 'SELECT DISTINCT p.products_id, p.products_model, p.products_image, p.products_price, pd.products_name '
            . 'FROM ' . TABLE_PRODUCTS . ' p '
            . 'INNER JOIN ' . TABLE_PRODUCTS_DESCRIPTION . ' pd '
            . '  ON pd.products_id = p.products_id AND pd.language_id = :langId: ';

        if ($catId > 0) {
            $sql .= 'INNER JOIN ' . TABLE_PRODUCTS_TO_CATEGORIES . ' p2c '
                . '  ON p2c.products_id = p.products_id AND p2c.categories_id = :catId: ';
        }

        $sql .= 'WHERE p.products_status = 1 '
            . 'AND (pd.products_name LIKE :likeTerm: OR p.products_model LIKE :likeTerm:) '
            . 'ORDER BY pd.products_name ASC '
            . 'LIMIT 8';

        $sql = $db->bindVars($sql, ':langId:', $langId, 'integer');
        $sql = $db->bindVars($sql, ':likeTerm:', $escapedLike, 'string');
        if ($catId > 0) {
            $sql = $db->bindVars($sql, ':catId:', $catId, 'integer');
        }

        $res = $db->Execute($sql);
        $results = [];
        if ($res !== false) {
            foreach ($res as $row) {
                $pid = (int)$row['products_id'];
                $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
                $url = function_exists('zen_href_link')
                    ? $this->normalizeJsonUrl((string)zen_href_link($infoPage, 'products_id=' . $pid))
                    : ('index.php?main_page=' . $infoPage . '&products_id=' . $pid);
                $image = trim((string)($row['products_image'] ?? ''));
                $imageSrc = $image !== '' ? $this->catalogAssetPrefix() . ltrim($image, '/') : '';
                $priceHtml = function_exists('zen_get_products_display_price')
                    ? (string)zen_get_products_display_price($pid)
                    : $this->formatMoney((float)($row['products_price'] ?? 0));

                $results[] = [
                    'id' => $pid,
                    'name' => (string)$row['products_name'],
                    'model' => (string)($row['products_model'] ?? ''),
                    'image' => $imageSrc,
                    'url' => $url,
                    'price_text' => trim(strip_tags($priceHtml)),
                ];
            }
        }

        return [
            'ok' => true,
            'query' => $cleanQuery,
            'results' => $results,
        ];
    }

    /**
     * Fetch concise product details for Quick View modal hydration.
     *
     * @return array<string, mixed>
     */
    public function quickView(): array
    {
        global $db;

        $pid = (int)($_GET['products_id'] ?? ($_POST['products_id'] ?? 0));
        if ($pid <= 0 || !is_object($db) || !method_exists($db, 'bindVars')) {
            return $this->fail('Product not found.', 404);
        }

        $langId = (int)($_SESSION['languages_id'] ?? 1);
        $sql = 'SELECT p.products_id, p.products_model, p.products_image, p.products_price, '
            . 'p.products_quantity, pd.products_name, pd.products_description, m.manufacturers_name '
            . 'FROM ' . TABLE_PRODUCTS . ' p '
            . 'INNER JOIN ' . TABLE_PRODUCTS_DESCRIPTION . ' pd '
            . '  ON pd.products_id = p.products_id AND pd.language_id = :langId: '
            . 'LEFT JOIN ' . TABLE_MANUFACTURERS . ' m '
            . '  ON m.manufacturers_id = p.manufacturers_id '
            . 'WHERE p.products_id = :pid: AND p.products_status = 1';
        $sql = $db->bindVars($sql, ':langId:', $langId, 'integer');
        $sql = $db->bindVars($sql, ':pid:', $pid, 'integer');

        $res = $db->Execute($sql, 1);
        if ($res === false || $res->EOF) {
            return $this->fail('Product not found.', 404);
        }

        $row = $res->fields;
        $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
        $url = function_exists('zen_href_link')
            ? $this->normalizeJsonUrl((string)zen_href_link($infoPage, 'products_id=' . $pid))
            : ('index.php?main_page=' . $infoPage . '&products_id=' . $pid);
        $image = trim((string)($row['products_image'] ?? ''));
        $imageSrc = $image !== '' ? $this->catalogAssetPrefix() . ltrim($image, '/') : '';
        $hasAttrs = function_exists('zen_has_product_attributes') && zen_has_product_attributes($pid);

        $priceHtml = function_exists('zen_get_products_display_price')
            ? (string)zen_get_products_display_price($pid)
            : $this->formatMoney((float)($row['products_price'] ?? 0));

        $rawDesc = html_entity_decode(strip_tags((string)($row['products_description'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $rawDesc = preg_replace('/\s+/u', ' ', trim($rawDesc)) ?? '';
        $excerpt = mb_strlen($rawDesc) > 220 ? mb_substr($rawDesc, 0, 217) . '...' : $rawDesc;

        return [
            'ok' => true,
            'product' => [
                'id' => $pid,
                'name' => (string)$row['products_name'],
                'model' => (string)($row['products_model'] ?? ''),
                'manufacturer' => (string)($row['manufacturers_name'] ?? ''),
                'image' => $imageSrc,
                'url' => $url,
                'price_text' => trim(strip_tags($priceHtml)),
                'description_excerpt' => $excerpt,
                'in_stock' => ((int)($row['products_quantity'] ?? 0)) > 0,
                'qty_available' => (int)($row['products_quantity'] ?? 0),
                'has_attributes' => $hasAttrs,
            ],
        ];
    }

    /**
     * Fail-closed guard requiring POST + valid session CSRF token.
     *
     * @return array<string, mixed>|null
     */
    private function guardMutatingRequest(): ?array
    {
        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            return $this->fail('POST request required.', 403);
        }

        if (!$this->hasValidCsrfToken()) {
            return $this->fail('Invalid or missing security token.', 403);
        }

        return null;
    }

    private function hasValidCsrfToken(): bool
    {
        $sessionToken = $_SESSION['securityToken'] ?? null;
        if (!is_string($sessionToken) || $sessionToken === '') {
            return false;
        }

        $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $postToken = $_POST['securityToken'] ?? null;

        $hasHeader = is_string($headerToken) && $headerToken !== '';
        $hasPost = is_string($postToken) && $postToken !== '';

        if ($hasHeader && $hasPost && !hash_equals($headerToken, $postToken)) {
            return false;
        }

        $supplied = $hasHeader ? $headerToken : ($hasPost ? $postToken : null);
        if (!is_string($supplied) || $supplied === '') {
            return false;
        }

        return hash_equals($sessionToken, $supplied);
    }

    private function productExistsAndActive(int $pid): bool
    {
        global $db;
        if (!is_object($db) || !method_exists($db, 'bindVars')) {
            return false;
        }

        $sql = 'SELECT products_id FROM ' . TABLE_PRODUCTS . ' WHERE products_id = :pid: AND products_status = 1';
        $sql = $db->bindVars($sql, ':pid:', $pid, 'integer');
        $res = $db->Execute($sql, 1);

        return $res !== false && !$res->EOF;
    }

    /**
     * @param array<mixed, mixed> $rawAttrs
     * @return array<int|string, int|string|array<int, int>>
     */
    private function sanitizeAttributes(array $rawAttrs): array
    {
        $textPrefix = defined('TEXT_PREFIX') ? (string)TEXT_PREFIX : 'txt_';
        $clean = [];
        foreach ($rawAttrs as $optionId => $value) {
            $optStr = (string)$optionId;
            if ($textPrefix !== '' && str_starts_with($optStr, $textPrefix)) {
                $suffix = substr($optStr, strlen($textPrefix));
                if (ctype_digit($suffix) && (int)$suffix > 0) {
                    $clean[$textPrefix . (int)$suffix] = mb_substr(trim((string)$value), 0, 255);
                }
                continue;
            }
            $optKey = (int)$optionId;
            if ($optKey <= 0) {
                continue;
            }
            if (is_array($value)) {
                $clean[$optKey] = array_map('intval', $value);
            } elseif (is_numeric($value)) {
                $clean[$optKey] = (int)$value;
            } else {
                $clean[$optKey] = mb_substr(trim((string)$value), 0, 255);
            }
        }
        return $clean;
    }

    /**
     * Reconstruct the attribute payload expected by shoppingCart::update_quantity()
     * so text attributes (TEXT_PREFIX) and checkbox groups ({option}_chk{val}) are preserved.
     *
     * @return array<int|string, int|string|array<int, int>>
     */
    private function rebuildCartAttributesForUpdate(string $uprid): array
    {
        $item = $_SESSION['cart']->contents[$uprid] ?? [];
        if (!is_array($item)) {
            return [];
        }

        $storedAttrs = is_array($item['attributes'] ?? null) ? $item['attributes'] : [];
        $storedTexts = is_array($item['attributes_values'] ?? null) ? $item['attributes_values'] : [];
        $textPrefix = defined('TEXT_PREFIX') ? (string)TEXT_PREFIX : 'txt_';

        $rebuilt = [];
        $checkboxGroups = [];

        foreach ($storedAttrs as $optKey => $val) {
            $optStr = (string)$optKey;
            if (preg_match('/^(\d+)_chk(\d+)$/', $optStr, $m)) {
                $optionId = (int)$m[1];
                $checkboxGroups[$optionId][] = (int)$val;
                continue;
            }
            $optionId = (int)$optKey;
            if (array_key_exists($optionId, $storedTexts) || array_key_exists((string)$optionId, $storedTexts)) {
                continue;
            }
            $rebuilt[$optionId] = (int)$val;
        }

        foreach ($checkboxGroups as $optionId => $vals) {
            $rebuilt[$optionId] = $vals;
        }

        foreach ($storedTexts as $optionId => $textVal) {
            $cleanOptId = (int)$optionId;
            $rebuilt[$textPrefix . $cleanOptId] = (string)$textVal;
        }

        return $rebuilt;
    }

    /**
     * @return array{
     *   cart: array{count: int|float, subtotal: float, subtotal_formatted: string, items: list<array<string, mixed>>},
     *   shipping_progress: array{enabled: bool, threshold: float, current: float, remaining: float, remaining_formatted: string, threshold_formatted: string, percent: int, qualified: bool, message: string, topbar_message: string},
     *   securityToken: string
     * }
     */
    private function buildCartPayload(): array
    {
        global $currencies, $zco_notifier;

        $cart = $_SESSION['cart'] ?? null;
        $count = 0;
        $subtotal = 0.0;
        $items = [];

        if (is_object($cart)) {
            $count = $cart->count_contents();
            $subtotal = (float)$cart->show_total();
            $products = $cart->get_products();
            if (is_array($products)) {
                foreach ($products as $item) {
                    $uprid = (string)($item['id'] ?? '');
                    $pid = (int)$uprid;
                    $qty = $item['quantity'] ?? 1;
                    $unitPrice = (float)($item['final_price'] ?? ($item['price'] ?? 0.0));
                    $lineTotal = $unitPrice * (float)$qty;
                    $image = trim((string)($item['image'] ?? ''));
                    $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
                    $url = function_exists('zen_href_link')
                        ? $this->normalizeJsonUrl((string)zen_href_link($infoPage, 'products_id=' . $pid))
                        : ('index.php?main_page=' . $infoPage . '&products_id=' . $pid);

                    $items[] = [
                        'uprid' => $uprid,
                        'id' => $pid,
                        'name' => (string)($item['name'] ?? ''),
                        'model' => (string)($item['model'] ?? ''),
                        'image' => $image !== '' ? $this->catalogAssetPrefix() . ltrim($image, '/') : '',
                        'url' => $url,
                        'qty' => $qty,
                        'price' => $unitPrice,
                        'price_formatted' => $this->formatMoney($unitPrice),
                        'line_total_formatted' => $this->formatMoney($lineTotal),
                    ];
                }
            }
        }

        $shippingProgress = ShippingProgress::resolve(
            is_object($cart) ? $cart : null,
            isset($currencies) && is_object($currencies) ? $currencies : null,
            isset($zco_notifier) && is_object($zco_notifier) ? $zco_notifier : null,
            'cartzilla8'
        );

        return [
            'cart' => [
                'count' => $count,
                'subtotal' => $subtotal,
                'subtotal_formatted' => $this->formatMoney($subtotal),
                'items' => $items,
            ],
            'shipping_progress' => $shippingProgress,
            'securityToken' => is_string($_SESSION['securityToken'] ?? null) ? $_SESSION['securityToken'] : '',
        ];
    }

    private function formatMoney(float $amount): string
    {
        global $currencies;
        if (isset($currencies) && is_object($currencies) && method_exists($currencies, 'format')) {
            return (string)$currencies->format($amount);
        }
        return '$' . number_format($amount, 2);
    }

    private function normalizeJsonUrl(string $url): string
    {
        return html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function catalogAssetPrefix(): string
    {
        $catalog = defined('DIR_WS_CATALOG') ? rtrim((string)DIR_WS_CATALOG, '/') . '/' : '/';
        $images = defined('DIR_WS_IMAGES') ? ltrim((string)DIR_WS_IMAGES, '/') : 'images/';
        return $catalog . $images;
    }

    /**
     * @return array<string, mixed>
     */
    private function fail(string $message, int $statusCode = 400): array
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
        }
        return [
            'ok' => false,
            'error' => $message,
        ];
    }
}
