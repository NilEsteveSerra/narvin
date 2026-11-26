<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class CategoryGridWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'category_grid';
    }

    public function getTitle(): string
    {
        return 'Category Grid / Carousel';
    }

    public function getCategory(): string
    {
        return 'ecommerce';
    }

    public function getIcon(): string
    {
        return 'CAT';
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'Section Title (optional)', 'type' => 'text', 'default' => 'Shop by Category'],
            [
                'name' => 'source',
                'label' => 'Category Source',
                'type' => 'select',
                'default' => 'top_level',
                'options' => [
                    ['value' => 'top_level', 'label' => 'Top-level categories'],
                    ['value' => 'parent', 'label' => 'Children of Parent Category ID'],
                    ['value' => 'manual_ids', 'label' => 'Manual Category IDs'],
                ],
            ],
            ['name' => 'parent_id', 'label' => 'Parent Category ID (when source = Children)', 'type' => 'number', 'min' => 0, 'max' => 999999, 'default' => 0],
            ['name' => 'manual_ids', 'label' => 'Category IDs (comma separated)', 'type' => 'category_ids', 'default' => ''],
            ['name' => 'limit', 'label' => 'Max Categories (1-24)', 'type' => 'number', 'min' => 1, 'max' => 24, 'default' => 8],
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
            ['name' => 'show_counts', 'label' => 'Show product count', 'type' => 'checkbox', 'default' => true],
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
            'source' => self::sanitizeChoice($settings['source'] ?? 'top_level', ['top_level', 'parent', 'manual_ids'], 'top_level'),
            'parent_id' => self::sanitizeInt($settings['parent_id'] ?? 0, 0, 999999, 0),
            'manual_ids' => implode(',', $ids),
            'limit' => self::sanitizeInt($settings['limit'] ?? 8, 1, 24, 8),
            'display_mode' => self::sanitizeChoice($settings['display_mode'] ?? 'grid', ['grid', 'carousel'], 'grid'),
            'columns_desktop' => self::sanitizeChoice((string)($settings['columns_desktop'] ?? '4'), ['2', '3', '4', '6'], '4'),
            'show_counts' => self::sanitizeBool($settings['show_counts'] ?? true, true),
        ];
    }

    protected function prepareViewData(array $settings, string $variant, array $context): array
    {
        $settings['categories'] = $this->fetchCategories($settings, (int)($context['language_id'] ?? ($_SESSION['languages_id'] ?? 1)));
        return $settings;
    }

    private function fetchCategories(array $settings, int $languageId): array
    {
        global $db;
        if (!is_object($db)) {
            return [];
        }

        $limit = max(1, min(24, (int)($settings['limit'] ?? 8)));
        $source = (string)($settings['source'] ?? 'top_level');

        $sql = 'SELECT c.categories_id, c.categories_image, cd.categories_name '
            . 'FROM ' . TABLE_CATEGORIES . ' c '
            . 'INNER JOIN ' . TABLE_CATEGORIES_DESCRIPTION . ' cd ON cd.categories_id = c.categories_id AND cd.language_id = :langId: '
            . 'WHERE c.categories_status = 1 ';

        if ($source === 'top_level') {
            $sql .= ' AND c.parent_id = 0 ORDER BY c.sort_order ASC, cd.categories_name ASC ';
        } elseif ($source === 'parent') {
            $sql .= ' AND c.parent_id = :parentId: ORDER BY c.sort_order ASC, cd.categories_name ASC ';
        } else {
            $idList = array_values(array_unique(array_filter(array_map('intval', explode(',', (string)($settings['manual_ids'] ?? ''))))));
            if ($idList === []) {
                return [];
            }
            $sql .= ' AND c.categories_id IN (' . implode(',', $idList) . ') ORDER BY FIELD(c.categories_id, ' . implode(',', $idList) . ') ';
        }

        $sql .= ' LIMIT ' . $limit;
        $sql = $db->bindVars($sql, ':langId:', $languageId, 'integer');
        if ($source === 'parent') {
            $sql = $db->bindVars($sql, ':parentId:', (int)($settings['parent_id'] ?? 0), 'integer');
        }

        $res = $db->Execute($sql);
        $categories = [];
        foreach ($res as $row) {
            $cid = (int)$row['categories_id'];
            $url = function_exists('zen_href_link')
                ? zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cid)
                : ('index.php?main_page=index&cPath=' . $cid);
            $image = trim((string)$row['categories_image']);
            $imageSrc = $image !== '' ? ((defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/') . $image) : '';

            $count = 0;
            if (!empty($settings['show_counts'])) {
                $cSql = 'SELECT COUNT(*) AS total FROM ' . TABLE_PRODUCTS_TO_CATEGORIES . ' p2c '
                    . 'INNER JOIN ' . TABLE_PRODUCTS . ' p ON p.products_id = p2c.products_id '
                    . 'WHERE p2c.categories_id = :cid: AND p.products_status = 1';
                $cSql = $db->bindVars($cSql, ':cid:', $cid, 'integer');
                $cRes = $db->Execute($cSql);
                $count = (int)($cRes->fields['total'] ?? 0);
            }

            $categories[] = [
                'id' => $cid,
                'name' => (string)$row['categories_name'],
                'image' => $imageSrc,
                'url' => $url,
                'product_count' => $count,
            ];
        }

        return $categories;
    }
}
