<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\Cartzilla8Template\Widgets;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

/**
 * Cartzilla 8 Bento Promotional Grid widget (cz8_bento_promo).
 */
class BentoPromoWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'cz8_bento_promo';
    }

    public function getTitle(): string
    {
        return 'Cartzilla Bento Promo Grid';
    }

    public function getCategory(): string
    {
        return 'theme';
    }

    public function getIcon(): string
    {
        return 'BNT';
    }

    public function getOwnerPlugin(): string
    {
        return 'Cartzilla8Template';
    }

    public function getVariants(): array
    {
        return [
            ['key' => 'electronics', 'label' => 'Electronics Asymmetric Bento', 'owner' => 'Cartzilla8Template'],
            ['key' => 'equal', 'label' => 'Equal Grid Cards', 'owner' => 'Cartzilla8Template'],
        ];
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'section_title', 'label' => 'Section Title (optional)', 'type' => 'text', 'default' => ''],
            [
                'name' => 'cards',
                'label' => 'Promo Cards (2-4)',
                'type' => 'repeater',
                'default' => [
                    [
                        'badge' => 'Save up to 25%',
                        'title' => 'Next-Gen Laptops & Workstations',
                        'subtitle' => 'Ultra-thin performance engineered for creators and developers.',
                        'price_label' => 'From $899',
                        'cta_label' => 'Shop laptops',
                        'cta_url' => 'index.php?main_page=products_new',
                        'image' => '',
                        'alt' => 'Laptops & Workstations',
                        'tone' => 'dark',
                    ],
                    [
                        'badge' => 'Trending',
                        'title' => 'Smart Home & Audio',
                        'subtitle' => 'Voice-ready speakers and studio earbuds.',
                        'price_label' => 'From $79',
                        'cta_label' => 'Explore audio',
                        'cta_url' => 'index.php?main_page=featured_products',
                        'image' => '',
                        'alt' => 'Smart Home & Audio',
                        'tone' => 'primary',
                    ],
                    [
                        'badge' => 'Hot Deal',
                        'title' => '4K Cameras & Lenses',
                        'subtitle' => 'Capture crisp detail in every frame.',
                        'price_label' => 'Up to 30% off',
                        'cta_label' => 'View specials',
                        'cta_url' => 'index.php?main_page=specials',
                        'image' => '',
                        'alt' => 'Cameras & Lenses',
                        'tone' => 'info',
                    ],
                ],
                'fields' => [
                    ['name' => 'badge', 'label' => 'Badge', 'type' => 'text'],
                    ['name' => 'title', 'label' => 'Card Title', 'type' => 'text'],
                    ['name' => 'subtitle', 'label' => 'Subtitle', 'type' => 'textarea', 'rows' => 2],
                    ['name' => 'price_label', 'label' => 'Price / Offer Label', 'type' => 'text'],
                    ['name' => 'cta_label', 'label' => 'Button Label', 'type' => 'text'],
                    ['name' => 'cta_url', 'label' => 'Button URL', 'type' => 'url'],
                    ['name' => 'image', 'label' => 'Image (optional)', 'type' => 'image'],
                    ['name' => 'alt', 'label' => 'Image Alt Text', 'type' => 'text'],
                    [
                        'name' => 'tone',
                        'label' => 'Card Tone',
                        'type' => 'select',
                        'options' => [
                            ['value' => 'dark', 'label' => 'Dark'],
                            ['value' => 'primary', 'label' => 'Primary'],
                            ['value' => 'info', 'label' => 'Info'],
                            ['value' => 'warning', 'label' => 'Warning'],
                            ['value' => 'light', 'label' => 'Light / Tertiary'],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $rawCards = isset($settings['cards']) && is_array($settings['cards']) ? $settings['cards'] : [];
        $cards = [];
        foreach (array_slice($rawCards, 0, 4) as $card) {
            if (!is_array($card)) {
                continue;
            }
            $cards[] = [
                'badge' => self::sanitizeText($card['badge'] ?? '', 60),
                'title' => self::sanitizeText($card['title'] ?? '', 180),
                'subtitle' => self::sanitizeText($card['subtitle'] ?? '', 300),
                'price_label' => self::sanitizeText($card['price_label'] ?? '', 80),
                'cta_label' => self::sanitizeText($card['cta_label'] ?? '', 80),
                'cta_url' => HtmlSanitizer::sanitizeUrl($card['cta_url'] ?? ''),
                'image' => HtmlSanitizer::sanitizeImageSrc($card['image'] ?? ''),
                'alt' => self::sanitizeText($card['alt'] ?? '', 250),
                'tone' => self::sanitizeChoice($card['tone'] ?? 'dark', ['dark', 'primary', 'info', 'warning', 'light'], 'dark'),
            ];
        }

        return [
            'section_title' => self::sanitizeText($settings['section_title'] ?? '', 200),
            'cards' => $cards,
        ];
    }

    protected function getCustomViewPath(): ?string
    {
        return dirname(__DIR__, 2) . '/templates/cartzilla8/templates/pagebuilder/widgets/' . $this->getType() . '.php';
    }
}
