<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Schema;

class CssCompiler
{
    private const SPACING_PROP_MAP = [
        'mt' => 'margin-top',
        'mr' => 'margin-right',
        'mb' => 'margin-bottom',
        'ml' => 'margin-left',
        'pt' => 'padding-top',
        'pr' => 'padding-right',
        'pb' => 'padding-bottom',
        'pl' => 'padding-left',
    ];

    private const SHADOW_MAP = [
        'sm' => '0 0.125rem 0.25rem rgba(0, 0, 0, 0.075)',
        'md' => '0 0.5rem 1rem rgba(0, 0, 0, 0.12)',
        'lg' => '0 1rem 3rem rgba(0, 0, 0, 0.175)',
    ];

    public static function compileTree(array $tree): string
    {
        $desktopRules = [];
        $tabletRules = [];
        $mobileRules = [];

        self::collectNodes($tree['nodes'] ?? [], $desktopRules, $tabletRules, $mobileRules);

        $css = implode("\n", $desktopRules);
        if ($tabletRules !== []) {
            $css .= "\n@media (max-width: 991.98px) {\n" . implode("\n", $tabletRules) . "\n}";
        }
        if ($mobileRules !== []) {
            $css .= "\n@media (max-width: 767.98px) {\n" . implode("\n", $mobileRules) . "\n}";
        }

        // Prevent breaking out of <style>
        return str_ireplace('</style', '<\/style', trim($css));
    }

    private static function collectNodes(array $nodes, array &$desktopRules, array &$tabletRules, array &$mobileRules): void
    {
        foreach ($nodes as $node) {
            if (!is_array($node) || empty($node['id'])) {
                continue;
            }
            $nodeId = (string)$node['id'];
            if (preg_match('/^[a-zA-Z0-9_-]{3,64}$/', $nodeId) !== 1) {
                continue;
            }

            $selector = '[data-npb-id="' . $nodeId . '"]';
            $style = is_array($node['style'] ?? null) ? $node['style'] : [];

            self::compileSingleNode($selector, $style, $desktopRules, $tabletRules, $mobileRules);

            if (!empty($node['children']) && is_array($node['children'])) {
                self::collectNodes($node['children'], $desktopRules, $tabletRules, $mobileRules);
            }
        }
    }

