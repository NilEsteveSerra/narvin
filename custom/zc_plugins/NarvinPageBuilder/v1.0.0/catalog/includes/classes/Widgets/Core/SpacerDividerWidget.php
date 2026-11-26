<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\StyleSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class SpacerDividerWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'spacer_divider';
    }

    public function getTitle(): string
    {
        return 'Spacer / Divider';
    }

    public function getCategory(): string
    {
        return 'basic';
    }

    public function getIcon(): string
    {
        return '---';
    }

    public function getSchema(): array
    {
        return [
            [
                'name' => 'mode',
                'label' => 'Mode',
                'type' => 'select',
                'default' => 'spacer',
                'options' => [
                    ['value' => 'spacer', 'label' => 'Spacer (empty vertical space)'],
                    ['value' => 'divider', 'label' => 'Divider line'],
                ],
            ],
            ['name' => 'height', 'label' => 'Height (px or rem)', 'type' => 'text', 'default' => '24px'],
            ['name' => 'line_color', 'label' => 'Line color (divider)', 'type' => 'color', 'default' => '#dee2e6'],
            [
                'name' => 'line_style',
                'label' => 'Line style',
                'type' => 'select',
                'default' => 'solid',
                'options' => [
                    ['value' => 'solid', 'label' => 'Solid'],
                    ['value' => 'dashed', 'label' => 'Dashed'],
                    ['value' => 'dotted', 'label' => 'Dotted'],
                ],
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $height = StyleSanitizer::sanitizeDimension($settings['height'] ?? '24px', false);
        $lineColor = StyleSanitizer::sanitizeColor($settings['line_color'] ?? '#dee2e6');

        return [
            'mode' => self::sanitizeChoice($settings['mode'] ?? 'spacer', ['spacer', 'divider'], 'spacer'),
            'height' => $height !== '' ? $height : '24px',
            'line_color' => $lineColor !== '' ? $lineColor : '#dee2e6',
            'line_style' => self::sanitizeChoice($settings['line_style'] ?? 'solid', ['solid', 'dashed', 'dotted'], 'solid'),
        ];
    }
}
