<?php

declare(strict_types=1);

use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    private const CONFIG_GROUP_TITLE = 'Cartzilla 8 Template';
    private const HOME_TEMPLATE_KEY = 'cz8_home_electronics';
    private const HOME_ZONE_KEY = 'home_main_electronics';
    private const HOME_ZONE_TEMPLATE = 'cartzilla8';

    protected function validateInstall(): bool
    {
        return $this->ensurePageBuilderEnabled();
    }

    protected function validateEnable(): bool
    {
        return $this->ensurePageBuilderEnabled();
    }

    protected function validateUpgrade(string $oldVersion): bool
    {
        return $this->ensurePageBuilderEnabled();
    }

    protected function executeInstall()
    {
        $this->loadPluginDefinitions();
        $this->ensureConfigurationKeys();
        $this->registerAdminPage();
        $this->seedPageBuilderHome();

        parent::executeInstall();
        return true;
    }

    protected function executeUpgrade($oldVersion)
    {
        $this->loadPluginDefinitions();
        $this->ensureConfigurationKeys();
        $this->registerAdminPage();
        $this->seedPageBuilderHome();

        parent::executeUpgrade($oldVersion);
        return true;
    }

    protected function executeUninstall()
    {
        $this->loadPluginDefinitions();

        zen_deregister_admin_pages(['toolsCartzilla8Theme']);
        $this->deleteConfigurationKeys([
            'CARTZILLA8_SETTINGS_JSON',
        ]);
        $this->deleteConfigurationGroup(self::CONFIG_GROUP_TITLE);
        $this->removePageBuilderSeeds();

        parent::executeUninstall();
        return true;
    }

    private function loadPluginDefinitions(): void
    {
        if (!defined('FILENAME_CARTZILLA8_THEME')) {
            require_once dirname(__DIR__) . '/filenames.php';
        }
        if (!defined('TABLE_NARVIN_PB_TEMPLATES') || !defined('TABLE_NARVIN_PB_LAYOUTS') || !defined('TABLE_NARVIN_PB_LAYOUT_CONTENT')) {
            $candidates = glob(dirname(__DIR__, 3) . '/NarvinPageBuilder/v*/database_tables.php') ?: [];
            if ($candidates !== []) {
                rsort($candidates);
                require_once $candidates[0];
            }
        }
    }

    private function ensurePageBuilderEnabled(): bool
    {
        $sql = 'SELECT status FROM ' . TABLE_PLUGIN_CONTROL . " WHERE unique_key = 'NarvinPageBuilder' AND status = 1";
        $result = $this->executeInstallerSelectQuery($sql, 1);
        if ($result !== false && !$result->EOF) {
            return true;
        }

        $message = defined('ERROR_CARTZILLA8_REQUIRES_PAGE_BUILDER')
            ? ERROR_CARTZILLA8_REQUIRES_PAGE_BUILDER
            : 'Cartzilla 8 Template requires Narvin Page Builder to be installed and enabled before installing or enabling.';
        $this->errorContainer->addError(0, $message, false, $message);
        return false;
    }

    private function ensureConfigurationKeys(): void
    {
        $groupId = $this->getOrCreateConfigGroupId(
            self::CONFIG_GROUP_TITLE,
            'Configuration settings for Cartzilla 8 Template'
        );

        $this->addConfigurationKey('CARTZILLA8_SETTINGS_JSON', [
            'configuration_title' => 'Cartzilla 8 Theme Settings JSON',
            'configuration_value' => '{}',
            'configuration_description' => 'JSON payload storing Cartzilla 8 theme customization settings.',
            'configuration_group_id' => $groupId,
            'sort_order' => 10,
        ]);
    }

    private function registerAdminPage(): void
    {
        zen_deregister_admin_pages(['toolsCartzilla8Theme']);
        zen_register_admin_page(
            'toolsCartzilla8Theme',
            'BOX_TOOLS_CARTZILLA8_THEME',
            'FILENAME_CARTZILLA8_THEME',
            '',
            'tools',
            'Y',
            26
        );
    }

    private function seedPageBuilderHome(): void
    {
        if (!defined('TABLE_NARVIN_PB_TEMPLATES') || !defined('TABLE_NARVIN_PB_LAYOUTS') || !defined('TABLE_NARVIN_PB_LAYOUT_CONTENT')) {
            return;
        }
        if (!$this->tableExists(TABLE_NARVIN_PB_TEMPLATES) || !$this->tableExists(TABLE_NARVIN_PB_LAYOUTS) || !$this->tableExists(TABLE_NARVIN_PB_LAYOUT_CONTENT)) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $defaultTreeJson = json_encode($this->buildElectronicsHomeTree('en'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{"version":1,"nodes":[]}';

        // 1. Idempotently seed reusable page template cz8_home_electronics
        $tplSql = 'SELECT template_id FROM ' . TABLE_NARVIN_PB_TEMPLATES
            . " WHERE template_key = '" . $this->dbConn->prepare_input(self::HOME_TEMPLATE_KEY) . "' LIMIT 1";
        $tplRes = $this->executeInstallerSelectQuery($tplSql, 1);
        if ($tplRes !== false && $tplRes->EOF) {
            $this->executeInstallerDbPerform(TABLE_NARVIN_PB_TEMPLATES, [
                ['fieldName' => 'template_key', 'value' => self::HOME_TEMPLATE_KEY, 'type' => 'string'],
                ['fieldName' => 'name', 'value' => 'Cartzilla 8 Electronics Storefront Home', 'type' => 'string'],
                ['fieldName' => 'scope', 'value' => 'page', 'type' => 'string'],
                ['fieldName' => 'category', 'value' => 'home', 'type' => 'string'],
                ['fieldName' => 'source_plugin', 'value' => 'Cartzilla8Template', 'type' => 'string'],
                ['fieldName' => 'tree_json', 'value' => $defaultTreeJson, 'type' => 'string'],
                ['fieldName' => 'is_global', 'value' => 0, 'type' => 'integer'],
                ['fieldName' => 'created_at', 'value' => $now, 'type' => 'string'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ]);
        }

        // 2. Idempotently seed active zone home_main_electronics for cartzilla8
        $layoutSql = 'SELECT layout_id FROM ' . TABLE_NARVIN_PB_LAYOUTS
            . " WHERE layout_key = '" . $this->dbConn->prepare_input(self::HOME_ZONE_KEY) . "'"
            . " AND template_key = '" . $this->dbConn->prepare_input(self::HOME_ZONE_TEMPLATE) . "' LIMIT 1";
        $layoutRes = $this->executeInstallerSelectQuery($layoutSql, 1);

        $layoutId = 0;
        if ($layoutRes !== false && !$layoutRes->EOF) {
            $layoutId = (int)$layoutRes->fields['layout_id'];
        } else {
            $this->executeInstallerDbPerform(TABLE_NARVIN_PB_LAYOUTS, [
                ['fieldName' => 'layout_key', 'value' => self::HOME_ZONE_KEY, 'type' => 'string'],
                ['fieldName' => 'layout_type', 'value' => 'zone', 'type' => 'string'],
                ['fieldName' => 'title', 'value' => 'Cartzilla 8 Electronics Home Main', 'type' => 'string'],
                ['fieldName' => 'slug', 'value' => '', 'type' => 'string'],
                ['fieldName' => 'template_key', 'value' => self::HOME_ZONE_TEMPLATE, 'type' => 'string'],
                ['fieldName' => 'status', 'value' => 1, 'type' => 'integer'],
                ['fieldName' => 'sort_order', 'value' => 10, 'type' => 'integer'],
                ['fieldName' => 'created_at', 'value' => $now, 'type' => 'string'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ]);
            $layoutId = (int)$this->dbConn->insert_ID();
        }

        if ($layoutId <= 0) {
            return;
        }

        foreach ($this->getInstalledLanguages() as $lang) {
            $langId = (int)$lang['id'];
            $langCode = strtolower((string)$lang['code']);
            if ($langId <= 0) {
                continue;
            }

            $contentCheckSql = 'SELECT layout_id FROM ' . TABLE_NARVIN_PB_LAYOUT_CONTENT
                . ' WHERE layout_id = ' . $layoutId . ' AND language_id = ' . $langId . ' LIMIT 1';
            $contentCheck = $this->executeInstallerSelectQuery($contentCheckSql, 1);
            if ($contentCheck !== false && !$contentCheck->EOF) {
                continue;
            }

            $treeJson = json_encode($this->buildElectronicsHomeTree($langCode), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: $defaultTreeJson;
            $this->executeInstallerDbPerform(TABLE_NARVIN_PB_LAYOUT_CONTENT, [
                ['fieldName' => 'layout_id', 'value' => $layoutId, 'type' => 'integer'],
                ['fieldName' => 'language_id', 'value' => $langId, 'type' => 'integer'],
                ['fieldName' => 'tree_json', 'value' => $treeJson, 'type' => 'string'],
                ['fieldName' => 'meta_title', 'value' => '', 'type' => 'string'],
                ['fieldName' => 'meta_description', 'value' => '', 'type' => 'string'],
                ['fieldName' => 'updated_at', 'value' => $now, 'type' => 'string'],
            ]);
        }
    }

    private function removePageBuilderSeeds(): void
    {
        if (defined('TABLE_NARVIN_PB_TEMPLATES') && $this->tableExists(TABLE_NARVIN_PB_TEMPLATES)) {
            $this->executeInstallerSql(
                'DELETE FROM ' . TABLE_NARVIN_PB_TEMPLATES . " WHERE source_plugin = 'Cartzilla8Template'"
            );
        }

        if (!defined('TABLE_NARVIN_PB_LAYOUTS') || !$this->tableExists(TABLE_NARVIN_PB_LAYOUTS)) {
            return;
        }

        $sql = 'SELECT layout_id FROM ' . TABLE_NARVIN_PB_LAYOUTS
            . " WHERE layout_key = '" . $this->dbConn->prepare_input(self::HOME_ZONE_KEY) . "'"
            . " AND template_key = '" . $this->dbConn->prepare_input(self::HOME_ZONE_TEMPLATE) . "'";
        $res = $this->executeInstallerSelectQuery($sql);
        $layoutIds = [];
        if ($res !== false) {
            foreach ($res as $row) {
                $id = (int)($row['layout_id'] ?? 0);
                if ($id > 0) {
                    $layoutIds[] = $id;
                }
            }
        }

        if ($layoutIds !== [] && defined('TABLE_NARVIN_PB_LAYOUT_CONTENT') && $this->tableExists(TABLE_NARVIN_PB_LAYOUT_CONTENT)) {
            $this->executeInstallerSql(
                'DELETE FROM ' . TABLE_NARVIN_PB_LAYOUT_CONTENT . ' WHERE layout_id IN (' . implode(',', $layoutIds) . ')'
            );
        }

        $this->executeInstallerSql(
            'DELETE FROM ' . TABLE_NARVIN_PB_LAYOUTS
            . " WHERE layout_key = '" . $this->dbConn->prepare_input(self::HOME_ZONE_KEY) . "'"
            . " AND template_key = '" . $this->dbConn->prepare_input(self::HOME_ZONE_TEMPLATE) . "'"
        );
    }

    private function tableExists(string $tableName): bool
    {
        $sql = "SHOW TABLES LIKE '" . $this->dbConn->prepare_input($tableName) . "'";
        $res = $this->executeInstallerSelectQuery($sql, 1);
        return $res !== false && !$res->EOF;
    }

    /**
     * @return list<array{id: int, code: string}>
     */
    private function getInstalledLanguages(): array
    {
        if (!defined('TABLE_LANGUAGES')) {
            return [['id' => 1, 'code' => 'en']];
        }
        $sql = 'SELECT languages_id, code FROM ' . TABLE_LANGUAGES . ' ORDER BY sort_order ASC, languages_id ASC';
        $res = $this->executeInstallerSelectQuery($sql);
        $langs = [];
        if ($res !== false) {
            foreach ($res as $row) {
                $langs[] = [
                    'id' => (int)($row['languages_id'] ?? 0),
                    'code' => (string)($row['code'] ?? 'en'),
                ];
            }
        }
        return $langs !== [] ? $langs : [['id' => 1, 'code' => 'en'], ['id' => 2, 'code' => 'es']];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildElectronicsHomeTree(string $langCode): array
    {
        $isEs = ($langCode === 'es');

        return [
            'version' => 1,
            'nodes' => [
                [
                    'id' => 'cz8_sec_hero',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container', 'direction' => 'column'],
                        'spacing' => ['desktop' => ['pt' => '16px', 'pb' => '24px']],
                    ],
                    'children' => [
                        [
                            'id' => 'cz8_w_hero_slider',
                            'node_type' => 'widget',
                            'widget_type' => 'cz8_hero_slider',
                            'variant' => 'electronics',
                            'settings' => [
                                'is_lcp' => true,
                                'autoplay' => true,
                                'interval_ms' => 5500,
                                'show_arrows' => true,
                                'show_dots' => true,
                                'bg_style' => 'gradient_blue',
                                'slides' => [
                                    [
                                        'image' => '',
                                        'mobile_image' => '',
                                        'alt' => $isEs ? 'Auriculares inalámbricos ProMax' : 'Wireless Headphones ProMax',
                                        'eyebrow' => $isEs ? 'Siente la calidad real del sonido' : 'Feel the real quality sound',
                                        'title' => 'Headphones ProMax',
                                        'subtitle' => $isEs
                                            ? 'Audio espacial, cancelación activa de ruido adaptativa y 40 horas de batería.'
                                            : 'Spatial audio, adaptive active noise cancellation, and 40-hour battery life.',
                                        'price_label' => $isEs ? 'Desde $249.00' : 'From $249.00',
                                        'cta_label' => $isEs ? 'Comprar ahora' : 'Shop now',
                                        'cta_url' => 'index.php?main_page=products_new',
                                    ],
                                    [
                                        'image' => '',
                                        'mobile_image' => '',
                                        'alt' => $isEs ? 'Reloj inteligente Serie 8' : 'Smart Watch Series 8',
                                        'eyebrow' => $isEs ? 'Novedades de temporada' : 'New season arrivals',
                                        'title' => 'Smart Watch Series 8',
                                        'subtitle' => $isEs
                                            ? 'Pantalla OLED brillante, GPS de doble banda y sensores de precisión.'
                                            : 'Bright OLED display, dual-band GPS, and precision health sensors.',
                                        'price_label' => $isEs ? 'Desde $329.00' : 'From $329.00',
                                        'cta_label' => $isEs ? 'Ver ofertas' : 'Explore deals',
                                        'cta_url' => 'index.php?main_page=specials',
                                    ],
                                ],
                            ],
                            'style' => [],
                        ],
                    ],
                ],
                [
                    'id' => 'cz8_sec_benefits',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container', 'direction' => 'column'],
                        'spacing' => ['desktop' => ['pb' => '32px']],
                    ],
                    'children' => [
                        [
                            'id' => 'cz8_w_benefits',
                            'node_type' => 'widget',
                            'widget_type' => 'cz8_benefits_bar',
                            'variant' => 'default',
                            'settings' => [
                                'columns_desktop' => '4',
                                'items' => [
                                    [
                                        'icon' => 'ci-delivery',
                                        'title' => $isEs ? 'Envío y devoluciones gratis' : 'Free Shipping & Returns',
                                        'description' => $isEs ? 'En pedidos superiores a $100' : 'For all orders over $100',
                                    ],
                                    [
                                        'icon' => 'ci-credit-card',
                                        'title' => $isEs ? 'Pago 100% seguro' : 'Secure Payment',
                                        'description' => $isEs ? 'Garantizamos pagos cifrados' : 'We ensure secure payment',
                                    ],
                                    [
                                        'icon' => 'ci-refresh-cw',
                                        'title' => $isEs ? 'Garantía de reembolso' : 'Money Back Guarantee',
                                        'description' => $isEs ? 'Devolución en 30 días' : 'Returning money within 30 days',
                                    ],
                                    [
                                        'icon' => 'ci-chat',
                                        'title' => $isEs ? 'Soporte al cliente 24/7' : '24/7 Customer Support',
                                        'description' => $isEs ? 'Asistencia técnica cercana' : 'Friendly customer support',
                                    ],
                                ],
                            ],
                            'style' => [],
                        ],
                    ],
                ],
                [
                    'id' => 'cz8_sec_bento',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container', 'direction' => 'column'],
                        'spacing' => ['desktop' => ['pb' => '40px']],
                    ],
                    'children' => [
                        [
                            'id' => 'cz8_w_bento',
                            'node_type' => 'widget',
                            'widget_type' => 'cz8_bento_promo',
                            'variant' => 'electronics',
                            'settings' => [
                                'section_title' => '',
                                'cards' => [
                                    [
                                        'badge' => $isEs ? 'Ahorra hasta un 25%' : 'Save up to 25%',
                                        'title' => $isEs ? 'Portátiles y Workstations' : 'Next-Gen Laptops & Workstations',
                                        'subtitle' => $isEs ? 'Rendimiento ultraligero para creadores y desarrolladores.' : 'Ultra-thin performance engineered for creators and developers.',
                                        'price_label' => $isEs ? 'Desde $899' : 'From $899',
                                        'cta_label' => $isEs ? 'Ver portátiles' : 'Shop laptops',
                                        'cta_url' => 'index.php?main_page=products_new',
                                        'image' => '',
                                        'alt' => $isEs ? 'Portátiles y Workstations' : 'Laptops & Workstations',
                                        'tone' => 'dark',
                                    ],
                                    [
                                        'badge' => $isEs ? 'Tendencia' : 'Trending',
                                        'title' => $isEs ? 'Hogar inteligente y Audio' : 'Smart Home & Audio',
                                        'subtitle' => $isEs ? 'Altavoces inteligentes y auriculares de estudio.' : 'Voice-ready speakers and studio earbuds.',
                                        'price_label' => $isEs ? 'Desde $79' : 'From $79',
                                        'cta_label' => $isEs ? 'Explorar audio' : 'Explore audio',
                                        'cta_url' => 'index.php?main_page=featured_products',
                                        'image' => '',
                                        'alt' => $isEs ? 'Hogar inteligente y Audio' : 'Smart Home & Audio',
                                        'tone' => 'primary',
                                    ],
                                    [
                                        'badge' => $isEs ? 'Oferta flash' : 'Hot Deal',
                                        'title' => $isEs ? 'Cámaras 4K y Objetivos' : '4K Cameras & Lenses',
                                        'subtitle' => $isEs ? 'Captura cada detalle con nitidez profesional.' : 'Capture crisp detail in every frame.',
                                        'price_label' => $isEs ? 'Hasta 30% dto.' : 'Up to 30% off',
                                        'cta_label' => $isEs ? 'Ver ofertas' : 'View specials',
                                        'cta_url' => 'index.php?main_page=specials',
                                        'image' => '',
                                        'alt' => $isEs ? 'Cámaras y Objetivos' : 'Cameras & Lenses',
                                        'tone' => 'info',
                                    ],
                                ],
                            ],
                            'style' => [],
                        ],
                    ],
                ],
                [
                    'id' => 'cz8_sec_trending',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container', 'direction' => 'column'],
                        'spacing' => ['desktop' => ['pb' => '40px']],
                    ],
                    'children' => [
                        [
                            'id' => 'cz8_w_trending_products',
                            'node_type' => 'widget',
                            'widget_type' => 'product_grid',
                            'variant' => 'electronics',
                            'settings' => [
                                'title' => $isEs ? 'Productos en tendencia' : 'Trending products',
                                'source' => 'new',
                                'limit' => 8,
                                'display_mode' => 'grid',
                                'columns_desktop' => '4',
                                'show_price' => true,
                                'show_add_to_cart' => true,
                            ],
                            'style' => [],
                        ],
                    ],
                ],
                [
                    'id' => 'cz8_sec_deals',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container', 'direction' => 'column'],
                        'spacing' => ['desktop' => ['pb' => '40px']],
                    ],
                    'children' => [
                        [
                            'id' => 'cz8_w_deal_countdown',
                            'node_type' => 'widget',
                            'widget_type' => 'cz8_deal_countdown',
                            'variant' => 'electronics',
                            'settings' => [
                                'title' => $isEs ? 'Ofertas especiales para ti' : 'Special offers for you',
                                'badge' => $isEs ? 'Tiempo limitado' : 'Limited Time',
                                'end_datetime' => '',
                                'expired_text' => $isEs ? 'Oferta finalizada' : 'Offer ended',
                                'view_all_label' => $isEs ? 'Ver todo' : 'View all',
                                'view_all_url' => 'index.php?main_page=specials',
                                'source' => 'specials',
                                'limit' => 4,
                                'show_price' => true,
                                'show_add_to_cart' => true,
                            ],
                            'style' => [],
                        ],
                    ],
                ],
                [
                    'id' => 'cz8_sec_categories',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container', 'direction' => 'column'],
                        'spacing' => ['desktop' => ['pb' => '40px']],
                    ],
                    'children' => [
                        [
                            'id' => 'cz8_w_categories',
                            'node_type' => 'widget',
                            'widget_type' => 'category_grid',
                            'variant' => 'electronics',
                            'settings' => [
                                'title' => $isEs ? 'Comprar por categoría' : 'Shop by category',
                                'source' => 'top_level',
                                'limit' => 6,
                                'display_mode' => 'grid',
                                'columns_desktop' => '6',
                                'show_counts' => true,
                            ],
                            'style' => [],
                        ],
                    ],
                ],
                [
                    'id' => 'cz8_sec_brands',
                    'node_type' => 'container',
                    'style' => [
                        'layout' => ['width' => 'container', 'direction' => 'column'],
                        'spacing' => ['desktop' => ['pb' => '48px']],
                    ],
                    'children' => [
                        [
                            'id' => 'cz8_w_brands',
                            'node_type' => 'widget',
                            'widget_type' => 'cz8_brand_strip',
                            'variant' => 'grid',
                            'settings' => [
                                'title' => $isEs ? 'Marcas destacadas' : 'Popular brands',
                                'source' => 'manufacturers',
                                'limit' => 6,
                                'brands' => [
                                    ['name' => 'Apple', 'logo' => '', 'url' => 'index.php?main_page=index'],
                                    ['name' => 'Sony', 'logo' => '', 'url' => 'index.php?main_page=index'],
                                    ['name' => 'Samsung', 'logo' => '', 'url' => 'index.php?main_page=index'],
                                    ['name' => 'LG', 'logo' => '', 'url' => 'index.php?main_page=index'],
                                    ['name' => 'Canon', 'logo' => '', 'url' => 'index.php?main_page=index'],
                                    ['name' => 'Bose', 'logo' => '', 'url' => 'index.php?main_page=index'],
                                ],
                            ],
                            'style' => [],
                        ],
                    ],
                ],
            ],
        ];
    }
}
