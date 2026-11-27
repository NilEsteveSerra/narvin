<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\BannerCountdownWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\ButtonWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\CategoryGridWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\GlobalTemplateWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\HeadingWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\HtmlWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\ImageWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\ProductGridWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\SliderWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\SpacerDividerWidget;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core\TextWidget;

class WidgetRegistry
{
    private static ?self $instance = null;

    /** @var array<string, WidgetInterface> */
    private array $widgets = [];

    /** @var array<string, list<array{key: string, label: string, owner: string}>> */
    private array $extraVariants = [];

    private bool $booted = false;

    private function __construct() {}

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        self::$instance->boot();
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        $coreWidgets = [
            new HeadingWidget(),
            new TextWidget(),
            new ImageWidget(),
            new ButtonWidget(),
            new HtmlWidget(),
            new SpacerDividerWidget(),
            new SliderWidget(),
            new BannerCountdownWidget(),
            new ProductGridWidget(),
            new CategoryGridWidget(),
            new GlobalTemplateWidget(),
        ];

        foreach ($coreWidgets as $widget) {
            $this->register($widget);
        }

        if (isset($GLOBALS['zco_notifier']) && is_object($GLOBALS['zco_notifier'])) {
            $registryRef = $this;
            $GLOBALS['zco_notifier']->notify('NOTIFY_NARVIN_PB_REGISTER_WIDGETS', $this, $registryRef);
        }
    }

    public function register(WidgetInterface $widget): void
    {
        $this->widgets[$widget->getType()] = $widget;
    }

    public function registerVariant(string $widgetType, string $variantKey, string $label, string $ownerPlugin = 'Custom'): void
    {
        if (preg_match('/^[a-z0-9_-]{1,64}$/', $variantKey) !== 1) {
            return;
        }
        $this->extraVariants[$widgetType] ??= [];
        foreach ($this->extraVariants[$widgetType] as $existing) {
            if ($existing['key'] === $variantKey) {
                return;
            }
        }
        $this->extraVariants[$widgetType][] = [
            'key' => $variantKey,
            'label' => $label,
            'owner' => $ownerPlugin,
        ];
    }

    public function get(string $type): ?WidgetInterface
    {
        return $this->widgets[$type] ?? null;
    }

    /**
     * @return array<string, WidgetInterface>
     */
    public function all(): array
    {
        return $this->widgets;
    }

    public function getVariantsFor(string $widgetType): array
    {
        $widget = $this->get($widgetType);
        $base = $widget !== null ? $widget->getVariants() : [];
        $extra = $this->extraVariants[$widgetType] ?? [];

        $merged = [];
        $seen = [];
        foreach (array_merge($base, $extra) as $variant) {
            if (!isset($variant['key']) || isset($seen[$variant['key']])) {
                continue;
            }
            $seen[$variant['key']] = true;
            $merged[] = $variant;
        }
        return $merged;
    }

    public function exportForEditor(): array
    {
        $exported = [];
        foreach ($this->widgets as $type => $widget) {
            $exported[] = [
                'type' => $type,
                'title' => $widget->getTitle(),
                'category' => $widget->getCategory(),
                'icon' => $widget->getIcon(),
                'owner' => $widget->getOwnerPlugin(),
                'variants' => $this->getVariantsFor($type),
                'schema' => $widget->getSchema(),
                'defaults' => $widget->getDefaults(),
            ];
        }
        return $exported;
    }
}
