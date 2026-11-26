<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\Cartzilla8Template\Widgets;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

/**
 * Cartzilla 8 Brand Strip widget (cz8_brand_strip).
 */
class BrandStripWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'cz8_brand_strip';
    }

    public function getTitle(): string
    {
        return 'Cartzilla Brand Strip';
    }

    public function getCategory(): string
    {
        return 'theme';
    }

    public function getIcon(): string
    {
        return 'BRD';
    }

    public function getOwnerPlugin(): string
    {
        return 'Cartzilla8Template';
    }

    public function getVariants(): array
    {
        return [
            ['key' => 'grid', 'label' => 'Responsive Brand Grid', 'owner' => 'Cartzilla8Template'],
            ['key' => 'carousel', 'label' => 'Swiper Brand Carousel', 'owner' => 'Cartzilla8Template'],
        ];
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'Section Title (optional)', 'type' => 'text', 'default' => 'Shop by brand'],
            [
                'name' => 'source',
                'label' => 'Brand Source',
                'type' => 'select',
                'default' => 'manufacturers',
                'options' => [
                    ['value' => 'manufacturers', 'label' => 'Store Manufacturers (with manual fallback)'],
                    ['value' => 'manual', 'label' => 'Manual Brand List'],
                ],
            ],
            ['name' => 'limit', 'label' => 'Max Brands (2-16)', 'type' => 'number', 'min' => 2, 'max' => 16, 'default' => 6],
            [
                'name' => 'brands',
                'label' => 'Manual Brands',
                'type' => 'repeater',
                'default' => [
                    ['name' => 'Apple', 'logo' => '', 'url' => 'index.php?main_page=index'],
                    ['name' => 'Sony', 'logo' => '', 'url' => 'index.php?main_page=index'],
                    ['name' => 'Samsung', 'logo' => '', 'url' => 'index.php?main_page=index'],
                    ['name' => 'LG', 'logo' => '', 'url' => 'index.php?main_page=index'],
                    ['name' => 'Canon', 'logo' => '', 'url' => 'index.php?main_page=index'],
                    ['name' => 'Bose', 'logo' => '', 'url' => 'index.php?main_page=index'],
                ],
                'fields' => [
                    ['name' => 'name', 'label' => 'Brand Name', 'type' => 'text'],
                    ['name' => 'logo', 'label' => 'Logo Image (optional)', 'type' => 'image'],
                    ['name' => 'url', 'label' => 'Brand URL', 'type' => 'url'],
                ],
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $rawBrands = isset($settings['brands']) && is_array($settings['brands']) ? $settings['brands'] : [];
        $brands = [];
        foreach (array_slice($rawBrands, 0, 16) as $brand) {
            if (!is_array($brand)) {
                continue;
            }
            $name = self::sanitizeText($brand['name'] ?? '', 120);
            if ($name === '') {
                continue;
            }
            $brands[] = [
                'name' => $name,
                'logo' => HtmlSanitizer::sanitizeImageSrc($brand['logo'] ?? ''),
                'url' => HtmlSanitizer::sanitizeUrl($brand['url'] ?? ''),
            ];
        }

        return [
            'title' => self::sanitizeText($settings['title'] ?? '', 200),
            'source' => self::sanitizeChoice($settings['source'] ?? 'manufacturers', ['manufacturers', 'manual'], 'manufacturers'),
            'limit' => self::sanitizeInt($settings['limit'] ?? 6, 2, 16, 6),
            'brands' => $brands,
        ];
    }

    protected function prepareViewData(array $settings, string $variant, array $context): array
    {
        $brands = isset($settings['brands']) && is_array($settings['brands']) ? $settings['brands'] : [];
        if (($settings['source'] ?? 'manufacturers') === 'manufacturers') {
            $dbBrands = $this->fetchManufacturers((int)($settings['limit'] ?? 6));
            if ($dbBrands !== []) {
                $brands = $dbBrands;
            }
        }
        $settings['resolved_brands'] = array_slice($brands, 0, max(2, min(16, (int)($settings['limit'] ?? 6))));
        return $settings;
    }

    protected function getCustomViewPath(): ?string
    {
        return dirname(__DIR__, 2) . '/templates/cartzilla8/templates/pagebuilder/widgets/' . $this->getType() . '.php';
    }

    /**
     * @return list<array{name: string, logo: string, url: string}>
     */
    private function fetchManufacturers(int $limit): array
    {
        global $db;
        if (!is_object($db) || !defined('TABLE_MANUFACTURERS')) {
            return [];
        }

        $safeLimit = max(2, min(16, $limit));
        $sql = 'SELECT manufacturers_id, manufacturers_name, manufacturers_image FROM '
            . TABLE_MANUFACTURERS . ' ORDER BY manufacturers_name ASC LIMIT ' . $safeLimit;
        $res = $db->Execute($sql);
        $list = [];
        foreach ($res as $row) {
            $mid = (int)($row['manufacturers_id'] ?? 0);
            $name = trim((string)($row['manufacturers_name'] ?? ''));
            if ($mid <= 0 || $name === '') {
                continue;
            }
            $img = trim((string)($row['manufacturers_image'] ?? ''));
            $logoSrc = $img !== '' ? ((defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/') . $img) : '';
            $url = function_exists('zen_href_link')
                ? zen_href_link(FILENAME_DEFAULT, 'manufacturers_id=' . $mid)
                : ('index.php?main_page=index&manufacturers_id=' . $mid);

            $list[] = [
                'name' => $name,
                'logo' => $logoSrc,
                'url' => $url,
            ];
        }
        return $list;
    }
}
