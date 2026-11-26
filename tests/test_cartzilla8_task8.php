<?php

declare(strict_types=1);

namespace {

/**
 * CLI unit, coverage & security tests for Cartzilla8Template Task 8:
 * - Automated 100% template_default override coverage audit (excluding install-gate templates)
 * - File presence & static security scan across Cartzilla8Template/v0.1.0 (excluding assets/)
 * - EN/ES lang.cartzilla8.php key parity
 * - pb_page Swiper CSS/JS + Timezz JS asset loading in html_header.php & html_header_js_loader.php
 * - Full rendering tests under error_reporting(E_ALL) across ALL 26 Task 8 templates
 */

error_reporting(E_ALL);
$phpDiagnostics = [];
set_error_handler(static function (int $severity, string $message, string $file, int $line) use (&$phpDiagnostics): bool {
    $phpDiagnostics[] = sprintf('[%d] %s (%s:%d)', $severity, $message, basename($file), $line);
    return true;
});

$repoRoot = dirname(__DIR__);
$pluginRoot = $repoRoot . '/custom/zc_plugins/Cartzilla8Template/v0.1.0';
$templateDir = $pluginRoot . '/catalog/includes/templates/cartzilla8';
$defDir = $repoRoot . '/zencart/includes/templates/template_default';

$mockModDir = __DIR__ . '/_mock_modules_t8';
if (!is_dir($mockModDir)) {
    mkdir($mockModDir, 0775, true);
}
file_put_contents($mockModDir . '/meta_tags.php', "<?php\n// mock meta_tags\n");
file_put_contents($mockModDir . '/hreflang.php', "<?php\n// mock hreflang\n");
file_put_contents($mockModDir . '/ezpages_bar_header.php', "<?php\n\$var_linksList = [\n    1 => ['id' => 1, 'name' => 'News & <Events>', 'link' => 'https://example.test/news\" rel=\"noreferrer noopener\" target=\"_blank'],\n    2 => ['id' => 2, 'name' => 'About', 'link' => 'index.php?main_page=page&id=2'],\n];\n");
file_put_contents($mockModDir . '/ezpages_bar_footer.php', "<?php\n\$var_linksList = [\n    1 => ['id' => 3, 'name' => 'Terms <2026>', 'link' => 'index.php?main_page=page&id=3'],\n    2 => ['id' => 4, 'name' => 'Blog', 'link' => 'https://blog.example.test/\" rel=\"noreferrer noopener\" target=\"_blank'],\n];\n");
file_put_contents($mockModDir . '/send_or_spend.php', "<?php\n// mock send_or_spend module\n");

$mockDefineFile = $mockModDir . '/mock_define_page.php';
file_put_contents($mockDefineFile, '<p class="mock-define-body">Sample Store Define Content</p>');

register_shutdown_function(static function () use ($mockModDir): void {
    foreach (glob($mockModDir . '/*.php') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($mockModDir);
});

define('IS_ADMIN_FLAG', false);
define('IS_AJAX_REQUEST', false);
define('DIR_FS_CATALOG', $repoRoot . '/zencart/');
define('DIR_FS_ADMIN', $repoRoot . '/zencart/admin/');
define('DIR_WS_CATALOG', '/');
define('DIR_WS_IMAGES', 'images/');
define('DIR_WS_TEMPLATE_IMAGES', 'images/');
define('DIR_WS_MODULES', $mockModDir . '/');
define('DIR_WS_TEMPLATE', 'custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/');
define('CHARSET', 'utf-8');
define('HTTP_SERVER', 'https://localhost');
define('HTML_PARAMS', 'dir="ltr" lang="en"');
define('TEXT_DIRECTION', 'ltr');
define('META_TAG_TITLE', 'Narvin Store');
define('META_TAG_KEYWORDS', 'electronics');
define('META_TAG_DESCRIPTION', 'Narvin electronics');
define('FAVICON', '');

define('TABLE_CUSTOMERS', 'customers');
define('TABLE_CONFIGURATION', 'configuration');
define('TABLE_EZPAGES', 'ezpages');
define('TABLE_EZPAGES_CONTENT', 'ezpages_content');

define('FILENAME_DEFAULT', 'index');
define('FILENAME_CONTACT_US', 'contact_us');
define('FILENAME_ABOUT_US', 'about_us');
define('FILENAME_ACCESSIBILITY', 'accessibility');
define('FILENAME_CONDITIONS', 'conditions');
define('FILENAME_PRIVACY', 'privacy');
define('FILENAME_SHIPPING', 'shippinginfo');
define('FILENAME_SITE_MAP', 'site_map');
define('FILENAME_PAGE_2', 'page_2');
define('FILENAME_PAGE_3', 'page_3');
define('FILENAME_PAGE_4', 'page_4');
define('FILENAME_EZPAGES', 'page');
define('FILENAME_SEARCH', 'search');
define('FILENAME_SEARCH_RESULT', 'search_result');
define('FILENAME_PRODUCTS_ALL', 'products_all');
define('FILENAME_PRODUCTS_NEW', 'products_new');
define('FILENAME_SPECIALS', 'specials');
define('FILENAME_FEATURED_PRODUCTS', 'featured_products');
define('FILENAME_REVIEWS', 'reviews');
define('FILENAME_ACCOUNT', 'account');
define('FILENAME_ACCOUNT_EDIT', 'account_edit');
define('FILENAME_ACCOUNT_HISTORY', 'account_history');
define('FILENAME_ACCOUNT_NEWSLETTERS', 'account_newsletters');
define('FILENAME_ADDRESS_BOOK', 'address_book');
define('FILENAME_SHOPPING_CART', 'shopping_cart');
define('FILENAME_CHECKOUT_SHIPPING', 'checkout_shipping');
define('FILENAME_GV_FAQ', 'gv_faq');
define('FILENAME_GV_REDEEM', 'gv_redeem');
define('FILENAME_GV_SEND', 'gv_send');
define('FILENAME_DISCOUNT_COUPON', 'discount_coupon');
define('FILENAME_UNSUBSCRIBE', 'unsubscribe');

define('HEADING_TITLE', 'Test Page Heading');
define('HEADING_TITLE_COMPLETED', 'Gift Certificate Sent');
define('HEADING_TITLE_CONFIRM_SEND', 'Confirm Gift Certificate');
define('HEADING_TEXT', 'Send a Gift Certificate to a friend.');
define('TEXT_SUCCESS', 'Your message has been successfully sent.');
define('TEXT_INFORMATION', 'General page information.');
define('TEXT_INFORMATION_2', 'Cookie notice paragraph 2.');
define('TEXT_INFORMATION_3', 'Cookie notice paragraph 3.');
define('TEXT_INFORMATION_4', 'Cookie notice paragraph 4.');
define('TEXT_INFORMATION_5', 'Cookie notice paragraph 5.');
define('BOX_INFORMATION_HEADING', 'Browser Privacy & Cookies');
define('BOX_INFORMATION', 'Please enable cookies in your browser to shop securely.');
define('FORM_REQUIRED_INFORMATION', '* Required information');
define('ENTRY_REQUIRED_SYMBOL', '*');
define('SEND_TO_TEXT', 'Send To:');
define('ENTRY_NAME', 'Full Name:');
define('ENTRY_EMAIL', 'Email Address:');
define('ENTRY_TELEPHONE_NUMBER', 'Telephone:');
define('ENTRY_ENQUIRY', 'Message:');
define('ENTRY_RECIPIENT_NAME', 'Recipient Name:');
define('ENTRY_AMOUNT', 'Amount:');
define('ENTRY_MESSAGE', 'Personal Message:');

define('BUTTON_IMAGE_BACK', 'button_back.gif');
define('BUTTON_BACK_ALT', 'Back');
define('BUTTON_IMAGE_SEND', 'button_send.gif');
define('BUTTON_SEND_ALT', 'Send');
define('BUTTON_IMAGE_CONTINUE', 'button_continue.gif');
define('BUTTON_CONTINUE_ALT', 'Continue');
define('BUTTON_IMAGE_CONTINUE_SHOPPING', 'button_continue_shopping.gif');
define('BUTTON_CONTINUE_SHOPPING_ALT', 'Continue Shopping');
define('BUTTON_IMAGE_CANCEL', 'button_cancel.gif');
define('BUTTON_CANCEL_ALT', 'Cancel');
define('BUTTON_LOOKUP_ALT', 'Lookup');
define('BUTTON_IMAGE_REDEEM', 'button_redeem.gif');
define('BUTTON_REDEEM_ALT', 'Redeem');
define('BUTTON_IMAGE_UNSUBSCRIBE', 'button_unsubscribe.gif');
define('BUTTON_UNSUBSCRIBE', 'Unsubscribe');
define('BUTTON_IMAGE_SEND_ANOTHER', 'button_send_another.gif');
define('BUTTON_SEND_ANOTHER_ALT', 'Send Another');
define('BUTTON_IMAGE_CONFIRM_SEND', 'button_confirm_send.gif');
define('BUTTON_CONFIRM_SEND_ALT', 'Confirm Send');
define('BUTTON_IMAGE_EDIT_SMALL', 'button_edit_small.gif');
define('BUTTON_EDIT_SMALL_ALT', 'Edit');

define('PAGE_ACCOUNT', 'My Account');
define('PAGE_ACCOUNT_EDIT', 'Account Information');
define('PAGE_ADDRESS_BOOK', 'Address Book');
define('PAGE_ACCOUNT_HISTORY', 'Order History');
define('PAGE_ACCOUNT_NOTIFICATIONS', 'Newsletter Subscriptions');
define('PAGE_SHOPPING_CART', 'Shopping Cart');
define('PAGE_CHECKOUT_SHIPPING', 'Checkout');
define('PAGE_ADVANCED_SEARCH', 'Search');
define('PAGE_PRODUCTS_ALL', 'All Products');
define('PAGE_PRODUCTS_NEW', 'New Products');
define('PAGE_SPECIALS', 'Specials');
define('PAGE_FEATURED', 'Featured Products');
define('PAGE_REVIEWS', 'Reviews');
define('BOX_HEADING_INFORMATION', 'Information');
define('BOX_HEADING_EZPAGES', 'Important Links');
define('BOX_INFORMATION_ABOUT_US', 'About Us');
define('BOX_INFORMATION_ACCESSIBILITY', 'Accessibility');
define('BOX_INFORMATION_SHIPPING', 'Shipping & Returns');
define('BOX_INFORMATION_PRIVACY', 'Privacy Notice');
define('BOX_INFORMATION_CONDITIONS', 'Conditions of Use');
define('BOX_INFORMATION_CONTACT', 'Contact Us');
define('BOX_INFORMATION_GV', 'Gift Certificate FAQ');
define('BOX_INFORMATION_DISCOUNT_COUPONS', 'Discount Coupons');
define('BOX_INFORMATION_UNSUBSCRIBE', 'Newsletter Unsubscribe');
define('BOX_INFORMATION_PAGE_2', 'Page 2');
define('BOX_INFORMATION_PAGE_3', 'Page 3');
define('BOX_INFORMATION_PAGE_4', 'Page 4');

define('TEXT_EZ_PAGES_TABLE_CONTEXT', 'Table of Contents');
define('CURRENT_PAGE_INDICATOR', '=> ');
define('NOT_CURRENT_PAGE_INDICATOR', '');
define('OTHER_IMAGE_DOWN_FOR_MAINTENANCE', 'down_for_maintenance.png');
define('OTHER_DOWN_FOR_MAINTENANCE_ALT', 'Down For Maintenance');
define('DOWN_FOR_MAINTENANCE_TEXT_INFORMATION', 'The site is currently down for scheduled maintenance.');
define('TEXT_MAINTENANCE_ON_AT_TIME', 'Maintenance began at:');
define('TEXT_DATE_TIME', '2026-11-26 18:00:00');
define('TEXT_MAINTENANCE_PERIOD', 'Estimated duration: ');
define('DOWN_FOR_MAINTENANCE_STATUS_TEXT', 'Thank you for your patience.');
define('UNSUBSCRIBE_TEXT_NO_ADDRESS_GIVEN', 'Please confirm you want to unsubscribe from our newsletter.');
define('UNSUBSCRIBE_TEXT_INFORMATION', 'Click below to unsubscribe from our newsletter.');
define('TEXT_DISCOUNT_COUPON_ID_INFO', 'Look up a Discount Coupon');
define('TEXT_DISCOUNT_COUPON_ID', 'Your Code:');
define('TEXT_GV_REDEEM_INFO', 'Redeem a Gift Certificate');
define('TEXT_GV_REDEEM_ID', 'Redemption Code:');
define('TEXT_AVAILABLE_BALANCE', 'Available Balance');
define('TEXT_BALANCE_IS', 'Current Balance: ');
define('BOX_HEADING_GIFT_VOUCHER', 'Gift Voucher Account');
define('TEXT_SEND_OR_SPEND', 'You have a balance available in your Gift Voucher account.');
define('BUTTON_SEND_A_GIFT_CERT_ALT', 'Send a Gift Certificate');
define('TEXT_SEND_ANOTHER', 'Would you like to send another Gift Certificate?');
define('MAIN_MESSAGE', 'You are about to send %s to %s (%s).');
define('SECONDARY_MESSAGE', 'Recipient %s will receive %s from %s.');
define('PERSONAL_MESSAGE', 'Message from %s:');
define('EMAIL_ADVISORY_INCLUDED_WARNING', 'Note: ');
define('EMAIL_ADVISORY', '--- Gift certificate email advisory ---');
define('SUB_HEADING_TITLE_1', 'Visitors Cart');
define('SUB_HEADING_TEXT_1', 'Items added before signing in.');
define('SUB_HEADING_TITLE_2', 'Members Cart');
define('SUB_HEADING_TEXT_2', 'Items saved to your account.');
define('SUB_HEADING_TITLE_3', 'Info');
define('SUB_HEADING_TEXT_3', 'Both carts merge on sign in.');
define('TEXT_CURRENT_CLOSE_WINDOW', 'Close Window');
define('TEXT_SEARCH_HELP', 'Search products...');

class queryFactoryResult
{
    public bool $EOF = true;
    /** @var array<string, mixed> */
    public array $fields = [];
    /** @var array<int, array<string, mixed>> */
    private array $rows = [];
    private int $idx = 0;

    /** @param array<int, array<string, mixed>> $rows */
    public function __construct(array $rows = [])
    {
        $this->rows = array_values($rows);
        $this->EOF = ($this->rows === []);
        $this->fields = $this->EOF ? [] : $this->rows[0];
    }

    public function RecordCount(): int
    {
        return count($this->rows);
    }

    public function MoveNext(): void
    {
        $this->idx++;
        if ($this->idx < count($this->rows)) {
            $this->fields = $this->rows[$this->idx];
        } else {
            $this->EOF = true;
            $this->fields = [];
        }
    }
}

class queryFactory
{
    /** @var array<int, string> */
    public array $queries = [];

    public function bindVars(string $sql, string $param, mixed $value, string $type): string
    {
        $safe = match ($type) {
            'integer' => (string)(int)$value,
            default => "'" . addslashes((string)$value) . "'",
        };
        return str_replace($param, $safe, $sql);
    }

    public function Execute(string $sql): queryFactoryResult
    {
        $this->queries[] = $sql;
        if (str_contains($sql, TABLE_EZPAGES)) {
            return new queryFactoryResult([
                [
                    'pages_id' => 11,
                    'pages_title' => 'Shipping <FAQ>',
                    'alt_url' => '',
                    'alt_url_external' => '',
                    'toc_chapter' => 0,
                    'page_open_new_window' => '0',
                ],
                [
                    'pages_id' => 12,
                    'pages_title' => 'Partner Blog',
                    'alt_url' => '',
                    'alt_url_external' => 'https://partners.example.test/',
                    'toc_chapter' => 0,
                    'page_open_new_window' => '1',
                ],
            ]);
        }
        return new queryFactoryResult([]);
    }
}

class MockTemplateResolver
{
    private string $dir;
    public function __construct(string $dir)
    {
        $this->dir = $dir;
    }

    public function get_template_dir(string $file, string $ws, string $page, string $subDir, bool $includeDefaultDirs = true): string
    {
        return $this->dir . '/' . trim($subDir, '/');
    }

    /** @return array<int, string> */
    public function get_template_part(string $dir, string $pattern, string $ext, bool $includeDefaultDirs = true): array
    {
        return [];
    }

    /** @return array<int, string> */
    public function getTemplateFilesWithDir(string $part, string $page, string $subDir, bool $includeDefaultDirs = true): array
    {
        return [];
    }
}

class MockMessageStack
{
    /** @var array<string, int> */
    public array $counts = [];
    public function size(string $class): int
    {
        return $this->counts[$class] ?? 0;
    }
    public function output(string $class): string
    {
        return '<div class="alert alert-danger" role="alert">Mock message for ' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '</div>';
    }
}

class MockNotifier
{
    /** @var array<int, string> */
    public array $events = [];
    public function notify(string $event, mixed ...$args): void
    {
        $this->events[] = $event;
    }
}

class MockCurrencies
{
    public function format(mixed $amount, bool $calculate = true): string
    {
        return '$' . number_format((float)$amount, 2);
    }
    public function normalizeValue(mixed $val): float
    {
        return (float)preg_replace('/[^0-9.]/', '', (string)$val);
    }
}

function zen_output_string(?string $string, array|bool $translate = false, bool $protected = false): string
{
    if ($string === null) {
        return '';
    }
    if ($protected === true) {
        $double_encode = !IS_ADMIN_FLAG;
        return htmlspecialchars($string, ENT_COMPAT, CHARSET, $double_encode);
    }
    if ($translate === false) {
        return strtr($string, ['"' => '&quot;']);
    }
    return strtr($string, $translate);
}

function zen_output_string_protected(?string $string): string
{
    return zen_output_string($string, false, true);
}

function zen_config(string $key, mixed $default = ''): mixed
{
    global $mockZenConfig;
    return $mockZenConfig[$key] ?? $default;
}

function zen_href_link(string $page = '', string $parameters = '', string $connection = 'NONSSL', bool $add_session_id = true, bool $search_engine_safe = true, bool $static = false): string
{
    return 'index.php?main_page=' . rawurlencode($page) . ($parameters !== '' ? '&' . ltrim($parameters, '&') : '');
}

function zen_ez_pages_link(mixed $id, int $chapter = 0): string
{
    return 'index.php?main_page=page&id=' . (int)$id . ($chapter > 0 ? '&chapter=' . $chapter : '');
}

function zen_draw_form(string $name, string $action, string $method = 'post', string $params = ''): string
{
    return '<form name="' . zen_output_string($name) . '" action="' . zen_output_string($action) . '" method="' . zen_output_string($method) . '"' . ($params !== '' ? ' ' . $params : '') . '>';
}

function zen_draw_hidden_field(string $name, mixed $value = ''): string
{
    return '<input type="hidden" name="' . zen_output_string($name) . '" value="' . zen_output_string((string)$value) . '">';
}

function zen_draw_input_field(string $name, mixed $value = '', string $params = '', string $type = 'text', bool $reinsert = true): string
{
    return '<input type="' . zen_output_string($type) . '" name="' . zen_output_string($name) . '" value="' . zen_output_string((string)$value) . '"' . ($params !== '' ? ' ' . $params : '') . '>';
}

function zen_draw_textarea_field(string $name, mixed $width, mixed $height, mixed $text = '', string $params = ''): string
{
    return '<textarea name="' . zen_output_string($name) . '" cols="' . (int)$width . '" rows="' . (int)$height . '"' . ($params !== '' ? ' ' . $params : '') . '>' . (string)$text . '</textarea>';
}

function zen_draw_pull_down_menu(string $name, array $values, mixed $default = '', string $params = ''): string
{
    $html = '<select name="' . zen_output_string_protected($name) . '"' . ($params !== '' ? ' ' . $params : '') . '>';
    foreach ($values as $v) {
        $id = (string)($v['id'] ?? '');
        $txt = (string)($v['text'] ?? '');
        $sel = ((string)$default === $id) ? ' selected="selected"' : '';
        $html .= '<option value="' . zen_output_string_protected($id) . '"' . $sel . '>' . zen_output_string_protected($txt) . '</option>';
    }
    return $html . '</select>';
}

function zen_hide_session_id(): string
{
    return '<input type="hidden" name="zenid" value="mock-sid">';
}

function zen_image_submit(string $image, string $alt = '', string $params = ''): string
{
    return '<button type="submit"' . ($params !== '' ? ' ' . $params : '') . '>' . zen_output_string_protected($alt) . '</button>';
}

function zen_image_button(string $image, string $alt = '', string $params = ''): string
{
    return '<span class="btn btn-outline-secondary">' . zen_output_string_protected($alt) . '</span>';
}

function zen_image(string $src, string $alt = '', mixed $width = '', mixed $height = '', string $params = ''): string
{
    return '<img src="' . zen_output_string_protected($src) . '" alt="' . zen_output_string_protected($alt) . '"' . ($params !== '' ? ' ' . $params : '') . '>';
}

function zen_back_link(): string
{
    return '<a href="index.php?main_page=index">';
}

function zen_get_module_directory(string $file): string
{
    return str_contains($file, '.php') ? $file : $file . '.php';
}

function zen_add_filemtime(string $path): string
{
    return $path . '?v=123';
}

function zen_is_logged_in(): bool
{
    return !empty($_SESSION['customer_id']);
}

} // end global namespace

namespace Zencart\PageLoader {
class PageLoader
{
    public static function getInstance(): self
    {
        return new self();
    }
    /** @return array<int, string> */
    public function listModulePagesFiles(string $prefix, string $ext): array
    {
        return [];
    }
}
}

namespace {

require_once $pluginRoot . '/catalog/includes/classes/Config/ThemeConfig.php';

$langEnFile = $pluginRoot . '/catalog/includes/languages/english/lang.cartzilla8.php';
$langEsFile = $pluginRoot . '/catalog/includes/languages/spanish/lang.cartzilla8.php';

$assertions = 0;
$failures = [];

$assertTrue = static function (bool $cond, string $msg) use (&$assertions, &$failures): void {
    $assertions++;
    if (!$cond) {
        $failures[] = $msg;
    }
};

$assertContains = static function (string $haystack, string $needle, string $msg) use (&$assertions, &$failures): void {
    $assertions++;
    if (!str_contains($haystack, $needle)) {
        $failures[] = $msg . " (expected to contain: {$needle})";
    }
};

$assertNotContains = static function (string $haystack, string $needle, string $msg) use (&$assertions, &$failures): void {
    $assertions++;
    if (str_contains($haystack, $needle)) {
        $failures[] = $msg . " (did not expect: {$needle})";
    }
};

// ---------------------------------------------------------------------------
// 1. Automated 100% template_default override coverage audit (Review Focus #5)
// ---------------------------------------------------------------------------
$allowedInstallExclusions = [
    'templates/tpl_zc_install_suggested_default.php',
    'templates/tpl_zc_phpupgrade_default.php',
];
$defTemplateFiles = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($defDir, FilesystemIterator::SKIP_DOTS));
foreach ($it as $fileInfo) {
    if ($fileInfo->getExtension() !== 'php') {
        continue;
    }
    $rel = substr($fileInfo->getPathname(), strlen($defDir) + 1);
    if (str_starts_with($rel, 'css/') || str_starts_with($rel, 'jscript/')) {
        continue;
    }
    $defTemplateFiles[] = $rel;
}
sort($defTemplateFiles);
$uncovered = [];
foreach ($defTemplateFiles as $rel) {
    if (in_array($rel, $allowedInstallExclusions, true)) {
        continue;
    }
    if (!is_file($templateDir . '/' . $rel)) {
        $uncovered[] = $rel;
    }
}
$assertTrue(
    $uncovered === [],
    '100% template_default override coverage (uncovered: ' . implode(', ', $uncovered) . ')'
);

// ---------------------------------------------------------------------------
// 2. EN/ES lang.cartzilla8.php key parity
// ---------------------------------------------------------------------------
$langEn = require $langEnFile;
$langEs = require $langEsFile;
$assertTrue(is_array($langEn) && is_array($langEs), 'EN and ES lang files must return arrays');
$missingInEs = array_diff(array_keys($langEn), array_keys($langEs));
$missingInEn = array_diff(array_keys($langEs), array_keys($langEn));
$assertTrue($missingInEs === [], 'No EN keys missing in ES: ' . implode(', ', $missingInEs));
$assertTrue($missingInEn === [], 'No ES keys missing in EN: ' . implode(', ', $missingInEn));
foreach ($langEn as $k => $v) {
    $assertTrue(trim((string)$v) !== '', "EN key {$k} non-empty");
    if (!defined($k)) {
        define($k, (string)$v);
    }
}
foreach ($langEs as $k => $v) {
    $assertTrue(trim((string)$v) !== '', "ES key {$k} non-empty");
}

// ---------------------------------------------------------------------------
// 3. Static Security Scan across Cartzilla8Template/v0.1.0 (excluding assets/)
// ---------------------------------------------------------------------------
$scanIt = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pluginRoot, FilesystemIterator::SKIP_DOTS));
$scannedCount = 0;
foreach ($scanIt as $fileInfo) {
    $path = $fileInfo->getPathname();
    $ext = $fileInfo->getExtension();
    if (!in_array($ext, ['php', 'js'], true)) {
        continue;
    }
    if (str_contains($path, '/assets/')) {
        continue;
    }
    $scannedCount++;
    $relPath = substr($path, strlen($pluginRoot) + 1);
    $src = (string)file_get_contents($path);
    $assertNotContains($src, 'innerHTML', "No innerHTML in {$relPath}");
    $assertNotContains($src, 'insertAdjacentHTML', "No insertAdjacentHTML in {$relPath}");
    $assertNotContains($src, 'document.write', "No document.write in {$relPath}");
    $assertTrue(!preg_match('/(?:href|src|action)\s*=\s*["\']\s*javascript:/i', $src), "No javascript: URI attribute in {$relPath}");
    $assertTrue(!preg_match('/\b(alert|confirm)\s*\(/', $src), "No alert()/confirm() in {$relPath}");

    $isTemplateViewFile = str_contains($relPath, '/templates/cartzilla8/')
        && $ext === 'php'
        && !str_ends_with($relPath, 'common/html_header_css_loader.php')
        && !str_ends_with($relPath, 'common/html_header_js_loader.php');
    if ($isTemplateViewFile) {
        $assertNotContains($src, 'javascript:', "No javascript: anywhere in template {$relPath}");
        $assertNotContains($src, 'template_default', "No template_default ref in {$relPath}");
        $assertNotContains($src, 'assets/img/', "No assets/img/ ref in {$relPath}");
    }
    if ($ext === 'php' && str_contains($src, '$db->Execute(')) {
        // Ensure no direct superglobal interpolation in SQL
        $assertTrue(!preg_match('/\$db->Execute\s*\([^;]*\$_(GET|POST|REQUEST|COOKIE)/', $src), "No direct superglobal in \$db->Execute in {$relPath}");
    }
}
$assertTrue($scannedCount > 100, "Static security scan covered all plugin PHP/JS files ({$scannedCount})");

