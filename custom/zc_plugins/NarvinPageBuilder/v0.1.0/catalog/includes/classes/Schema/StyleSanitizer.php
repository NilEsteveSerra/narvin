<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Schema;

class StyleSanitizer
{
    private const BREAKPOINTS = ['desktop', 'tablet', 'mobile'];
    private const SPACING_KEYS = ['mt', 'mr', 'mb', 'ml', 'pt', 'pr', 'pb', 'pl'];
    private const WIDTH_MODES = ['container', 'container-fluid', 'full', 'boxed'];
    private const DIRECTIONS = ['row', 'column'];
    private const WRAPS = ['wrap', 'nowrap'];
    private const JUSTIFY_VALUES = ['', 'flex-start', 'center', 'flex-end', 'space-between', 'space-around', 'space-evenly'];
    private const ALIGN_VALUES = ['', 'stretch', 'flex-start', 'center', 'flex-end', 'baseline'];
    private const TEXT_ALIGNS = ['', 'left', 'center', 'right'];
    private const BG_SIZES = ['', 'cover', 'contain', 'auto'];
    private const BG_POSITIONS = ['', 'center center', 'top center', 'bottom center', 'left center', 'right center'];
    private const BG_REPEATS = ['', 'no-repeat', 'repeat', 'repeat-x', 'repeat-y'];
    private const BORDER_STYLES = ['none', 'solid', 'dashed', 'dotted'];
    private const SHADOWS = ['none', 'sm', 'md', 'lg'];
    private const LAYOUT_MODES = ['flex', 'slider'];
    private const SLIDER_STEP_MODES = ['one', 'group'];

    public static function sanitize(mixed $style): array
    {
        if (!is_array($style)) {
            return [];
        }

        $clean = [];

        $spacing = self::sanitizeSpacing($style['spacing'] ?? null);
        if ($spacing !== []) {
            $clean['spacing'] = $spacing;
        }

        $bg = self::sanitizeBackground($style['background'] ?? null);
        if ($bg !== []) {
            $clean['background'] = $bg;
        }

        $textColor = self::sanitizeColor($style['text_color'] ?? '');
        if ($textColor !== '') {
            $clean['text_color'] = $textColor;
        }

        $textAlign = is_string($style['text_align'] ?? null) ? $style['text_align'] : '';
        if (in_array($textAlign, self::TEXT_ALIGNS, true) && $textAlign !== '') {
            $clean['text_align'] = $textAlign;
        }

        $border = self::sanitizeBorder($style['border'] ?? null);
        if ($border !== []) {
            $clean['border'] = $border;
        }

        $shadow = is_string($style['shadow'] ?? null) ? $style['shadow'] : '';
        if (in_array($shadow, self::SHADOWS, true) && $shadow !== 'none') {
            $clean['shadow'] = $shadow;
        }

        $layout = self::sanitizeLayout($style['layout'] ?? null);
        if ($layout !== []) {
            $clean['layout'] = $layout;
        }

        if (isset($style['custom_id']) && is_string($style['custom_id'])) {
            $cid = trim($style['custom_id']);
            if ($cid !== '' && preg_match('/^[a-zA-Z][a-zA-Z0-9_-]{0,60}$/', $cid) === 1) {
                $clean['custom_id'] = $cid;
            }
        }

        if (isset($style['custom_classes'])) {
            $cls = HtmlSanitizer::sanitizeClassList($style['custom_classes']);
            if ($cls !== '') {
                $clean['custom_classes'] = $cls;
            }
        }

        if (isset($style['hide_on']) && is_array($style['hide_on'])) {
            $hide = [];
            foreach (self::BREAKPOINTS as $bp) {
                if (!empty($style['hide_on'][$bp])) {
                    $hide[$bp] = true;
                }
            }
            if ($hide !== []) {
                $clean['hide_on'] = $hide;
            }
        }

        return $clean;
    }

