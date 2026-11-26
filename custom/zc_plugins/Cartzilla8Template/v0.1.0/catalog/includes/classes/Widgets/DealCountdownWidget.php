<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\Cartzilla8Template\Widgets;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

/**
 * Cartzilla 8 Deal Countdown + Featured Products widget (cz8_deal_countdown).
 */
class DealCountdownWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'cz8_deal_countdown';
    }

    public function getTitle(): string
    {
        return 'Cartzilla Deal Countdown & Products';
    }

    public function getCategory(): string
    {
        return 'theme';
    }

    public function getIcon(): string
    {
        return 'CDW';
    }

    public function getOwnerPlugin(): string
    {
        return 'Cartzilla8Template';
    }

    public function getVariants(): array
    {
        return [
            ['key' => 'electronics', 'label' => 'Electronics Special Offers', 'owner' => 'Cartzilla8Template'],
            ['key' => 'compact', 'label' => 'Compact Header + Grid', 'owner' => 'Cartzilla8Template'],
        ];
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'title', 'label' => 'Section Title', 'type' => 'text', 'default' => 'Special offers for you'],
            ['name' => 'badge', 'label' => 'Countdown Label / Eyebrow', 'type' => 'text', 'default' => 'Limited Time'],
            ['name' => 'end_datetime', 'label' => 'Countdown End (YYYY-MM-DDTHH:MM or empty for rolling demo)', 'type' => 'text', 'default' => ''],
            ['name' => 'expired_text', 'label' => 'Expired Text', 'type' => 'text', 'default' => 'Offer ended'],
            ['name' => 'view_all_label', 'label' => 'View All Label', 'type' => 'text', 'default' => 'View all'],
            ['name' => 'view_all_url', 'label' => 'View All URL', 'type' => 'url', 'default' => 'index.php?main_page=specials'],
            [
                'name' => 'source',
                'label' => 'Product Source',
                'type' => 'select',
                'default' => 'specials',
                'options' => [
                    ['value' => 'specials', 'label' => 'Specials / On Sale'],
                    ['value' => 'featured', 'label' => 'Featured Products'],
                    ['value' => 'new', 'label' => 'New Products'],
                    ['value' => 'bestsellers', 'label' => 'Best Sellers'],
                    ['value' => 'manual_ids', 'label' => 'Manual Product IDs'],
                ],
            ],
            ['name' => 'manual_ids', 'label' => 'Product IDs (comma separated)', 'type' => 'product_ids', 'default' => ''],
            ['name' => 'limit', 'label' => 'Max Products (1-12)', 'type' => 'number', 'min' => 1, 'max' => 12, 'default' => 4],
            ['name' => 'show_price', 'label' => 'Show price', 'type' => 'checkbox', 'default' => true],
            ['name' => 'show_add_to_cart', 'label' => 'Show Add to Cart button', 'type' => 'checkbox', 'default' => true],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        $endDate = self::sanitizeText($settings['end_datetime'] ?? '', 40);
        if ($endDate !== '' && strtotime($endDate) === false) {
            $endDate = '';
        }

        $rawVal = $settings['manual_ids'] ?? '';
        $manualRaw = is_scalar($rawVal) ? (string)$rawVal : '';
        $ids = array_values(array_unique(array_filter(array_map('intval', preg_split('/[^0-9]+/', $manualRaw) ?: []))));
        $ids = array_slice($ids, 0, 12);

        return [
            'title' => self::sanitizeText($settings['title'] ?? 'Special offers for you', 200),
            'badge' => self::sanitizeText($settings['badge'] ?? '', 80),
            'end_datetime' => $endDate,
            'expired_text' => self::sanitizeText($settings['expired_text'] ?? 'Offer ended', 80),
            'view_all_label' => self::sanitizeText($settings['view_all_label'] ?? 'View all', 80),
            'view_all_url' => HtmlSanitizer::sanitizeUrl($settings['view_all_url'] ?? 'index.php?main_page=specials'),
            'source' => self::sanitizeChoice($settings['source'] ?? 'specials', ['specials', 'featured', 'new', 'bestsellers', 'manual_ids'], 'specials'),
            'manual_ids' => implode(',', $ids),
            'limit' => self::sanitizeInt($settings['limit'] ?? 4, 1, 12, 4),
            'show_price' => self::sanitizeBool($settings['show_price'] ?? true, true),
            'show_add_to_cart' => self::sanitizeBool($settings['show_add_to_cart'] ?? true, true),
        ];
    }

    protected function prepareViewData(array $settings, string $variant, array $context): array
    {
        $langId = (int)($context['language_id'] ?? ($_SESSION['languages_id'] ?? 1));
        $settings['products'] = $this->fetchProducts($settings, $langId);
        return $settings;
    }

    protected function getCustomViewPath(): ?string
    {
        return dirname(__DIR__, 2) . '/templates/cartzilla8/templates/pagebuilder/widgets/' . $this->getType() . '.php';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchProducts(array $settings, int $languageId): array
    {
        global $db;
        if (!is_object($db) || !defined('TABLE_PRODUCTS')) {
            return [];
        }

        $limit = max(1, min(12, (int)($settings['limit'] ?? 4)));
        $source = (string)($settings['source'] ?? 'specials');

        $select = 'SELECT p.products_id, p.products_image, p.products_price, p.products_tax_class_id, '
            . 'p.products_model, p.products_quantity, pd.products_name '
            . 'FROM ' . TABLE_PRODUCTS . ' p '
            . 'INNER JOIN ' . TABLE_PRODUCTS_DESCRIPTION . ' pd ON pd.products_id = p.products_id AND pd.language_id = :langId: ';
        $where = ' WHERE p.products_status = 1 ';
        $order = ' ORDER BY p.products_date_added DESC, p.products_id DESC ';

        if ($source === 'specials' && defined('TABLE_SPECIALS')) {
            $select .= 'INNER JOIN ' . TABLE_SPECIALS . ' s ON s.products_id = p.products_id ';
            $where .= ' AND s.status = 1 ';
            $order = ' ORDER BY s.specials_date_added DESC, p.products_id DESC ';
        } elseif ($source === 'featured' && defined('TABLE_FEATURED')) {
            $select .= 'INNER JOIN ' . TABLE_FEATURED . ' f ON f.products_id = p.products_id ';
            $where .= ' AND f.status = 1 ';
            $order = ' ORDER BY f.featured_date_added DESC, p.products_id DESC ';
        } elseif ($source === 'bestsellers') {
            $where .= ' AND p.products_ordered > 0 ';
            $order = ' ORDER BY p.products_ordered DESC, p.products_id DESC ';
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

        $res = $db->Execute($sql);
        $products = [];
        $seenPids = [];
        foreach ($res as $row) {
            $pid = (int)$row['products_id'];
            if ($pid <= 0 || isset($seenPids[$pid])) {
                continue;
            }
            $seenPids[$pid] = true;
            $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
            $url = function_exists('zen_href_link')
                ? zen_href_link($infoPage, 'products_id=' . $pid)
                : ('index.php?main_page=product_info&products_id=' . $pid);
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
                'price_html' => $priceHtml,
                'has_attributes' => function_exists('zen_has_product_attributes') ? zen_has_product_attributes($pid, false) : false,
                'badge' => $source === 'specials' ? (defined('TEXT_CZ8_SALE_BADGE') ? TEXT_CZ8_SALE_BADGE : 'Sale') : '',
            ];
        }

        return $products;
    }
}