// ---------------------------------------------------------------------------
// 4. Verify all 26 Task 8 templates exist
// ---------------------------------------------------------------------------
$task8Templates = [
    'tpl_contact_us_default.php',
    'tpl_about_us_default.php',
    'tpl_accessibility_default.php',
    'tpl_conditions_default.php',
    'tpl_privacy_default.php',
    'tpl_shippinginfo_default.php',
    'tpl_site_map_default.php',
    'tpl_page_default.php',
    'tpl_page_2_default.php',
    'tpl_page_3_default.php',
    'tpl_page_4_default.php',
    'tpl_ezpages_bar_header.php',
    'tpl_ezpages_bar_footer.php',
    'tpl_page_not_found_default.php',
    'tpl_down_for_maintenance_default.php',
    'tpl_cookie_usage_default.php',
    'tpl_download_time_out_default.php',
    'tpl_unsubscribe_default.php',
    'tpl_discount_coupon_default.php',
    'tpl_gv_faq_default.php',
    'tpl_gv_redeem_default.php',
    'tpl_gv_send_default.php',
    'tpl_info_shopping_cart_default.php',
    'tpl_message_stack_default.php',
    'tpl_popup_image_default.php',
    'tpl_popup_image_additional_default.php',
];
$assertTrue(count($task8Templates) === 26, 'Exactly 26 Task 8 templates listed');
foreach ($task8Templates as $tplName) {
    $assertTrue(is_file($templateDir . '/templates/' . $tplName), "Template exists: {$tplName}");
}

