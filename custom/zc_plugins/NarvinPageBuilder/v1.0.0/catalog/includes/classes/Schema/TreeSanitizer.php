<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Schema;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry;

class TreeSanitizer
{
    public const MAX_DEPTH = 6;
    public const MAX_NODES = 250;

    public static function decodeAndSanitize(string $json, WidgetRegistry $registry): array
    {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return ['version' => 1, 'nodes' => []];
        }
        return self::sanitize($decoded, $registry);
    }

    public static function sanitize(array $tree, WidgetRegistry $registry): array
    {
        $rawNodes = isset($tree['nodes']) && is_array($tree['nodes']) ? $tree['nodes'] : [];
        $nodeCount = 0;

        return [
            'version' => 1,
            'nodes' => self::sanitizeNodes($rawNodes, $registry, 1, $nodeCount),
        ];
    }

    private static function sanitizeNodes(array $nodes, WidgetRegistry $registry, int $depth, int &$nodeCount): array
    {
        if ($depth > self::MAX_DEPTH) {
            return [];
        }

        $clean = [];
        foreach ($nodes as $node) {
            if ($nodeCount >= self::MAX_NODES || !is_array($node)) {
                break;
            }
            $nodeCount++;

            $id = self::sanitizeNodeId($node['id'] ?? '');
            $nodeType = ($node['node_type'] ?? '') === 'container' ? 'container' : 'widget';
            $style = StyleSanitizer::sanitize($node['style'] ?? []);

            if ($nodeType === 'container') {
                $children = isset($node['children']) && is_array($node['children'])
                    ? self::sanitizeNodes($node['children'], $registry, $depth + 1, $nodeCount)
                    : [];

                $clean[] = [
                    'id' => $id,
                    'node_type' => 'container',
                    'style' => $style,
                    'children' => $children,
                ];
                continue;
            }

            $widgetType = is_string($node['widget_type'] ?? null) ? $node['widget_type'] : '';
            if (preg_match('/^[a-z0-9_-]{1,64}$/', $widgetType) !== 1) {
                continue;
            }

            $widget = $registry->get($widgetType);
            $variant = is_string($node['variant'] ?? null) && preg_match('/^[a-z0-9_-]{1,64}$/', $node['variant']) === 1
                ? $node['variant']
                : 'default';

            $rawSettings = isset($node['settings']) && is_array($node['settings']) ? $node['settings'] : [];
            $settings = $widget !== null
                ? $widget->sanitizeSettings($rawSettings)
                : self::sanitizeGenericSettings($rawSettings);

            $clean[] = [
                'id' => $id,
                'node_type' => 'widget',
                'widget_type' => $widgetType,
                'variant' => $variant,
                'settings' => $settings,
                'style' => $style,
            ];
        }

        return $clean;
    }

    private static function sanitizeNodeId(mixed $id): string
    {
        if (is_string($id) && preg_match('/^[a-zA-Z0-9_-]{3,64}$/', $id) === 1) {
            return $id;
        }
        return 'npb_' . bin2hex(random_bytes(5));
    }

    private static function sanitizeGenericSettings(array $settings): array
    {
        $clean = [];
        foreach ($settings as $key => $value) {
            if (!is_string($key) || preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $key) !== 1) {
                continue;
            }
            if (is_bool($value) || is_int($value) || is_float($value)) {
                $clean[$key] = $value;
            } elseif (is_string($value)) {
                $clean[$key] = HtmlSanitizer::sanitizePlainText($value, 2000);
            } elseif (is_array($value)) {
                $clean[$key] = self::sanitizeGenericSettings($value);
            }
        }
        return $clean;
    }
}