    private static function compileSingleNode(string $selector, array $style, array &$desktopRules, array &$tabletRules, array &$mobileRules): void
    {
        $decls = [];

        // Desktop spacing
        if (!empty($style['spacing']['desktop']) && is_array($style['spacing']['desktop'])) {
            self::appendSpacing($decls, $style['spacing']['desktop']);
        }

        // Background
        $bg = is_array($style['background'] ?? null) ? $style['background'] : [];
        if (!empty($bg['color'])) {
            $decls[] = 'background-color: ' . $bg['color'];
        }
        if (!empty($bg['gradient'])) {
            $decls[] = 'background-image: ' . $bg['gradient'];
        } elseif (!empty($bg['image'])) {
            $decls[] = 'background-image: url("' . self::escapeCssUrl($bg['image']) . '")';
            $decls[] = 'background-size: ' . ($bg['size'] ?? 'cover');
            $decls[] = 'background-position: ' . ($bg['position'] ?? 'center center');
            $decls[] = 'background-repeat: ' . ($bg['repeat'] ?? 'no-repeat');
        }

        // Typography
        if (!empty($style['text_color'])) {
            $decls[] = 'color: ' . $style['text_color'];
        }
        if (!empty($style['text_align'])) {
            $decls[] = 'text-align: ' . $style['text_align'];
        }

        // Border & shadow
        $border = is_array($style['border'] ?? null) ? $style['border'] : [];
        if (!empty($border['width'])) {
            $decls[] = 'border-width: ' . $border['width'];
            $decls[] = 'border-style: ' . ($border['style'] ?? 'solid');
            if (!empty($border['color'])) {
                $decls[] = 'border-color: ' . $border['color'];
            }
        }
        if (!empty($border['radius'])) {
            $decls[] = 'border-radius: ' . $border['radius'];
        }
        if (!empty($style['shadow']) && isset(self::SHADOW_MAP[$style['shadow']])) {
            $decls[] = 'box-shadow: ' . self::SHADOW_MAP[$style['shadow']];
        }

        // Container / flex layout properties
        $layout = is_array($style['layout'] ?? null) ? $style['layout'] : [];
        $isSlider = (($layout['mode'] ?? '') === 'slider');
        if (!empty($layout['max_width'])) {
            $decls[] = 'max-width: ' . $layout['max_width'];
            $decls[] = 'margin-inline: auto';
        }
        if (!empty($layout['min_height'])) {
            $decls[] = ($isSlider ? '--npb-slide-min-height: ' : 'min-height: ') . $layout['min_height'];
        }
        if (!empty($layout['height_desktop'])) {
            $decls[] = ($isSlider ? '--npb-slide-height: ' : 'height: ') . $layout['height_desktop'];
        }
        if (!empty($layout['gap'])) {
            $decls[] = 'gap: ' . $layout['gap'];
            if (($layout['direction'] ?? 'column') === 'row' && !$isSlider) {
                $desktopRules[] = $selector . ' > .npb-col { --npb-parent-gap: ' . $layout['gap'] . '; }';
            }
        }
        if (!empty($layout['justify'])) {
            $decls[] = 'justify-content: ' . $layout['justify'];
        }
        if (!empty($layout['align'])) {
            $decls[] = 'align-items: ' . $layout['align'];
        }

        // Visibility desktop
        if (!empty($style['hide_on']['desktop'])) {
            $decls[] = 'display: none !important';
        }

        // Background overlay support
        if (!empty($bg['overlay_color']) || !empty($bg['overlay_opacity'])) {
            $overlayColor = $bg['overlay_color'] ?? '#000000';
            $overlayOpacity = $bg['overlay_opacity'] ?? '0.4';
            $decls[] = 'position: relative';
            $decls[] = 'overflow: hidden';
            $desktopRules[] = $selector . ' > * { position: relative; z-index: 1; }';
            $desktopRules[] = $selector . '::before { content: ""; position: absolute; inset: 0; background-color: '
                . $overlayColor . '; opacity: ' . $overlayOpacity . '; pointer-events: none; z-index: 0; }';
        }

        if ($decls !== []) {
            $desktopRules[] = $selector . ' { ' . implode('; ', $decls) . '; }';
        }

        // Tablet media query rules
        $tabDecls = [];
        if (!empty($style['spacing']['tablet']) && is_array($style['spacing']['tablet'])) {
            self::appendSpacing($tabDecls, $style['spacing']['tablet']);
        }
        if (!empty($layout['height_tablet'])) {
            $tabDecls[] = ($isSlider ? '--npb-slide-height: ' : 'height: ') . $layout['height_tablet'];
        }
        if (!empty($style['hide_on']['tablet'])) {
            $tabDecls[] = 'display: none !important';
        }
        if ($tabDecls !== []) {
            $tabletRules[] = '  ' . $selector . ' { ' . implode('; ', $tabDecls) . '; }';
        }

        // Mobile media query rules
        $mobDecls = [];
        if (!empty($style['spacing']['mobile']) && is_array($style['spacing']['mobile'])) {
            self::appendSpacing($mobDecls, $style['spacing']['mobile']);
        }
        if (!empty($layout['height_mobile'])) {
            $mobDecls[] = ($isSlider ? '--npb-slide-height: ' : 'height: ') . $layout['height_mobile'];
        }
        if (!empty($style['hide_on']['mobile'])) {
            $mobDecls[] = 'display: none !important';
        }
        if ($mobDecls !== []) {
            $mobileRules[] = '  ' . $selector . ' { ' . implode('; ', $mobDecls) . '; }';
        }
    }

    private static function appendSpacing(array &$decls, array $spacing): void
    {
        foreach (self::SPACING_PROP_MAP as $key => $cssProp) {
            if (!empty($spacing[$key])) {
                $decls[] = $cssProp . ': ' . $spacing[$key];
            }
        }
    }

    private static function escapeCssUrl(string $url): string
    {
        return str_replace(['"', '(', ')'], ['%22', '%28', '%29'], $url);
    }
}