// ---------------------------------------------------------------------------
// 5. Shared globals & render helper
// ---------------------------------------------------------------------------
$db = new queryFactory();
$template = new MockTemplateResolver($templateDir);
$messageStack = new MockMessageStack();
$currencies = new MockCurrencies();
$zco_notifier = new MockNotifier();
$tplSetting = (object)[
    'DEFINE_CONDITIONS_STATUS' => '1',
    'DEFINE_PRIVACY_STATUS' => '1',
    'DEFINE_SHIPPINGINFO_STATUS' => '1',
    'DEFINE_PAGE_2_STATUS' => '1',
    'DEFINE_PAGE_3_STATUS' => '1',
    'DEFINE_PAGE_4_STATUS' => '1',
    'DEFINE_CONTACT_US_STATUS' => '1',
    'DEFINE_SITE_MAP_STATUS' => '1',
    'DEFINE_DISCOUNT_COUPON_STATUS' => '1',
    'SHOW_ACCOUNT_LINKS_ON_SITE_MAP' => 'Yes',
    'EZPAGES_SHOW_PREV_NEXT_BUTTONS' => '2',
    'EZPAGES_SHOW_TABLE_CONTENTS' => '1',
    'EZPAGES_SEPARATOR_HEADER' => '',
    'EZPAGES_SEPARATOR_FOOTER' => '',
];
$mockZenConfig = [
    'CONTACT_US_STORE_NAME_ADDRESS' => '1',
    'STORE_NAME_ADDRESS' => "Narvin Electronics\n123 Tech Way",
    'STORE_NAME' => 'Narvin Electronics',
    'CONTACT_US_LIST' => 'Support <support@example.test>, Sales <sales@example.test>',
    'DEFINE_PAGE_NOT_FOUND_STATUS' => '1',
    'DISPLAY_MAINTENANCE_TIME' => 'true',
    'DISPLAY_MAINTENANCE_PERIOD' => 'true',
    'TEXT_MAINTENANCE_PERIOD_TIME' => '30 minutes',
    'MODULE_ORDER_TOTAL_GV_STATUS' => 'true',
    'MODULE_ORDER_TOTAL_COUPON_STATUS' => 'true',
    'SHOW_NEWSLETTER_UNSUBSCRIBE_LINK' => 'true',
];

