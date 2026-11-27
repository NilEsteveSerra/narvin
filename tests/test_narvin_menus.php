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

define('TABLE_LANGUAGES', 'languages');
define('TABLE_CONFIGURATION', 'configuration');
define('TABLE_CONFIGURATION_GROUP', 'configuration_group');
define('TABLE_PLUGIN_CONTROL', 'plugin_control');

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

            if (str_contains($s, TABLE_LANGUAGES)) {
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

$pluginRoot = dirname(__DIR__) . '/custom/zc_plugins/NarvinMenus/v0.1.0';
require_once $pluginRoot . '/database_tables.php';
require_once $pluginRoot . '/filenames.php';
require_once $pluginRoot . '/Installer/languages/english/main.php';
require_once $pluginRoot . '/Installer/ScriptedInstaller.php';
require_once $pluginRoot . '/catalog/includes/classes/Schema/MenuSanitizer.php';
require_once $pluginRoot . '/catalog/includes/classes/Database/MenuRepository.php';

use Zencart\Plugins\Catalog\NarvinMenus\Database\MenuRepository;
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
$assert(isset($GLOBALS['registeredAdminPages']['toolsNarvinMenus']), 'ScriptedInstaller registers toolsNarvinMenus admin page');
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
$installer->runUninstall();
$assert(
    $db->menus === [] && $db->menuItems === [] && $db->menuItemDescriptions === [] && !isset($GLOBALS['registeredAdminPages']['toolsNarvinMenus']),
    'executeUninstall drops tables and deregisters toolsNarvinMenus'
);

$assert($phpDiagnostics === [], 'Zero PHP E_ALL diagnostics: ' . implode(' | ', $phpDiagnostics));
echo "Total failures: {$failures}\n";
exit($failures > 0 ? 1 : 0);
