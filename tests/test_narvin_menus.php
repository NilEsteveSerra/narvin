<?php

declare(strict_types=1);

/**
 * CLI unit & integration tests for NarvinMenus v0.1.0 (Task 1: Scaffolding,
 * ScriptedInstaller, MenuSanitizer, MenuRepository).
 */

error_reporting(E_ALL);
$phpDiagnostics = [];
set_error_handler(static function (int $severity, string $message, string $file, int $line) use (&$phpDiagnostics): bool {
    $phpDiagnostics[] = sprintf('[%d] %s (%s:%d)', $severity, $message, basename($file), $line);
    return true;
});

define('IS_ADMIN_FLAG', false);
define('IS_AJAX_REQUEST', false);
define('DB_PREFIX', '');
define('DEFAULT_LANGUAGE', 'en');
define('DIR_FS_CATALOG', dirname(__DIR__) . '/zencart/');
define('DIR_FS_ADMIN', dirname(__DIR__) . '/zencart/admin/');
define('DIR_WS_CATALOG', '/');
define('DIR_WS_IMAGES', 'images/');
define('FILENAME_DEFAULT', 'index');
define('FILENAME_EZPAGES', 'page');

define('TABLE_LANGUAGES', 'languages');
define('TABLE_CONFIGURATION', 'configuration');
define('TABLE_CONFIGURATION_GROUP', 'configuration_group');
define('TABLE_PLUGIN_CONTROL', 'plugin_control');
define('TABLE_CATEGORIES', 'categories');
define('TABLE_CATEGORIES_DESCRIPTION', 'categories_description');
define('TABLE_EZPAGES', 'ezpages');
define('TABLE_EZPAGES_CONTENT', 'ezpages_content');
define('TABLE_NARVIN_PB_LAYOUTS', 'narvin_pb_layouts');
define('TABLE_ADMIN_MENUS', 'admin_menus');
define('TABLE_ADMIN_PAGES', 'admin_pages');

if (!function_exists('zen_output_string_protected')) {
    function zen_output_string_protected(?string $string): string
    {
        return htmlspecialchars((string)$string, ENT_COMPAT, 'UTF-8', false);
    }
}

if (!function_exists('zen_href_link')) {
    function zen_href_link(
        string $page = '',
        string $parameters = '',
        string $connection = 'NONSSL',
        bool $add_session_id = true,
        bool $search_engine_safe = true,
        bool $static = false,
        bool $use_dir_ws_catalog = true
    ): string {
        $url = 'index.php?main_page=' . rawurlencode($page);
        $params = ltrim($parameters, '?&');
        if ($params !== '') {
            $url .= '&' . $params;
        }
        return $url;
    }
}

if (!function_exists('zen_is_logged_in')) {
    $GLOBALS['mockLoggedIn'] = false;
    function zen_is_logged_in(): bool
    {
        return !empty($GLOBALS['mockLoggedIn']);
    }
}

if (!function_exists('zen_in_guest_checkout')) {
    $GLOBALS['mockGuestCheckout'] = false;
    function zen_in_guest_checkout(): bool
    {
        return !empty($GLOBALS['mockGuestCheckout']);
    }
}

if (!isset($GLOBALS['zco_notifier']) || !is_object($GLOBALS['zco_notifier'])) {
    $GLOBALS['zco_notifier'] = new class {
        /** @var array<string, list<object>> */
        private array $listeners = [];

        /** @param list<string> $events */
        public function attach(object $observer, array $events): void
        {
            foreach ($events as $event) {
                $this->listeners[$event][] = $observer;
            }
        }

        public function resetListeners(): void
        {
            $this->listeners = [];
        }

        public function notify(string $eventID, mixed $param1 = [], mixed &$param2 = null, mixed &$param3 = null): void
        {
            $method = 'notify_' . strtolower($eventID);
            foreach ($this->listeners[$eventID] ?? [] as $observer) {
                if (method_exists($observer, $method)) {
                    $observer->{$method}($this, $eventID, $param1, $param2, $param3);
                } elseif (method_exists($observer, 'update')) {
                    $observer->update($this, $eventID, $param1, $param2, $param3);
                }
            }
        }
    };
}

if (!function_exists('zen_register_admin_page')) {
    /** @var list<array<string, mixed>> $registeredAdminPages */
    $GLOBALS['registeredAdminPages'] = [];
    function zen_register_admin_page(string $pageKey, string $languageKey, string $mainPage, string $pageParams, string $menuKey, string $displayOnMenu, int $sortOrder): void
    {
        $GLOBALS['registeredAdminPages'][$pageKey] = [
            'pageKey' => $pageKey,
            'languageKey' => $languageKey,
            'mainPage' => $mainPage,
            'menuKey' => $menuKey,
            'displayOnMenu' => $displayOnMenu,
            'sortOrder' => $sortOrder,
        ];
    }
}

if (!function_exists('zen_deregister_admin_pages')) {
    function zen_deregister_admin_pages(array $pages): void
    {
        foreach ($pages as $pageKey) {
            unset($GLOBALS['registeredAdminPages'][$pageKey]);
        }
    }
}

class MockResultSet implements IteratorAggregate
{
    public bool $EOF;
    public array $fields = [];
    private int $index = 0;

    /** @param list<array<string, mixed>> $rows */
    public function __construct(private array $rows = [])
    {
        $this->EOF = ($rows === []);
        if (!$this->EOF) {
            $this->fields = $rows[0];
        }
    }

    public function MoveNext(): void
    {
        $this->index++;
        if ($this->index >= count($this->rows)) {
            $this->EOF = true;
            $this->fields = [];
        } else {
            $this->fields = $this->rows[$this->index];
        }
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->rows);
    }
}