$_SESSION = [
    'languages_id' => 1,
    'language' => 'english',
    'securityToken' => 'sec-tok-t8',
    'customer_id' => 7,
];
$template_dir = 'cartzilla8';

$render = static function (string $file, array $vars = []) use ($templateDir): string {
    if (!is_file($file)) {
        return '';
    }
    extract($vars, EXTR_SKIP);
    global $db, $template, $messageStack, $currencies, $zco_notifier, $tplSetting, $current_page_base, $current_page, $this_is_home_page, $template_dir;
    ob_start();
    require $file;
    return (string)ob_get_clean();
};

// ---------------------------------------------------------------------------
// 6. Test pb_page loads Swiper CSS/JS + Timezz JS in html_header & loader
// ---------------------------------------------------------------------------
$current_page_base = 'pb_page';
$current_page = 'pb_page';
$this_is_home_page = false;
$canonicalLink = 'https://localhost/index.php?main_page=pb_page&id=1';
$headOut = $render($templateDir . '/common/html_header.php', [
    'canonicalLink' => $canonicalLink,
]);
$assertContains($headOut, 'swiper-bundle.min.css', 'pb_page loads swiper-bundle.min.css in html_header.php');
$assertContains($headOut, 'swiper-bundle.min.js', 'pb_page loads swiper-bundle.min.js via html_header_js_loader.php');
$assertContains($headOut, 'timezz.js', 'pb_page loads timezz.js via html_header_js_loader.php');

