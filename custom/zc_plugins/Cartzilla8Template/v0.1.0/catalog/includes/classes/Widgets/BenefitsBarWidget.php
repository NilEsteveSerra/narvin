<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\Cartzilla8Template\Widgets;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

/**
 * Cartzilla 8 Store Benefits / Trust Bar widget (cz8_benefits_bar).
 */
class BenefitsBarWidget extends AbstractWidget
{
    private const ALLOWED_ICONS = [
        'ci-delivery',
        'ci-delivery-2',
        'ci-truck',
        'ci-credit-card',
        'ci-refresh-cw',
        'ci-chat',
        'ci-headphones-2',
        'ci-check-shield',
        'ci-gift',
        'ci-award',
        'ci-zap',
    ];

    public function getType(): string
    {
        return 'cz8_benefits_bar';
    }

    public function getTitle(): string
    {
        return 'Cartzilla Benefits Bar';
    }

    public function getCategory(): string
    {
        return 'theme';
    }

    public function getIcon(): string
    {
        return 'BEN';
    }

    public function getOwnerPlugin(): string
    {
        return 'Cartzilla8Template';
    }

    public function getVariants(): array
    {
        return [
            ['key' => 'default', 'label' => 'Icon Strip', 'owner' => 'Cartzilla8Template'],
            ['key' => 'bordered', 'label' => 'Bordered Cards', 'owner' => 'Cartzilla8Template'],
        ];
    }

    public function getSchema(): array
    {
        return [
            [
                'name' => 'columns_desktop',
                'label' => 'Columns (Desktop)',
                'type' => 'select',
                'default' => '4',
                'options' => [
                    ['value' => '2', 'label' => '2 columns'],
                    ['value' => '3', 'label' => '3 columns'],
                    ['value' => '4', 'label' => '4 columns'],
                ],
            ],
            [
                'name' => 'items',
                'label' => 'Benefit Items',
                'type' => 'repeater',
                'default' => [
                    [
                        'icon' => 'ci-delivery',
                        'title' => 'Free Shipping & Returns',
                        'description' => 'For all orders over $100',
                    ],
                    [
                        'icon' => 'ci-credit-card',
                        'title' => 'Secure Payment',
                        'description' => 'We ensure secure payment',
                    ],
                    [
                        'icon' => 'ci-refresh-cw',
                        'title' => 'Money Back Guarantee',
                        'description' => 'Returning money within 30 days',
                    ],
                    [
                        'icon' => 'ci-chat',
                        'title' => '24/7 Customer Support',
                        'description' => 'Friendly customer support',
                    ],
                ],
                'fields' => [
                    [
                        'name' => 'icon',
                        'label' => 'Cartzilla Icon',
                        'type' => 'select',
                        'options' => [
                            ['value' => 'ci-delivery', 'label' => 'Delivery Box'],
                            ['value' => 'ci-delivery-2', 'label' => 'Express Delivery'],
                            ['value' => 'ci-truck', 'label' => 'Shipping Truck'],
                            ['value' => 'ci-credit-card', 'label' => 'Credit Card'],
                            ['value' => 'ci-refresh-cw', 'label' => 'Money Back / Returns'],
                            ['value' => 'ci-chat', 'label' => '24/7 Chat Support'],
                            ['value' => 'ci-headphones-2', 'label' => 'Headset Support'],
                            ['value' => 'ci-check-shield', 'label' => 'Warranty Shield'],
                            ['value' => 'ci-gift', 'label' => 'Gift / Bonus'],
                            ['value' => 'ci-award', 'label' => 'Certified Quality'],
                            ['value' => 'ci-zap', 'label' => 'Fast Dispatch'],
                        ],
                    ],
                    ['name' => 'title', 'label' => 'Title', 'type' => 'text'],
                    ['name' => 'description', 'label' => 'Description', 'type' => 'text'],
                ],
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $rawItems = isset($settings['items']) && is_array($settings['items']) ? $settings['items'] : [];
        $items = [];
        foreach (array_slice($rawItems, 0, 6) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $items[] = [
                'icon' => self::sanitizeChoice($item['icon'] ?? 'ci-delivery', self::ALLOWED_ICONS, 'ci-delivery'),
                'title' => self::sanitizeText($item['title'] ?? '', 120),
                'description' => self::sanitizeText($item['description'] ?? '', 200),
            ];
        }

        return [
            'columns_desktop' => self::sanitizeChoice((string)($settings['columns_desktop'] ?? '4'), ['2', '3', '4'], '4'),
            'items' => $items,
        ];
    }

    protected function getCustomViewPath(): ?string
    {
        return dirname(__DIR__, 2) . '/templates/cartzilla8/templates/pagebuilder/widgets/' . $this->getType() . '.php';
    }
}
