<?php

declare(strict_types=1);

if (!defined('IS_ADMIN_FLAG') && !defined('IS_AJAX_REQUEST')) {
    die('Illegal Access');
}

/**
 * Catalog observer for Cartzilla 8 Template:
 * - Converts zenCssButton() submit & button outputs to clean Bootstrap 5 markup
 * - Registers Cartzilla 8 layout/card variants with NarvinPageBuilder WidgetRegistry
 * - Ensures Cartzilla 8 language defines are available on storefront requests
 */
class zcObserverCartzilla8Template extends base
{
    private const PRIMARY_BUTTON_NAMES = [
        'button_in_cart',
        'button_submit',
        'button_checkout',
        'button_confirm_order',
        'button_continue_checkout',
        'button_login',
        'button_send',
        'button_save',
        'button_search',
        'button_update',
        'button_create_account',
        'button_reviews',
        'submit_button',
    ];

    private const DANGER_BUTTON_NAMES = [
        'button_delete',
        'button_remove',
        'small_delete',
    ];

    private const SMALL_BUTTON_NAMES = [
        'button_update_cart',
        'small_edit',
        'small_view',
        'small_delete',
    ];

    /** @var array<string, array<int, array<string, mixed>>> */
    private static array $centerboxProducts = [
        'featured' => [],
        'new' => [],
        'specials' => [],
    ];

    public function __construct()
    {
        $this->attach($this, [
            'NOTIFY_ZEN_CSS_BUTTON_SUBMIT',
            'NOTIFY_ZEN_CSS_BUTTON_BUTTON',
            'NOTIFY_HTML_HEAD_END',
            'NOTIFY_NARVIN_PB_REGISTER_WIDGETS',
            'NOTIFY_MODULES_FEATURED_PRODUCTS_B4_LIST_BOX',
            'NOTIFY_MODULES_NEW_PRODUCTS_B4_LIST_BOX',
            'NOTIFY_MODULES_SPECIALS_INDEX_B4_LIST_BOX',
        ]);
    }