// ---------------------------------------------------------------------------
// 7. Test 8 Define/Info/Legal pages + status hide behavior
// ---------------------------------------------------------------------------
$defineCases = [
    ['tpl_about_us_default.php', 'aboutUs', 'aboutUsHeading', 'aboutUsContent', null],
    ['tpl_accessibility_default.php', 'accessibility', 'accessibilityDefaultHeading', 'accessibilityDefaultMainContent', null],
    ['tpl_conditions_default.php', 'conditions', 'conditionsHeading', 'conditionsMainContent', 'DEFINE_CONDITIONS_STATUS'],
    ['tpl_privacy_default.php', 'privacy', 'privacyDefaultHeading', 'privacyDefaultMainContent', 'DEFINE_PRIVACY_STATUS'],
    ['tpl_shippinginfo_default.php', 'shippingInfo', 'shippingInfoHeading', 'shippingInfoMainContent', 'DEFINE_SHIPPINGINFO_STATUS'],
    ['tpl_page_2_default.php', 'pageTwo', 'pageTwoHeading', 'pageTwoMainContent', 'DEFINE_PAGE_2_STATUS'],
    ['tpl_page_3_default.php', 'pageThree', 'pageThreeHeading', 'pageThreeMainContent', 'DEFINE_PAGE_3_STATUS'],
    ['tpl_page_4_default.php', 'pageFour', 'pageFourHeading', 'pageFourMainContent', 'DEFINE_PAGE_4_STATUS'],
];
foreach ($defineCases as [$file, $centerId, $headingId, $contentId, $statusProp]) {
    $html = $render($templateDir . '/templates/' . $file, ['define_page' => $mockDefineFile]);
    $assertContains($html, 'id="' . $centerId . '"', "{$file} has centerColumn id");
    $assertContains($html, 'id="' . $headingId . '"', "{$file} has heading id");
    $assertContains($html, 'id="' . $contentId . '"', "{$file} has content id");
    $assertContains($html, 'Sample Store Define Content', "{$file} includes define_page");
    if ($statusProp !== null) {
        $tplSetting->{$statusProp} = '0';
        $hiddenHtml = $render($templateDir . '/templates/' . $file, ['define_page' => $mockDefineFile]);
        $assertNotContains($hiddenHtml, 'Sample Store Define Content', "{$file} respects {$statusProp}=0");
        $tplSetting->{$statusProp} = '1';
    }
}

