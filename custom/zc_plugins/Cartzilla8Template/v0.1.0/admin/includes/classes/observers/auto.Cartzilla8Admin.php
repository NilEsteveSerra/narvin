<?php

declare(strict_types=1);

if (!defined('IS_ADMIN_FLAG') || IS_ADMIN_FLAG !== true) {
    die('Illegal Access');
}

/**
 * Admin observer for Cartzilla 8 Template:
 * Registers Cartzilla 8 Page Builder widgets, layout variants, and language defines
 * when NarvinPageBuilder boots WidgetRegistry inside the Zen Cart Admin editor.
 */
class zcObserverCartzilla8Admin extends base
{
    public function __construct()
    {
        $this->attach($this, [
            'NOTIFY_NARVIN_PB_REGISTER_WIDGETS',
        ]);
    }

    public function notify_narvin_pb_register_widgets(&$class, string $eventID, mixed $params = [], mixed &$registry = null): void
    {
        $target = is_object($registry) ? $registry : (is_object($class) ? $class : null);
        if (!is_object($target)) {
            return;
        }

        self::loadCatalogLanguageDefines();

        if (method_exists($target, 'register')) {
            $widgetDir = dirname(__DIR__, 4) . '/catalog/includes/classes/Widgets';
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

    public function update(&$class, string $eventID, mixed $param1 = [], mixed &$param2 = null, mixed &$param3 = null): void
    {
        if ($eventID === 'NOTIFY_NARVIN_PB_REGISTER_WIDGETS') {
            $this->notify_narvin_pb_register_widgets($class, $eventID, $param1, $param2);
        }
    }

    private static function loadCatalogLanguageDefines(): void
    {
        $langRoot = dirname(__DIR__, 4) . '/catalog/includes/languages';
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
}
