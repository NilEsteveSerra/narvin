<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class ProductGridWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'product_grid';
    }

    public function getTitle(): string
    {
        return 'Product Grid / Carousel';
    }

    public function getCategory(): string
    {
        return 'ecommerce';
    }

    public function getIcon(): string
    {
        return 'PRD';
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'Section Title (optional)', 'type' => 'text', 'default' => 'Featured Products'],
            [
                'name' => 'source',
                'label' => 'Product Source',
                'type' => 'select',
                'default' => 'new',
                'options' => [
                    ['value' => 'new', 'label' => 'New Products'],
                    ['value' => 'featured', 'label' => 'Featured Products'],
                    ['value' => 'specials', 'label' => 'Specials / On Sale'],
                    ['value' => 'bestsellers', 'label' => 'Best Sellers'],
                    ['value' => 'category', 'label' => 'By Category ID'],
                    ['value' => 'manual_ids', 'label' => 'Manual Product IDs'],
                ],
            ],
            ['name' => 'category_id', 'label' => 'Category ID (when source = Category)', 'type' => 'number', 'min' => 0, 'max' => 999999, 'default' => 0],
            ['name' => 'manual_ids', 'label' => 'Product IDs (comma separated)', 'type' => 'product_ids', 'default' => ''],
            ['name' => 'limit', 'label' => 'Max Products (1-24)', 'type' => 'number', 'min' => 1, 'max' => 24, 'default' => 8],
            [
                'name' => 'display_mode',
                'label' => 'Display Mode',
                'type' => 'select',
                'default' => 'grid',
                'options' => [
                    ['value' => 'grid', 'label' => 'Grid'],
                    ['value' => 'carousel', 'label' => 'Carousel'],
                ],
            ],
            [
                'name' => 'columns_desktop',
                'label' => 'Columns (Desktop)',
                'type' => 'select',
                'default' => '4',
                'options' => [
                    ['value' => '2', 'label' => '2 columns'],
                    ['value' => '3', 'label' => '3 columns'],
                    ['value' => '4', 'label' => '4 columns'],
                    ['value' => '6', 'label' => '6 columns'],
                ],
            ],
            ['name' => 'show_price', 'label' => 'Show price', 'type' => 'checkbox', 'default' => true],
            ['name' => 'show_add_to_cart', 'label' => 'Show Add to Cart button', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $rawVal = $settings['manual_ids'] ?? '';
        $manualRaw = is_scalar($rawVal) ? (string)$rawVal : '';
        $ids = array_values(array_unique(array_filter(array_map('intval', preg_split('/[^0-9]+/', $manualRaw) ?: []))));
        $ids = array_slice($ids, 0, 24);

        return [
            'title' => self::sanitizeText($settings['title'] ?? '', 200),
            'source' => self::sanitizeChoice($settings['source'] ?? 'new', ['new', 'featured', 'specials', 'bestsellers', 'category', 'manual_ids'], 'new'),
            'category_id' => self::sanitizeInt($settings['category_id'] ?? 0, 0, 999999, 0),
            'manual_ids' => implode(',', $ids),
            'limit' => self::sanitizeInt($settings['limit'] ?? 8, 1, 24, 8),
            'display_mode' => self::sanitizeChoice($settings['display_mode'] ?? 'grid', ['grid', 'carousel'], 'grid'),
            'columns_desktop' => self::sanitizeChoice((string)($settings['columns_desktop'] ?? '4'), ['2', '3', '4', '6'], '4'),
            'show_price' => self::sanitizeBool($settings['show_price'] ?? true, true),
            'show_add_to_cart' => self::sanitizeBool($settings['show_add_to_cart'] ?? true, true),
        ];
    }

    protected function prepareViewData(array $settings, string $variant, array $context): array
    {
        $settings['products'] = $this->fetchProducts($settings, (int)($context['language_id'] ?? ($_SESSION['languages_id'] ?? 1)));
        return $settings;
    }

    private function fetchProducts(array $settings, int $languageId): array
    {
        global $db;
        if (!is_object($db)) {
            return [];
        }

        $limit = max(1, min(24, (int)($settings['limit'] ?? 8)));
        $source = (string)($settings['source'] ?? 'new');

        $select = 'SELECT DISTINCT p.products_id, p.products_image, p.products_price, p.products_tax_class_id, '
            . 'p.products_model, p.products_quantity, p.master_categories_id, pd.products_name '
            . 'FROM ' . TABLE_PRODUCTS . ' p '
            . 'INNER JOIN ' . TABLE_PRODUCTS_DESCRIPTION . ' pd ON pd.products_id = p.products_id AND pd.language_id = :langId: ';
        $where = ' WHERE p.products_status = 1 ';
        $order = ' ORDER BY p.products_date_added DESC, p.products_id DESC ';

        if ($source === 'featured') {
            $select .= 'INNER JOIN ' . TABLE_FEATURED . ' f ON f.products_id = p.products_id ';
            $where .= ' AND f.status = 1 ';
            $order = ' ORDER BY f.featured_date_added DESC, p.products_id DESC ';
        } elseif ($source === 'specials') {
            $select .= 'INNER JOIN ' . TABLE_SPECIALS . ' s ON s.products_id = p.products_id ';
            $where .= ' AND s.status = 1 ';
            $order = ' ORDER BY s.specials_date_added DESC, p.products_id DESC ';
        } elseif ($source === 'bestsellers') {
            $where .= ' AND p.products_ordered > 0 ';
            $order = ' ORDER BY p.products_ordered DESC, p.products_id DESC ';
        } elseif ($source === 'category') {
            $catId = (int)($settings['category_id'] ?? 0);
            if ($catId <= 0) {
                return [];
            }
            $select .= 'INNER JOIN ' . TABLE_PRODUCTS_TO_CATEGORIES . ' p2c ON p2c.products_id = p.products_id ';
            $where .= ' AND p2c.categories_id = :catId: ';
            $order = ' ORDER BY p.products_sort_order ASC, p.products_id DESC ';
        } elseif ($source === 'manual_ids') {
            $idList = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($settings['manual_ids'] ?? ''))))));
            if ($idList === []) {
                return [];
            }
            $where .= ' AND p.products_id IN (' . implode(',', $idList) . ') ';
            $order = ' ORDER BY FIELD(p.products_id, ' . implode(',', $idList) . ') ';
        }

        $sql = $select . $where . $order . ' LIMIT ' . $limit;
        $sql = $db->bindVars($sql, ':langId:', $languageId, 'integer');
        if ($source === 'category') {
            $sql = $db->bindVars($sql, ':catId:', (int)($settings['category_id'] ?? 0), 'integer');
        }

        $res = $db->Execute($sql);
        $products = [];
        foreach ($res as $row) {
            $pid = (int)$row['products_id'];
            $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
            $url = function_exists('zen_href_link')
                ? zen_href_link($infoPage, 'products_id=' . $pid)
                : ('index.php?main_page=product_info&products_id=' . $pid);
            $cartUrl = function_exists('zen_href_link')
                ? zen_href_link(FILENAME_DEFAULT, 'action=buy_now&products_id=' . $pid)
                : ('index.php?main_page=index&action=buy_now&products_id=' . $pid);
            $priceHtml = function_exists('zen_get_products_display_price')
                ? (string)zen_get_products_display_price($pid)
                : number_format((float)$row['products_price'], 2);

            $image = trim((string)$row['products_image']);
            $imageSrc = $image !== '' ? ((defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/') . $image) : '';

            $products[] = [
                'id' => $pid,
                'name' => (string)$row['products_name'],
                'model' => (string)$row['products_model'],
                'image' => $imageSrc,
                'url' => $url,
                'buy_now_url' => $cartUrl,
                'price_html' => $priceHtml,
            ];
        }

        return $products;
    }
}