// ---------------------------------------------------------------------------
// 8. Test tpl_contact_us_default.php (form + honeypot + messageStack + success)
// ---------------------------------------------------------------------------
$_GET = [];
$messageStack->counts['contact'] = 1;
$contactHtml = $render($templateDir . '/templates/tpl_contact_us_default.php', [
    'define_page' => $mockDefineFile,
    'send_to_array' => [['id' => '', 'text' => 'Please Select'], ['id' => '0', 'text' => 'Support']],
    'send_to_default' => 0,
    'name' => 'Jane Doe',
    'email_address' => 'jane@example.test',
    'telephone' => '555-0100',
    'enquiry' => "5 < 10 & O'Reilly question",
    'antiSpamFieldName' => 'cz8_hp_token',
]);
$assertContains($contactHtml, 'id="contactUsDefault"', 'contact_us container id');
$assertContains($contactHtml, 'name="contact_us"', 'contact_us form name');
$assertContains($contactHtml, 'name="send_to"', 'contact_us send_to select');
$assertContains($contactHtml, 'name="contactname"', 'contact_us contactname input');
$assertContains($contactHtml, 'name="email"', 'contact_us email input');
$assertContains($contactHtml, 'name="telephone"', 'contact_us telephone input');
$assertContains($contactHtml, 'name="enquiry"', 'contact_us enquiry textarea');
$assertContains($contactHtml, "5 &lt; 10 &amp; O'Reilly question", 'contact_us escapes enquiry in textarea');
$assertContains($contactHtml, 'name="cz8_hp_token"', 'contact_us anti-spam honeypot');
$assertContains($contactHtml, 'Mock message for contact', 'contact_us messageStack output');
$assertContains($contactHtml, 'Narvin Electronics', 'contact_us store address');
$messageStack->counts['contact'] = 0;

$_GET['action'] = 'success';
$contactSuccessHtml = $render($templateDir . '/templates/tpl_contact_us_default.php', [
    'define_page' => $mockDefineFile,
    'send_to_array' => [],
    'send_to_default' => 0,
    'name' => '',
    'email_address' => '',
    'telephone' => '',
    'enquiry' => '',
    'antiSpamFieldName' => 'cz8_hp_token',
]);
$assertContains($contactSuccessHtml, 'alert-success', 'contact_us success alert');
$assertContains($contactSuccessHtml, TEXT_SUCCESS, 'contact_us success message');
$_GET = [];

// ---------------------------------------------------------------------------
// 9. Test tpl_site_map_default.php (bindVars + clean EZ-Pages links)
// ---------------------------------------------------------------------------
$mockSiteMapTree = new class {
    public function buildTree(): string
    {
        return '<ul><li><a href="index.php?main_page=index&cPath=1">Audio</a></li></ul>';
    }
};
$db->queries = [];
$siteMapHtml = $render($templateDir . '/templates/tpl_site_map_default.php', [
    'define_page' => $mockDefineFile,
    'zen_SiteMapTree' => $mockSiteMapTree,
    'flag_show_about_us_sidebox_link' => true,
    'flag_show_accessibility_sidebox_link' => true,
    'external_bb_url' => 'https://forum.example.test',
    'external_bb_text' => 'Community <Forum>',
]);
$assertContains($siteMapHtml, 'id="siteMap"', 'site_map container id');
$assertContains($siteMapHtml, 'id="siteMapList"', 'site_map list id');
$assertContains($siteMapHtml, 'Shipping &lt;FAQ&gt;', 'site_map escapes EZ-Page title');
$assertContains($siteMapHtml, 'href="https://partners.example.test/" rel="noreferrer noopener" target="_blank"', 'site_map cleanly emits target=_blank on EZ-Page');
$assertContains($siteMapHtml, 'Community &lt;Forum&gt;', 'site_map escapes external BB link');
$assertTrue(count($db->queries) === 1, 'site_map executed single EZ-Pages query');

