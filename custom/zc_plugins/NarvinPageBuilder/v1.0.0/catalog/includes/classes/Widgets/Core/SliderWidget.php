<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class SliderWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'slider';
    }

    public function getTitle(): string
    {
        return 'Hero / Slider';
    }

    public function getCategory(): string
    {
        return 'media';
    }

    public function getIcon(): string
    {
        return 'SLD';
    }

    public function getVariants(): array
    {
        return [
            ['key' => 'default', 'label' => 'Standard Slider', 'owner' => 'NarvinPageBuilder'],
            ['key' => 'hero', 'label' => 'Hero Showcase', 'owner' => 'NarvinPageBuilder'],
        ];
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'is_lcp', 'label' => 'Above the fold (first slide uses high LCP priority)', 'type' => 'checkbox', 'default' => true],
            ['name' => 'autoplay', 'label' => 'Autoplay', 'type' => 'checkbox', 'default' => true],
            ['name' => 'interval_ms', 'label' => 'Autoplay interval (ms)', 'type' => 'number', 'min' => 2000, 'max' => 15000, 'default' => 5000],
            ['name' => 'show_arrows', 'label' => 'Show prev/next arrows', 'type' => 'checkbox', 'default' => true],
            ['name' => 'show_dots', 'label' => 'Show pagination dots', 'type' => 'checkbox', 'default' => true],
            [
                'name' => 'slides',
                'label' => 'Slides',
                'type' => 'repeater',
                'default' => [
                    [
                        'image' => '',
                        'mobile_image' => '',
                        'alt' => 'Slide 1',
                        'badge' => 'Featured',
                        'title' => 'Hero Headline',
                        'subtitle' => 'Compelling subtitle text for this slide.',
                        'cta_label' => 'Shop Now',
                        'cta_url' => 'index.php?main_page=products_new',
                        'text_align' => 'start',
                        'overlay_opacity' => '0.35',
                    ],
                ],
                'fields' => [
                    ['name' => 'image', 'label' => 'Desktop Image', 'type' => 'image'],
                    ['name' => 'mobile_image', 'label' => 'Mobile Image (optional)', 'type' => 'image'],
                    ['name' => 'alt', 'label' => 'Image Alt Text', 'type' => 'text'],
                    ['name' => 'badge', 'label' => 'Badge / Eyebrow', 'type' => 'text'],
                    ['name' => 'title', 'label' => 'Slide Title', 'type' => 'text'],
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'type' => 'textarea', 'rows' => 2],
                    ['name' => 'cta_label', 'label' => 'Button Label', 'type' => 'text'],
                    ['name' => 'cta_url', 'label' => 'Button URL', 'type' => 'url'],
                    [
                        'name' => 'text_align',
                        'label' => 'Content Align',
                        'type' => 'select',
                        'options' => [
                            ['value' => 'start', 'label' => 'Left'],
                            ['value' => 'center', 'label' => 'Center'],
                            ['value' => 'end', 'label' => 'Right'],
                        ],
                    ],
                    ['name' => 'overlay_opacity', 'label' => 'Overlay Opacity (0 - 0.9)', 'type' => 'text'],
                ],
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $rawSlides = isset($settings['slides']) && is_array($settings['slides']) ? $settings['slides'] : [];
        $slides = [];
        foreach (array_slice($rawSlides, 0, 12) as $slide) {
            if (!is_array($slide)) {
                continue;
            }
            $opacity = isset($slide['overlay_opacity']) && is_numeric($slide['overlay_opacity'])
                ? max(0.0, min(0.9, (float)$slide['overlay_opacity']))
                : 0.35;

            $slides[] = [
                'image' => HtmlSanitizer::sanitizeImageSrc($slide['image'] ?? ''),
                'mobile_image' => HtmlSanitizer::sanitizeImageSrc($slide['mobile_image'] ?? ''),
                'alt' => self::sanitizeText($slide['alt'] ?? '', 250),
                'badge' => self::sanitizeText($slide['badge'] ?? '', 80),
                'title' => self::sanitizeText($slide['title'] ?? '', 200),
                'subtitle' => self::sanitizeText($slide['subtitle'] ?? '', 400),
                'cta_label' => self::sanitizeText($slide['cta_label'] ?? '', 80),
                'cta_url' => HtmlSanitizer::sanitizeUrl($slide['cta_url'] ?? ''),
                'text_align' => self::sanitizeChoice($slide['text_align'] ?? 'start', ['start', 'center', 'end'], 'start'),
                'overlay_opacity' => (string)$opacity,
            ];
        }

        return [
            'is_lcp' => self::sanitizeBool($settings['is_lcp'] ?? true, true),
            'autoplay' => self::sanitizeBool($settings['autoplay'] ?? true, true),
            'interval_ms' => self::sanitizeInt($settings['interval_ms'] ?? 5000, 2000, 15000, 5000),
            'show_arrows' => self::sanitizeBool($settings['show_arrows'] ?? true, true),
            'show_dots' => self::sanitizeBool($settings['show_dots'] ?? true, true),
            'slides' => $slides,
        ];
    }
}