    public static function resetCenterboxProducts(string $bucket): void
    {
        self::$centerboxProducts[$bucket] = [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function consumeCenterboxProducts(string $bucket): array
    {
        $items = self::$centerboxProducts[$bucket] ?? [];
        self::$centerboxProducts[$bucket] = [];
        return $items;
    }

    public function notify_zen_css_button_submit(&$class, string $eventID, mixed $params, mixed &$cssButton): void
    {
        if (!$this->isCartzilla8Active() || !is_array($params)) {
            return;
        }
        $cssButton = $this->renderButton('submit', $params);
    }

    public function notify_zen_css_button_button(&$class, string $eventID, mixed $params, mixed &$cssButton): void
    {
        if (!$this->isCartzilla8Active() || !is_array($params)) {
            return;
        }
        $cssButton = $this->renderButton('button', $params);
    }

    public function notify_html_head_end(&$class, string $eventID, mixed $params = []): void
    {
        if (!$this->isCartzilla8Active()) {
            return;
        }
        self::loadLanguageDefines();
    }

    public function notify_narvin_pb_register_widgets(&$class, string $eventID, mixed $params = [], mixed &$registry = null): void
    {
        $target = is_object($registry) ? $registry : (is_object($class) ? $class : null);
        if (!is_object($target)) {
            return;
        }

        if (method_exists($target, 'register')) {
            $widgetDir = dirname(__DIR__) . '/Widgets';
            $widgetClasses = [
                'HeroSliderWidget.php' => \Zencart\Plugins\Catalog\Cartzilla8Template\Widgets\HeroSliderWidget::class,
                'BentoPromoWidget.php' => \Zencart\Plugins\Catalog\Cartzilla8Template\Widgets\BentoPromoWidget::class,
                'BenefitsBarWidget.php' => \Zencart\Plugins\Catalog\Cartzilla8Template\Widgets\BenefitsBarWidget::class,
                'BrandStripWidget.php' => \Zencart\Plugins\Catalog\Cartzilla8Template\Widgets\BrandStripWidget::class,
                'DealCountdownWidget.php' => \Zencart\Plugins\Catalog\Cartzilla8Template\Widgets\DealCountdownWidget::class,
            ];
            foreach ($widgetClasses as $file => $fqcn) {
                $path = $widgetDir . '/' . $file;
                if (!class_exists($fqcn) && is_file($path)) {
                    require_once $path;
                }
                if (class_exists($fqcn)) {
                    $target->register(new $fqcn());
                }
            }
        }

        if (method_exists($target, 'registerVariant')) {
            $target->registerVariant('product_grid', 'electronics', 'Cartzilla 8 Electronics Card', 'Cartzilla8Template');
            $target->registerVariant('category_grid', 'electronics', 'Cartzilla 8 Electronics Grid', 'Cartzilla8Template');
            $target->registerVariant('slider', 'electronics_hero', 'Cartzilla 8 Electronics Hero Slider', 'Cartzilla8Template');
            $target->registerVariant('banner_countdown', 'electronics_deals', 'Cartzilla 8 Deals Countdown', 'Cartzilla8Template');
            $target->registerVariant('button', 'pill', 'Cartzilla 8 Pill Button', 'Cartzilla8Template');
        }
    }

    public function notify_modules_featured_products_b4_list_box(&$class, string $eventID, mixed $params = [], mixed &$data = null, mixed &$priceHtml = null): void
    {
        $this->collectCenterboxProduct('featured', $data, (string)$priceHtml);
    }

    public function notify_modules_new_products_b4_list_box(&$class, string $eventID, mixed $params = [], mixed &$data = null, mixed &$priceHtml = null): void
    {
        $this->collectCenterboxProduct('new', $data, (string)$priceHtml);
    }

    public function notify_modules_specials_index_b4_list_box(&$class, string $eventID, mixed $params = [], mixed &$data = null, mixed &$priceHtml = null): void
    {
        $badge = defined('TEXT_CZ8_SALE_BADGE') ? TEXT_CZ8_SALE_BADGE : 'Sale';
        $this->collectCenterboxProduct('specials', $data, (string)$priceHtml, $badge);
    }

    public function update(&$class, string $eventID, mixed $param1 = [], mixed &$param2 = null, mixed &$param3 = null): void
    {
        match ($eventID) {
            'NOTIFY_ZEN_CSS_BUTTON_SUBMIT' => $this->notify_zen_css_button_submit($class, $eventID, $param1, $param2),
            'NOTIFY_ZEN_CSS_BUTTON_BUTTON' => $this->notify_zen_css_button_button($class, $eventID, $param1, $param2),
            'NOTIFY_HTML_HEAD_END' => $this->notify_html_head_end($class, $eventID, $param1),
            'NOTIFY_NARVIN_PB_REGISTER_WIDGETS' => $this->notify_narvin_pb_register_widgets($class, $eventID, $param1, $param2),
            'NOTIFY_MODULES_FEATURED_PRODUCTS_B4_LIST_BOX' => $this->notify_modules_featured_products_b4_list_box($class, $eventID, $param1, $param2, $param3),
            'NOTIFY_MODULES_NEW_PRODUCTS_B4_LIST_BOX' => $this->notify_modules_new_products_b4_list_box($class, $eventID, $param1, $param2, $param3),
            'NOTIFY_MODULES_SPECIALS_INDEX_B4_LIST_BOX' => $this->notify_modules_specials_index_b4_list_box($class, $eventID, $param1, $param2, $param3),
            default => null,
        };
    }

    private function collectCenterboxProduct(string $bucket, mixed $data, string $priceHtml, string $badge = ''): void
    {
        if (!$this->isCartzilla8Active() || !is_array($data)) {
            return;
        }
        $pid = (int)($data['products_id'] ?? 0);
        if ($pid <= 0) {
            return;
        }
        $cPathParam = !empty($data['master_categories_id']) && function_exists('zen_get_generated_category_path_rev')
            ? 'cPath=' . zen_get_generated_category_path_rev($data['master_categories_id']) . '&products_id=' . $pid
            : 'products_id=' . $pid;
        $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
        $url = function_exists('zen_href_link')
            ? zen_href_link($infoPage, $cPathParam)
            : ('index.php?main_page=product_info&products_id=' . $pid);
        $name = (string)($data['products_name'] ?? (function_exists('zen_get_products_name') ? zen_get_products_name($pid) : ''));
        $rawImage = trim((string)($data['products_image'] ?? ''));
        $image = $rawImage !== '' ? ((defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/') . ltrim($rawImage, '/')) : '';

        self::$centerboxProducts[$bucket][] = [
            'id' => $pid,
            'name' => $name,
            'image' => $image,
            'url' => $url,
            'price_html' => $priceHtml,
            'badge' => $badge,
            'has_attributes' => function_exists('zen_has_product_attributes') ? zen_has_product_attributes($pid, false) : false,
        ];
    }

    /**
     * Load lang.cartzilla8.php definitions (English fallback + active session language).
     */
    public static function loadLanguageDefines(): void
    {
        $langRoot = dirname(__DIR__, 2) . '/languages';
        $activeLang = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($_SESSION['language'] ?? 'english')) ?: 'english';

        $files = [$langRoot . '/english/lang.cartzilla8.php'];
        if ($activeLang !== 'english') {
            $files[] = $langRoot . '/' . $activeLang . '/lang.cartzilla8.php';
        }

        $merged = [];
        foreach ($files as $file) {
            if (is_file($file)) {
                $loaded = require $file;
                if (is_array($loaded)) {
                    $merged = array_merge($merged, $loaded);
                }
            }
        }

        foreach ($merged as $key => $value) {
            if (is_string($key) && $key !== '' && !defined($key)) {
                define($key, (string)$value);
            }
        }
    }

    private function isCartzilla8Active(): bool
    {
        return ($GLOBALS['template_dir'] ?? '') === 'cartzilla8';
    }

    /**
     * @param array<string, mixed> $params
     */
    private function renderButton(string $type, array $params): string
    {
        $buttonName = trim((string)($params['button_name'] ?? ''));
        $text = (string)($params['text'] ?? '');
        $secClass = trim((string)($params['sec_class'] ?? ''));
        $parameters = (string)($params['parameters'] ?? '');

        $bsClasses = ['btn'];
        if (in_array($buttonName, self::DANGER_BUTTON_NAMES, true)) {
            $bsClasses[] = 'btn-outline-danger';
        } elseif ($type === 'submit' || in_array($buttonName, self::PRIMARY_BUTTON_NAMES, true)) {
            $bsClasses[] = 'btn-primary';
        } else {
            $bsClasses[] = 'btn-outline-secondary';
        }

        if (in_array($buttonName, self::SMALL_BUTTON_NAMES, true)) {
            $bsClasses[] = 'btn-sm';
        }

        foreach (preg_split('/\s+/', $secClass) ?: [] as $extraClass) {
            $cleanClass = preg_replace('/[^a-zA-Z0-9_-]/', '', $extraClass) ?? '';
            if ($cleanClass !== '' && !in_array($cleanClass, $bsClasses, true)) {
                $bsClasses[] = $cleanClass;
            }
        }

        if (preg_match('/\bclass\s*=\s*"([^"]*)"/i', $parameters, $classMatch)) {
            $mergedClasses = trim(implode(' ', $bsClasses) . ' ' . $classMatch[1]);
            $parameters = (string)preg_replace('/\bclass\s*=\s*"[^"]*"/i', '', $parameters, 1);
        } else {
            $mergedClasses = implode(' ', $bsClasses);
        }

        $escapedClasses = htmlspecialchars($mergedClasses, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $cleanParameters = $parameters !== '' ? ' ' . ltrim($parameters) : '';

        if ($type === 'submit') {
            return '<button type="submit" class="' . $escapedClasses . '"' . $cleanParameters . '>' . $text . '</button>';
        }

        return '<span class="' . $escapedClasses . '"' . $cleanParameters . '>' . $text . '</span>';
    }
}
