<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\Cartzilla8Template\Widgets;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

/**
 * Cartzilla 8 Hero Slider widget (cz8_hero_slider) with Swiper & LCP image priority control.
 */
class HeroSliderWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'cz8_hero_slider';
    }

    public function getTitle(): string
    {
        return 'Cartzilla Hero Slider';
    }

    public function getCategory(): string
    {
        return 'theme';
    }

    public function getIcon(): string
    {
        return 'HRO';
    }

    public function getOwnerPlugin(): string
    {
        return 'Cartzilla8Template';
    }

    public function getVariants(): array
    {
        return [
            ['key' => 'electronics', 'label' => 'Electronics Split Hero', 'owner' => 'Cartzilla8Template'],
            ['key' => 'boxed', 'label' => 'Boxed Gradient Hero', 'owner' => 'Cartzilla8Template'],
        ];
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'is_lcp', 'label' => 'Above the fold (first slide uses high LCP priority)', 'type' => 'checkbox', 'default' => true],
            ['name' => 'autoplay', 'label' => 'Autoplay', 'type' => 'checkbox', 'default' => true],
            ['name' => 'interval_ms', 'label' => 'Autoplay interval (ms)', 'type' => 'number', 'min' => 2000, 'max' => 15000, 'default' => 5500],
            ['name' => 'show_arrows', 'label' => 'Show prev/next arrows', 'type' => 'checkbox', 'default' => true],
            ['name' => 'show_dots', 'label' => 'Show pagination dots', 'type' => 'checkbox', 'default' => true],
            [
                'name' => 'bg_style',
                'label' => 'Hero Backdrop Style',
                'type' => 'select',
                'default' => 'gradient_blue',
                'options' => [
                    ['value' => 'gradient_blue', 'label' => 'Electronics Soft Gradient'],
                    ['value' => 'dark', 'label' => 'Dark Showcase'],
                    ['value' => 'light', 'label' => 'Body Tertiary'],
                    ['value' => 'primary_subtle', 'label' => 'Primary Subtle'],
                ],
            ],
            [
                'name' => 'slides',
                'label' => 'Hero Slides',
                'type' => 'repeater',
                'default' => [
                    [
                        'image' => '',
                        'mobile_image' => '',
                        'alt' => 'Flagship wireless headphones',
                        'eyebrow' => 'Feel the real quality sound',
                        'title' => 'Headphones ProMax',
                        'subtitle' => 'Spatial audio, adaptive active noise cancellation, and 40-hour battery life.',
                        'price_label' => 'From $249.00',
                        'cta_label' => 'Shop now',
                        'cta_url' => 'index.php?main_page=products_new',
                    ],
                    [
                        'image' => '',
                        'mobile_image' => '',
                        'alt' => 'Smartwatch & wearable deals',
                        'eyebrow' => 'New season arrivals',
                        'title' => 'Smart Watch Series 8',
                        'subtitle' => 'Bright OLED display, dual-band GPS, and precision health sensors.',
                        'price_label' => 'From $329.00',
                        'cta_label' => 'Explore deals',
                        'cta_url' => 'index.php?main_page=specials',
                    ],
                ],
                'fields' => [
                    ['name' => 'image', 'label' => 'Desktop Image', 'type' => 'image'],
                    ['name' => 'mobile_image', 'label' => 'Mobile Image (optional)', 'type' => 'image'],
                    ['name' => 'alt', 'label' => 'Image Alt Text', 'type' => 'text'],
                    ['name' => 'eyebrow', 'label' => 'Eyebrow / Tagline', 'type' => 'text'],
                    ['name' => 'title', 'label' => 'Slide Title', 'type' => 'text'],
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'type' => 'textarea', 'rows' => 2],
                    ['name' => 'price_label', 'label' => 'Price Highlight (optional)', 'type' => 'text'],
                    ['name' => 'cta_label', 'label' => 'Button Label', 'type' => 'text'],
                    ['name' => 'cta_url', 'label' => 'Button URL', 'type' => 'url'],
                ],
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $rawSlides = isset($settings['slides']) && is_array($settings['slides']) ? $settings['slides'] : [];
        $slides = [];
        foreach (array_slice($rawSlides, 0, 8) as $slide) {
            if (!is_array($slide)) {
                continue;
            }
            $slides[] = [
                'image' => HtmlSanitizer::sanitizeImageSrc($slide['image'] ?? ''),
                'mobile_image' => HtmlSanitizer::sanitizeImageSrc($slide['mobile_image'] ?? ''),
                'alt' => self::sanitizeText($slide['alt'] ?? '', 250),
                'eyebrow' => self::sanitizeText($slide['eyebrow'] ?? '', 120),
                'title' => self::sanitizeText($slide['title'] ?? '', 200),
                'subtitle' => self::sanitizeText($slide['subtitle'] ?? '', 400),
                'price_label' => self::sanitizeText($slide['price_label'] ?? '', 80),
                'cta_label' => self::sanitizeText($slide['cta_label'] ?? '', 80),
                'cta_url' => HtmlSanitizer::sanitizeUrl($slide['cta_url'] ?? ''),
            ];
        }

        return [
            'is_lcp' => self::sanitizeBool($settings['is_lcp'] ?? true, true),
            'autoplay' => self::sanitizeBool($settings['autoplay'] ?? true, true),
            'interval_ms' => self::sanitizeInt($settings['interval_ms'] ?? 5500, 2000, 15000, 5500),
            'show_arrows' => self::sanitizeBool($settings['show_arrows'] ?? true, true),
            'show_dots' => self::sanitizeBool($settings['show_dots'] ?? true, true),
            'bg_style' => self::sanitizeChoice(
                $settings['bg_style'] ?? 'gradient_blue',
                ['gradient_blue', 'dark', 'light', 'primary_subtle'],
                'gradient_blue'
            ),
            'slides' => $slides,
        ];
    }

    protected function getCustomViewPath(): ?string
    {
        return dirname(__DIR__, 2) . '/templates/cartzilla8/templates/pagebuilder/widgets/' . $this->getType() . '.php';
    }
}