// ---------------------------------------------------------------------------
// 10. Test tpl_page_default.php, tpl_ezpages_bar_header.php, tpl_ezpages_bar_footer.php
// ---------------------------------------------------------------------------
$_GET['id'] = '11';
$pageDetails = new queryFactoryResult([
    ['pages_id' => 11, 'pages_title' => 'Warranty <Policy>', 'pages_html_text' => '<p>Two-year warranty.</p>'],
]);
$ezPageHtml = $render($templateDir . '/templates/tpl_page_default.php', [
    'var_pageDetails' => $pageDetails,
    'counter' => 2,
    'prev_link' => 'index.php?main_page=page&id=10',
    'next_link' => 'index.php?main_page=page&id=12',
    'previous_button' => '<span>Prev</span>',
    'home_button' => '<span>Home</span>',
    'next_item_button' => '<span>Next</span>',
    'toc_links' => [
        ['pages_id' => 11, 'pages_title' => 'Warranty <Policy>'],
        ['pages_id' => 12, 'pages_title' => 'Returns'],
    ],
]);
$assertContains($ezPageHtml, 'id="ezPageDefault"', 'tpl_page_default id');
$assertContains($ezPageHtml, 'Warranty &lt;Policy&gt;', 'tpl_page_default escapes pages_title');
$assertContains($ezPageHtml, 'id="navEZPagesTOCWrapper"', 'tpl_page_default TOC wrapper');
$assertContains($ezPageHtml, 'Two-year warranty.', 'tpl_page_default renders pages_html_text');
$_GET = [];

$ezHeaderHtml = $render($templateDir . '/templates/tpl_ezpages_bar_header.php');
$assertContains($ezHeaderHtml, 'id="navEZPagesTop"', 'ezpages_bar_header id');
$assertContains($ezHeaderHtml, 'News &amp; &lt;Events&gt;', 'ezpages_bar_header escapes link name');
$assertContains($ezHeaderHtml, 'href="https://example.test/news" rel="noreferrer noopener" target="_blank"', 'ezpages_bar_header cleans target=_blank');

$ezFooterHtml = $render($templateDir . '/templates/tpl_ezpages_bar_footer.php');
$assertContains($ezFooterHtml, 'Terms &lt;2026&gt;', 'ezpages_bar_footer escapes link name');
$assertContains($ezFooterHtml, 'href="https://blog.example.test/" rel="noreferrer noopener" target="_blank"', 'ezpages_bar_footer cleans target=_blank');

// ---------------------------------------------------------------------------
// 11. Test 404, Maintenance, Cookie, Download Timeout, Unsubscribe
// ---------------------------------------------------------------------------
$notFoundHtml = $render($templateDir . '/templates/tpl_page_not_found_default.php', [
    'define_page' => $mockDefineFile,
    'zen_SiteMapTree' => $mockSiteMapTree,
]);
$assertContains($notFoundHtml, 'id="pageNotFound"', '404 container id');
$assertContains($notFoundHtml, '404', '404 display heading');
$assertContains($notFoundHtml, 'id="siteMapList"', '404 includes siteMapList');
$assertContains($notFoundHtml, 'Sample Store Define Content', '404 includes define_page');

$maintHtml = $render($templateDir . '/templates/tpl_down_for_maintenance_default.php');
$assertContains($maintHtml, 'id="maintenanceDefault"', 'maintenance id');
$assertContains($maintHtml, 'id="maintenanceDefaultTime"', 'maintenance time id');
$assertContains($maintHtml, 'id="maintenanceDefaultPeriod"', 'maintenance period id');

$cookieHtml = $render($templateDir . '/templates/tpl_cookie_usage_default.php');
$assertContains($cookieHtml, 'id="cookieUsageDefault"', 'cookie_usage id');
$assertContains($cookieHtml, 'id="cookieUsageDefaultSecondaryContent"', 'cookie_usage secondary content');

$dlTimeoutHtml = $render($templateDir . '/templates/tpl_download_time_out_default.php');
$assertContains($dlTimeoutHtml, 'id="downloadTimeOut"', 'download_time_out id');

$_GET = ['addr' => 'user@example.test'];
$unsubPrompt = $render($templateDir . '/templates/tpl_unsubscribe_default.php', [
    'unsubscribe_address' => 'user@example.test',
    'status_display' => '',
]);
$assertContains($unsubPrompt, 'id="unsubDefault"', 'unsubscribe prompt id');
$assertContains($unsubPrompt, 'action=unsubscribe', 'unsubscribe confirm link');

$_GET = ['action' => 'unsubscribe'];
$unsubDone = $render($templateDir . '/templates/tpl_unsubscribe_default.php', [
    'unsubscribe_address' => 'user@example.test',
    'status_display' => 'Unsubscribed user@example.test',
]);
$assertContains($unsubDone, 'Unsubscribed user@example.test', 'unsubscribe done status');
$_GET = [];

// ---------------------------------------------------------------------------
// 12. Test Discount Coupon & GV templates
// ---------------------------------------------------------------------------
$couponHtml = $render($templateDir . '/templates/tpl_discount_coupon_default.php', [
    'define_page' => $mockDefineFile,
    'text_coupon_help' => '',
]);
$assertContains($couponHtml, 'id="discountcouponInfo"', 'discount_coupon id');
$assertContains($couponHtml, 'name="discount_coupon"', 'discount_coupon form name');
$assertContains($couponHtml, 'name="lookup_discount_coupon"', 'discount_coupon input');

$couponResultHtml = $render($templateDir . '/templates/tpl_discount_coupon_default.php', [
    'define_page' => $mockDefineFile,
    'text_coupon_help' => '<p>10% Off Electronics</p>',
]);
$assertContains($couponResultHtml, '10% Off Electronics', 'discount_coupon result output');

$tplSetting->DEFINE_DISCOUNT_COUPON_STATUS = '0';
$couponNoRightCardHtml = $render($templateDir . '/templates/tpl_discount_coupon_default.php', [
    'define_page' => $mockDefineFile,
    'text_coupon_help' => '',
]);
$assertNotContains($couponNoRightCardHtml, 'id="discountcouponInfoMainContent"', 'discount_coupon omits empty right card when define disabled and no lookup');
$tplSetting->DEFINE_DISCOUNT_COUPON_STATUS = '1';

$gvFaqHtml = $render($templateDir . '/templates/tpl_gv_faq_default.php', [
    'customer_has_gv_balance' => true,
    'customer_gv_balance' => '$25.00',
    'subHeadingTitle' => 'How to redeem',
    'subHeadingText' => 'Enter your code at checkout.',
]);
$assertContains($gvFaqHtml, 'id="gvFaqDefault"', 'gv_faq id');
$assertContains($gvFaqHtml, 'id="sendSpendWrapper"', 'gv_faq includes send_or_spend');
$assertContains($gvFaqHtml, 'name="gv_no"', 'gv_faq redeem input');

$_GET = ['gv_no' => '<script>alert(1)</script>', 'goback' => 'true'];
$gvRedeemHtml = $render($templateDir . '/templates/tpl_gv_redeem_default.php', [
    'message' => 'Code %s is invalid.',
]);
$assertContains($gvRedeemHtml, 'id="gvRedeemDefault"', 'gv_redeem id');
$assertNotContains($gvRedeemHtml, '<script>alert(1)</script>', 'gv_redeem escapes gv_no');
$assertContains($gvRedeemHtml, '&lt;script&gt;', 'gv_redeem outputs escaped gv_no');
$assertContains($gvRedeemHtml, 'main_page=gv_faq', 'gv_redeem goback=true links to gv_faq');
$_GET = [];

