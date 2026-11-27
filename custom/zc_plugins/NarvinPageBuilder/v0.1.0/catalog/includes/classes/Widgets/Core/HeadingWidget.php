<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class HeadingWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'heading';
    }

    public function getTitle(): string
    {
        return 'Heading';
    }

    public function getCategory(): string
    {
        return 'basic';
    }

    public function getIcon(): string
    {
        return 'H';
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'text', 'label' => 'Heading text', 'type' => 'text', 'default' => 'Section Heading'],
            ['name' => 'subtitle', 'label' => 'Subtitle (optional)', 'type' => 'text', 'default' => ''],
            [
                'name' => 'tag',
                'label' => 'HTML Tag',
                'type' => 'select',
                'default' => 'h2',
                'options' => [
                    ['value' => 'h1', 'label' => 'H1'],
                    ['value' => 'h2', 'label' => 'H2'],
                    ['value' => 'h3', 'label' => 'H3'],
                    ['value' => 'h4', 'label' => 'H4'],
                    ['value' => 'h5', 'label' => 'H5'],
                    ['value' => 'h6', 'label' => 'H6'],
                ],
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        return [
            'text' => self::sanitizeText($settings['text'] ?? 'Section Heading', 300),
            'subtitle' => self::sanitizeText($settings['subtitle'] ?? '', 500),
            'tag' => self::sanitizeChoice($settings['tag'] ?? 'h2', ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], 'h2'),
        ];
    }
}
