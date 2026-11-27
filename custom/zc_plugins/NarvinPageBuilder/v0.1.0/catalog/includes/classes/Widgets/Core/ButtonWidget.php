<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class ButtonWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'button';
    }

    public function getTitle(): string
    {
        return 'Button / CTA';
    }

    public function getCategory(): string
    {
        return 'basic';
    }

    public function getIcon(): string
    {
        return 'BTN';
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'label', 'label' => 'Button label', 'type' => 'text', 'default' => 'Shop Now'],
            ['name' => 'url', 'label' => 'Link URL', 'type' => 'url', 'default' => 'index.php?main_page=products_new'],
            [
                'name' => 'target',
                'label' => 'Target',
                'type' => 'select',
                'default' => '_self',
                'options' => [
                    ['value' => '_self', 'label' => 'Same window'],
                    ['value' => '_blank', 'label' => 'New tab'],
                ],
            ],
            [
                'name' => 'style',
                'label' => 'Style',
                'type' => 'select',
                'default' => 'primary',
                'options' => [
                    ['value' => 'primary', 'label' => 'Primary'],
                    ['value' => 'secondary', 'label' => 'Secondary'],
                    ['value' => 'outline-primary', 'label' => 'Outline Primary'],
                    ['value' => 'dark', 'label' => 'Dark'],
                    ['value' => 'light', 'label' => 'Light'],
                    ['value' => 'link', 'label' => 'Text Link'],
                ],
            ],
            [
                'name' => 'size',
                'label' => 'Size',
                'type' => 'select',
                'default' => 'md',
                'options' => [
                    ['value' => 'sm', 'label' => 'Small'],
                    ['value' => 'md', 'label' => 'Medium'],
                    ['value' => 'lg', 'label' => 'Large'],
                ],
            ],
            ['name' => 'icon_class', 'label' => 'Icon CSS classes (optional, e.g. bi bi-arrow-right)', 'type' => 'text', 'default' => ''],
            ['name' => 'full_width', 'label' => 'Full width', 'type' => 'checkbox', 'default' => false],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        return [
            'label' => self::sanitizeText($settings['label'] ?? 'Shop Now', 120),
            'url' => HtmlSanitizer::sanitizeUrl($settings['url'] ?? '#'),
            'target' => self::sanitizeChoice($settings['target'] ?? '_self', ['_self', '_blank'], '_self'),
            'style' => self::sanitizeChoice($settings['style'] ?? 'primary', ['primary', 'secondary', 'outline-primary', 'dark', 'light', 'link'], 'primary'),
            'size' => self::sanitizeChoice($settings['size'] ?? 'md', ['sm', 'md', 'lg'], 'md'),
            'icon_class' => HtmlSanitizer::sanitizeClassList($settings['icon_class'] ?? ''),
            'full_width' => self::sanitizeBool($settings['full_width'] ?? false, false),
        ];
    }
}