    public static function sanitizeDimension(mixed $value, bool $allowAuto = false): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $v = trim((string)$value);
        if ($v === '') {
            return '';
        }
        if ($allowAuto && $v === 'auto') {
            return 'auto';
        }
        if (preg_match('/^(0|-?\d+(?:\.\d+)?(?:px|rem|em|%|vw|vh))$/', $v) === 1) {
            return $v;
        }
        return '';
    }

    public static function sanitizePositiveDimension(mixed $value, bool $allowAuto = false): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $v = trim((string)$value);
        if ($v === '') {
            return '';
        }
        if ($allowAuto && $v === 'auto') {
            return 'auto';
        }
        if (preg_match('/^(0|\d+(?:\.\d+)?(?:px|rem|em|%|vw|vh))$/', $v) === 1) {
            return $v;
        }
        return '';
    }

    public static function sanitizeColor(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $v = trim((string)$value);
        if ($v === '' || $v === 'transparent') {
            return $v;
        }
        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $v) === 1) {
            return $v;
        }
        if (preg_match('/^rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}(?:\s*,\s*(?:0|1|0?\.\d+))?\s*\)$/', $v) === 1) {
            return $v;
        }
        return '';
    }

    public static function sanitizeGradient(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $v = trim((string)$value);
        if ($v === '') {
            return '';
        }
        if (preg_match('/^(linear|radial)-gradient\(\s*[-a-zA-Z0-9\s,#%.()]+\s*\)$/', $v) === 1
            && !preg_match('/(expression|url|javascript|;|\/\*|\{|\})/i', $v)
        ) {
            return $v;
        }
        return '';
    }

    private static function sanitizeSpacing(mixed $spacing): array
    {
        if (!is_array($spacing)) {
            return [];
        }
        $clean = [];
        foreach (self::BREAKPOINTS as $bp) {
            if (!isset($spacing[$bp]) || !is_array($spacing[$bp])) {
                continue;
            }
            $bpClean = [];
            foreach (self::SPACING_KEYS as $key) {
                $allowAuto = str_starts_with($key, 'm');
                $val = self::sanitizeDimension($spacing[$bp][$key] ?? '', $allowAuto);
                if ($val !== '') {
                    $bpClean[$key] = $val;
                }
            }
            if ($bpClean !== []) {
                $clean[$bp] = $bpClean;
            }
        }
        return $clean;
    }

    private static function sanitizeBackground(mixed $bg): array
    {
        if (!is_array($bg)) {
            return [];
        }
        $clean = [];

        $color = self::sanitizeColor($bg['color'] ?? '');
        if ($color !== '') {
            $clean['color'] = $color;
        }

        $gradient = self::sanitizeGradient($bg['gradient'] ?? '');
        if ($gradient !== '') {
            $clean['gradient'] = $gradient;
        }

        $image = HtmlSanitizer::sanitizeImageSrc($bg['image'] ?? '');
        if ($image !== '') {
            $clean['image'] = $image;
        }

        if (is_string($bg['size'] ?? null) && in_array($bg['size'], self::BG_SIZES, true) && $bg['size'] !== '') {
            $clean['size'] = $bg['size'];
        }
        if (is_string($bg['position'] ?? null) && in_array($bg['position'], self::BG_POSITIONS, true) && $bg['position'] !== '') {
            $clean['position'] = $bg['position'];
        }
        if (is_string($bg['repeat'] ?? null) && in_array($bg['repeat'], self::BG_REPEATS, true) && $bg['repeat'] !== '') {
            $clean['repeat'] = $bg['repeat'];
        }

        $overlayColor = self::sanitizeColor($bg['overlay_color'] ?? '');
        if ($overlayColor !== '') {
            $clean['overlay_color'] = $overlayColor;
        }
        if (isset($bg['overlay_opacity']) && is_numeric($bg['overlay_opacity'])) {
            $op = max(0.0, min(1.0, (float)$bg['overlay_opacity']));
            if ($op > 0.0) {
                $clean['overlay_opacity'] = (string)$op;
            }
        }

        return $clean;
    }

    private static function sanitizeBorder(mixed $border): array
    {
        if (!is_array($border)) {
            return [];
        }
        $clean = [];
        $width = self::sanitizeDimension($border['width'] ?? '', false);
        if ($width !== '') {
            $clean['width'] = $width;
        }
        if (is_string($border['style'] ?? null) && in_array($border['style'], self::BORDER_STYLES, true) && $border['style'] !== 'none') {
            $clean['style'] = $border['style'];
        }
        $color = self::sanitizeColor($border['color'] ?? '');
        if ($color !== '') {
            $clean['color'] = $color;
        }
        $radius = self::sanitizeDimension($border['radius'] ?? '', false);
        if ($radius !== '') {
            $clean['radius'] = $radius;
        }
        return $clean;
    }

    private static function sanitizeLayout(mixed $layout): array
    {
        if (!is_array($layout)) {
            return [];
        }
        $clean = [];
        if (is_string($layout['mode'] ?? null) && in_array($layout['mode'], self::LAYOUT_MODES, true) && $layout['mode'] === 'slider') {
            $clean['mode'] = 'slider';
        }
        if (is_string($layout['width'] ?? null) && in_array($layout['width'], self::WIDTH_MODES, true)) {
            $clean['width'] = $layout['width'];
        }
        $maxWidth = self::sanitizeDimension($layout['max_width'] ?? '', false);
        if ($maxWidth !== '') {
            $clean['max_width'] = $maxWidth;
        }
        if (is_string($layout['direction'] ?? null) && in_array($layout['direction'], self::DIRECTIONS, true)) {
            $clean['direction'] = $layout['direction'];
        }
        if (is_string($layout['wrap'] ?? null) && in_array($layout['wrap'], self::WRAPS, true)) {
            $clean['wrap'] = $layout['wrap'];
        }
        if (is_string($layout['justify'] ?? null) && in_array($layout['justify'], self::JUSTIFY_VALUES, true) && $layout['justify'] !== '') {
            $clean['justify'] = $layout['justify'];
        }
        if (is_string($layout['align'] ?? null) && in_array($layout['align'], self::ALIGN_VALUES, true) && $layout['align'] !== '') {
            $clean['align'] = $layout['align'];
        }
        $gap = self::sanitizeDimension($layout['gap'] ?? '', false);
        if ($gap !== '') {
            $clean['gap'] = $gap;
        }
        $minHeight = self::sanitizePositiveDimension($layout['min_height'] ?? '', false);
        if ($minHeight !== '') {
            $clean['min_height'] = $minHeight;
        }

        foreach (['height_desktop', 'height_tablet', 'height_mobile'] as $hKey) {
            $hVal = self::sanitizePositiveDimension($layout[$hKey] ?? '', true);
            if ($hVal !== '') {
                $clean[$hKey] = $hVal;
            }
        }

        if (isset($layout['slider']) && is_array($layout['slider']) || (($clean['mode'] ?? '') === 'slider')) {
            $clean['slider'] = self::sanitizeSlider(is_array($layout['slider'] ?? null) ? $layout['slider'] : []);
        }

        foreach (['col_xs', 'col_sm', 'col_md', 'col_lg', 'col_xl'] as $colKey) {
            if (isset($layout[$colKey]) && is_numeric($layout[$colKey])) {
                $val = (int)$layout[$colKey];
                if ($val >= 1 && $val <= 12) {
                    $clean[$colKey] = $val;
                }
            }
        }

        return $clean;
    }

    private static function sanitizeSlider(array $slider): array
    {
        $stepMode = is_string($slider['step_mode'] ?? null) && in_array($slider['step_mode'], self::SLIDER_STEP_MODES, true)
            ? $slider['step_mode']
            : 'one';

        return [
            'slides_desktop' => self::sanitizeInt($slider['slides_desktop'] ?? 1, 1, 6, 1),
            'slides_tablet' => self::sanitizeInt($slider['slides_tablet'] ?? 1, 1, 4, 1),
            'slides_mobile' => self::sanitizeInt($slider['slides_mobile'] ?? 1, 1, 3, 1),
            'step_mode' => $stepMode,
            'space_between' => self::sanitizeInt($slider['space_between'] ?? 16, 0, 64, 16),
            'autoplay' => self::sanitizeBool($slider['autoplay'] ?? false, false),
            'interval_ms' => self::sanitizeInt($slider['interval_ms'] ?? 5000, 2000, 15000, 5000),
            'loop' => self::sanitizeBool($slider['loop'] ?? true, true),
            'show_arrows' => self::sanitizeBool($slider['show_arrows'] ?? true, true),
            'show_dots' => self::sanitizeBool($slider['show_dots'] ?? true, true),
        ];
    }

    private static function sanitizeInt(mixed $value, int $min, int $max, int $fallback): int
    {
        if (!is_numeric($value)) {
            return $fallback;
        }
        return max($min, min($max, (int)$value));
    }

    private static function sanitizeBool(mixed $value, bool $fallback = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if ($value === 1 || $value === '1' || $value === 'true') {
            return true;
        }
        if ($value === 0 || $value === '0' || $value === 'false') {
            return false;
        }
        return $fallback;
    }
}
