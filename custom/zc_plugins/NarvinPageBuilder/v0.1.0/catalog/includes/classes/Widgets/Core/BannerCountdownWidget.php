<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class BannerCountdownWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'banner_countdown';
    }

    public function getTitle(): string
    {
        return 'Promo Banner & Countdown';
    }

    public function getCategory(): string
    {
        return 'marketing';
    }

    public function getIcon(): string
    {
        return 'PRM';
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'image', 'label' => 'Banner Image', 'type' => 'image', 'default' => ''],
            ['name' => 'alt', 'label' => 'Image Alt Text', 'type' => 'text', 'default' => 'Promotional Offer'],
            [
                'name' => 'loading_priority',
                'label' => 'Image Loading Priority',
                'type' => 'select',
                'default' => 'normal',
                'options' => [
                    ['value' => 'normal', 'label' => 'Normal (default)'],
                    ['value' => 'lazy', 'label' => 'Below the fold (lazy)'],
                    ['value' => 'high', 'label' => 'Hero LCP (high fetchpriority)'],
                ],
            ],
            ['name' => 'badge', 'label' => 'Offer Badge', 'type' => 'text', 'default' => 'Limited Offer'],
            ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'default' => 'Flash Sale Ends Soon'],
            ['name' => 'subtitle', 'label' => 'Subtitle', 'type' => 'text', 'default' => 'Save up to 30% on selected items.'],
            ['name' => 'price_text', 'label' => 'Highlight Price / Discount', 'type' => 'text', 'default' => ''],
            ['name' => 'end_datetime', 'label' => 'Countdown End (YYYY-MM-DDTHH:MM or ISO)', 'type' => 'text', 'default' => ''],
            ['name' => 'expired_text', 'label' => 'Expired Text', 'type' => 'text', 'default' => 'Offer ended'],
            ['name' => 'cta_label', 'label' => 'Button Label', 'type' => 'text', 'default' => 'View Deals'],
            ['name' => 'cta_url', 'label' => 'Button URL', 'type' => 'url', 'default' => 'index.php?main_page=specials'],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $endDate = self::sanitizeText($settings['end_datetime'] ?? '', 40);
        if ($endDate !== '' && strtotime($endDate) === false) {
            $endDate = '';
        }

        return [
            'image' => HtmlSanitizer::sanitizeImageSrc($settings['image'] ?? ''),
            'alt' => self::sanitizeText($settings['alt'] ?? '', 250),
            'loading_priority' => self::sanitizeChoice($settings['loading_priority'] ?? 'normal', ['normal', 'lazy', 'high'], 'normal'),
            'badge' => self::sanitizeText($settings['badge'] ?? '', 80),
            'title' => self::sanitizeText($settings['title'] ?? '', 200),
            'subtitle' => self::sanitizeText($settings['subtitle'] ?? '', 400),
            'price_text' => self::sanitizeText($settings['price_text'] ?? '', 80),
            'end_datetime' => $endDate,
            'expired_text' => self::sanitizeText($settings['expired_text'] ?? 'Offer ended', 80),
            'cta_label' => self::sanitizeText($settings['cta_label'] ?? '', 80),
            'cta_url' => HtmlSanitizer::sanitizeUrl($settings['cta_url'] ?? ''),
        ];
    }
}
