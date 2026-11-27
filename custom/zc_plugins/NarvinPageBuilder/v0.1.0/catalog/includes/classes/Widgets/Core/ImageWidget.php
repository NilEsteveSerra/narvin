<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class ImageWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'image';
    }

    public function getTitle(): string
    {
        return 'Image';
    }

    public function getCategory(): string
    {
        return 'media';
    }

    public function getIcon(): string
    {
        return 'IMG';
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'src', 'label' => 'Image', 'type' => 'image', 'default' => ''],
            ['name' => 'alt', 'label' => 'Alt text', 'type' => 'text', 'default' => ''],
            ['name' => 'caption', 'label' => 'Caption (optional)', 'type' => 'text', 'default' => ''],
            ['name' => 'link_url', 'label' => 'Link URL (optional)', 'type' => 'url', 'default' => ''],
            [
                'name' => 'link_target',
                'label' => 'Open link in',
                'type' => 'select',
                'default' => '_self',
                'options' => [
                    ['value' => '_self', 'label' => 'Same window'],
                    ['value' => '_blank', 'label' => 'New tab'],
                ],
            ],
            [
                'name' => 'aspect_ratio',
                'label' => 'Aspect Ratio',
                'type' => 'select',
                'default' => 'auto',
                'options' => [
                    ['value' => 'auto', 'label' => 'Natural (auto)'],
                    ['value' => '16x9', 'label' => '16:9'],
                    ['value' => '4x3', 'label' => '4:3'],
                    ['value' => '1x1', 'label' => '1:1 Square'],
                    ['value' => '3x4', 'label' => '3:4 Portrait'],
                ],
            ],
            [
                'name' => 'object_fit',
                'label' => 'Object Fit',
                'type' => 'select',
                'default' => 'cover',
                'options' => [
                    ['value' => 'cover', 'label' => 'Cover'],
                    ['value' => 'contain', 'label' => 'Contain'],
                ],
            ],
            [
                'name' => 'loading_priority',
                'label' => 'Loading Priority',
                'type' => 'select',
                'default' => 'normal',
                'options' => [
                    ['value' => 'normal', 'label' => 'Normal (default browser heuristic)'],
                    ['value' => 'lazy', 'label' => 'Below the fold (lazy)'],
                    ['value' => 'high', 'label' => 'Hero LCP (high fetchpriority)'],
                ],
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        return [
            'src' => HtmlSanitizer::sanitizeImageSrc($settings['src'] ?? ''),
            'alt' => self::sanitizeText($settings['alt'] ?? '', 250),
            'caption' => self::sanitizeText($settings['caption'] ?? '', 300),
            'link_url' => HtmlSanitizer::sanitizeUrl($settings['link_url'] ?? ''),
            'link_target' => self::sanitizeChoice($settings['link_target'] ?? '_self', ['_self', '_blank'], '_self'),
            'aspect_ratio' => self::sanitizeChoice($settings['aspect_ratio'] ?? 'auto', ['auto', '16x9', '4x3', '1x1', '3x4'], 'auto'),
            'object_fit' => self::sanitizeChoice($settings['object_fit'] ?? 'cover', ['cover', 'contain'], 'cover'),
            'loading_priority' => self::sanitizeChoice($settings['loading_priority'] ?? 'normal', ['normal', 'lazy', 'high'], 'normal'),
        ];
    }
}