if (!class_exists('queryFactory')) {
    class queryFactory
    {
        public int $error_number = 0;
        public string $error_text = '';
        public bool $dieOnErrors = false;
        private int $nextMenuId = 1;
        private int $nextItemId = 1;
        private int $lastInsertId = 0;

        /** @var list<array<string, mixed>> */
        public array $languages = [
            ['languages_id' => 1, 'code' => 'en', 'name' => 'English', 'directory' => 'english', 'sort_order' => 1],
            ['languages_id' => 2, 'code' => 'es', 'name' => 'Español', 'directory' => 'spanish', 'sort_order' => 2],
        ];
        /** @var array<int, array<string, mixed>> */
        public array $menus = [];
        /** @var array<int, array<string, mixed>> */
        public array $menuItems = [];
        /** @var list<array<string, mixed>> */
        public array $menuItemDescriptions = [];
        /** @var list<array<string, mixed>> */
        public array $categories = [];
        /** @var list<array<string, mixed>> */
        public array $categoriesDescriptions = [];
        /** @var list<array<string, mixed>> */
        public array $ezpages = [];
        /** @var list<array<string, mixed>> */
        public array $ezpagesContent = [];
        /** @var list<array<string, mixed>> */
        public array $pbLayouts = [];
        /** @var array<string, array<string, mixed>> */
        public array $adminMenus = [];
        public int $categorySqlCount = 0;
        public int $ezpageSqlCount = 0;
        public int $pbLayoutSqlCount = 0;
        public ?bool $pbLayoutDieOnErrors = null;
        /** @var list<string> */
        public array $executedSqls = [];
        public bool $tablesCreated = false;
        public bool $failNextSql = false;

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
            if ($limitInt > 0 && stripos($sql, 'LIMIT') === false) {
                $sql .= ' LIMIT ' . $limitInt;
            }
            $s = trim($sql);
            $this->executedSqls[] = $s;

            if (preg_match('/^CREATE\s+TABLE\s+IF\s+NOT\s+EXISTS/i', $s) === 1) {
                if ($this->failNextSql) {
                    $this->failNextSql = false;
                    $this->error_number = 1050;
                    $this->error_text = 'Simulated DDL failure';
                    return new MockResultSet([]);
                }
                $this->tablesCreated = true;
                return new MockResultSet([]);
            }

            if (preg_match('/^DROP\s+TABLE\s+IF\s+EXISTS\s+(\S+)/i', $s, $m) === 1) {
                $tbl = trim($m[1], '`');
                if (defined('TABLE_NARVIN_MENUS') && $tbl === TABLE_NARVIN_MENUS) {
                    $this->menus = [];
                } elseif (defined('TABLE_NARVIN_MENU_ITEMS') && $tbl === TABLE_NARVIN_MENU_ITEMS) {
                    $this->menuItems = [];
                } elseif (defined('TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS') && $tbl === TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS) {
                    $this->menuItemDescriptions = [];
                }
                return new MockResultSet([]);
            }

            if (preg_match('/\bFROM\s+' . preg_quote(TABLE_LANGUAGES, '/') . '\b/i', $s) === 1) {
                if (preg_match("/WHERE\s+code\s*=\s*'([^']+)'/i", $s, $m)) {
                    foreach ($this->languages as $lang) {
                        if ($lang['code'] === $m[1]) {
                            return new MockResultSet([$lang]);
                        }
                    }
                    return new MockResultSet([]);
                }
                return new MockResultSet($this->languages);
            }

            if (defined('TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS') && str_contains($s, TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS)) {
                if (stripos($s, 'SELECT') === 0) {
                    if (preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                        $menuId = (int)$m[1];
                        $itemIds = [];
                        foreach ($this->menuItems as $item) {
                            if ((int)$item['menu_id'] === $menuId) {
                                $itemIds[(int)$item['item_id']] = true;
                            }
                        }
                        $rows = array_values(array_filter(
                            $this->menuItemDescriptions,
                            static fn(array $d): bool => isset($itemIds[(int)$d['item_id']])
                        ));
                        return new MockResultSet($rows);
                    }
                    return new MockResultSet($this->menuItemDescriptions);
                }

                if (stripos($s, 'DELETE') === 0) {
                    if (preg_match('/item_id\s+IN\s*\(([^)]+)\)/i', $s, $m)) {
                        $ids = array_map('intval', explode(',', $m[1]));
                        $this->menuItemDescriptions = array_values(array_filter(
                            $this->menuItemDescriptions,
                            static fn(array $d): bool => !in_array((int)$d['item_id'], $ids, true)
                        ));
                    } elseif (preg_match('/item_id\s*=\s*(\d+)/i', $s, $m)) {
                        $id = (int)$m[1];
                        $this->menuItemDescriptions = array_values(array_filter(
                            $this->menuItemDescriptions,
                            static fn(array $d): bool => (int)$d['item_id'] !== $id
                        ));
                    }
                    return new MockResultSet([]);
                }
            }

            if (defined('TABLE_NARVIN_MENU_ITEMS') && str_contains($s, TABLE_NARVIN_MENU_ITEMS)) {
                if (stripos($s, 'SELECT') === 0) {
                    if (preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                        $menuId = (int)$m[1];
                        $rows = array_values(array_filter(
                            $this->menuItems,
                            static fn(array $item): bool => (int)$item['menu_id'] === $menuId
                        ));
                        usort($rows, static function (array $a, array $b): int {
                            return [(int)$a['parent_id'], (int)$a['sort_order'], (int)$a['item_id']]
                                <=> [(int)$b['parent_id'], (int)$b['sort_order'], (int)$b['item_id']];
                        });
                        return new MockResultSet($rows);
                    }
                    return new MockResultSet(array_values($this->menuItems));
                }

                if (stripos($s, 'DELETE') === 0 && preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                    $menuId = (int)$m[1];
                    $this->menuItems = array_filter(
                        $this->menuItems,
                        static fn(array $item): bool => (int)$item['menu_id'] !== $menuId
                    );
                    return new MockResultSet([]);
                }
            }

            if (defined('TABLE_NARVIN_MENUS') && str_contains($s, TABLE_NARVIN_MENUS)) {
                if (stripos($s, 'SELECT') === 0) {
                    if (preg_match("/slug\s*=\s*'([^']+)'/i", $s, $m)) {
                        foreach ($this->menus as $menu) {
                            if ($menu['slug'] === $m[1]) {
                                return new MockResultSet([$menu]);
                            }
                        }
                        return new MockResultSet([]);
                    }
                    if (preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                        $id = (int)$m[1];
                        return isset($this->menus[$id])
                            ? new MockResultSet([$this->menus[$id]])
                            : new MockResultSet([]);
                    }
                    $rows = array_values($this->menus);
                    usort($rows, static function (array $a, array $b): int {
                        return [(int)$b['is_system'], (string)$a['title'], (int)$a['menu_id']]
                            <=> [(int)$a['is_system'], (string)$b['title'], (int)$b['menu_id']];
                    });
                    return new MockResultSet($rows);
                }

                if (stripos($s, 'DELETE') === 0 && preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                    $id = (int)$m[1];
                    unset($this->menus[$id]);
                    return new MockResultSet([]);
                }
            }

            if (str_contains($s, TABLE_CATEGORIES) && stripos($s, 'SELECT') === 0) {
                $this->categorySqlCount++;
                $langIds = [];
                if (preg_match('/language_id\s+IN\s*\(([^)]+)\)/i', $s, $m)) {
                    $langIds = array_map('intval', explode(',', $m[1]));
                } elseif (preg_match('/language_id\s*=\s*(\d+)/i', $s, $m)) {
                    $langIds = [(int)$m[1]];
                }
                $rows = [];
                foreach ($this->categories as $cat) {
                    if ((int)($cat['categories_status'] ?? 0) !== 1) {
                        continue;
                    }
                    $cid = (int)$cat['categories_id'];
                    foreach ($this->categoriesDescriptions as $desc) {
                        if ((int)$desc['categories_id'] !== $cid) {
                            continue;
                        }
                        if ($langIds !== [] && !in_array((int)$desc['language_id'], $langIds, true)) {
                            continue;
                        }
                        $rows[] = array_merge($cat, $desc);
                    }
                }
                usort($rows, static function (array $a, array $b): int {
                    return [(int)$a['parent_id'], (int)($a['sort_order'] ?? 0), (int)$a['categories_id']]
                        <=> [(int)$b['parent_id'], (int)($b['sort_order'] ?? 0), (int)$b['categories_id']];
                });
                return new MockResultSet($rows);
            }

            if (str_contains($s, TABLE_EZPAGES) && stripos($s, 'SELECT') === 0) {
                $this->ezpageSqlCount++;
                $langIds = [];
                if (preg_match('/languages_id\s+IN\s*\(([^)]+)\)/i', $s, $m)) {
                    $langIds = array_map('intval', explode(',', $m[1]));
                } elseif (preg_match('/languages_id\s*=\s*(\d+)/i', $s, $m)) {
                    $langIds = [(int)$m[1]];
                }
                $rows = [];
                foreach ($this->ezpages as $ez) {
                    $active = ((int)($ez['status_toc'] ?? 0) > 0)
                        || ((int)($ez['status_header'] ?? 0) > 0)
                        || ((int)($ez['status_sidebox'] ?? 0) > 0)
                        || ((int)($ez['status_footer'] ?? 0) > 0)
                        || ((int)($ez['status_visible'] ?? 0) > 0);
                    if (!$active) {
                        continue;
                    }
                    $pid = (int)$ez['pages_id'];
                    foreach ($this->ezpagesContent as $ec) {
                        if ((int)$ec['pages_id'] !== $pid) {
                            continue;
                        }
                        if ($langIds !== [] && !in_array((int)$ec['languages_id'], $langIds, true)) {
                            continue;
                        }
                        $rows[] = array_merge($ez, $ec);
                    }
                }
                return new MockResultSet($rows);
            }

            if (str_contains($s, TABLE_NARVIN_PB_LAYOUTS) && stripos($s, 'SELECT') === 0) {
                $this->pbLayoutSqlCount++;
                $this->pbLayoutDieOnErrors = $this->dieOnErrors;
                $rows = array_values(array_filter(
                    $this->pbLayouts,
                    static fn(array $l): bool => ($l['layout_type'] ?? '') === 'landing' && (int)($l['status'] ?? 0) === 1
                ));
                return new MockResultSet($rows);
            }

            if (defined('TABLE_ADMIN_MENUS') && str_contains($s, TABLE_ADMIN_MENUS)) {
                if (stripos($s, 'SELECT') === 0 && preg_match("/menu_key\s*=\s*'([^']+)'/i", $s, $m)) {
                    $key = $m[1];
                    return isset($this->adminMenus[$key])
                        ? new MockResultSet([$this->adminMenus[$key]])
                        : new MockResultSet([]);
                }
                if (stripos($s, 'DELETE') === 0 && preg_match("/menu_key\s*=\s*'([^']+)'/i", $s, $m)) {
                    unset($this->adminMenus[$m[1]]);
                    return new MockResultSet([]);
                }
            }

            if (defined('TABLE_ADMIN_PAGES') && str_contains($s, TABLE_ADMIN_PAGES)) {
                if (stripos($s, 'SELECT') === 0 && preg_match("/menu_key\s*=\s*'([^']+)'/i", $s, $m)) {
                    $key = $m[1];
                    $rows = array_values(array_filter(
                        $GLOBALS['registeredAdminPages'] ?? [],
                        static fn(array $p): bool => ($p['menuKey'] ?? '') === $key
                    ));
                    return new MockResultSet($rows);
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

            if (defined('TABLE_NARVIN_MENUS') && $table === TABLE_NARVIN_MENUS) {
                if (strtoupper($action) === 'INSERT') {
                    $id = $this->nextMenuId++;
                    $this->lastInsertId = $id;
                    $row['menu_id'] = $id;
                    $this->menus[$id] = $row;
                } elseif (strtoupper($action) === 'UPDATE' && preg_match('/menu_id\s*=\s*(\d+)/i', $where, $m)) {
                    $id = (int)$m[1];
                    if (isset($this->menus[$id])) {
                        $this->menus[$id] = array_merge($this->menus[$id], $row);
                    }
                }
                return;
            }

            if (defined('TABLE_NARVIN_MENU_ITEMS') && $table === TABLE_NARVIN_MENU_ITEMS) {
                if (strtoupper($action) === 'INSERT') {
                    $id = $this->nextItemId++;
                    $this->lastInsertId = $id;
                    $row['item_id'] = $id;
                    $this->menuItems[$id] = $row;
                }
                return;
            }

            if (defined('TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS') && $table === TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS) {
                if (strtoupper($action) === 'INSERT') {
                    $this->menuItemDescriptions[] = $row;
                }
                return;
            }

            if (defined('TABLE_ADMIN_MENUS') && $table === TABLE_ADMIN_MENUS) {
                if (strtoupper($action) === 'INSERT' && isset($row['menu_key'])) {
                    $this->adminMenus[(string)$row['menu_key']] = $row;
                }
            }
        }
    }
}

class MockErrorContainer
{
    /** @var list<string> */
    public array $errors = [];
    public function addError(int $code, string $msg, bool $isSql, string $publicMsg): void
    {
        $this->errors[] = $publicMsg;
    }
}

if (!class_exists('Zencart\PluginSupport\ScriptedInstaller')) {
    eval('
        namespace Zencart\PluginSupport;
        class ScriptedInstaller {
            public function __construct(protected mixed $dbConn, protected mixed $errorContainer) {}
            protected function executeInstall() { return true; }
            protected function executeUpgrade($oldVersion) { return true; }
            protected function executeUninstall() { return true; }
            protected function preUninstall(): array { return []; }
            protected function executeInstallerSelectQuery(string $sql, ?int $limit = null): mixed { return $this->dbConn->Execute($sql, $limit); }
            protected function executeInstallerSql(string $sql): bool {
                $this->dbConn->error_number = 0;
                $this->dbConn->error_text = "";
                $this->dbConn->Execute($sql);
                return $this->dbConn->error_number === 0;
            }
            protected function executeInstallerDbPerform(string $table, array $data, string $action = "INSERT", string $where = ""): bool { $this->dbConn->perform($table, $data, $action, $where); return true; }
        }
    ');
}

if (!class_exists('base')) {
    class base
    {
        /** @param list<string> $events */
        public function attach(object $observer, array $events): void
        {
            $GLOBALS['zco_notifier']->attach($observer, $events);
        }
    }
}

$GLOBALS['mockNarvinMenusInstalled'] = true;
$GLOBALS['linkedCatalogAssets'] = [];
if (!trait_exists('Zencart\Traits\InteractsWithPlugins')) {
    eval('
        namespace Zencart\Traits;
        trait InteractsWithPlugins {
            protected bool $isAZcPlugin = false;
            protected string $zcPluginDirName = "";
            protected string $zcPluginVersionDir = "";
            protected string $zcPluginPath = "";
            protected string $zcPluginContext = "";
            protected ?string $pluginManagerInstalledVersionDirectory = null;
            protected string $zcPluginCatalogPath = "";
            protected string $zcPluginAdminPath = "";
            protected string $zcPluginInstallerPath = "";

            protected function detectZcPluginDetails(string $dir): void
            {
                if (empty($GLOBALS["mockNarvinMenusInstalled"])) {
                    $this->pluginManagerInstalledVersionDirectory = null;
                    return;
                }
                $this->isAZcPlugin = true;
                $this->zcPluginDirName = "NarvinMenus";
                $this->zcPluginVersionDir = "v0.1.0";
                $this->zcPluginContext = "catalog";
                $this->pluginManagerInstalledVersionDirectory = dirname($dir, 3);
                $this->zcPluginCatalogPath = "zc_plugins/NarvinMenus/v0.1.0/catalog/";
            }

            protected function linkCatalogStylesheet(string $filename, ?string $currentPage): bool
            {
                $GLOBALS["linkedCatalogAssets"][] = "css:" . $filename;
                return true;
            }

            protected function linkCatalogJscript(string $filename, ?string $currentPage = null): bool
            {
                $GLOBALS["linkedCatalogAssets"][] = "js:" . $filename;
                return true;
            }
        }
    ');
}

$pluginRoot = dirname(__DIR__) . '/custom/zc_plugins/NarvinMenus/v0.1.0';
require_once $pluginRoot . '/database_tables.php';
require_once $pluginRoot . '/filenames.php';
require_once $pluginRoot . '/Installer/languages/english/main.php';
require_once $pluginRoot . '/Installer/ScriptedInstaller.php';
require_once $pluginRoot . '/catalog/includes/classes/Schema/MenuSanitizer.php';
require_once $pluginRoot . '/catalog/includes/classes/Database/MenuRepository.php';
foreach ([
    $pluginRoot . '/catalog/includes/classes/Renderer/LayoutRegistry.php',
    $pluginRoot . '/catalog/includes/classes/Resolver/MenuTreeResolver.php',
    $pluginRoot . '/catalog/includes/classes/Renderer/MenuRenderer.php',
    $pluginRoot . '/catalog/includes/classes/Renderer/ShortcodeExpander.php',
    $pluginRoot . '/catalog/includes/classes/observers/auto.NarvinMenus.php',
] as $optionalPluginFile) {
    if (is_file($optionalPluginFile)) {
        require_once $optionalPluginFile;
    }
}

use Zencart\Plugins\Catalog\NarvinMenus\Database\MenuRepository;
use Zencart\Plugins\Catalog\NarvinMenus\Renderer\LayoutRegistry;
use Zencart\Plugins\Catalog\NarvinMenus\Renderer\MenuRenderer;
use Zencart\Plugins\Catalog\NarvinMenus\Renderer\ShortcodeExpander;
use Zencart\Plugins\Catalog\NarvinMenus\Resolver\MenuTreeResolver;
use Zencart\Plugins\Catalog\NarvinMenus\Schema\MenuSanitizer;

$failures = 0;
$assert = static function (bool $cond, string $msg) use (&$failures): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        $failures++;
    } else {
        echo "PASS: {$msg}\n";
    }
};

// -------------------------------------------------------------------------
// Part 1.1: test_sanitizer_rejects_bad_slugs_and_xss_urls
// -------------------------------------------------------------------------
$assert(MenuSanitizer::sanitizeSlug('Header Menu!') === '', 'sanitizeSlug rejects invalid characters and spaces');
$assert(MenuSanitizer::sanitizeSlug('personalizado-1') === 'personalizado-1', 'sanitizeSlug accepts valid slug personalizado-1');
$assert(MenuSanitizer::sanitizeUrl('javascript:alert(1)') === null, 'sanitizeUrl rejects javascript: scheme');
$assert(MenuSanitizer::sanitizeUrl('data:text/html,<script>') === null, 'sanitizeUrl rejects data: scheme');
$assert(MenuSanitizer::sanitizeUrl('vbscript:msgbox(1)') === null, 'sanitizeUrl rejects vbscript: scheme');
$assert(MenuSanitizer::sanitizeUrl('https://example.com/ok') === 'https://example.com/ok', 'sanitizeUrl allows https:// URL');
$assert(MenuSanitizer::sanitizeUrl('/categories/laptops') === '/categories/laptops', 'sanitizeUrl allows relative / path');
$assert(MenuSanitizer::sanitizeUrl('index.php?main_page=specials') === 'index.php?main_page=specials', 'sanitizeUrl allows index.php?... path');
$assert(MenuSanitizer::sanitizeUrl('#featured') === '#featured', 'sanitizeUrl allows #anchor');
$assert(MenuSanitizer::sanitizeUrl('mailto:info@example.com') === 'mailto:info@example.com', 'sanitizeUrl allows mailto:');
$assert(MenuSanitizer::sanitizeUrl('tel:+15550100') === 'tel:+15550100', 'sanitizeUrl allows tel:');
$assert(MenuSanitizer::sanitizeUrl('https://example.com/' . str_repeat('a', 493)) === null, 'sanitizeUrl rejects URLs exceeding 512 bytes');
$assert(MenuSanitizer::sanitizeUrl('https://example.com/' . str_repeat('a', 492)) !== null, 'sanitizeUrl allows URLs up to 512 bytes');

$assert(
    MenuSanitizer::sanitizeCssClasses('nav-item " onclick="alert(1)') === 'nav-item',
    'sanitizeCssClasses strips unsafe attributes and retains valid class tokens'
);
$assert(
    MenuSanitizer::sanitizeIconKey('categories_grid-1') === 'categories_grid-1' && MenuSanitizer::sanitizeIconKey('bad icon!') === '',
    'sanitizeIconKey enforces ^[a-z0-9_-]{0,40}$'
);
$assert(
    MenuSanitizer::sanitizeLayoutKey('navbar', ['navbar', 'list']) === 'navbar'
    && MenuSanitizer::sanitizeLayoutKey('unknown', ['navbar', 'list'], 'list') === 'list',
    'sanitizeLayoutKey validates against allowed list with fallback'
);

// -------------------------------------------------------------------------
// Part 1.2: test_sanitizer_enforces_max_depth_and_max_items
// -------------------------------------------------------------------------
$level5Tree = [
    [
        'target_type' => 'heading',
        'descriptions' => [1 => ['label' => 'L1']],
        'children' => [
            [
                'target_type' => 'heading',
                'descriptions' => [1 => ['label' => 'L2']],
                'children' => [
                    [
                        'target_type' => 'heading',
                        'descriptions' => [1 => ['label' => 'L3']],
                        'children' => [
                            [
                                'target_type' => 'heading',
                                'descriptions' => [1 => ['label' => 'L4']],
                                'children' => [
                                    [
                                        'target_type' => 'url',
                                        'target_value' => '/too-deep',
                                        'descriptions' => [1 => ['label' => 'L5']],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
];
$depthResult = MenuSanitizer::sanitizeTree($level5Tree, ['auto', 'link', 'dropdown', 'megamenu', 'categories_mega']);
$assert($depthResult['valid'] === false, 'sanitizeTree rejects 5-level nested tree (MAX_DEPTH = 4)');

$tooManyItems = [];
for ($i = 0; $i < 201; $i++) {
    $tooManyItems[] = [
        'target_type' => 'url',
        'target_value' => '/item-' . $i,
        'descriptions' => [1 => ['label' => 'Item ' . $i]],
    ];
}
$countResult = MenuSanitizer::sanitizeTree($tooManyItems, ['auto', 'link', 'dropdown', 'megamenu', 'categories_mega']);
$assert($countResult['valid'] === false, 'sanitizeTree rejects > 200 items (MAX_ITEMS_PER_MENU = 200)');

$validTreeInput = [
    [
        'target_type' => 'category',
        'target_value' => 'all',
        'item_layout' => 'categories_mega',
        'config' => ['include_subcategories' => true, 'max_depth' => 3, 'show_images' => true, 'icon' => 'grid'],
        'descriptions' => [1 => ['label' => 'Categories'], 2 => ['label' => 'Categorías']],
    ],
];
$validTreeResult = MenuSanitizer::sanitizeTree($validTreeInput, ['auto', 'link', 'dropdown', 'megamenu', 'categories_mega']);
$assert($validTreeResult['valid'] === true && count($validTreeResult['items']) === 1, 'sanitizeTree accepts valid item tree');

$nonArrayTopResult = MenuSanitizer::sanitizeTree(['invalid'], ['auto', 'link']);
$assert($nonArrayTopResult['valid'] === false, 'sanitizeTree rejects top-level non-array item');

$longCatIds = implode(',', range(1000, 1200));
$longCatResult = MenuSanitizer::sanitizeTree([
    ['target_type' => 'category', 'target_value' => $longCatIds],
], ['auto', 'link']);
$assert($longCatResult['valid'] === false, 'sanitizeTree rejects category target_value exceeding 512 chars');

// -------------------------------------------------------------------------
// Part 1.3: test_installer_seeds_system_menus_idempotently
// -------------------------------------------------------------------------
$failDb = new queryFactory();
$failDb->failNextSql = true;
$failInstaller = new class($failDb, new MockErrorContainer()) extends ScriptedInstaller {
    public function runInstall(): mixed { return $this->executeInstall(); }
};
$assert($failInstaller->runInstall() === false && $failDb->menus === [], 'executeInstall aborts and returns false when ensureSchema fails');
$db = new queryFactory();
$errorContainer = new MockErrorContainer();
$installer = new class($db, $errorContainer) extends ScriptedInstaller {
    public function runInstall(): mixed { return $this->executeInstall(); }
    public function runPreUninstall(): array { return $this->preUninstall(); }
    public function runUninstall(): mixed { return $this->executeUninstall(); }
};

$installer->runInstall();
$installer->runInstall();

$assert($db->tablesCreated === true, 'ScriptedInstaller creates schema tables');
$assert(
    isset($db->adminMenus['narvin'])
    && ($db->adminMenus['narvin']['language_key'] ?? '') === 'BOX_HEADING_NARVIN'
    && (int)($db->adminMenus['narvin']['sort_order'] ?? 0) === 12
    && count($db->adminMenus) === 1,
    'ScriptedInstaller creates narvin top-level admin menu idempotently'
);
$assert(
    isset($GLOBALS['registeredAdminPages']['toolsNarvinMenus'])
    && ($GLOBALS['registeredAdminPages']['toolsNarvinMenus']['menuKey'] ?? '') === 'narvin'
    && (int)($GLOBALS['registeredAdminPages']['toolsNarvinMenus']['sortOrder'] ?? 0) === 20,
    'ScriptedInstaller registers toolsNarvinMenus under narvin admin menu'
);
$assert(count($db->menus) === 2, 'ScriptedInstaller seeds exactly 2 system menus idempotently');

MenuRepository::resetCache();
$repo = new MenuRepository($db);

$header = $repo->findBySlug('header');
$footer = $repo->findBySlug('footer');

$assert(
    $header !== null && $header['is_system'] === 1 && $header['default_layout'] === 'navbar',
    'Seeded header menu is system with default_layout = navbar'
);
$assert(
    $footer !== null && $footer['is_system'] === 1 && $footer['default_layout'] === 'footer_columns',
    'Seeded footer menu is system with default_layout = footer_columns'
);

$headerItems = $repo->getRawItemsForMenu($header['menu_id']);
$assert(count($headerItems) === 7, 'Seeded header menu has 7 items');
$assert(
    ($headerItems[0]['item_layout'] ?? '') === 'categories_mega'
    && ($headerItems[0]['target_type'] ?? '') === 'category'
    && ($headerItems[0]['target_value'] ?? '') === 'all'
    && ($headerItems[0]['descriptions'][1]['label'] ?? '') === 'Categories'
    && ($headerItems[0]['descriptions'][2]['label'] ?? '') === 'Categorías',
    'Header item 1 is categories_mega with EN/ES labels'
);

$footerItems = $repo->getRawItemsForMenu($footer['menu_id']);
$footerL1 = array_values(array_filter($footerItems, static fn(array $r): bool => (int)$r['parent_id'] === 0));
$assert(
    count($footerL1) === 3
    && $footerL1[0]['target_type'] === 'heading'
    && $footerL1[1]['target_type'] === 'heading'
    && $footerL1[2]['target_type'] === 'heading',
    'Seeded footer menu has 3 L1 heading columns'
);
$assert(count($footerItems) === 17, 'Seeded footer menu has 3 columns + 14 child links (17 items total, no duplicates)');

// -------------------------------------------------------------------------
// Part 1.4: test_repository_protects_system_menus
// -------------------------------------------------------------------------
$assert($repo->deleteMenu($header['menu_id']) === false, 'deleteMenu refuses to delete system header menu');
$assert($repo->deleteMenu($footer['menu_id']) === false, 'deleteMenu refuses to delete system footer menu');

$repo->updateMenu($header['menu_id'], ['slug' => 'hacked', 'title' => 'Main Header']);
$headerAfter = $repo->findById($header['menu_id']);
$assert(
    $headerAfter !== null && $headerAfter['slug'] === 'header' && $headerAfter['title'] === 'Main Header',
    'updateMenu preserves slug for system menu while updating title'
);

// Custom menu full CRUD + saveTree + delete
$customMeta = MenuSanitizer::sanitizeMenuMeta(
    ['title' => 'Promo Nav', 'slug' => 'personalizado-1', 'default_layout' => 'inline', 'status' => 1],
    ['navbar', 'footer_columns', 'list', 'inline']
);
$assert($customMeta['valid'] === true, 'sanitizeMenuMeta accepts valid custom menu metadata');
$customId = $repo->createMenu($customMeta['data']);
$assert($customId > 0, 'createMenu inserts custom menu');

$treeToSave = MenuSanitizer::sanitizeTree([
    [
        'target_type' => 'heading',
        'item_layout' => 'auto',
        'descriptions' => [1 => ['label' => 'Deals'], 2 => ['label' => 'Ofertas']],
        'children' => [
            [
                'target_type' => 'zc_page',
                'target_value' => 'specials',
                'item_layout' => 'link',
                'descriptions' => [1 => ['label' => 'All Specials'], 2 => ['label' => 'Todas las ofertas']],
            ],
        ],
    ],
], ['auto', 'link', 'dropdown', 'megamenu', 'categories_mega']);
$assert($treeToSave['valid'] === true, 'Custom menu tree passes sanitizer');
$repo->saveTree($customId, $treeToSave['items']);

$savedItems = $repo->getRawItemsForMenu($customId);
$assert(
    count($savedItems) === 2
    && $savedItems[0]['parent_id'] === 0
    && $savedItems[1]['parent_id'] === $savedItems[0]['item_id']
    && ($savedItems[1]['descriptions'][2]['label'] ?? '') === 'Todas las ofertas',
    'saveTree persists parent/child hierarchy and multi-language descriptions'
);

$assert($repo->updateMenu($customId, ['slug' => 'promo-2', 'title' => 'Promo 2']) === true, 'updateMenu updates custom menu');
$updatedCustom = $repo->findById($customId);
$assert($updatedCustom !== null && $updatedCustom['slug'] === 'promo-2', 'updateMenu changes slug for non-system menu');

$assert($repo->deleteMenu($customId) === true, 'deleteMenu deletes custom menu');
$assert($repo->findById($customId) === null && $repo->getRawItemsForMenu($customId) === [], 'Deleted custom menu and its items are removed');

$preWarn = $installer->runPreUninstall();
$assert(
    !empty($preWarn) && is_string($preWarn[0] ?? null) && str_contains($preWarn[0], WARNING_NARVIN_MENUS_UNINSTALL_DATA),
    'preUninstall returns HTML warning string containing WARNING_NARVIN_MENUS_UNINSTALL_DATA'
);
// Preserve narvin admin menu when sibling Narvin page remains registered, then remove when empty
$GLOBALS['registeredAdminPages']['toolsNarvinPageBuilder'] = [
    'pageKey' => 'toolsNarvinPageBuilder',
    'languageKey' => 'BOX_TOOLS_NARVIN_PAGE_BUILDER',
    'mainPage' => 'FILENAME_NARVIN_PAGE_BUILDER',
    'menuKey' => 'narvin',
    'displayOnMenu' => 'Y',
    'sortOrder' => 10,
];
$installer->runUninstall();
$assert(
    $db->menus === [] && $db->menuItems === [] && $db->menuItemDescriptions === []
    && !isset($GLOBALS['registeredAdminPages']['toolsNarvinMenus'])
    && isset($db->adminMenus['narvin']),
    'executeUninstall drops tables, deregisters toolsNarvinMenus, and keeps narvin menu when sibling pages remain'
);
unset($GLOBALS['registeredAdminPages']['toolsNarvinPageBuilder']);
$installer->runUninstall();
$assert(
    !isset($db->adminMenus['narvin']),
    'executeUninstall removes narvin admin menu when no narvin pages remain'
);

// -------------------------------------------------------------------------
// Part 2.1: test_layout_registry_supports_notifier_extension
// -------------------------------------------------------------------------
if (!class_exists(LayoutRegistry::class)) {
    $assert(false, 'LayoutRegistry class exists');
} else {
    LayoutRegistry::reset();
    $GLOBALS['zco_notifier']->resetListeners();
    $layoutObserver = new class {
        public function notify_notify_narvin_menus_register_layouts(
            mixed $class,
            string $eventID,
            mixed $param1,
            mixed &$registry
        ): void {
            if ($registry instanceof LayoutRegistry) {
                $registry->registerMenuLayout('footer_minimal', 'Footer Minimal', 'CustomTemplate');
                $registry->registerItemLayout('mega_icons', 'Mega with Icons', 'CustomTemplate');
            }
        }
    };
    $GLOBALS['zco_notifier']->attach($layoutObserver, ['NOTIFY_NARVIN_MENUS_REGISTER_LAYOUTS']);

    $registry = LayoutRegistry::getInstance();
    $menuLayouts = $registry->getMenuLayouts();
    $itemLayouts = $registry->getItemLayouts();
    $assert(
        $registry->hasMenuLayout('navbar')
        && $registry->hasMenuLayout('footer_columns')
        && $registry->hasMenuLayout('list')
        && $registry->hasMenuLayout('inline')
        && $registry->hasMenuLayout('footer_minimal')
        && ($menuLayouts['footer_minimal']['owner'] ?? '') === 'CustomTemplate',
        'LayoutRegistry returns built-in menu layouts plus notifier-registered footer_minimal'
    );
    $assert(
        isset($itemLayouts['auto'], $itemLayouts['link'], $itemLayouts['dropdown'], $itemLayouts['megamenu'], $itemLayouts['categories_mega'], $itemLayouts['mega_icons'])
        && ($itemLayouts['mega_icons']['label'] ?? '') === 'Mega with Icons',
        'LayoutRegistry returns built-in item layouts plus notifier-registered mega_icons'
    );
}

// -------------------------------------------------------------------------
// Part 2.2: test_tree_resolver_expands_categories_single_multi_all_with_batched_sql
// -------------------------------------------------------------------------
if (!class_exists(MenuTreeResolver::class)) {
    $assert(false, 'MenuTreeResolver class exists');
} else {
    $db2 = new queryFactory();
    $db2->categories = [
        ['categories_id' => 12, 'parent_id' => 0, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => 'cats/comp.jpg'],
        ['categories_id' => 15, 'parent_id' => 0, 'sort_order' => 2, 'categories_status' => 1, 'categories_image' => 'cats/phone.jpg'],
        ['categories_id' => 19, 'parent_id' => 0, 'sort_order' => 3, 'categories_status' => 0, 'categories_image' => 'cats/hidden.jpg'],
        ['categories_id' => 21, 'parent_id' => 12, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => ''],
        ['categories_id' => 22, 'parent_id' => 12, 'sort_order' => 2, 'categories_status' => 0, 'categories_image' => ''],
        ['categories_id' => 31, 'parent_id' => 21, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => ''],
    ];
    $db2->categoriesDescriptions = [
        ['categories_id' => 12, 'language_id' => 1, 'categories_name' => 'Computers'],
        ['categories_id' => 12, 'language_id' => 2, 'categories_name' => 'Ordenadores'],
        ['categories_id' => 15, 'language_id' => 1, 'categories_name' => 'Smartphones'],
        ['categories_id' => 15, 'language_id' => 2, 'categories_name' => 'Teléfonos'],
        ['categories_id' => 19, 'language_id' => 1, 'categories_name' => 'Inactive Root'],
        ['categories_id' => 21, 'language_id' => 1, 'categories_name' => 'Laptops'],
        ['categories_id' => 21, 'language_id' => 2, 'categories_name' => 'Portátiles'],
        ['categories_id' => 22, 'language_id' => 1, 'categories_name' => 'Inactive Child'],
        ['categories_id' => 31, 'language_id' => 1, 'categories_name' => 'Ultrabooks'],
    ];

    MenuRepository::resetCache();
    MenuTreeResolver::resetCache();
    $repo2 = new MenuRepository($db2);
    $resolver = new MenuTreeResolver($repo2, $db2);

    $catMenuId = $repo2->createMenu([
        'slug' => 'cat-test',
        'title' => 'Category Test',
        'default_layout' => 'navbar',
        'status' => 1,
    ]);
    $catTreeInput = MenuSanitizer::sanitizeTree([
        [
            'target_type' => 'category',
            'target_value' => 'all',
            'item_layout' => 'categories_mega',
            'config' => ['include_subcategories' => true, 'max_depth' => 3, 'show_images' => true, 'icon' => 'grid'],
            'descriptions' => [1 => ['label' => 'All Categories'], 2 => ['label' => 'Todas']],
        ],
        [
            'target_type' => 'category',
            'target_value' => '12,15,19',
            'item_layout' => 'auto',
            'config' => ['include_subcategories' => false, 'show_images' => false],
            'descriptions' => [1 => ['label' => '']],
        ],
        [
            'target_type' => 'category',
            'target_value' => '12',
            'item_layout' => 'auto',
            'config' => ['include_subcategories' => true, 'max_depth' => 2, 'show_images' => true],
            'descriptions' => [1 => ['label' => ''], 2 => ['label' => '']],
        ],
    ], ['auto', 'link', 'dropdown', 'megamenu', 'categories_mega']);
    $repo2->saveTree($catMenuId, $catTreeInput['items']);
    $catMenu = $repo2->findById($catMenuId);

    $resolvedCatsEn = $resolver->resolve($catMenu, 1);
    $resolvedCatsEs = $resolver->resolve($catMenu, 2);

    // Item 0: categories_mega wrapper 'All Categories' -> 2 active root categories (12, 15; 19 inactive excluded)
    $allWrapper = $resolvedCatsEn[0] ?? [];
    $assert(
        ($allWrapper['label'] ?? '') === 'All Categories'
        && count($allWrapper['children'] ?? []) === 2
        && ($allWrapper['children'][0]['label'] ?? '') === 'Computers'
        && count($allWrapper['children'][0]['children'] ?? []) === 1
        && ($allWrapper['children'][0]['children'][0]['label'] ?? '') === 'Laptops'
        && count($allWrapper['children'][0]['children'][0]['children'] ?? []) === 1
        && ($allWrapper['children'][0]['children'][0]['children'][0]['label'] ?? '') === 'Ultrabooks',
        'categories_mega with all expands active roots up to max_depth=3 and excludes inactive categories'
    );

    // Items 1 & 2: multi '12,15,19' expanded inline (2 active nodes: Computers, Smartphones)
    $assert(
        ($resolvedCatsEn[1]['label'] ?? '') === 'Computers'
        && ($resolvedCatsEn[2]['label'] ?? '') === 'Smartphones'
        && count($resolvedCatsEn[1]['children'] ?? []) === 0,
        'multi-ID category target expands active IDs inline and excludes inactive category 19'
    );

    // Item 3: single '12' with blank label, include_subcategories=true, max_depth=2
    $singleCatEn = $resolvedCatsEn[3] ?? [];
    $singleCatEs = $resolvedCatsEs[3] ?? [];
    $assert(
        ($singleCatEn['label'] ?? '') === 'Computers'
        && ($singleCatEs['label'] ?? '') === 'Ordenadores'
        && str_contains((string)($singleCatEn['url'] ?? ''), 'cPath=12')
        && count($singleCatEn['children'] ?? []) === 1
        && ($singleCatEn['children'][0]['label'] ?? '') === 'Laptops'
        && str_contains((string)($singleCatEn['children'][0]['url'] ?? ''), 'cPath=12_21')
        && count($singleCatEn['children'][0]['children'] ?? []) === 0,
        'single category with blank label resolves translated name and respects include_subcategories + max_depth=2'
    );
    $assert(
        $db2->categorySqlCount === 1,
        'category SQL executes at most once per request for a language (got ' . $db2->categorySqlCount . ')'
    );
}

// -------------------------------------------------------------------------
// Part 2.3: test_tree_resolver_visibility_language_fallback_and_active_branch
// -------------------------------------------------------------------------
if (class_exists(MenuTreeResolver::class)) {
    $db3 = new queryFactory();
    $db3->categories = [
        ['categories_id' => 12, 'parent_id' => 0, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => ''],
        ['categories_id' => 21, 'parent_id' => 12, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => ''],
    ];
    $db3->categoriesDescriptions = [
        ['categories_id' => 12, 'language_id' => 1, 'categories_name' => 'Computers'],
        ['categories_id' => 21, 'language_id' => 1, 'categories_name' => 'Laptops'],
    ];
    $db3->ezpages = [
        ['pages_id' => 7, 'alt_url' => '', 'alt_url_external' => '', 'page_open_new_window' => 1, 'toc_chapter' => 2, 'status_visible' => 1],
    ];
    $db3->ezpagesContent = [
        ['pages_id' => 7, 'languages_id' => 1, 'pages_title' => 'Warranty Policy'],
    ];
    $db3->pbLayouts = [
        ['layout_id' => 5, 'layout_key' => 'landing_promo', 'layout_type' => 'landing', 'title' => 'Summer Promo', 'slug' => 'summer-promo', 'template_key' => '', 'status' => 1],
    ];

    MenuRepository::resetCache();
    MenuTreeResolver::resetCache();
    $repo3 = new MenuRepository($db3);
    $resolver3 = new MenuTreeResolver($repo3, $db3);

    $visMenuId = $repo3->createMenu([
        'slug' => 'vis-active-test',
        'title' => 'Visibility & Active Test',
        'default_layout' => 'navbar',
        'status' => 1,
    ]);
    $visTreeInput = MenuSanitizer::sanitizeTree([
        [
            'target_type' => 'zc_page',
            'target_value' => 'login',
            'visibility' => 'guest',
            'descriptions' => [1 => ['label' => 'Sign In']], // Missing lang 2 -> fallback to lang 1
        ],
        [
            'target_type' => 'zc_page',
            'target_value' => 'account',
            'visibility' => 'logged_in',
            'descriptions' => [1 => ['label' => 'My Account'], 2 => ['label' => 'Mi cuenta']],
        ],
        [
            'target_type' => 'heading',
            'item_layout' => 'dropdown',
            'descriptions' => [1 => ['label' => 'Shop Section'], 2 => ['label' => '']],
            'children' => [
                [
                    'target_type' => 'category',
                    'target_value' => '12',
                    'config' => ['include_subcategories' => true, 'max_depth' => 2],
                    'descriptions' => [1 => ['label' => '']],
                ],
                [
                    'target_type' => 'ezpage',
                    'target_value' => '7',
                    'descriptions' => [1 => ['label' => '']],
                ],
                [
                    'target_type' => 'pb_page',
                    'target_value' => 'summer-promo',
                    'descriptions' => [1 => ['label' => '']],
                ],
                [
                    'target_type' => 'zc_page',
                    'target_value' => 'specials',
                    'descriptions' => [1 => ['label' => 'Specials']],
                ],
            ],
        ],
    ], ['auto', 'link', 'dropdown', 'megamenu', 'categories_mega']);
    $repo3->saveTree($visMenuId, $visTreeInput['items']);
    $visMenu = $repo3->findById($visMenuId);

    // Guest view in Spanish (lang 2), active cPath = 12_21
    $GLOBALS['mockLoggedIn'] = false;
    $GLOBALS['mockGuestCheckout'] = false;
    $guestEs = $resolver3->resolve($visMenu, 2, [
        'current_page_base' => 'index',
        'cPath' => '12_21',
    ]);
    $labelsGuest = array_map(static fn(array $n): string => $n['label'], $guestEs);
    $assert(
        in_array('Sign In', $labelsGuest, true) && !in_array('My Account', $labelsGuest, true) && !in_array('Mi cuenta', $labelsGuest, true),
        'Guest visitor sees guest-only item with secondary language fallback to default language, and excludes logged_in item'
    );

    // Active branch propagation for cPath=12_21
    $shopHeading = $guestEs[1] ?? [];
    $cat12Node = $shopHeading['children'][0] ?? [];
    $cat21Node = $cat12Node['children'][0] ?? [];
    $assert(
        ($shopHeading['is_active_branch'] ?? false) === true
        && ($cat12Node['is_active_branch'] ?? false) === true
        && ($cat12Node['is_active'] ?? false) === false
        && ($cat21Node['is_active'] ?? false) === true
        && ($cat21Node['is_active_branch'] ?? false) === true,
        'is_active and is_active_branch propagate up cPath=12_21 to parent category and heading'
    );

    // Logged-in (non-guest-checkout) view + ezpage active
    $GLOBALS['mockLoggedIn'] = true;
    $GLOBALS['mockGuestCheckout'] = false;
    $loggedEnEz = $resolver3->resolve($visMenu, 1, [
        'current_page_base' => 'page',
        'ezpage_id' => 7,
    ]);
    $labelsLogged = array_map(static fn(array $n): string => $n['label'], $loggedEnEz);
    $assert(
        !in_array('Sign In', $labelsLogged, true) && in_array('My Account', $labelsLogged, true),
        'Logged-in visitor sees logged_in item and excludes guest-only item'
    );
    $ezNode = $loggedEnEz[1]['children'][1] ?? [];
    $assert(
        ($ezNode['label'] ?? '') === 'Warranty Policy'
        && ($ezNode['open_new_tab'] ?? false) === true
        && str_contains((string)($ezNode['url'] ?? ''), 'id=7&chapter=2')
        && ($ezNode['is_active'] ?? false) === true
        && ($loggedEnEz[1]['is_active_branch'] ?? false) === true,
        'ezpage resolves title, chapter URL, open_new_tab, and active branch'
    );

    // Guest checkout counts as NOT logged in for visibility
    $GLOBALS['mockLoggedIn'] = true;
    $GLOBALS['mockGuestCheckout'] = true;
    $guestCheckout = $resolver3->resolve($visMenu, 1, ['current_page_base' => 'pb_page', 'pb_slug' => 'summer-promo']);
    $labelsCheckout = array_map(static fn(array $n): string => $n['label'], $guestCheckout);
    $pbNode = $guestCheckout[1]['children'][2] ?? [];
    $assert(
        in_array('Sign In', $labelsCheckout, true)
        && !in_array('My Account', $labelsCheckout, true)
        && ($pbNode['label'] ?? '') === 'Summer Promo'
        && ($pbNode['is_active'] ?? false) === true
        && ($guestCheckout[1]['is_active_branch'] ?? false) === true,
        'guest checkout sees guest items, and pb_page resolves landing title, URL, and active branch'
    );

    // zc_page active check
    $zcActive = $resolver3->resolve($visMenu, 1, ['current_page_base' => 'specials']);
    $zcNode = $zcActive[1]['children'][3] ?? [];
    $assert(
        ($zcNode['is_active'] ?? false) === true && ($zcActive[1]['is_active_branch'] ?? false) === true,
        'zc_page specials sets is_active and propagates is_active_branch'
    );
    $GLOBALS['mockLoggedIn'] = false;
    $GLOBALS['mockGuestCheckout'] = false;

    // EZ-Page alt_url starting with 'http' (internal page name e.g. http_status) + PB dieOnErrors save/restore
    $db3->ezpages[] = ['pages_id' => 8, 'alt_url' => 'http_status', 'alt_url_external' => '', 'page_open_new_window' => 0, 'toc_chapter' => 0, 'status_visible' => 1];
    $db3->ezpagesContent[] = ['pages_id' => 8, 'languages_id' => 1, 'pages_title' => 'HTTP Status Info'];
    MenuTreeResolver::resetCache();
    $db3->dieOnErrors = true;
    $db3->pbLayoutDieOnErrors = null;
    $altMenuId = $repo3->createMenu(['slug' => 'ez-pb-edge', 'title' => 'EZ PB Edge', 'default_layout' => 'list', 'status' => 1]);
    $repo3->saveTree($altMenuId, MenuSanitizer::sanitizeTree([
        ['target_type' => 'ezpage', 'target_value' => '8', 'descriptions' => [1 => ['label' => '']]],
        ['target_type' => 'pb_page', 'target_value' => 'summer-promo', 'descriptions' => [1 => ['label' => '']]],
    ], ['auto', 'link'])['items']);
    $altResolved = $resolver3->resolve($repo3->findById($altMenuId), 1, ['current_page_base' => 'index']);
    $assert(
        str_contains((string)($altResolved[0]['url'] ?? ''), 'main_page=http_status')
        && $db3->pbLayoutDieOnErrors === false
        && $db3->dieOnErrors === true,
        'MenuTreeResolver routes non-HTTP-scheme ezpage alt_url via zen_href_link and saves/restores dieOnErrors around fetchPbLandingsDataset'
    );
    $db3->dieOnErrors = false;
}

// -------------------------------------------------------------------------
// Part 2.4: test_renderer_falls_back_to_list_for_unknown_layout_and_uses_narvin_tokens
// -------------------------------------------------------------------------
if (!class_exists(MenuRenderer::class)) {
    $assert(false, 'MenuRenderer class exists');
} else {
    $db4 = new queryFactory();
    $db4->categories = [
        ['categories_id' => 10, 'parent_id' => 0, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => 'cats/audio.jpg'],
        ['categories_id' => 11, 'parent_id' => 10, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => ''],
    ];
    $db4->categoriesDescriptions = [
        ['categories_id' => 10, 'language_id' => 1, 'categories_name' => 'Audio'],
        ['categories_id' => 11, 'language_id' => 1, 'categories_name' => 'Headphones'],
    ];

    $installer4 = new class($db4, new MockErrorContainer()) extends ScriptedInstaller {
        public function runInstall(): mixed { return $this->executeInstall(); }
    };
    $installer4->runInstall();

    MenuRepository::resetCache();
    MenuTreeResolver::resetCache();
    LayoutRegistry::reset();
    $GLOBALS['zco_notifier']->resetListeners();

    $repo4 = new MenuRepository($db4);
    $resolver4 = new MenuTreeResolver($repo4, $db4);
    $renderer = new MenuRenderer($repo4, $resolver4, LayoutRegistry::getInstance());

    $missing = $renderer->render('does-not-exist');
    $assert($missing === null, 'MenuRenderer::render returns null for non-existent slug');

    $navRender = $renderer->render('header', 'navbar', ['language_id' => 1, 'current_page_base' => 'index']);
    $footerRender = $renderer->render('footer', 'footer_columns', ['language_id' => 1, 'current_page_base' => 'index']);
    $listRender = $renderer->render('header', 'list', ['language_id' => 1, 'current_page_base' => 'index']);
    $inlineRender = $renderer->render('header', 'inline', ['language_id' => 1, 'current_page_base' => 'index']);
    $fallbackRender = $renderer->render('header', 'nonexistent_layout', ['language_id' => 1, 'current_page_base' => 'index']);

    foreach ([
        'navbar' => $navRender,
        'footer_columns' => $footerRender,
        'list' => $listRender,
        'inline' => $inlineRender,
        'fallback' => $fallbackRender,
    ] as $label => $res) {
        $html = is_array($res) ? (string)($res['html'] ?? '') : '';
        $hasForbidden = preg_match('/--bs-|--cz-|btn-icon|\b(?:ci|bi|fa)-[a-z0-9_-]+|innerHTML|insertAdjacentHTML/i', $html) === 1;
        $assert(
            is_array($res) && $res['exists'] === true && $res['active'] === true && $html !== ''
            && str_contains($html, 'narvin-menus-') && !$hasForbidden,
            "Rendered {$label} view uses .narvin-menus-* classes and has zero forbidden Bootstrap/icon-font tokens"
        );
    }

    $assert(
        is_array($fallbackRender) && ($fallbackRender['layout'] ?? '') === 'list',
        'MenuRenderer falls back to list layout when requested layout is unknown'
    );

    // Static check on neutral CSS and JS files for forbidden tokens/APIs
    $cssPath = $pluginRoot . '/catalog/includes/templates/default/css/narvin_menus.css';
    $jsPath = $pluginRoot . '/catalog/includes/templates/default/jscript/narvin_menus.js';
    $cssContent = is_file($cssPath) ? (string)file_get_contents($cssPath) : '';
    $jsContent = is_file($jsPath) ? (string)file_get_contents($jsPath) : '';
    $assert(
        $cssContent !== '' && str_contains($cssContent, '--narvin-')
        && preg_match('/--bs-|--cz-|btn-icon/i', $cssContent) !== 1,
        'narvin_menus.css uses --narvin-* tokens and zero --bs- / --cz- / btn-icon'
    );
    $assert(
        $jsContent !== '' && str_contains($jsContent, 'data-narvin-menus-')
        && preg_match('/innerHTML|insertAdjacentHTML|\balert\s*\(|\bconfirm\s*\(/i', $jsContent) !== 1,
        'narvin_menus.js uses data-narvin-menus-* hooks and zero innerHTML/insertAdjacentHTML/alert/confirm'
    );

    // -------------------------------------------------------------------------
    // Part 2.5: Neutral view fixes (footer <a>/<button> nesting, unique mega IDs, parent URL & open_new_tab/badge_text)
    // -------------------------------------------------------------------------
    $edgeMenuId = $repo4->createMenu([
        'slug' => 'edge-views',
        'title' => 'Edge Views Menu',
        'default_layout' => 'navbar',
        'status' => 1,
    ]);
    $edgeTree = MenuSanitizer::sanitizeTree([
        [
            'target_type' => 'category',
            'target_value' => '10',
            'item_layout' => 'auto',
            'config' => ['include_subcategories' => true, 'max_depth' => 2, 'open_new_tab' => true],
            'descriptions' => [1 => ['label' => 'Audio', 'badge_text' => 'New']],
        ],
        [
            'target_type' => 'url',
            'target_value' => 'https://example.com/mega',
            'item_layout' => 'megamenu',
            'config' => ['open_new_tab' => true],
            'descriptions' => [1 => ['label' => 'Mega Root', 'badge_text' => 'TopBadge']],
            'children' => [
                [
                    'target_type' => 'url',
                    'target_value' => 'https://example.com/col1',
                    'config' => ['open_new_tab' => true],
                    'descriptions' => [1 => ['label' => 'Column One', 'badge_text' => 'Col1Badge']],
                    'children' => [
                        [
                            'target_type' => 'url',
                            'target_value' => 'https://example.com/col1-sub',
                            'config' => ['open_new_tab' => true],
                            'descriptions' => [1 => ['label' => 'Col1 Group', 'badge_text' => 'Sub1Badge']],
                            'children' => [
                                [
                                    'target_type' => 'url',
                                    'target_value' => '/leaf-1',
                                    'descriptions' => [1 => ['label' => 'Leaf 1']],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    'target_type' => 'url',
                    'target_value' => 'https://example.com/col2',
                    'config' => ['open_new_tab' => true],
                    'descriptions' => [1 => ['label' => 'Column Two', 'badge_text' => 'Col2Badge']],
                    'children' => [
                        [
                            'target_type' => 'url',
                            'target_value' => 'https://example.com/col2-sub',
                            'config' => ['open_new_tab' => true],
                            'descriptions' => [1 => ['label' => 'Col2 Group', 'badge_text' => 'Sub2Badge']],
                            'children' => [
                                [
                                    'target_type' => 'url',
                                    'target_value' => '/leaf-2',
                                    'descriptions' => [1 => ['label' => 'Leaf 2']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ],
        [
            'target_type' => 'url',
            'target_value' => '/standalone-footer-col',
            'descriptions' => [1 => ['label' => 'Childless Col', 'badge_text' => 'Solo']],
        ],
    ], ['auto', 'link', 'dropdown', 'megamenu', 'categories_mega']);
    $repo4->saveTree($edgeMenuId, $edgeTree['items']);

    $edgeNav = $renderer->render('edge-views', 'navbar', ['language_id' => 1, 'current_page_base' => 'index']);
    $edgeNavHtml = (string)($edgeNav['html'] ?? '');

    preg_match_all('/\bid="([^"]+)"/', $edgeNavHtml, $navIdMatches);
    $allNavIds = $navIdMatches[1] ?? [];
    $subIds = array_values(array_filter($allNavIds, static fn(string $id): bool => str_contains($id, '-sub-')));
    $assert(
        count($allNavIds) > 0 && count($allNavIds) === count(array_unique($allNavIds)) && count($subIds) >= 2,
        'Mega-menu renders unique DOM id attributes across multiple columns with 3rd-level nested submenus'
    );
    $assert(
        str_contains($edgeNavHtml, 'narvin-menus-panel-parent-link')
        && str_contains($edgeNavHtml, 'cPath=10')
        && str_contains($edgeNavHtml, 'https://example.com/mega')
        && preg_match('/<a\b[^>]*href="https:\/\/example\.com\/col1"[^>]*class="narvin-menus-mega-col-title"[^>]*target="_blank"[^>]*rel="noopener noreferrer"[^>]*>/s', $edgeNavHtml) === 1
        && str_contains($edgeNavHtml, 'Col1Badge')
        && preg_match('/<a\b[^>]*href="https:\/\/example\.com\/col1-sub"[^>]*class="narvin-menus-link narvin-menus-panel-parent-link"[^>]*target="_blank"[^>]*rel="noopener noreferrer"[^>]*>/s', $edgeNavHtml) === 1
        && str_contains($edgeNavHtml, 'Sub1Badge'),
        'Navbar renders accessible parent links for dropdown/mega items and preserves open_new_tab and badge_text on nested and column headers'
    );

    $edgeFooter = $renderer->render('edge-views', 'footer_columns', ['language_id' => 1, 'current_page_base' => 'index']);
    $edgeFooterHtml = (string)($edgeFooter['html'] ?? '');
    $hasAnchorInButton = preg_match('/<button\b[^>]*>(?:(?!<\/button>).)*<a\b/is', $edgeFooterHtml) === 1;
    $assert(
        !$hasAnchorInButton
        && preg_match('/<a\b[^>]*href="https:\/\/example\.com\/mega"[^>]*class="narvin-menus-footer-title-link"[^>]*target="_blank"[^>]*rel="noopener noreferrer"[^>]*>/s', $edgeFooterHtml) === 1
        && str_contains($edgeFooterHtml, 'TopBadge')
        && str_contains($edgeFooterHtml, '/standalone-footer-col')
        && substr_count($edgeFooterHtml, 'data-narvin-menus-toggle') === 2
        && substr_count($edgeFooterHtml, 'aria-controls=') === 2,
        'Footer columns never nest <a> inside <button>, preserve open_new_tab/badge_text, and omit toggle/aria-controls on childless columns'
    );

    $sanitizedIconSvg = MenuRenderer::renderIconSvg('grid', 'valid-cls " onclick="alert(1)');
    $assert(
        str_contains($sanitizedIconSvg, 'narvin-menus-icon valid-cls')
        && !str_contains($sanitizedIconSvg, 'onclick')
        && !str_contains($sanitizedIconSvg, 'alert(1)'),
        'MenuRenderer::renderIconSvg sanitizes $extraClass via MenuSanitizer::sanitizeCssClasses'
    );

    $navCssBlock = '';
    if (preg_match('/\.narvin-menus-nav-list\s*\{([^}]*)\}/s', $cssContent, $mCss)) {
        $navCssBlock = $mCss[1];
    }
    $assert(
        $navCssBlock !== ''
        && substr_count($navCssBlock, 'padding:') === 1
        && str_contains($cssContent, '.narvin-menus-navbar .narvin-menus-panel-parent-link')
        && preg_match('/\.narvin-menus-footer-trigger\s+\.narvin-menus-footer-title\s*\{\s*padding:\s*0\s*;/s', $cssContent) === 1,
        'narvin_menus.css removes duplicate padding in .narvin-menus-nav-list, raises panel-parent-link specificity, and resets footer-trigger title padding'
    );
}

// -------------------------------------------------------------------------
// Part 3.1: test_shortcode_expander_fast_path_and_html_skip_contexts (RF-1)
// -------------------------------------------------------------------------
if (!class_exists(ShortcodeExpander::class)) {
    $assert(false, 'ShortcodeExpander class exists');
} else {
    $db5 = new queryFactory();
    $installer5 = new class($db5, new MockErrorContainer()) extends ScriptedInstaller {
        public function runInstall(): mixed { return $this->executeInstall(); }
    };
    $installer5->runInstall();

    MenuRepository::resetCache();
    MenuTreeResolver::resetCache();
    LayoutRegistry::reset();
    $GLOBALS['zco_notifier']->resetListeners();
    $GLOBALS['db'] = $db5;

    $repo5 = new MenuRepository($db5);
    $resolver5 = new MenuTreeResolver($repo5, $db5);
    $renderer5 = new MenuRenderer($repo5, $resolver5, LayoutRegistry::getInstance());

    $plainHtml = '<div class="banner"><p>No shortcodes here</p></div>';
    $assert(
        ShortcodeExpander::expand($plainHtml, $renderer5) === $plainHtml,
        'ShortcodeExpander O(1) fast path returns HTML unchanged when [menu: is absent'
    );

    $mixedHtml = '<div class="banner">[menu:footer layout="inline"]</div>'
        . '<script>var x=\'[menu:header]\';</script>'
        . '<style>/*[menu:header]*/</style>'
        . '<textarea>[menu:header]</textarea>'
        . '<input value="[menu:header]">'
        . '<a title="[menu:header]">x</a>'
        . '<pre>[menu:header]</pre>'
        . '<code>[menu:header]</code>'
        . '<!-- [menu:header] -->'
        . '<div data-expr="2 > 1" title="[menu:header]">2 < 3 [menu:footer layout=\'inline\']</div>';

    $expanded = ShortcodeExpander::expand($mixedHtml, $renderer5, ['language_id' => 1, 'current_page_base' => 'index']);
    $assert(
        str_contains($expanded, 'data-narvin-menus-layout="inline"')
        && substr_count($expanded, 'data-narvin-menus-layout="inline"') === 2
        && str_contains($expanded, '<script>var x=\'[menu:header]\';</script>')
        && str_contains($expanded, '<style>/*[menu:header]*/</style>')
        && str_contains($expanded, '<textarea>[menu:header]</textarea>')
        && str_contains($expanded, '<input value="[menu:header]">')
        && str_contains($expanded, '<a title="[menu:header]">x</a>')
        && str_contains($expanded, '<pre>[menu:header]</pre>')
        && str_contains($expanded, '<code>[menu:header]</code>')
        && str_contains($expanded, '<!-- [menu:header] -->')
        && str_contains($expanded, 'title="[menu:header]"'),
        'ShortcodeExpander expands [menu:footer layout="inline"] in text nodes and leaves script/style/textarea/input/title/pre/code/comment untouched'
    );

    $malformedSkipHtml = '<pre><code>[menu:header]</pre><div>[menu:footer layout="inline"]</div>';
    $malformedSkipOut = ShortcodeExpander::expand($malformedSkipHtml, $renderer5, ['language_id' => 1, 'current_page_base' => 'index']);
    $assert(
        str_contains($malformedSkipOut, '<pre><code>[menu:header]</pre>')
        && str_contains($malformedSkipOut, 'data-narvin-menus-layout="inline"')
        && !str_contains($malformedSkipOut, '[menu:footer layout="inline"]'),
        'ShortcodeExpander unwinds unclosed inner skip tag when outer </pre> closes so trailing shortcodes still expand'
    );

    // ---------------------------------------------------------------------
    // Part 3.2: test_shortcode_expander_unknown_slug_and_recursion_guard (RF-3)
    // ---------------------------------------------------------------------
    $assert(ShortcodeExpander::MAX_RECURSION_DEPTH === 2, 'ShortcodeExpander::MAX_RECURSION_DEPTH is 2');

    $unknownOut = ShortcodeExpander::expand('<section>[menu:missing-slug]</section>', $renderer5);
    $assert($unknownOut === '<section></section>', 'ShortcodeExpander renders empty string for unknown slug');

    // Self-referential menu (label contains [menu:self-loop])
    $selfLoopId = $repo5->createMenu([
        'slug' => 'self-loop',
        'title' => 'Self Loop',
        'default_layout' => 'inline',
        'status' => 1,
    ]);
    $selfTree = MenuSanitizer::sanitizeTree([
        [
            'target_type' => 'url',
            'target_value' => '/self',
            'descriptions' => [1 => ['label' => 'Self [menu:self-loop]']],
        ],
    ], ['auto', 'link']);
    $repo5->saveTree($selfLoopId, $selfTree['items']);

    $selfOut = ShortcodeExpander::expand('<div>[menu:self-loop]</div>', $renderer5, ['language_id' => 1]);
    $assert(
        str_contains($selfOut, 'Self ') && !str_contains($selfOut, '[menu:self-loop]'),
        'ShortcodeExpander terminates self-referential menu expansion cleanly without leaking shortcode'
    );

    // 3-level nested chain: depth-a -> depth-b -> depth-c (should stop at MAX_RECURSION_DEPTH = 2)
    $depthCId = $repo5->createMenu(['slug' => 'depth-c', 'title' => 'Depth C', 'default_layout' => 'inline', 'status' => 1]);
    $repo5->saveTree($depthCId, MenuSanitizer::sanitizeTree([
        ['target_type' => 'url', 'target_value' => '/c', 'descriptions' => [1 => ['label' => 'DepthCLeaf']]],
    ], ['auto', 'link'])['items']);
    $depthBId = $repo5->createMenu(['slug' => 'depth-b', 'title' => 'Depth B', 'default_layout' => 'inline', 'status' => 1]);
    $repo5->saveTree($depthBId, MenuSanitizer::sanitizeTree([
        ['target_type' => 'url', 'target_value' => '/b', 'descriptions' => [1 => ['label' => 'DepthB [menu:depth-c]']]],
    ], ['auto', 'link'])['items']);
    $depthAId = $repo5->createMenu(['slug' => 'depth-a', 'title' => 'Depth A', 'default_layout' => 'inline', 'status' => 1]);
    $repo5->saveTree($depthAId, MenuSanitizer::sanitizeTree([
        ['target_type' => 'url', 'target_value' => '/a', 'descriptions' => [1 => ['label' => 'DepthA [menu:depth-b]']]],
    ], ['auto', 'link'])['items']);

    $chainOut = ShortcodeExpander::expand('<div>[menu:depth-a]</div>', $renderer5, ['language_id' => 1]);
    $assert(
        str_contains($chainOut, 'DepthA ')
        && str_contains($chainOut, 'DepthB ')
        && !str_contains($chainOut, 'DepthCLeaf')
        && !str_contains($chainOut, '[menu:depth-c]'),
        'ShortcodeExpander stops nested menu expansion cleanly at MAX_RECURSION_DEPTH = 2'
    );

    // ---------------------------------------------------------------------
    // Part 3.3: test_observer_notify_narvin_menu_render_distinguishes_disabled_system_menu (RF-2)
    // ---------------------------------------------------------------------
    if (!class_exists('zcObserverNarvinMenus')) {
        $assert(false, 'zcObserverNarvinMenus class exists');
    } else {
        $GLOBALS['zco_notifier']->resetListeners();
        $GLOBALS['linkedCatalogAssets'] = [];
        $GLOBALS['mockNarvinMenusInstalled'] = true;
        $observer = new zcObserverNarvinMenus();

        // Head assets hook
        $GLOBALS['zco_notifier']->notify('NOTIFY_HTML_HEAD_END', 'index');
        $assert(
            in_array('css:narvin_menus.css', $GLOBALS['linkedCatalogAssets'], true)
            && in_array('js:narvin_menus.js', $GLOBALS['linkedCatalogAssets'], true),
            'zcObserverNarvinMenus links narvin_menus.css and narvin_menus.js on NOTIFY_HTML_HEAD_END'
        );

        // Active header menu
        $slotActive = [];
        $GLOBALS['zco_notifier']->notify(
            'NOTIFY_NARVIN_MENU_RENDER',
            ['slug' => 'header', 'layout' => '', 'area' => 'header_main', 'current_page_base' => 'index'],
            $slotActive
        );
        $assert(
            isset($slotActive['narvin_menus']) && $slotActive['narvin_menus'] !== '' && str_contains($slotActive['narvin_menus'], 'narvin-menus-navbar'),
            'NOTIFY_NARVIN_MENU_RENDER sets non-empty HTML for active header menu'
        );

        // Disabled system header menu (status = 0) -> key MUST exist with ''
        $headerRow = $repo5->findBySlug('header');
        $repo5->updateMenu($headerRow['menu_id'], ['status' => 0]);
        $slotDisabled = [];
        $GLOBALS['zco_notifier']->notify(
            'NOTIFY_NARVIN_MENU_RENDER',
            ['slug' => 'header', 'layout' => '', 'area' => 'header_main', 'current_page_base' => 'index'],
            $slotDisabled
        );
        $assert(
            array_key_exists('narvin_menus', $slotDisabled) && $slotDisabled['narvin_menus'] === '',
            'NOTIFY_NARVIN_MENU_RENDER sets $slotItems["narvin_menus"] === "" when system menu header is disabled (RF-2)'
        );

        // Unknown slug -> $slotItems remains unmodified
        $slotUnknown = [];
        $GLOBALS['zco_notifier']->notify(
            'NOTIFY_NARVIN_MENU_RENDER',
            ['slug' => 'non-existent-slug', 'layout' => '', 'area' => 'header_main', 'current_page_base' => 'index'],
            $slotUnknown
        );
        $assert(
            $slotUnknown === [] && !array_key_exists('narvin_menus', $slotUnknown),
            'NOTIFY_NARVIN_MENU_RENDER leaves $slotItems untouched when slug does not exist'
        );

        // Body buffer shortcode expansion lifecycle
        ob_start();
        $GLOBALS['zco_notifier']->notify('NOTIFY_PAGE_BODY_BEGIN', 'index');
        echo '<div class="body-test">[menu:footer layout="inline"]<script>var x="[menu:footer]";</script></div>';
        $GLOBALS['zco_notifier']->notify('NOTIFY_FOOTER_END', 'index');
        $bodyOut = (string)ob_get_clean();
        $assert(
            str_contains($bodyOut, 'data-narvin-menus-layout="inline"')
            && str_contains($bodyOut, '<script>var x="[menu:footer]";</script>'),
            'zcObserverNarvinMenus buffers body between NOTIFY_PAGE_BODY_BEGIN and NOTIFY_FOOTER_END and expands shortcodes safely'
        );

        // Re-enable header for widget tests
        $repo5->updateMenu($headerRow['menu_id'], ['status' => 1]);
    }
}

// -------------------------------------------------------------------------
// Part 3.4: test_optional_menu_widget_registers_and_renders_via_pagebuilder
// -------------------------------------------------------------------------
$npbRoot = dirname(__DIR__) . '/custom/zc_plugins/NarvinPageBuilder/v0.1.0/catalog/includes/classes';
if (is_dir($npbRoot)) {
    foreach ([
        $npbRoot . '/Database/LayoutRepository.php',
        $npbRoot . '/Schema/HtmlSanitizer.php',
        $npbRoot . '/Schema/StyleSanitizer.php',
        $npbRoot . '/Schema/CssCompiler.php',
        $npbRoot . '/Schema/TreeSanitizer.php',
        $npbRoot . '/Widgets/WidgetInterface.php',
        $npbRoot . '/Widgets/AbstractWidget.php',
        $npbRoot . '/Widgets/Core/HeadingWidget.php',
        $npbRoot . '/Widgets/Core/TextWidget.php',
        $npbRoot . '/Widgets/Core/ImageWidget.php',
        $npbRoot . '/Widgets/Core/ButtonWidget.php',
        $npbRoot . '/Widgets/Core/HtmlWidget.php',
        $npbRoot . '/Widgets/Core/SpacerDividerWidget.php',
        $npbRoot . '/Widgets/Core/SliderWidget.php',
        $npbRoot . '/Widgets/Core/BannerCountdownWidget.php',
        $npbRoot . '/Widgets/Core/ProductGridWidget.php',
        $npbRoot . '/Widgets/Core/CategoryGridWidget.php',
        $npbRoot . '/Widgets/Core/GlobalTemplateWidget.php',
        $npbRoot . '/Widgets/WidgetRegistry.php',
        $npbRoot . '/Renderer/PageBuilderRenderer.php',
    ] as $pbFile) {
        if (is_file($pbFile)) {
            require_once $pbFile;
        }
    }
}

$widgetFile = $pluginRoot . '/catalog/includes/classes/Widgets/MenuWidget.php';
$widgetViewFile = $pluginRoot . '/catalog/includes/templates/default/templates/pagebuilder/widgets/narvin_menu.php';
$adminObserverFile = $pluginRoot . '/admin/includes/classes/observers/auto.NarvinMenusAdmin.php';

if (!is_file($widgetFile) || !is_file($widgetViewFile) || !is_file($adminObserverFile) || !class_exists('zcObserverNarvinMenus')) {
    $assert(false, 'MenuWidget, narvin_menu.php view, auto.NarvinMenus.php, and auto.NarvinMenusAdmin.php exist');
} else {
    \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::reset();
    $GLOBALS['zco_notifier']->resetListeners();
    $GLOBALS['mockNarvinMenusInstalled'] = true;
    new zcObserverNarvinMenus();

    $pbRegistry = \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::getInstance();
    $menuWidget = $pbRegistry->get('narvin_menu');
    $assert(
        $menuWidget instanceof \Zencart\Plugins\Catalog\NarvinMenus\Widgets\MenuWidget,
        'NOTIFY_NARVIN_PB_REGISTER_WIDGETS registers narvin_menu in WidgetRegistry'
    );

    if ($menuWidget !== null) {
        $schema = $menuWidget->getSchema();
        $schemaNames = array_column($schema, 'name');
        $menuSlugField = [];
        foreach ($schema as $field) {
            if (($field['name'] ?? '') === 'menu_slug') {
                $menuSlugField = $field;
                break;
            }
        }
        $menuSlugOptions = array_column($menuSlugField['options'] ?? [], 'value');
        $assert(
            in_array('menu_slug', $schemaNames, true)
            && in_array('layout', $schemaNames, true)
            && in_array('css_class', $schemaNames, true)
            && in_array('header', $menuSlugOptions, true)
            && in_array('footer', $menuSlugOptions, true),
            'MenuWidget schema exposes menu_slug (populated with active menus), layout, and css_class fields'
        );

        $pbRenderer = new \Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer\PageBuilderRenderer($db5);
        $pbHtml = $pbRenderer->renderTree([
            'version' => 1,
            'nodes' => [
                [
                    'id' => 'nm_node_1',
                    'node_type' => 'widget',
                    'widget_type' => 'narvin_menu',
                    'variant' => 'default',
                    'settings' => [
                        'menu_slug' => 'footer',
                        'layout' => 'inline',
                        'css_class' => 'pb-menu-extra',
                    ],
                ],
            ],
        ], ['language_id' => 1, 'current_page_base' => 'index', 'skip_style_tag' => true]);

        $hasForbiddenWidget = preg_match('/--bs-|--cz-|btn-icon|\b(?:ci|bi|fa)-[a-z0-9_-]+/i', $pbHtml) === 1;
        $assert(
            str_contains($pbHtml, 'npb-widget-narvin_menu')
            && str_contains($pbHtml, 'data-narvin-menus-layout="inline"')
            && str_contains($pbHtml, 'pb-menu-extra')
            && !$hasForbiddenWidget,
            'PageBuilderRenderer renders narvin_menu widget with neutral --narvin-*/.narvin-menus-* classes and zero forbidden tokens'
        );

        $emptyWidgetHtml = $menuWidget->render([
            'id' => 'nm_node_missing',
            'node_type' => 'widget',
            'widget_type' => 'narvin_menu',
            'settings' => ['menu_slug' => 'missing-slug', 'layout' => 'inline', 'css_class' => ''],
        ], ['language_id' => 1]);
        $assert($emptyWidgetHtml === '', 'MenuWidget::render returns empty string for non-existent/empty menu');

        $diagBeforeWidget = count($phpDiagnostics);
        $nonScalarSanitized = $menuWidget->sanitizeSettings([
            'menu_slug' => ['bad'],
            'layout' => ['bad'],
            'css_class' => ['bad'],
        ]);
        $nonScalarHtml = $menuWidget->render([
            'id' => 'nm_node_nonscalar',
            'node_type' => 'widget',
            'widget_type' => 'narvin_menu',
            'settings' => ['menu_slug' => ['bad'], 'layout' => ['bad'], 'css_class' => ['bad']],
        ], ['language_id' => 1]);
        $assert(
            $nonScalarSanitized === ['menu_slug' => '', 'layout' => '', 'css_class' => '']
            && $nonScalarHtml === ''
            && count($phpDiagnostics) === $diagBeforeWidget,
            'MenuWidget guards non-scalar menu_slug/layout inputs without PHP warnings'
        );
    }

    // Verify Admin observer registers narvin_menu under IS_ADMIN_FLAG = true
    $adminProbeCode = 'define("IS_ADMIN_FLAG", true); define("DB_PREFIX", ""); define("DIR_FS_CATALOG", ' . var_export(dirname(__DIR__) . '/zencart/', true) . ');'
        . ' $GLOBALS["zco_notifier"] = new class { public array $l = []; public function attach($o, $e){ foreach($e as $ev) $this->l[$ev][]=$o; } public function notify($ev, $p1=[], &$p2=null){ foreach($this->l[$ev]??[] as $o){ $m = "notify_" . strtolower($ev); if(method_exists($o, $m)) $o->$m($this, $ev, $p1, $p2); else $o->update($this, $ev, $p1, $p2); } } };'
        . ' class base { public function attach($o, $e){ $GLOBALS["zco_notifier"]->attach($o, $e); } }'
        . ' require_once ' . var_export($pluginRoot . '/database_tables.php', true) . ';'
        . ' require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Schema/MenuSanitizer.php', true) . ';'
        . ' require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Database/MenuRepository.php', true) . ';'
        . ' require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Renderer/LayoutRegistry.php', true) . ';'
        . ' require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Resolver/MenuTreeResolver.php', true) . ';'
        . ' require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Renderer/MenuRenderer.php', true) . ';'
        . ' require_once ' . var_export($npbRoot . '/Schema/HtmlSanitizer.php', true) . ';'
        . ' require_once ' . var_export($npbRoot . '/Widgets/WidgetInterface.php', true) . ';'
        . ' require_once ' . var_export($npbRoot . '/Widgets/AbstractWidget.php', true) . ';'
        . ' foreach (glob(' . var_export($npbRoot . '/Widgets/Core/*.php', true) . ') as $f) require_once $f;'
        . ' require_once ' . var_export($npbRoot . '/Widgets/WidgetRegistry.php', true) . ';'
        . ' require_once ' . var_export($adminObserverFile, true) . ';'
        . ' new zcObserverNarvinMenusAdmin();'
        . ' $reg = \Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry::getInstance();'
        . ' echo json_encode(["types" => array_column($reg->exportForEditor(), "type")]);';
    $adminProbeOut = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($adminProbeCode));
    $adminProbeData = is_string($adminProbeOut) ? json_decode($adminProbeOut, true) : null;
    $adminTypes = is_array($adminProbeData['types'] ?? null) ? $adminProbeData['types'] : [];
    $assert(
        in_array('narvin_menu', $adminTypes, true),
        'zcObserverNarvinMenusAdmin registers narvin_menu in WidgetRegistry under IS_ADMIN_FLAG = true'
    );
}

// -------------------------------------------------------------------------
// Part 4.1: test_ajax_fail_closed_without_auth_post_or_csrf
// -------------------------------------------------------------------------
$ajaxClassFile = $pluginRoot . '/catalog/includes/classes/ajax/zcAjaxNarvinMenus.php';
$sanitizerFile = $pluginRoot . '/admin/includes/extra_datafiles/narvin_menus_sanitizer.php';
$adminPageFile = $pluginRoot . '/admin/narvin_menus.php';
$adminCssFile = $pluginRoot . '/admin/includes/css/narvin_menus.css';
$adminJsFile = $pluginRoot . '/admin/includes/javascript/narvin_menus.js';

if (!is_file($ajaxClassFile)) {
    $assert(false, 'zcAjaxNarvinMenus.php exists');
} else {
    $runAjaxSubprocess = static function (array $envOverrides, string $bodyPhp) use ($pluginRoot, $ajaxClassFile): array {
        $bootstrapPrefix = <<<'PHP'
error_reporting(E_ALL);
define('DB_PREFIX', '');
define('DEFAULT_LANGUAGE', 'en');
define('FILENAME_DEFAULT', 'index');
define('FILENAME_EZPAGES', 'page');
define('TABLE_LANGUAGES', 'languages');
define('TABLE_CATEGORIES', 'categories');
define('TABLE_CATEGORIES_DESCRIPTION', 'categories_description');
define('TABLE_EZPAGES', 'ezpages');
define('TABLE_EZPAGES_CONTENT', 'ezpages_content');
define('TABLE_NARVIN_PB_LAYOUTS', 'narvin_pb_layouts');
define('TABLE_ADMIN_MENUS', 'admin_menus');
define('TABLE_ADMIN_PAGES', 'admin_pages');
class base { public function attach(object $o, array $e): void {} }
class MockResultSet implements IteratorAggregate {
    public bool $EOF; public array $fields = []; private int $index = 0;
    public function __construct(private array $rows = []) { $this->EOF = ($rows === []); if (!$this->EOF) $this->fields = $rows[0]; }
    public function MoveNext(): void { $this->index++; if ($this->index >= count($this->rows)) { $this->EOF = true; $this->fields = []; } else { $this->fields = $this->rows[$this->index]; } }
    public function getIterator(): Traversable { return new ArrayIterator($this->rows); }
}
class queryFactory {
    public int $error_number = 0; public string $error_text = ''; public bool $dieOnErrors = false;
    private int $nextMenuId = 1; private int $nextItemId = 1; private int $lastInsertId = 0;
    public array $languages = [['languages_id'=>1,'code'=>'en','name'=>'English','directory'=>'english','sort_order'=>1],['languages_id'=>2,'code'=>'es','name'=>'Español','directory'=>'spanish','sort_order'=>2]];
    public array $menus = []; public array $menuItems = []; public array $menuItemDescriptions = [];
    public array $categories = [['categories_id'=>12,'parent_id'=>0,'sort_order'=>1,'categories_status'=>1],['categories_id'=>21,'parent_id'=>12,'sort_order'=>1,'categories_status'=>1]];
    public array $categoriesDescriptions = [['categories_id'=>12,'language_id'=>1,'categories_name'=>'Computers'],['categories_id'=>21,'language_id'=>1,'categories_name'=>'Laptops']];
    public array $ezpages = [['pages_id'=>7,'toc_chapter'=>2,'status_visible'=>1]];
    public array $ezpagesContent = [['pages_id'=>7,'languages_id'=>1,'pages_title'=>'Warranty Policy']];
    public array $pbLayouts = [['layout_id'=>5,'layout_type'=>'landing','title'=>'Summer Promo','slug'=>'summer-promo','template_key'=>'','status'=>1]];
    public array $boundQueries = [];
    public function bindVars(string $sql, string $param, mixed $val, string $type): string {
        $this->boundQueries[] = $sql;
        if ($type === 'integer') return str_replace($param, (string)(int)$val, $sql);
        return str_replace($param, "'" . addslashes((string)$val) . "'", $sql);
    }
    public function insert_ID(): int { return $this->lastInsertId; }
    public function Execute(string $sql, int|string|bool|null $limit = null): MockResultSet {
        $s = trim($sql);
        if (preg_match('/\bFROM\s+' . preg_quote(TABLE_LANGUAGES, '/') . '\b/i', $s) === 1) {
            if (preg_match("/code\s*=\s*'([^']+)'/i", $s, $m)) {
                foreach ($this->languages as $l) if ($l['code'] === $m[1]) return new MockResultSet([$l]);
                return new MockResultSet([]);
            }
            return new MockResultSet($this->languages);
        }
        if (defined('TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS') && str_contains($s, TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS)) {
            if (stripos($s, 'SELECT') === 0 && preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                $mid = (int)$m[1]; $ids = [];
                foreach ($this->menuItems as $it) if ((int)$it['menu_id'] === $mid) $ids[(int)$it['item_id']] = true;
                return new MockResultSet(array_values(array_filter($this->menuItemDescriptions, fn($d)=>isset($ids[(int)$d['item_id']]))));
            }
            if (stripos($s, 'DELETE') === 0 && preg_match('/item_id\s+IN\s*\(([^)]+)\)/i', $s, $m)) {
                $ids = array_map('intval', explode(',', $m[1]));
                $this->menuItemDescriptions = array_values(array_filter($this->menuItemDescriptions, fn($d)=>!in_array((int)$d['item_id'], $ids, true)));
                return new MockResultSet([]);
            }
        }
        if (defined('TABLE_NARVIN_MENU_ITEMS') && str_contains($s, TABLE_NARVIN_MENU_ITEMS)) {
            if (stripos($s, 'SELECT') === 0 && preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                $mid = (int)$m[1];
                $rows = array_values(array_filter($this->menuItems, fn($i)=>(int)$i['menu_id'] === $mid));
                usort($rows, fn($a,$b)=>[(int)$a['parent_id'],(int)$a['sort_order'],(int)$a['item_id']]<=>[(int)$b['parent_id'],(int)$b['sort_order'],(int)$b['item_id']]);
                return new MockResultSet($rows);
            }
            if (stripos($s, 'DELETE') === 0 && preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                $mid = (int)$m[1];
                $this->menuItems = array_filter($this->menuItems, fn($i)=>(int)$i['menu_id'] !== $mid);
                return new MockResultSet([]);
            }
        }
        if (defined('TABLE_NARVIN_MENUS') && str_contains($s, TABLE_NARVIN_MENUS)) {
            if (stripos($s, 'SELECT') === 0) {
                if (preg_match("/slug\s*=\s*'([^']+)'/i", $s, $m)) {
                    foreach ($this->menus as $mn) if ($mn['slug'] === $m[1]) return new MockResultSet([$mn]);
                    return new MockResultSet([]);
                }
                if (preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                    $id = (int)$m[1];
                    return isset($this->menus[$id]) ? new MockResultSet([$this->menus[$id]]) : new MockResultSet([]);
                }
                $rows = array_values($this->menus);
                usort($rows, fn($a,$b)=>[(int)$b['is_system'],(string)$a['title'],(int)$a['menu_id']]<=>[(int)$a['is_system'],(string)$b['title'],(int)$b['menu_id']]);
                return new MockResultSet($rows);
            }
            if (stripos($s, 'DELETE') === 0 && preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                unset($this->menus[(int)$m[1]]);
                return new MockResultSet([]);
            }
        }
        if (str_contains($s, TABLE_CATEGORIES)) {
            $rows = [];
            foreach ($this->categories as $c) {
                foreach ($this->categoriesDescriptions as $cd) {
                    if ((int)$cd['categories_id'] === (int)$c['categories_id']) $rows[] = array_merge($c, $cd);
                }
            }
            return new MockResultSet($rows);
        }
        if (str_contains($s, TABLE_EZPAGES)) {
            $rows = [];
            foreach ($this->ezpages as $e) {
                foreach ($this->ezpagesContent as $ec) {
                    if ((int)$ec['pages_id'] === (int)$e['pages_id']) $rows[] = array_merge($e, $ec);
                }
            }
            return new MockResultSet($rows);
        }
        if (str_contains($s, TABLE_NARVIN_PB_LAYOUTS)) {
            return new MockResultSet($this->pbLayouts);
        }
        return new MockResultSet([]);
    }
    public function perform(string $table, array $data, string $action = 'INSERT', string $where = ''): void {
        $row = []; foreach ($data as $f) $row[$f['fieldName']] = $f['value'];
        if ($table === TABLE_NARVIN_MENUS) {
            if (strtoupper($action) === 'INSERT') { $id = $this->nextMenuId++; $this->lastInsertId = $id; $row['menu_id'] = $id; $this->menus[$id] = $row; }
            elseif (strtoupper($action) === 'UPDATE' && preg_match('/menu_id\s*=\s*(\d+)/i', $where, $m)) { $id = (int)$m[1]; if (isset($this->menus[$id])) $this->menus[$id] = array_merge($this->menus[$id], $row); }
        } elseif ($table === TABLE_NARVIN_MENU_ITEMS && strtoupper($action) === 'INSERT') {
            $id = $this->nextItemId++; $this->lastInsertId = $id; $row['item_id'] = $id; $this->menuItems[$id] = $row;
        } elseif ($table === TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS && strtoupper($action) === 'INSERT') {
            $this->menuItemDescriptions[] = $row;
        }
    }
}
PHP;
        $isAdminFlag = !empty($envOverrides['IS_ADMIN_FLAG']) ? 'true' : 'false';
        $isAjaxFlag = array_key_exists('IS_AJAX_REQUEST', $envOverrides) ? ($envOverrides['IS_AJAX_REQUEST'] ? 'true' : 'false') : 'true';
        $reqMethod = var_export($envOverrides['REQUEST_METHOD'] ?? 'POST', true);
        $adminIdExpr = array_key_exists('admin_id', $envOverrides) ? var_export($envOverrides['admin_id'], true) : '1';
        $csrfValid = !empty($envOverrides['csrf_valid']) ? 'true' : 'false';
        $isSuperuser = !empty($envOverrides['is_superuser']) ? 'true' : 'false';
        $checkPage = !empty($envOverrides['check_page']) ? 'true' : 'false';
        $pwdValid = array_key_exists('pwd_valid', $envOverrides) ? ($envOverrides['pwd_valid'] ? 'true' : 'false') : 'true';

        $code = $bootstrapPrefix
            . "define('IS_ADMIN_FLAG', {$isAdminFlag});\n"
            . "define('IS_AJAX_REQUEST', {$isAjaxFlag});\n"
            . "\$_SERVER['REQUEST_METHOD'] = {$reqMethod};\n"
            . "\$_SESSION = ['admin_id' => {$adminIdExpr}, 'languages_id' => 1];\n"
            . "function zen_request_has_valid_csrf_token(): bool { return {$csrfValid}; }\n"
            . "function zen_is_superuser(): bool { return {$isSuperuser}; }\n"
            . "function check_page(string \$page, array \$params): bool { return {$checkPage}; }\n"
            . "function zen_is_admin_password_session_valid(): bool { return {$pwdValid}; }\n"
            . 'require_once ' . var_export($pluginRoot . '/database_tables.php', true) . ";\n"
            . 'require_once ' . var_export($pluginRoot . '/filenames.php', true) . ";\n"
            . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Schema/MenuSanitizer.php', true) . ";\n"
            . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Database/MenuRepository.php', true) . ";\n"
            . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Renderer/LayoutRegistry.php', true) . ";\n"
            . 'require_once ' . var_export($ajaxClassFile, true) . ";\n"
            . "\$GLOBALS['db'] = new queryFactory();\n"
            . "register_shutdown_function(static function (): void { echo \"\\n__HTTP_CODE:\" . (int)http_response_code(); });\n"
            . $bodyPhp;

        $out = (string)shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1');
        $httpCode = 0;
        if (preg_match('/__HTTP_CODE:(\d+)/', $out, $m)) {
            $httpCode = (int)$m[1];
            $out = trim((string)preg_replace('/__HTTP_CODE:\d+/', '', $out));
        }
        return ['code' => $httpCode, 'raw' => $out, 'json' => json_decode($out, true)];
    };

    // Fail-closed matrix across all ALLOWED_METHODS
    $authScenarios = [
        'missing IS_ADMIN_FLAG' => ['IS_ADMIN_FLAG' => false, 'REQUEST_METHOD' => 'POST', 'admin_id' => 1, 'csrf_valid' => true, 'is_superuser' => true, 'check_page' => true],
        'missing admin_id' => ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'POST', 'admin_id' => 0, 'csrf_valid' => true, 'is_superuser' => true, 'check_page' => true],
        'GET method' => ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'GET', 'admin_id' => 1, 'csrf_valid' => true, 'is_superuser' => true, 'check_page' => true],
        'invalid CSRF token' => ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'POST', 'admin_id' => 1, 'csrf_valid' => false, 'is_superuser' => true, 'check_page' => true],
        'unauthorized admin user' => ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'POST', 'admin_id' => 1, 'csrf_valid' => true, 'is_superuser' => false, 'check_page' => false],
        'invalid admin password session' => ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'POST', 'admin_id' => 1, 'csrf_valid' => true, 'is_superuser' => true, 'check_page' => true, 'pwd_valid' => false],
    ];

    foreach ($authScenarios as $scenarioLabel => $env) {
        $res = $runAjaxSubprocess($env, '$ajax = new zcAjaxNarvinMenus(); echo json_encode($ajax->listMenus());');
        $assert(
            $res['code'] === 403 && is_array($res['json']) && ($res['json']['ok'] ?? true) === false,
            "zcAjaxNarvinMenus fails closed with HTTP 403 JSON on {$scenarioLabel}"
        );
    }

    // Also verify every method in ALLOWED_METHODS enforces assertAdminAuthorized()
    $methodsCheck = $runAjaxSubprocess(
        ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'POST', 'admin_id' => 1, 'csrf_valid' => true, 'is_superuser' => false, 'check_page' => false],
        '$ref = new ReflectionClass(zcAjaxNarvinMenus::class); $expected = ["listMenus","getMenu","saveMenu","deleteMenu","saveTree","getPickerData"]; echo json_encode(["allowed" => zcAjaxNarvinMenus::ALLOWED_METHODS === $expected]);'
    );
    $assert(
        is_array($methodsCheck['json']) && ($methodsCheck['json']['allowed'] ?? false) === true,
        'zcAjaxNarvinMenus::ALLOWED_METHODS matches exact 6-method contract'
    );

    foreach (['getMenu', 'saveMenu', 'deleteMenu', 'saveTree', 'getPickerData'] as $guardedMethod) {
        $res = $runAjaxSubprocess(
            ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'POST', 'admin_id' => 1, 'csrf_valid' => false, 'is_superuser' => true, 'check_page' => true],
            '$ajax = new zcAjaxNarvinMenus(); echo json_encode($ajax->' . $guardedMethod . '());'
        );
        $assert(
            $res['code'] === 403 && is_array($res['json']) && ($res['json']['ok'] ?? true) === false,
            "zcAjaxNarvinMenus::{$guardedMethod} rejects invalid CSRF with HTTP 403"
        );
    }

    // ---------------------------------------------------------------------
    // Part 4.2: test_ajax_save_menu_save_tree_and_system_menu_protection
    // ---------------------------------------------------------------------
    $functionalBody = <<<'PHP'
$db = $GLOBALS['db'];
$now = date('Y-m-d H:i:s');
$repo = new \Zencart\Plugins\Catalog\NarvinMenus\Database\MenuRepository($db);
$headerId = $repo->createMenu(['slug' => 'header', 'title' => 'Header Navigation', 'default_layout' => 'navbar', 'is_system' => 1, 'status' => 1]);
$footerId = $repo->createMenu(['slug' => 'footer', 'title' => 'Footer Navigation', 'default_layout' => 'footer_columns', 'is_system' => 1, 'status' => 1]);

$ajax = new zcAjaxNarvinMenus();

$listRes = $ajax->listMenus();

// Attempt to delete system header & footer menus -> rejected
$_POST = ['menu_id' => (string)$headerId];
$delHeader = $ajax->deleteMenu();
$_POST = ['menu_id' => (string)$footerId];
$delFooter = $ajax->deleteMenu();

// Attempt to rename system header & footer slugs -> rejected
$_POST = ['menu_id' => (string)$headerId, 'slug' => 'renamed-header', 'title' => 'Header Navigation', 'default_layout' => 'navbar', 'status' => '1'];
$renHeader = $ajax->saveMenu();
$_POST = ['menu_id' => (string)$footerId, 'slug' => 'renamed-footer', 'title' => 'Footer Navigation', 'default_layout' => 'footer_columns', 'status' => '1'];
$renFooter = $ajax->saveMenu();

// Update system header title without changing slug -> allowed
$_POST = ['menu_id' => (string)$headerId, 'slug' => 'header', 'title' => 'Main Header', 'default_layout' => 'navbar', 'status' => '1'];
$updHeader = $ajax->saveMenu();

// Create custom menu
$_POST = ['menu_id' => '0', 'slug' => 'promo-nav', 'title' => 'Promo Nav', 'default_layout' => 'inline', 'status' => '1'];
$createCustom = $ajax->saveMenu();
$customId = (int)($createCustom['menu']['menu_id'] ?? 0);

// Reject duplicate slug
$_POST = ['menu_id' => '0', 'slug' => 'promo-nav', 'title' => 'Duplicate', 'default_layout' => 'list', 'status' => '1'];
$dupCustom = $ajax->saveMenu();

// saveTree with multi-language descriptions, category config, and visibility
$treePayload = [
    [
        'target_type' => 'category',
        'target_value' => 'all',
        'item_layout' => 'categories_mega',
        'visibility' => 'all',
        'config' => ['include_subcategories' => true, 'max_depth' => 3, 'show_images' => true, 'max_items' => 10, 'icon' => 'grid'],
        'descriptions' => [1 => ['label' => 'Shop Categories', 'badge_text' => 'Hot'], 2 => ['label' => 'Categorías', 'badge_text' => 'Nuevo']],
    ],
    [
        'target_type' => 'zc_page',
        'target_value' => 'account',
        'item_layout' => 'link',
        'visibility' => 'logged_in',
        'descriptions' => [1 => ['label' => 'Account'], 2 => ['label' => 'Mi cuenta']],
    ],
];
$_POST = ['menu_id' => (string)$customId, 'nm_tree_json' => json_encode($treePayload)];
$saveTreeRes = $ajax->saveTree();

// Reject unsafe javascript: URL in saveTree
$_POST = ['menu_id' => (string)$customId, 'nm_tree_json' => json_encode([['target_type' => 'url', 'target_value' => 'javascript:alert(1)', 'descriptions' => [1 => ['label' => 'XSS']]]])];
$badUrlTree = $ajax->saveTree();

// getMenu
$_POST = ['menu_id' => (string)$customId];
$getCustom = $ajax->getMenu();

// getPickerData
$_POST = ['language_id' => '1'];
$picker = $ajax->getPickerData();

// delete custom menu
$_POST = ['menu_id' => (string)$customId];
$delCustom = $ajax->deleteMenu();

echo json_encode([
    'listRes' => $listRes,
    'delHeader' => $delHeader,
    'delFooter' => $delFooter,
    'renHeader' => $renHeader,
    'renFooter' => $renFooter,
    'updHeader' => $updHeader,
    'createCustom' => $createCustom,
    'dupCustom' => $dupCustom,
    'saveTreeRes' => $saveTreeRes,
    'badUrlTree' => $badUrlTree,
    'getCustom' => $getCustom,
    'picker' => $picker,
    'delCustom' => $delCustom,
    'boundQueryCount' => count($db->boundQueries),
]);
PHP;

    $funcRun = $runAjaxSubprocess(
        ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'POST', 'admin_id' => 1, 'csrf_valid' => true, 'is_superuser' => false, 'check_page' => true],
        $functionalBody
    );
    $fx = $funcRun['json'];
    $assert(is_array($fx), 'zcAjaxNarvinMenus functional suite returned valid JSON');
    if (is_array($fx)) {
        $assert(
            ($fx['listRes']['ok'] ?? false) === true && count($fx['listRes']['menus'] ?? []) === 2 && !empty($fx['listRes']['layouts']['menu']) && !empty($fx['listRes']['layouts']['item']),
            'listMenus returns seeded menus and LayoutRegistry menu/item layouts'
        );
        $assert(
            ($fx['delHeader']['ok'] ?? true) === false && ($fx['delFooter']['ok'] ?? true) === false,
            'deleteMenu rejects deleting system header and footer menus'
        );
        $assert(
            ($fx['renHeader']['ok'] ?? true) === false && ($fx['renFooter']['ok'] ?? true) === false,
            'saveMenu rejects renaming system header and footer slugs'
        );
        $assert(
            ($fx['updHeader']['ok'] ?? false) === true && ($fx['updHeader']['menu']['slug'] ?? '') === 'header' && ($fx['updHeader']['menu']['title'] ?? '') === 'Main Header',
            'saveMenu allows updating system menu title while keeping slug protected'
        );
        $assert(
            ($fx['createCustom']['ok'] ?? false) === true && ($fx['createCustom']['menu']['slug'] ?? '') === 'promo-nav' && ($fx['dupCustom']['ok'] ?? true) === false,
            'saveMenu creates custom menu and rejects duplicate slug'
        );
        $assert(
            ($fx['saveTreeRes']['ok'] ?? false) === true
            && ($fx['badUrlTree']['ok'] ?? true) === false
            && ($fx['getCustom']['ok'] ?? false) === true
            && count($fx['getCustom']['tree'] ?? []) === 2
            && ($fx['getCustom']['tree'][0]['descriptions'][2]['label'] ?? '') === 'Categorías'
            && ($fx['getCustom']['tree'][0]['config']['max_depth'] ?? 0) === 3
            && ($fx['getCustom']['tree'][1]['visibility'] ?? '') === 'logged_in',
            'saveTree persists EN/ES descriptions, category config, and visibility while rejecting unsafe URLs'
        );
        $assert(
            ($fx['picker']['ok'] ?? false) === true
            && !empty($fx['picker']['zc_pages'])
            && count($fx['picker']['categories'] ?? []) === 2
            && ($fx['picker']['ezpages'][0]['title'] ?? '') === 'Warranty Policy'
            && ($fx['picker']['pb_pages'][0]['slug'] ?? '') === 'summer-promo'
            && ($fx['boundQueryCount'] ?? 0) >= 3,
            'getPickerData returns ZC pages, categories, EZ-Pages, and PageBuilder landings using bound queries'
        );
        $assert(
            ($fx['delCustom']['ok'] ?? false) === true,
            'deleteMenu deletes non-system custom menu'
        );
    }

    // Spanish Admin catalog language loading (listMenus + TEXT_NARVIN_MENUS_WIDGET_TITLE)
    $esRun = $runAjaxSubprocess(
        ['IS_ADMIN_FLAG' => true, 'REQUEST_METHOD' => 'POST', 'admin_id' => 1, 'csrf_valid' => true, 'is_superuser' => true, 'check_page' => true],
        <<<'PHP'
$_SESSION['language'] = 'spanish';
\Zencart\Plugins\Catalog\NarvinMenus\Renderer\LayoutRegistry::reset();
$ajax = new zcAjaxNarvinMenus();
$res = $ajax->listMenus();
echo json_encode([
    'listMenus' => $res,
    'widgetTitle' => defined('TEXT_NARVIN_MENUS_WIDGET_TITLE') ? TEXT_NARVIN_MENUS_WIDGET_TITLE : null,
]);
PHP
    );
    $esJson = $esRun['json'];
    $esMenuLabels = is_array($esJson['listMenus']['layouts']['menu'] ?? null)
        ? array_column($esJson['listMenus']['layouts']['menu'], 'label', 'key')
        : [];
    $esItemLabels = is_array($esJson['listMenus']['layouts']['item'] ?? null)
        ? array_column($esJson['listMenus']['layouts']['item'], 'label', 'key')
        : [];
    $assert(
        ($esMenuLabels['navbar'] ?? '') === 'Barra de navegación'
        && ($esMenuLabels['footer_columns'] ?? '') === 'Columnas de pie de página'
        && ($esItemLabels['categories_mega'] ?? '') === 'Megamenú de categorías'
        && ($esJson['widgetTitle'] ?? '') === 'Menú de navegación',
        'Spanish Admin session loads Spanish catalog extra_definitions layout labels and widget title via zcAjaxNarvinMenus::listMenus()'
    );

    $enCatalogLang = require $pluginRoot . '/catalog/includes/languages/english/extra_definitions/lang.narvin_menus.php';
    $esCatalogLang = require $pluginRoot . '/catalog/includes/languages/spanish/extra_definitions/lang.narvin_menus.php';
    $adminPageSrc = (string)file_get_contents($adminPageFile);
    $assert(
        ($enCatalogLang['TEXT_NARVIN_MENUS_WIDGET_TITLE'] ?? '') === 'Navigation Menu'
        && ($esCatalogLang['TEXT_NARVIN_MENUS_WIDGET_TITLE'] ?? '') === 'Menú de navegación'
        && str_contains($adminPageSrc, 'array_merge('),
        'EN/ES catalog extra_definitions define TEXT_NARVIN_MENUS_WIDGET_TITLE and admin/narvin_menus.php merges active language before define()'
    );
}

// -------------------------------------------------------------------------
// Part 4.3: test_admin_js_zero_unsafe_dom_sinks
// -------------------------------------------------------------------------
$catalogJsFile = $pluginRoot . '/catalog/includes/templates/default/jscript/narvin_menus.js';
$unsafePattern = '/innerHTML|outerHTML|insertAdjacentHTML|document\.write|\balert\s*\(|\bconfirm\s*\(|\bprompt\s*\(/i';
foreach (['admin' => $adminJsFile, 'catalog' => $catalogJsFile] as $jsLabel => $jsPath) {
    $exists = is_file($jsPath);
    $content = $exists ? (string)file_get_contents($jsPath) : '';
    $assert(
        $exists && $content !== '' && preg_match($unsafePattern, $content) !== 1,
        "{$jsLabel} narvin_menus.js exists and has zero innerHTML/outerHTML/insertAdjacentHTML/document.write/alert/confirm/prompt"
    );
}

$sanitizerContent = is_file($sanitizerFile) ? (string)file_get_contents($sanitizerFile) : '';
$assert(
    $sanitizerContent !== ''
    && str_contains($sanitizerContent, "'nm_tree_json'")
    && str_contains($sanitizerContent, "'NULL_ACTION'")
    && str_contains($sanitizerContent, "'ajax'")
    && str_contains($sanitizerContent, "'narvin_menus'"),
    'narvin_menus_sanitizer.php registers AdminRequestSanitizer NULL_ACTION strictly for nm_tree_json on ajax/narvin_menus'
);

$adminPageContent = is_file($adminPageFile) ? (string)file_get_contents($adminPageFile) : '';
$assert(
    $adminPageContent !== ''
    && str_contains($adminPageContent, 'nm-bootstrap-data')
    && str_contains($adminPageContent, 'JSON_HEX_TAG')
    && str_contains($adminPageContent, 'zen_output_string_protected(')
    && str_contains($adminPageContent, '<dialog'),
    'admin/narvin_menus.php outputs hardened nm-bootstrap-data JSON, escapes HTML via zen_output_string_protected, and uses native <dialog>'
);

$langFiles = [
    $pluginRoot . '/admin/includes/languages/english/extra_definitions/lang.narvin_menus.php',
    $pluginRoot . '/admin/includes/languages/spanish/extra_definitions/lang.narvin_menus.php',
    $pluginRoot . '/admin/includes/languages/english/lang.narvin_menus.php',
    $pluginRoot . '/admin/includes/languages/spanish/lang.narvin_menus.php',
];
$allLangsOk = true;
foreach ($langFiles as $lf) {
    if (!is_file($lf)) {
        $allLangsOk = false;
        break;
    }
    $loaded = require $lf;
    if (!is_array($loaded) || $loaded === []) {
        $allLangsOk = false;
        break;
    }
}
$assert($allLangsOk, 'All EN/ES admin extra_definitions and page language files exist and return non-empty translation arrays');

$adminJsSrc = is_file($adminJsFile) ? (string)file_get_contents($adminJsFile) : '';
$assert(
    preg_match("/function\s+populatePages\b.*?value:\s*''\s*,\s*textContent:\s*'--'.*?pageSelect\.value\s*=\s*''/s", $adminJsSrc) === 1
    && preg_match("/pageSelect\.addEventListener\(\s*'change'\s*,.*?pageSelect\.value\s*!==\s*''/s", $adminJsSrc) === 1
    && preg_match("/selectMenu\(\s*Number\(\s*savedMenu\.menu_id\s*\)\s*,\s*false\s*\)/s", $adminJsSrc) === 1,
    'Admin JS zc_page picker uses placeholder option, guards empty change selection, and checks dirty state before switching to newly created menu'
);

// -------------------------------------------------------------------------
// Part 5: Cartzilla8Template Menu Overrides & Header/Footer Integration
// -------------------------------------------------------------------------
$cz8Root = dirname(__DIR__) . '/custom/zc_plugins/Cartzilla8Template/v0.1.0';
$cz8TplDir = $cz8Root . '/catalog/includes/templates/cartzilla8';
$cz8MenuFiles = [
    'navbar' => $cz8TplDir . '/templates/menus/tpl_narvin_menus_navbar.php',
    'footer_columns' => $cz8TplDir . '/templates/menus/tpl_narvin_menus_footer_columns.php',
    'list' => $cz8TplDir . '/templates/menus/tpl_narvin_menus_list.php',
    'inline' => $cz8TplDir . '/templates/menus/tpl_narvin_menus_inline.php',
];

$allCz8MenuFilesExist = true;
foreach ($cz8MenuFiles as $layoutKey => $filePath) {
    if (!is_file($filePath)) {
        $allCz8MenuFilesExist = false;
        $assert(false, "Cartzilla8 override tpl_narvin_menus_{$layoutKey}.php exists");
    } else {
        $assert(true, "Cartzilla8 override tpl_narvin_menus_{$layoutKey}.php exists");
    }
}

$runCz8Subprocess = static function (string $bodyPhp) use ($pluginRoot, $cz8Root, $cz8TplDir): array {
    $code = <<<'PHP'
namespace Zencart\ResourceLoaders {
    class TemplateResolver
    {
        public function getTemplateInheritanceChain(string $templateKey): array
        {
            return $templateKey === 'cartzilla8' ? ['cartzilla8', 'template_default'] : [$templateKey];
        }

        public function getTemplateFilesystemPath(string $templateKey): ?string
        {
            if ($templateKey === 'cartzilla8') {
                return CZ8_TPL_FS_PATH;
            }
            return null;
        }
    }
}

namespace {
    error_reporting(E_ALL);
    $GLOBALS['__cz8_diagnostics'] = [];
    set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
        $GLOBALS['__cz8_diagnostics'][] = sprintf('[%d] %s (%s:%d)', $severity, $message, basename($file), $line);
        return true;
    });

    define('IS_ADMIN_FLAG', false);
    define('IS_AJAX_REQUEST', false);
    define('DB_PREFIX', '');
    define('DEFAULT_LANGUAGE', 'en');
    define('DIR_FS_CATALOG', dirname(CZ8_TPL_FS_PATH, 8) . '/zencart/');
    define('DIR_WS_CATALOG', '/');
    define('DIR_WS_IMAGES', 'images/');
    define('DIR_WS_TEMPLATE', 'includes/templates/cartzilla8/');
    define('CHARSET', 'utf-8');

    define('FILENAME_DEFAULT', 'index');
    define('FILENAME_EZPAGES', 'page');
    define('FILENAME_SEARCH_RESULT', 'search_result');
    define('FILENAME_ACCOUNT', 'account');
    define('FILENAME_ACCOUNT_HISTORY', 'account_history');
    define('FILENAME_LOGOFF', 'logoff');
    define('FILENAME_LOGIN', 'login');
    define('FILENAME_SHOPPING_CART', 'shopping_cart');
    define('FILENAME_CHECKOUT_SHIPPING', 'checkout_shipping');
    define('FILENAME_PRODUCTS_NEW', 'products_new');
    define('FILENAME_SPECIALS', 'specials');
    define('FILENAME_FEATURED_PRODUCTS', 'featured_products');
    define('FILENAME_PRODUCTS_ALL', 'products_all');
    define('FILENAME_CONTACT_US', 'contact_us');
    define('FILENAME_SHIPPING', 'shippinginfo');
    define('FILENAME_PRIVACY', 'privacy');
    define('FILENAME_CONDITIONS', 'conditions');
    define('FILENAME_SITE_MAP', 'site_map');

    define('TABLE_LANGUAGES', 'languages');
    define('TABLE_CONFIGURATION', 'configuration');
    define('TABLE_CONFIGURATION_GROUP', 'configuration_group');
    define('TABLE_PLUGIN_CONTROL', 'plugin_control');
    define('TABLE_CATEGORIES', 'categories');
    define('TABLE_CATEGORIES_DESCRIPTION', 'categories_description');
    define('TABLE_EZPAGES', 'ezpages');
    define('TABLE_EZPAGES_CONTENT', 'ezpages_content');
    define('TABLE_NARVIN_PB_LAYOUTS', 'narvin_pb_layouts');

    function zen_output_string_protected(?string $string): string
    {
        return htmlspecialchars((string)$string, ENT_COMPAT, 'UTF-8', false);
    }

    function zen_href_link(
        string $page = '',
        string $parameters = '',
        string $connection = 'NONSSL',
        bool $add_session_id = true,
        bool $search_engine_safe = true,
        bool $static = false,
        bool $use_dir_ws_catalog = true
    ): string {
        $url = 'index.php?main_page=' . rawurlencode($page);
        $params = ltrim($parameters, '?&');
        if ($params !== '') {
            $url .= '&amp;' . str_replace('&', '&amp;', $params);
        }
        return $url;
    }

    function zen_config(string $key, mixed $default = ''): mixed
    {
        return match ($key) {
            'STORE_NAME' => 'Narvin Test Store',
            'STORE_STATUS' => '0',
            default => $default,
        };
    }

    $GLOBALS['mockLoggedIn'] = false;
    $GLOBALS['mockGuestCheckout'] = false;
    function zen_is_logged_in(): bool { return !empty($GLOBALS['mockLoggedIn']); }
    function zen_in_guest_checkout(): bool { return !empty($GLOBALS['mockGuestCheckout']); }
    function zen_register_admin_page(string $a, string $b, string $c, string $d, string $e, string $f, int $g): void {}
    function zen_deregister_admin_pages(array $a): void {}

    class MockResultSet implements IteratorAggregate
    {
        public bool $EOF;
        public array $fields = [];
        private int $index = 0;
        public function __construct(private array $rows = [])
        {
            $this->EOF = ($rows === []);
            if (!$this->EOF) $this->fields = $rows[0];
        }
        public function MoveNext(): void
        {
            $this->index++;
            if ($this->index >= count($this->rows)) { $this->EOF = true; $this->fields = []; }
            else { $this->fields = $this->rows[$this->index]; }
        }
        public function getIterator(): Traversable { return new ArrayIterator($this->rows); }
    }

    class queryFactory
    {
        public int $error_number = 0;
        public string $error_text = '';
        public bool $dieOnErrors = false;
        private int $nextMenuId = 1;
        private int $nextItemId = 1;
        private int $lastInsertId = 0;
        public array $languages = [
            ['languages_id' => 1, 'code' => 'en', 'name' => 'English', 'directory' => 'english', 'sort_order' => 1],
            ['languages_id' => 2, 'code' => 'es', 'name' => 'Español', 'directory' => 'spanish', 'sort_order' => 2],
        ];
        public array $menus = [];
        public array $menuItems = [];
        public array $menuItemDescriptions = [];
        public array $categories = [
            ['categories_id' => 12, 'parent_id' => 0, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => 'cats/comp.jpg'],
            ['categories_id' => 15, 'parent_id' => 0, 'sort_order' => 2, 'categories_status' => 1, 'categories_image' => 'cats/phone.jpg'],
            ['categories_id' => 21, 'parent_id' => 12, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => ''],
            ['categories_id' => 31, 'parent_id' => 21, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => ''],
            ['categories_id' => 41, 'parent_id' => 15, 'sort_order' => 1, 'categories_status' => 1, 'categories_image' => ''],
        ];
        public array $categoriesDescriptions = [
            ['categories_id' => 12, 'language_id' => 1, 'categories_name' => 'Computers'],
            ['categories_id' => 12, 'language_id' => 2, 'categories_name' => 'Ordenadores'],
            ['categories_id' => 15, 'language_id' => 1, 'categories_name' => 'Smartphones'],
            ['categories_id' => 15, 'language_id' => 2, 'categories_name' => 'Teléfonos'],
            ['categories_id' => 21, 'language_id' => 1, 'categories_name' => 'Laptops'],
            ['categories_id' => 21, 'language_id' => 2, 'categories_name' => 'Portátiles'],
            ['categories_id' => 31, 'language_id' => 1, 'categories_name' => 'Ultrabooks'],
            ['categories_id' => 41, 'language_id' => 1, 'categories_name' => 'Android Phones'],
        ];
        public int $categorySqlCount = 0;

        public function bindVars(string $sql, string $param, mixed $val, string $type): string
        {
            if ($type === 'integer') return str_replace($param, (string)(int)$val, $sql);
            return str_replace($param, "'" . addslashes((string)$val) . "'", $sql);
        }
        public function insert_ID(): int { return $this->lastInsertId; }
        public function Execute(string $sql, int|string|bool|null $limit = null): MockResultSet
        {
            $s = trim($sql);
            if (preg_match('/\bFROM\s+' . preg_quote(TABLE_LANGUAGES, '/') . '\b/i', $s) === 1) {
                if (preg_match("/code\s*=\s*'([^']+)'/i", $s, $m)) {
                    foreach ($this->languages as $l) if ($l['code'] === $m[1]) return new MockResultSet([$l]);
                    return new MockResultSet([]);
                }
                return new MockResultSet($this->languages);
            }
            if (defined('TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS') && str_contains($s, TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS)) {
                if (stripos($s, 'SELECT') === 0 && preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                    $mid = (int)$m[1]; $ids = [];
                    foreach ($this->menuItems as $it) if ((int)$it['menu_id'] === $mid) $ids[(int)$it['item_id']] = true;
                    return new MockResultSet(array_values(array_filter($this->menuItemDescriptions, fn($d)=>isset($ids[(int)$d['item_id']]))));
                }
            }
            if (defined('TABLE_NARVIN_MENU_ITEMS') && str_contains($s, TABLE_NARVIN_MENU_ITEMS)) {
                if (stripos($s, 'SELECT') === 0 && preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                    $mid = (int)$m[1];
                    $rows = array_values(array_filter($this->menuItems, fn($i)=>(int)$i['menu_id'] === $mid));
                    usort($rows, fn($a,$b)=>[(int)$a['parent_id'],(int)$a['sort_order'],(int)$a['item_id']]<=>[(int)$b['parent_id'],(int)$b['sort_order'],(int)$b['item_id']]);
                    return new MockResultSet($rows);
                }
            }
            if (defined('TABLE_NARVIN_MENUS') && str_contains($s, TABLE_NARVIN_MENUS)) {
                if (stripos($s, 'SELECT') === 0) {
                    if (preg_match("/slug\s*=\s*'([^']+)'/i", $s, $m)) {
                        foreach ($this->menus as $mn) if ($mn['slug'] === $m[1]) return new MockResultSet([$mn]);
                        return new MockResultSet([]);
                    }
                    if (preg_match('/menu_id\s*=\s*(\d+)/i', $s, $m)) {
                        $id = (int)$m[1];
                        return isset($this->menus[$id]) ? new MockResultSet([$this->menus[$id]]) : new MockResultSet([]);
                    }
                    return new MockResultSet(array_values($this->menus));
                }
            }
            if (str_contains($s, TABLE_CATEGORIES) && stripos($s, 'SELECT') === 0) {
                $this->categorySqlCount++;
                $langIds = [];
                if (preg_match('/language_id\s+IN\s*\(([^)]+)\)/i', $s, $m)) {
                    $langIds = array_map('intval', explode(',', $m[1]));
                } elseif (preg_match('/language_id\s*=\s*(\d+)/i', $s, $m)) {
                    $langIds = [(int)$m[1]];
                }
                $rows = [];
                foreach ($this->categories as $c) {
                    if ((int)$c['categories_status'] !== 1) continue;
                    foreach ($this->categoriesDescriptions as $cd) {
                        if ((int)$cd['categories_id'] !== (int)$c['categories_id']) continue;
                        if ($langIds !== [] && !in_array((int)$cd['language_id'], $langIds, true)) continue;
                        $rows[] = array_merge($c, $cd);
                    }
                }
                return new MockResultSet($rows);
            }
            return new MockResultSet([]);
        }
        public function perform(string $table, array $data, string $action = 'INSERT', string $where = ''): void
        {
            $row = []; foreach ($data as $f) $row[$f['fieldName']] = $f['value'];
            if (defined('TABLE_NARVIN_MENUS') && $table === TABLE_NARVIN_MENUS) {
                if (strtoupper($action) === 'INSERT') { $id = $this->nextMenuId++; $this->lastInsertId = $id; $row['menu_id'] = $id; $this->menus[$id] = $row; }
                elseif (strtoupper($action) === 'UPDATE' && preg_match('/menu_id\s*=\s*(\d+)/i', $where, $m)) { $id = (int)$m[1]; if (isset($this->menus[$id])) $this->menus[$id] = array_merge($this->menus[$id], $row); }
            } elseif (defined('TABLE_NARVIN_MENU_ITEMS') && $table === TABLE_NARVIN_MENU_ITEMS && strtoupper($action) === 'INSERT') {
                $id = $this->nextItemId++; $this->lastInsertId = $id; $row['item_id'] = $id; $this->menuItems[$id] = $row;
            } elseif (defined('TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS') && $table === TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS && strtoupper($action) === 'INSERT') {
                $this->menuItemDescriptions[] = $row;
            }
        }
    }

    class MockErrorContainer { public function addError(int $c, string $m, bool $s, string $p): void {} }

    $GLOBALS['zco_notifier'] = new class {
        public array $listeners = [];
        public function attach(object $observer, array $events): void { foreach ($events as $e) $this->listeners[$e][] = $observer; }
        public function resetListeners(): void { $this->listeners = []; }
        public function notify(string $eventID, mixed $param1 = [], mixed &$param2 = null, mixed &$param3 = null): void {
            $method = 'notify_' . strtolower($eventID);
            foreach ($this->listeners[$eventID] ?? [] as $obs) {
                if (method_exists($obs, $method)) $obs->$method($this, $eventID, $param1, $param2, $param3);
                elseif (method_exists($obs, 'update')) $obs->update($this, $eventID, $param1, $param2, $param3);
            }
        }
    };
    $zco_notifier = $GLOBALS['zco_notifier'];

    class base {
        public function attach(object $observer, array $events): void { $GLOBALS['zco_notifier']->attach($observer, $events); }
    }
}
PHP;

    $setupNamespace = <<<'PHP'
namespace Zencart\PluginSupport {
    class ScriptedInstaller {
        public function __construct(protected mixed $dbConn, protected mixed $errorContainer) {}
        protected function executeInstall() { return true; }
        protected function executeInstallerSelectQuery(string $sql, ?int $limit = null): mixed { return $this->dbConn->Execute($sql, $limit); }
        protected function executeInstallerSql(string $sql): bool { $this->dbConn->Execute($sql); return true; }
        protected function executeInstallerDbPerform(string $table, array $data, string $action = 'INSERT', string $where = ''): bool { $this->dbConn->perform($table, $data, $action, $where); return true; }
    }
}
namespace Zencart\Traits {
    trait InteractsWithPlugins {
        protected ?string $pluginManagerInstalledVersionDirectory = null;
        protected function detectZcPluginDetails(string $dir): void { $this->pluginManagerInstalledVersionDirectory = dirname($dir, 3); }
        protected function linkCatalogStylesheet(string $f, ?string $p): bool { return true; }
        protected function linkCatalogJscript(string $f, ?string $p = null): bool { return true; }
    }
}
namespace {
PHP;

    $fullCode = str_replace(
        "define('DIR_FS_CATALOG',",
        "define('CZ8_TPL_FS_PATH', " . var_export($cz8TplDir, true) . ");\n    define('DIR_FS_CATALOG',",
        $code
    ) . "\n"
        . $setupNamespace . "\n"
        . 'require_once ' . var_export($pluginRoot . '/database_tables.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/filenames.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/Installer/languages/english/main.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/Installer/ScriptedInstaller.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Schema/MenuSanitizer.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Database/MenuRepository.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Renderer/LayoutRegistry.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Resolver/MenuTreeResolver.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/Renderer/MenuRenderer.php', true) . ";\n"
        . 'require_once ' . var_export($pluginRoot . '/catalog/includes/classes/observers/auto.NarvinMenus.php', true) . ";\n"
        . 'require_once ' . var_export($cz8Root . '/catalog/includes/classes/Config/ThemeConfig.php', true) . ";\n"
        . 'require_once ' . var_export($cz8Root . '/catalog/includes/classes/Shipping/ShippingProgress.php', true) . ";\n"
        . "\$db = new queryFactory();\n"
        . "\$GLOBALS['db'] = \$db;\n"
        . "\$GLOBALS['template_dir'] = 'cartzilla8';\n"
        . "\$current_page_base = 'index';\n"
        . "\$this_is_home_page = true;\n"
        . "\$_SESSION = ['languages_id' => 1, 'languages_code' => 'en', 'currency' => 'USD'];\n"
        . "\$installer = new class(\$db, new MockErrorContainer()) extends \\ScriptedInstaller { public function run(): void { \$this->executeInstall(); } };\n"
        . "\$installer->run();\n"
        . "\$repo = new \\Zencart\\Plugins\\Catalog\\NarvinMenus\\Database\\MenuRepository(\$db);\n"
        . "\$observer = new zcObserverNarvinMenus();\n"
        . $bodyPhp . "\n"
        . "}\n";

    $out = (string)shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($fullCode) . ' 2>&1');
    return ['raw' => $out, 'json' => json_decode($out, true)];
};

// 5.1: test_cartzilla8_header_renders_narvin_menus_and_falls_back_when_absent
$headerRun = $runCz8Subprocess(<<<'PHP'
$cz8HeaderPartial = CZ8_TPL_FS_PATH . '/partials/headers/header_electronics.php';

// A) Active header menu rendered via Cartzilla8 navbar override
\Zencart\Plugins\Catalog\NarvinMenus\Resolver\MenuTreeResolver::resetCache();
$db->categorySqlCount = 0;
ob_start();
require $cz8HeaderPartial;
$activeHtml = (string)ob_get_clean();
$activeCatSqlCount = $db->categorySqlCount;

// B) Disabled system header menu (status = 0) -> RF-2: NO hardcoded links, NO fallback category query
$headerMenu = $repo->findBySlug('header');
$repo->updateMenu((int)$headerMenu['menu_id'], ['status' => 0]);
\Zencart\Plugins\Catalog\NarvinMenus\Resolver\MenuTreeResolver::resetCache();
$db->categorySqlCount = 0;
ob_start();
require $cz8HeaderPartial;
$disabledHtml = (string)ob_get_clean();
$disabledCatSqlCount = $db->categorySqlCount;

// C) NarvinMenus absent ($slotItems === []) -> falls back cleanly
$GLOBALS['zco_notifier']->resetListeners();
$db->categorySqlCount = 0;
ob_start();
require $cz8HeaderPartial;
$fallbackHtml = (string)ob_get_clean();
$fallbackCatSqlCount = $db->categorySqlCount;

echo json_encode([
    'activeHtml' => $activeHtml,
    'activeCatSqlCount' => $activeCatSqlCount,
    'disabledHtml' => $disabledHtml,
    'disabledCatSqlCount' => $disabledCatSqlCount,
    'fallbackHtml' => $fallbackHtml,
    'fallbackCatSqlCount' => $fallbackCatSqlCount,
    'diagnostics' => $GLOBALS['__cz8_diagnostics'],
]);
PHP
);

$hd = $headerRun['json'];
$assert(is_array($hd), 'Cartzilla8 header integration subprocess returned valid JSON');
if (is_array($hd)) {
    $activeHtml = (string)($hd['activeHtml'] ?? '');
    $disabledHtml = (string)($hd['disabledHtml'] ?? '');
    $fallbackHtml = (string)($hd['fallbackHtml'] ?? '');

    $assert(
        str_contains($activeHtml, 'ci-grid')
        && str_contains($activeHtml, 'Categories')
        && str_contains($activeHtml, 'Computers')
        && str_contains($activeHtml, 'Laptops')
        && str_contains($activeHtml, 'Ultrabooks')
        && str_contains($activeHtml, 'New Arrivals')
        && substr_count($activeHtml, 'Specials') === 1
        && substr_count($activeHtml, 'All Products') === 1
        && !str_contains($activeHtml, '#cz8CategoriesOffcanvas')
        && !str_contains($activeHtml, 'narvin-menus-navbar')
        && !str_contains($activeHtml, '&amp;amp;')
        && ($hd['activeCatSqlCount'] ?? -1) === 1,
        'Active header renders Cartzilla8 categories_mega + seeded links without duplicate fallback nav or extra category DB query'
    );

    preg_match_all('/\bid="([^"]+)"/', $activeHtml, $hdrIdMatches);
    $hdrIds = $hdrIdMatches[1] ?? [];
    $assert(
        count($hdrIds) > 0 && count($hdrIds) === count(array_unique($hdrIds)),
        'Header HTML rendered with Cartzilla8 navbar override has unique DOM id attributes'
    );

    // Desktop categories_mega L2 parent categories with subcategories (both L4 mega and L3 dropdown) must include clickable parent link inside flyout + role="button" on trigger
    $hasCompTriggerRole = preg_match('/<a\b[^>]*href="[^"]*cPath=12"[^>]*role="button"[^>]*data-bs-toggle="dropdown"/s', $activeHtml) === 1;
    $hasPhoneTriggerRole = preg_match('/<a\b[^>]*href="[^"]*cPath=15"[^>]*role="button"[^>]*data-bs-toggle="dropdown"/s', $activeHtml) === 1;
    $hasCompFlyoutParentLink = preg_match('/<div class="dropdown-menu rounded-4 p-4"[^>]*aria-labelledby="[^"]*-l2-0"[^>]*>.*?<a\b(?![^>]*data-bs-toggle)[^>]*href="[^"]*cPath=12"[^>]*>\s*<span>Computers<\/span>/s', $activeHtml) === 1;
    $hasPhoneFlyoutParentLink = preg_match('/<ul class="dropdown-menu p-3"[^>]*aria-labelledby="[^"]*-l2-1"[^>]*>\s*<li>\s*<a\b(?![^>]*data-bs-toggle)[^>]*href="[^"]*cPath=15"[^>]*>\s*<span>Smartphones<\/span>.*?dropdown-divider.*?Android Phones/s', $activeHtml) === 1;
    $assert(
        $hasCompTriggerRole && $hasPhoneTriggerRole && $hasCompFlyoutParentLink && $hasPhoneFlyoutParentLink,
        'Desktop categories_mega L2 triggers have role="button" and both L4-mega and L3-only flyouts include clickable parent category links'
    );

    $assert(
        !str_contains($disabledHtml, 'New Arrivals')
        && !str_contains($disabledHtml, 'Specials')
        && !str_contains($disabledHtml, 'All Products')
        && !str_contains($disabledHtml, 'Categories')
        && ($hd['disabledCatSqlCount'] ?? -1) === 0,
        'Disabled system header menu (status=0) renders zero hardcoded nav links and skips fallback category query (RF-2)'
    );

    $assert(
        str_contains($fallbackHtml, '#cz8CategoriesOffcanvas')
        && str_contains($fallbackHtml, 'New Arrivals')
        && str_contains($fallbackHtml, 'Specials')
        && str_contains($fallbackHtml, 'Computers')
        && ($hd['fallbackCatSqlCount'] ?? 0) === 1,
        'Absent NarvinMenus falls back cleanly to standalone Cartzilla8 Categories offcanvas and default nav links'
    );

    $assert(($hd['diagnostics'] ?? ['err']) === [], 'Zero E_ALL diagnostics in header integration');
}

// 5.2: test_cartzilla8_footer_renders_dynamic_columns_and_honors_admin_layout_switch
$footerRun = $runCz8Subprocess(<<<'PHP'
$cz8FooterPartial = CZ8_TPL_FS_PATH . '/partials/footers/footer_electronics.php';

// A) Guest view with default footer_columns
$GLOBALS['mockLoggedIn'] = false;
$GLOBALS['mockGuestCheckout'] = false;
\Zencart\Plugins\Catalog\NarvinMenus\Resolver\MenuTreeResolver::resetCache();
$db->categorySqlCount = 0;
ob_start();
require $cz8FooterPartial;
$guestHtml = (string)ob_get_clean();
$guestCatSqlCount = $db->categorySqlCount;

// B) Logged-in view with default footer_columns + NOTIFY_NARVIN_FOOTER_EXTRAS
$GLOBALS['mockLoggedIn'] = true;
$GLOBALS['mockGuestCheckout'] = false;
$extrasObs = new class {
    public function notify_notify_narvin_footer_extras(mixed $c, string $e, array $ctx, array &$slot): void {
        $slot['test_extra'] = '<div class="cz8-extra-badge">Trust Badge</div>';
    }
};
$GLOBALS['zco_notifier']->attach($extrasObs, ['NOTIFY_NARVIN_FOOTER_EXTRAS']);
ob_start();
require $cz8FooterPartial;
$loggedHtml = (string)ob_get_clean();
$GLOBALS['mockLoggedIn'] = false;

// C) Switch footer default_layout to 'list' in MenuRepository (footer_electronics passes layout => '')
$footerMenu = $repo->findBySlug('footer');
$repo->updateMenu((int)$footerMenu['menu_id'], ['default_layout' => 'list']);
\Zencart\Plugins\Catalog\NarvinMenus\Database\MenuRepository::resetCache();
ob_start();
require $cz8FooterPartial;
$listHtml = (string)ob_get_clean();

// D) Switch footer default_layout to 'inline'
$repo->updateMenu((int)$footerMenu['menu_id'], ['default_layout' => 'inline']);
\Zencart\Plugins\Catalog\NarvinMenus\Database\MenuRepository::resetCache();
ob_start();
require $cz8FooterPartial;
$inlineHtml = (string)ob_get_clean();

// E) Disabled footer menu (status = 0) -> RF-2: no fallback columns
$repo->updateMenu((int)$footerMenu['menu_id'], ['status' => 0]);
\Zencart\Plugins\Catalog\NarvinMenus\Database\MenuRepository::resetCache();
$db->categorySqlCount = 0;
ob_start();
require $cz8FooterPartial;
$disabledFooterHtml = (string)ob_get_clean();
$disabledFooterCatSql = $db->categorySqlCount;

// F) NarvinMenus absent ($slotItems === []) -> falls back to static 3 columns
$GLOBALS['zco_notifier']->resetListeners();
$db->categorySqlCount = 0;
ob_start();
require $cz8FooterPartial;
$fallbackFooterHtml = (string)ob_get_clean();
$fallbackFooterCatSql = $db->categorySqlCount;

echo json_encode([
    'guestHtml' => $guestHtml,
    'guestCatSqlCount' => $guestCatSqlCount,
    'loggedHtml' => $loggedHtml,
    'listHtml' => $listHtml,
    'inlineHtml' => $inlineHtml,
    'disabledFooterHtml' => $disabledFooterHtml,
    'disabledFooterCatSql' => $disabledFooterCatSql,
    'fallbackFooterHtml' => $fallbackFooterHtml,
    'fallbackFooterCatSql' => $fallbackFooterCatSql,
    'diagnostics' => $GLOBALS['__cz8_diagnostics'],
]);
PHP
);

$ft = $footerRun['json'];
$assert(is_array($ft), 'Cartzilla8 footer integration subprocess returned valid JSON');
if (is_array($ft)) {
    $guestHtml = (string)($ft['guestHtml'] ?? '');
    $loggedHtml = (string)($ft['loggedHtml'] ?? '');
    $listHtml = (string)($ft['listHtml'] ?? '');
    $inlineHtml = (string)($ft['inlineHtml'] ?? '');
    $disabledFooterHtml = (string)($ft['disabledFooterHtml'] ?? '');
    $fallbackFooterHtml = (string)($ft['fallbackFooterHtml'] ?? '');

    $assert(
        str_contains($guestHtml, 'id="footerLinks"')
        && str_contains($guestHtml, 'row-cols-sm-3')
        && str_contains($guestHtml, 'Shop')
        && str_contains($guestHtml, 'Account')
        && str_contains($guestHtml, 'Information')
        && str_contains($guestHtml, 'Sign In')
        && !str_contains($guestHtml, 'My Account')
        && !str_contains($guestHtml, 'Order History')
        && !str_contains($guestHtml, 'narvin-menus-footer-columns')
        && !str_contains($guestHtml, '&amp;amp;')
        && ($ft['guestCatSqlCount'] ?? -1) === 1,
        'Footer renders Cartzilla8 #footerLinks accordion with 3 columns, guest visibility, and skips fallback category query'
    );

    $assert(
        str_contains($loggedHtml, 'My Account')
        && str_contains($loggedHtml, 'Order History')
        && !str_contains($loggedHtml, 'Sign In')
        && str_contains($loggedHtml, 'Trust Badge'),
        'Footer respects logged_in visibility and renders NOTIFY_NARVIN_FOOTER_EXTRAS'
    );

    $assert(
        !str_contains($listHtml, 'id="footerLinks"')
        && str_contains($listHtml, 'nav flex-column')
        && str_contains($listHtml, 'Shop')
        && !str_contains($listHtml, 'narvin-menus-list'),
        'Switching footer default_layout to list renders Cartzilla8 list override directly'
    );

    $assert(
        !str_contains($inlineHtml, 'id="footerLinks"')
        && str_contains($inlineHtml, 'flex-wrap')
        && str_contains($inlineHtml, 'Shop')
        && !str_contains($inlineHtml, 'narvin-menus-inline'),
        'Switching footer default_layout to inline renders Cartzilla8 inline override directly'
    );

    $assert(
        !str_contains($disabledFooterHtml, 'id="footerLinks"')
        && !str_contains($disabledFooterHtml, 'Shipping &amp; Returns')
        && !str_contains($disabledFooterHtml, 'Privacy Notice')
        && str_contains($disabledFooterHtml, 'Narvin Test Store')
        && ($ft['disabledFooterCatSql'] ?? -1) === 0,
        'Disabled system footer menu (status=0) hides link columns instead of reverting to hardcoded fallback (RF-2)'
    );

    $assert(
        str_contains($fallbackFooterHtml, 'Shipping &amp; Returns')
        && str_contains($fallbackFooterHtml, 'Privacy Notice')
        && str_contains($fallbackFooterHtml, 'Computers')
        && ($ft['fallbackFooterCatSql'] ?? 0) === 1,
        'Absent NarvinMenus falls back cleanly to static 3-column footer'
    );

    $assert(($ft['diagnostics'] ?? ['err']) === [], 'Zero E_ALL diagnostics in footer integration');
}

// 5.3: Static decoupling & hygiene check on Cartzilla8Template menu files
$cz8HeaderSrc = (string)file_get_contents($cz8TplDir . '/partials/headers/header_electronics.php');
$cz8FooterSrc = (string)file_get_contents($cz8TplDir . '/partials/footers/footer_electronics.php');
$cz8CheckFiles = array_merge($cz8MenuFiles, ['header' => $cz8TplDir . '/partials/headers/header_electronics.php', 'footer' => $cz8TplDir . '/partials/footers/footer_electronics.php']);
$decoupledOk = true;
foreach ($cz8CheckFiles as $k => $path) {
    if (!is_file($path)) {
        $decoupledOk = false;
        continue;
    }
    $src = (string)file_get_contents($path);
    if (
        str_contains($src, 'NarvinMenus')
        || str_contains($src, 'assets/img/')
        || str_contains($src, 'template_default')
        || preg_match('/innerHTML|outerHTML|insertAdjacentHTML|\balert\s*\(|\bconfirm\s*\(/i', $src) === 1
    ) {
        $decoupledOk = false;
        $assert(false, "Cartzilla8 file {$k} violates decoupling or hygiene constraints");
    }
}
$assert($decoupledOk, 'Cartzilla8 menu overrides and header/footer have zero NarvinMenus class/namespace coupling, assets/img/, template_default, or unsafe JS');
$assert(
    str_contains($cz8HeaderSrc, "'NOTIFY_NARVIN_MENU_RENDER'") && str_contains($cz8FooterSrc, "'NOTIFY_NARVIN_MENU_RENDER'"),
    'header_electronics.php and footer_electronics.php emit NOTIFY_NARVIN_MENU_RENDER'
);

// 5.4: categories_mega empty children, L2/L3 is_heading, megamenu active parent link, and no empty class=""
$cz8EdgeRun = $runCz8Subprocess(<<<'PHP'
$renderer = new \Zencart\Plugins\Catalog\NarvinMenus\Renderer\MenuRenderer(
    $repo,
    new \Zencart\Plugins\Catalog\NarvinMenus\Resolver\MenuTreeResolver($repo, $db),
    \Zencart\Plugins\Catalog\NarvinMenus\Renderer\LayoutRegistry::getInstance()
);

// A) categories_mega with empty children (both clickable link and heading)
$emptyCatMenuId = $repo->createMenu([
    'slug' => 'cz8-empty-catmega',
    'title' => 'Empty CatMega',
    'default_layout' => 'navbar',
    'status' => 1,
]);
$repo->saveTree($emptyCatMenuId, \Zencart\Plugins\Catalog\NarvinMenus\Schema\MenuSanitizer::sanitizeTree([
    [
        'target_type' => 'url',
        'target_value' => '/categories',
        'item_layout' => 'categories_mega',
        'config' => ['open_new_tab' => true],
        'descriptions' => [1 => ['label' => 'Empty Link Cat']],
    ],
    [
        'target_type' => 'heading',
        'item_layout' => 'categories_mega',
        'descriptions' => [1 => ['label' => 'Empty Heading Cat']],
    ],
], ['auto', 'link', 'dropdown', 'megamenu', 'categories_mega'])['items']);

// Make the first item active to verify aria-current="page"
$emptyCatHtmlRes = $renderer->render('cz8-empty-catmega', 'navbar', [
    'language_id' => 1,
    'template_key' => 'cartzilla8',
    'current_page_base' => 'index',
    'area' => 'header_main',
]);
$emptyCatHtml = (string)($emptyCatHtmlRes['html'] ?? '');

// Also render a direct partial call with explicit is_active=true on empty categories_mega link + L2/L3 headings + active megamenu parent
ob_start();
$narvinMenu = [
    'menu' => ['menu_id' => 999, 'title' => 'Direct Edge Menu'],
    'layout' => 'navbar',
    'area' => '',
    'css_class' => '',
    'items' => [
        [
            'label' => 'Active Empty Cat',
            'url' => '/all-categories',
            'item_layout' => 'categories_mega',
            'open_new_tab' => true,
            'is_active' => true,
            'is_heading' => false,
            'children' => [],
        ],
        [
            'label' => 'Heading Empty Cat',
            'url' => '#',
            'item_layout' => 'categories_mega',
            'open_new_tab' => false,
            'is_active' => false,
            'is_heading' => true,
            'children' => [],
        ],
    ],
];
require CZ8_TPL_FS_PATH . '/templates/menus/tpl_narvin_menus_navbar.php';
$directEmptyCatHtml = (string)ob_get_clean();

ob_start();
$narvinMenu = [
    'menu' => ['menu_id' => 1000, 'title' => 'Headings and Active Mega'],
    'layout' => 'navbar',
    'area' => 'header_main',
    'css_class' => '',
    'items' => [
        [
            'label' => 'Browse',
            'url' => '/browse',
            'item_layout' => 'categories_mega',
            'is_heading' => false,
            'is_active' => false,
            'is_active_branch' => true,
            'children' => [
                [
                    'label' => 'L2 Heading Group',
                    'url' => '#',
                    'is_heading' => true,
                    'children' => [
                        ['label' => 'L3 Heading Item', 'url' => '#', 'is_heading' => true, 'children' => []],
                        ['label' => 'L3 Real Link', 'url' => '/l3-real', 'is_heading' => false, 'children' => []],
                    ],
                ],
                [
                    'label' => 'L2 Leaf Heading',
                    'url' => '#',
                    'is_heading' => true,
                    'children' => [],
                ],
            ],
        ],
        [
            'label' => 'Active Mega Parent',
            'url' => '/mega-landing',
            'item_layout' => 'megamenu',
            'is_heading' => false,
            'is_active' => true,
            'is_active_branch' => true,
            'children' => [
                [
                    'label' => 'Col 1',
                    'url' => '/col1',
                    'is_heading' => false,
                    'children' => [
                        ['label' => 'Sub 1', 'url' => '/sub1', 'is_heading' => false, 'children' => []],
                    ],
                ],
            ],
        ],
        [
            'label' => 'Simple Dropdown',
            'url' => '#',
            'item_layout' => 'dropdown',
            'is_heading' => false,
            'children' => [
                ['label' => 'Plain Child', 'url' => '/plain', 'css_class' => '', 'children' => []],
            ],
        ],
    ],
];
require CZ8_TPL_FS_PATH . '/templates/menus/tpl_narvin_menus_navbar.php';
$headingsMegaHtml = (string)ob_get_clean();

echo json_encode([
    'emptyCatHtml' => $emptyCatHtml,
    'directEmptyCatHtml' => $directEmptyCatHtml,
    'headingsMegaHtml' => $headingsMegaHtml,
    'diagnostics' => $GLOBALS['__cz8_diagnostics'],
]);
PHP
);

$cz8Edge = $cz8EdgeRun['json'];
$assert(is_array($cz8Edge), 'Cartzilla8 navbar edge cases subprocess returned valid JSON');
if (is_array($cz8Edge)) {
    $emptyCatHtml = (string)($cz8Edge['emptyCatHtml'] ?? '');
    $directEmptyCatHtml = (string)($cz8Edge['directEmptyCatHtml'] ?? '');
    $headingsMegaHtml = (string)($cz8Edge['headingsMegaHtml'] ?? '');

    $assert(
        $emptyCatHtml !== ''
        && !str_contains($emptyCatHtml, 'data-bs-toggle="dropdown"')
        && !str_contains($emptyCatHtml, 'data-bs-toggle="collapse"')
        && !str_contains($emptyCatHtml, 'aria-controls=')
        && !str_contains($emptyCatHtml, 'class="dropdown')
        && str_contains($emptyCatHtml, 'href="/categories"')
        && str_contains($emptyCatHtml, 'Empty Heading Cat'),
        'categories_mega with empty children renders zero dropdown/collapse toggles or dangling aria-controls'
    );

    $assert(
        !str_contains($directEmptyCatHtml, 'data-bs-toggle="dropdown"')
        && !str_contains($directEmptyCatHtml, 'data-bs-toggle="collapse"')
        && !str_contains($directEmptyCatHtml, 'aria-controls=')
        && preg_match('/<a\b[^>]*class="nav-link[^"]*"[^>]*href="\/all-categories"[^>]*target="_blank"[^>]*rel="noopener noreferrer"[^>]*aria-current="page"/s', $directEmptyCatHtml) === 1
        && preg_match('/<span\b[^>]*class="nav-link disabled[^"]*"[^>]*>.*?Heading Empty Cat/s', $directEmptyCatHtml) === 1,
        'categories_mega with empty children preserves open_new_tab/aria-current on links and renders nav-link disabled for headings'
    );

    $assert(
        !str_contains($headingsMegaHtml, 'class=""')
        && !str_contains($headingsMegaHtml, 'L2 Leaf Heading</a>')
        && preg_match('/<h6 class="dropdown-header[^"]*">.*?L3 Heading Item/s', $headingsMegaHtml) === 1
        && preg_match('/<a class="fw-semibold text-decoration-none d-inline-flex align-items-center active" href="\/mega-landing"/s', $headingsMegaHtml) === 1,
        'Cartzilla8 navbar honors L2/L3 is_heading in categories_mega, adds active class on megamenu parent link, and omits empty class=""'
    );

    $assert(($cz8Edge['diagnostics'] ?? ['err']) === [], 'Zero E_ALL diagnostics in Cartzilla8 navbar edge case checks');
}

$assert($phpDiagnostics === [], 'Zero PHP E_ALL diagnostics: ' . implode(' | ', $phpDiagnostics));
echo "Total failures: {$failures}\n";
exit($failures > 0 ? 1 : 0);