// GV Send: form, confirm, doneprocess
$gvResult = new queryFactoryResult([['amount' => 50.00]]);
$_POST = [];
$_GET = [];
$gvSendForm = $render($templateDir . '/templates/tpl_gv_send_default.php', [
    'gv_current_balance' => '$50.00',
    'gv_result' => $gvResult,
    'gv_amount' => 0.0,
    'send_name' => 'Ada Lovelace',
    'send_firstname' => 'Ada',
    'error' => false,
]);
$assertContains($gvSendForm, 'id="gvSendDefault"', 'gv_send id');
$assertContains($gvSendForm, 'name="gv_send_send"', 'gv_send form name');

$_GET = ['action' => 'send'];
// Simulate gv_send/header_php.php:16-17 running zen_output_string_protected() BEFORE template execution
$_POST = [
    'to_name' => zen_output_string_protected('Bob & Alice'),
    'email' => 'bob@example.test"><script>x</script>',
    'amount' => '15.00',
    'message' => zen_output_string_protected("5 < 10 & O'Reilly"),
];
$gvSendConfirm = $render($templateDir . '/templates/tpl_gv_send_default.php', [
    'gv_current_balance' => '$50.00',
    'gv_result' => $gvResult,
    'gv_amount' => 15.00,
    'send_name' => 'Ada Lovelace',
    'send_firstname' => 'Ada',
    'error' => false,
]);
$assertContains($gvSendConfirm, 'name="gv_send_process"', 'gv_send confirm form');
$assertNotContains($gvSendConfirm, '"><script>x</script>', 'gv_send confirm escapes email');
$assertContains($gvSendConfirm, 'Bob &amp; Alice', 'gv_send confirm preserves single-encoded to_name');
$assertContains($gvSendConfirm, "5 &lt; 10 &amp; O'Reilly", 'gv_send confirm preserves single-encoded message');
$assertNotContains($gvSendConfirm, '&amp;amp;', 'gv_send confirm has zero &amp;amp; double-encoding');
$assertNotContains($gvSendConfirm, '&amp;lt;', 'gv_send confirm has zero &amp;lt; double-encoding');
$assertContains($gvSendConfirm, '<button type="submit" name="edit_x" value="1" class="btn btn-outline-secondary">', 'gv_send edit button uses outline-secondary and edit_x');

// GV Send re-render with validation error (form fields must not double-encode)
$gvSendError = $render($templateDir . '/templates/tpl_gv_send_default.php', [
    'gv_current_balance' => '$50.00',
    'gv_result' => $gvResult,
    'gv_amount' => 15.00,
    'send_name' => 'Ada Lovelace',
    'send_firstname' => 'Ada',
    'error' => true,
]);
$assertContains($gvSendError, 'value="Bob &amp; Alice"', 'gv_send form to_name input has zero double-encoding');
$assertContains($gvSendError, "5 &lt; 10 &amp; O'Reilly</textarea>", 'gv_send form textarea has zero double-encoding');
$assertNotContains($gvSendError, '&amp;amp;', 'gv_send form has zero &amp;amp; double-encoding');
$assertNotContains($gvSendError, '&amp;lt;', 'gv_send form has zero &amp;lt; double-encoding');

$_GET = ['action' => 'doneprocess'];
$_POST = [];
$gvSendDone = $render($templateDir . '/templates/tpl_gv_send_default.php', [
    'gv_current_balance' => '$35.00',
    'gv_result' => new queryFactoryResult([['amount' => 35.00]]),
    'gv_amount' => 0.0,
    'send_name' => 'Ada Lovelace',
    'send_firstname' => 'Ada',
    'error' => false,
]);
$assertContains($gvSendDone, 'id="gvSendDefaultHeadingDone"', 'gv_send done heading');
$_GET = [];

// ---------------------------------------------------------------------------
// 13. Test tpl_info_shopping_cart_default, tpl_message_stack_default, popups
// ---------------------------------------------------------------------------
$infoCartHtml = $render($templateDir . '/templates/tpl_info_shopping_cart_default.php');
$assertContains($infoCartHtml, 'id="shoppingCartInfoHeading"', 'info_shopping_cart heading');
$assertContains($infoCartHtml, 'data-cz8-close-window="1"', 'info_shopping_cart safe close button');

$msgHtml = $render($templateDir . '/templates/tpl_message_stack_default.php', [
    'output' => [
        ['class' => 'contact', 'params' => 'class="messageStackError larger"', 'text' => '<img src="icons/error.gif" alt="Error">  Invalid email <a href="/help">Help</a>'],
        ['class' => 'contact', 'params' => 'class="messageStackWarning larger"', 'text' => 'Check input'],
        ['class' => 'contact', 'params' => 'class="messageStackCaution larger"', 'text' => 'Caution note'],
        ['class' => 'contact', 'params' => 'class="messageStackSuccess larger"', 'text' => 'Saved!'],
    ],
]);
$assertContains($msgHtml, 'alert-danger', 'messageStackError maps to alert-danger');
$assertContains($msgHtml, 'alert-warning', 'messageStackWarning/Caution maps to alert-warning');
$assertContains($msgHtml, 'alert-success', 'messageStackSuccess maps to alert-success');
$assertNotContains($msgHtml, 'icons/error.gif', 'message_stack strips legacy icon img');
$assertContains($msgHtml, '<a href="/help">Help</a>', 'message_stack preserves safe alert HTML');
$assertContains($msgHtml, 'role="alert"', 'message_stack sets role=alert');

$popupImgOut = $render($templateDir . '/templates/tpl_popup_image_default.php');
$popupAddOut = $render($templateDir . '/templates/tpl_popup_image_additional_default.php');
$assertTrue($popupImgOut === '' && $popupAddOut === '', 'popup image stub templates render cleanly');

// ---------------------------------------------------------------------------
// 14. Zero E_ALL diagnostics check
// ---------------------------------------------------------------------------
$assertTrue(
    $phpDiagnostics === [],
    'Zero PHP E_ALL warnings/notices: ' . implode(' | ', $phpDiagnostics)
);

echo "Task 8 test assertions: {$assertions}, failures: " . count($failures) . "\n";
if ($failures !== []) {
    foreach ($failures as $fail) {
        echo "  FAIL: {$fail}\n";
    }
    exit(1);
}
echo "ALL TASK 8 TESTS PASSED\n";

} // end global namespace
