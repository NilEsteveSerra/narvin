<?php

declare(strict_types=1);

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    private const KNOWN_DEPENDENT_PLUGINS = [
        'Cartzilla8Template',
        'CartzillaTemplate',
    ];

    protected function executeInstall()
    {
        $this->loadPluginDefinitions();
        $this->ensureSchema();
        $this->ensureConfigurationKeys();
        $this->registerAdminPage();
        $this->seedStarterTemplates();

        parent::executeInstall();
        return true;
    }

    protected function executeUpgrade($oldVersion)
    {
        $this->loadPluginDefinitions();
        $this->ensureSchema();
        $this->ensureConfigurationKeys();
        $this->registerAdminPage();

        parent::executeUpgrade($oldVersion);
        return true;
    }

    protected function preUninstall(): array
    {
        return [
            [
                'type' => 'warning',
                'text' => WARNING_NARVIN_PB_UNINSTALL_DATA,
            ],
        ];
    }

    protected function validateDisable(): bool
    {
        return $this->checkNoActiveDependents();
    }

    protected function validateUninstall(): bool
    {
        return $this->checkNoActiveDependents();
    }

    protected function executeUninstall()
    {
        $this->loadPluginDefinitions();

        zen_deregister_admin_pages(['toolsNarvinPageBuilder']);
        $this->deleteConfigurationKeys([
            'NARVIN_PB_ALLOW_RAW_HTML_SCRIPTS',
            'NARVIN_PB_MAX_UPLOAD_MB',
        ]);

        $this->executeInstallerSql('DROP TABLE IF EXISTS ' . TABLE_NARVIN_PB_LAYOUT_CONTENT);
        $this->executeInstallerSql('DROP TABLE IF EXISTS ' . TABLE_NARVIN_PB_LAYOUTS);
        $this->executeInstallerSql('DROP TABLE IF EXISTS ' . TABLE_NARVIN_PB_TEMPLATES);

        parent::executeUninstall();
        return true;
    }

    private function loadPluginDefinitions(): void
    {
        if (!defined('TABLE_NARVIN_PB_LAYOUTS')) {
            require_once dirname(__DIR__) . '/database_tables.php';
        }
        if (!defined('FILENAME_NARVIN_PAGE_BUILDER')) {
            require_once dirname(__DIR__) . '/filenames.php';
        }
    }

    private function ensureSchema(): void
    {
        $sqlLayouts = 'CREATE TABLE IF NOT EXISTS ' . TABLE_NARVIN_PB_LAYOUTS . " (
            layout_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            layout_key VARCHAR(120) NOT NULL,
            layout_type ENUM('zone','landing') NOT NULL DEFAULT 'zone',
            title VARCHAR(191) NOT NULL,
            slug VARCHAR(120) NOT NULL DEFAULT '',
            template_key VARCHAR(80) NOT NULL DEFAULT '',
            status TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (layout_id),
            UNIQUE KEY uq_npb_layout_key_tpl (layout_key, template_key),
            KEY idx_npb_slug (slug),
            KEY idx_npb_type_status (layout_type, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->executeInstallerSql($sqlLayouts);

        $sqlContent = 'CREATE TABLE IF NOT EXISTS ' . TABLE_NARVIN_PB_LAYOUT_CONTENT . ' (
            layout_id INT UNSIGNED NOT NULL,
            language_id INT NOT NULL,
            tree_json MEDIUMTEXT NOT NULL,
            meta_title VARCHAR(255) NOT NULL DEFAULT \'\',
            meta_description VARCHAR(500) NOT NULL DEFAULT \'\',
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (layout_id, language_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $this->executeInstallerSql($sqlContent);

        $sqlTemplates = 'CREATE TABLE IF NOT EXISTS ' . TABLE_NARVIN_PB_TEMPLATES . " (
            template_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            template_key VARCHAR(120) NOT NULL,
            name VARCHAR(191) NOT NULL,
            scope ENUM('page','section') NOT NULL DEFAULT 'section',
            category VARCHAR(80) NOT NULL DEFAULT 'general',
            source_plugin VARCHAR(80) NOT NULL DEFAULT 'NarvinPageBuilder',
            tree_json MEDIUMTEXT NOT NULL,
            is_global TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (template_id),
            UNIQUE KEY uq_npb_template_key (template_key),
            KEY idx_npb_scope_cat (scope, category)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->executeInstallerSql($sqlTemplates);
    }

    private function ensureConfigurationKeys(): void
    {
        $groupId = $this->getOrCreateConfigGroupId(
            'Narvin Page Builder',
            'Configuration settings for Narvin Page Builder'
        );

        $this->addConfigurationKey('NARVIN_PB_ALLOW_RAW_HTML_SCRIPTS', [
            'configuration_title' => 'Allow script/iframe tags in Custom HTML widget',
            'configuration_value' => 'false',
            'configuration_description' => 'When false (recommended), script/iframe/embed/event attributes are stripped from the Custom HTML widget on save.',
            'configuration_group_id' => $groupId,
            'sort_order' => 10,
            'set_function' => "zen_cfg_select_option(['true', 'false'],",
        ]);

        $this->addConfigurationKey('NARVIN_PB_MAX_UPLOAD_MB', [
            'configuration_title' => 'Max Page Builder Image Upload Size (MB)',
            'configuration_value' => '5',
            'configuration_description' => 'Maximum upload size in megabytes for images uploaded through the Page Builder media manager (1-20).',
            'configuration_group_id' => $groupId,
            'sort_order' => 20,
        ]);
    }

    private function registerAdminPage(): void
    {
        zen_deregister_admin_pages(['toolsNarvinPageBuilder']);
        zen_register_admin_page(
            'toolsNarvinPageBuilder',
            'BOX_TOOLS_NARVIN_PAGE_BUILDER',
            'FILENAME_NARVIN_PAGE_BUILDER',
            '',
            'tools',
            'Y',
            25
        );
    }

    private function checkNoActiveDependents(): bool
    {
        $dependents = self::KNOWN_DEPENDENT_PLUGINS;
        if (isset($GLOBALS['zco_notifier']) && is_object($GLOBALS['zco_notifier'])) {
            $GLOBALS['zco_notifier']->notify('NOTIFY_NARVIN_PB_CHECK_DEPENDENTS', [], $dependents);
        }

        $dependents = array_values(array_unique(array_filter($dependents, static fn($key): bool => is_string($key) && $key !== '')));
        if ($dependents === []) {
            return true;
        }

        $quoted = implode("','", array_map(fn(string $k): string => $this->dbConn->prepare_input($k), $dependents));
        $sql = 'SELECT unique_key, name FROM ' . TABLE_PLUGIN_CONTROL . " WHERE status = 1 AND unique_key IN ('" . $quoted . "')";
        $result = $this->executeInstallerSelectQuery($sql);
        if ($result === false || $result->EOF) {
            return true;
        }

        $activeNames = [];
        foreach ($result as $row) {
            $activeNames[] = (string)($row['name'] ?: $row['unique_key']);
        }

        $message = sprintf(ERROR_NARVIN_PB_DEPENDENTS_ACTIVE, implode(', ', $activeNames));
        $this->errorContainer->addError(0, $message, false, $message);
        return false;
    }

    private function seedStarterTemplates(): void
    {
        $check = $this->executeInstallerSelectQuery('SELECT COUNT(*) AS total FROM ' . TABLE_NARVIN_PB_TEMPLATES);
        if ($check === false || (int)($check->fields['total'] ?? 0) > 0) {
            return;
        }

        $splitSectionTree = [
            'version' => 1,
            'nodes' => [
                [
                    'id' => 'npb_sec_split_1',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => [
                            'width' => 'container',
                            'direction' => 'row',
                            'wrap' => 'wrap',
                            'align' => 'center',
                            'gap' => '24px',
                        ],
                        'spacing' => [
                            'desktop' => ['pt' => '32px', 'pb' => '32px'],
                        ],
                    ],
                    'children' => [
                        [
                            'id' => 'npb_col_split_img',
                            'node_type' => 'container',
                            'style' => [
                                'layout' => ['col_xs' => 12, 'col_lg' => 6, 'direction' => 'column'],
                            ],
                            'children' => [
                                [
                                    'id' => 'npb_w_split_img',
                                    'node_type' => 'widget',
                                    'widget_type' => 'image',
                                    'variant' => 'default',
                                    'settings' => [
                                        'src' => 'images/pagebuilder/placeholder-split.png',
                                        'alt' => 'Featured showcase image',
                                        'aspect_ratio' => '4x3',
                                        'object_fit' => 'cover',
                                        'loading_priority' => 'normal',
                                    ],
                                    'style' => [
                                        'border' => ['radius' => '12px'],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'id' => 'npb_col_split_txt',
                            'node_type' => 'container',
                            'style' => [
                                'layout' => ['col_xs' => 12, 'col_lg' => 6, 'direction' => 'column', 'gap' => '16px'],
                            ],
                            'children' => [
                                [
                                    'id' => 'npb_w_split_h2',
                                    'node_type' => 'widget',
                                    'widget_type' => 'heading',
                                    'variant' => 'default',
                                    'settings' => [
                                        'tag' => 'h2',
                                        'text' => 'Discover Our New Collection',
                                        'subtitle' => 'Curated essentials built for everyday performance.',
                                    ],
                                    'style' => [],
                                ],
                                [
                                    'id' => 'npb_w_split_p',
                                    'node_type' => 'widget',
                                    'widget_type' => 'text',
                                    'variant' => 'default',
                                    'settings' => [
                                        'content' => '<p>Pair visual storytelling with direct calls to action using nested containers and responsive spacing.</p>',
                                    ],
                                    'style' => [],
                                ],
                                [
                                    'id' => 'npb_w_split_btn',
                                    'node_type' => 'widget',
                                    'widget_type' => 'button',
                                    'variant' => 'default',
                                    'settings' => [
                                        'label' => 'Shop Now',
                                        'url' => 'index.php?main_page=products_new',
                                        'style' => 'primary',
                                        'size' => 'md',
                                    ],
                                    'style' => [],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $starterHomeTree = [
            'version' => 1,
            'nodes' => [
                [
                    'id' => 'npb_sec_home_hero',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container-fluid', 'direction' => 'column'],
                        'spacing' => ['desktop' => ['mb' => '32px']],
                    ],
                    'children' => [
                        [
                            'id' => 'npb_w_home_slider',
                            'node_type' => 'widget',
                            'widget_type' => 'slider',
                            'variant' => 'hero',
                            'settings' => [
                                'is_lcp' => true,
                                'autoplay' => true,
                                'interval_ms' => 5000,
                                'show_arrows' => true,
                                'show_dots' => true,
                                'slides' => [
                                    [
                                        'badge' => 'New Arrivals',
                                        'title' => 'Season Highlights',
                                        'subtitle' => 'Explore trending products curated for your store.',
                                        'cta_label' => 'Explore Catalog',
                                        'cta_url' => 'index.php?main_page=products_new',
                                        'text_align' => 'start',
                                        'overlay_opacity' => '0.35',
                                    ],
                                ],
                            ],
                            'style' => [
                                'background' => ['color' => '#111827'],
                                'text_color' => '#ffffff',
                                'border' => ['radius' => '12px'],
                            ],
                        ],
                    ],
                ],
                $splitSectionTree['nodes'][0],
                [
                    'id' => 'npb_sec_home_products',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container', 'direction' => 'column', 'gap' => '16px'],
                        'spacing' => ['desktop' => ['pt' => '24px', 'pb' => '32px']],
                    ],
                    'children' => [
                        [
                            'id' => 'npb_w_home_pgrid',
                            'node_type' => 'widget',
                            'widget_type' => 'product_grid',
                            'variant' => 'default',
                            'settings' => [
                                'title' => 'Featured Products',
                                'source' => 'new',
                                'limit' => 8,
                                'display_mode' => 'grid',
                                'columns_desktop' => 4,
                                'show_price' => true,
                                'show_add_to_cart' => true,
                            ],
                            'style' => [],
                        ],
                    ],
                ],
            ],
        ];

        $now = date('Y-m-d H:i:s');
        $rows = [
            [
                'template_key' => 'starter_split_image_text',
                'name' => 'Split Feature (Image Left + Text & CTA Right)',
                'scope' => 'section',
                'category' => 'features',
                'source_plugin' => 'NarvinPageBuilder',
                'tree_json' => json_encode($splitSectionTree, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'is_global' => 0,
            ],
            [
                'template_key' => 'starter_storefront_home',
                'name' => 'Starter Storefront Home Layout',
                'scope' => 'page',
                'category' => 'home',
                'source_plugin' => 'NarvinPageBuilder',
                'tree_json' => json_encode($starterHomeTree, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'is_global' => 0,
            ],
        ];

        foreach ($rows as $row) {
            $sqlData = [
                ['fieldName' => 'template_key', 'value' => $row['template_key'], 'type' => 'string'],
                ['fieldName' => 'name', 'value' => $row['name'], 'type' => 'string'],
                ['fieldName' => 'scope', 'value' => $row['scope'], 'type' => 'string'],
                ['fieldName' => 'category', 'value' => $row['category'], 'type' => 'string'],
                ['fieldName' => 'source_plugin', 'value' => $row['source_plugin'], 'type' => 'string'],
                ['fieldName' => 'tree_json', 'value' => (string)$row['tree_json'], 'type' => 'string'],
                ['fieldName' => 'is_global', 'value' => $row['is_global'], 'type' => 'integer'],
                ['fieldName' => 'created_at', 'value' => $now, 'type' => 'string'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ];
            $this->executeInstallerDbPerform(TABLE_NARVIN_PB_TEMPLATES, $sqlData);
        }
    }
}
