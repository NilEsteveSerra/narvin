<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\Cartzilla8Template\Config;

/**
 * Configuration, preset inheritance, WCAG/Bootstrap palette derivation,
 * dual-font allow-list, and CSS sanitization for Cartzilla 8 Template.
 */
class ThemeConfig
{
    public const CONFIG_KEY = 'CARTZILLA8_SETTINGS_JSON';

    /** @var array<string, string> */
    public const ALLOWED_PART_FAMILIES = [
        'electronics' => 'Electronics',
        'fashion' => 'Fashion',
        'furniture' => 'Furniture',
        'grocery' => 'Grocery',
    ];

    /** @var array<string, array<string, mixed>> */
    public const PRESETS = [
        'electronics' => [
            'label' => 'Electronics',
            'part_family' => 'electronics',
            'colors' => [
                'primary' => '#f55266',
                'secondary' => '#6c727f',
                'success' => '#33b36b',
                'info' => '#2f6ed5',
                'warning' => '#fc9231',
                'danger' => '#f03d3d',
                'dark' => '#222934',
                'light' => '#ffffff',
                'body_bg' => '#ffffff',
                'body_color' => '#4e5562',
                'heading_color' => '#181d25',
                'dark_body_bg' => '#181d25',
                'dark_body_color' => '#cad0d9',
            ],
            'body_font' => 'inter',
            'heading_font' => 'inter',
            'base_font_size' => '1rem',
            'border_radius' => '0.5rem',
            'color_mode' => 'auto',
            'show_theme_switcher' => true,
            'show_offcanvas_cart' => true,
            'free_shipping_threshold' => 100.0,
            'promo_topbar' => true,
        ],
        'fashion_v1' => [
            'label' => 'Fashion v1',
            'part_family' => 'fashion',
            'colors' => [
                'primary' => '#222934',
                'secondary' => '#6c727f',
                'success' => '#33b36b',
                'info' => '#2f6ed5',
                'warning' => '#fc9231',
                'danger' => '#f03d3d',
                'dark' => '#181d25',
                'light' => '#ffffff',
                'body_bg' => '#ffffff',
                'body_color' => '#4e5562',
                'heading_color' => '#181d25',
                'dark_body_bg' => '#181d25',
                'dark_body_color' => '#cad0d9',
            ],
            'body_font' => 'inter',
            'heading_font' => 'playfair_display',
            'base_font_size' => '1rem',
            'border_radius' => '0.375rem',
            'color_mode' => 'auto',
            'show_theme_switcher' => true,
            'show_offcanvas_cart' => true,
            'free_shipping_threshold' => 120.0,
            'promo_topbar' => true,
        ],
        'fashion_v2' => [
            'label' => 'Fashion v2',
            'part_family' => 'fashion',
            'colors' => [
                'primary' => '#c97a63',
                'secondary' => '#6c727f',
                'success' => '#33b36b',
                'info' => '#2f6ed5',
                'warning' => '#fc9231',
                'danger' => '#f03d3d',
                'dark' => '#222934',
                'light' => '#ffffff',
                'body_bg' => '#ffffff',
                'body_color' => '#4e5562',
                'heading_color' => '#181d25',
                'dark_body_bg' => '#181d25',
                'dark_body_color' => '#cad0d9',
            ],
            'body_font' => 'dm_sans',
            'heading_font' => 'cormorant_garamond',
            'base_font_size' => '1rem',
            'border_radius' => '0.25rem',
            'color_mode' => 'auto',
            'show_theme_switcher' => true,
            'show_offcanvas_cart' => true,
            'free_shipping_threshold' => 150.0,
            'promo_topbar' => true,
        ],
        'furniture' => [
            'label' => 'Furniture',
            'part_family' => 'furniture',
            'colors' => [
                'primary' => '#3d7a81',
                'secondary' => '#6c727f',
                'success' => '#33b36b',
                'info' => '#2f6ed5',
                'warning' => '#fc9231',
                'danger' => '#f03d3d',
                'dark' => '#222934',
                'light' => '#ffffff',
                'body_bg' => '#ffffff',
                'body_color' => '#4e5562',
                'heading_color' => '#181d25',
                'dark_body_bg' => '#181d25',
                'dark_body_color' => '#cad0d9',
            ],
            'body_font' => 'inter',
            'heading_font' => 'plus_jakarta_sans',
            'base_font_size' => '1rem',
            'border_radius' => '0.75rem',
            'color_mode' => 'auto',
            'show_theme_switcher' => true,
            'show_offcanvas_cart' => true,
            'free_shipping_threshold' => 250.0,
            'promo_topbar' => true,
        ],
        'grocery' => [
            'label' => 'Grocery',
            'part_family' => 'grocery',
            'colors' => [
                'primary' => '#33b36b',
                'secondary' => '#6c727f',
                'success' => '#288b53',
                'info' => '#2f6ed5',
                'warning' => '#fc9231',
                'danger' => '#f03d3d',
                'dark' => '#222934',
                'light' => '#ffffff',
                'body_bg' => '#ffffff',
                'body_color' => '#4e5562',
                'heading_color' => '#181d25',
                'dark_body_bg' => '#181d25',
                'dark_body_color' => '#cad0d9',
            ],
            'body_font' => 'inter',
            'heading_font' => 'poppins',
            'base_font_size' => '1rem',
            'border_radius' => '0.75rem',
            'color_mode' => 'auto',
            'show_theme_switcher' => true,
            'show_offcanvas_cart' => true,
            'free_shipping_threshold' => 75.0,
            'promo_topbar' => true,
        ],
    ];

    /**
     * Allow-listed font options: 3 local/system stacks + 9 Google Fonts.
     *
     * @var array<string, array{label: string, stack: string, google_family: ?string, weights: string}>
     */
    public const FONTS = [
        'inter' => [
            'label' => 'Inter (Local Cartzilla)',
            'stack' => '"Inter", sans-serif',
            'google_family' => null,
            'weights' => '',
        ],
        'system_sans' => [
            'label' => 'System Sans-Serif',
            'stack' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
            'google_family' => null,
            'weights' => '',
        ],
        'system_serif' => [
            'label' => 'System Serif',
            'stack' => 'Georgia, Cambria, "Times New Roman", Times, serif',
            'google_family' => null,
            'weights' => '',
        ],
        'poppins' => [
            'label' => 'Poppins',
            'stack' => '"Poppins", sans-serif',
            'google_family' => 'Poppins',
            'weights' => '400;500;600;700',
        ],
        'plus_jakarta_sans' => [
            'label' => 'Plus Jakarta Sans',
            'stack' => '"Plus Jakarta Sans", sans-serif',
            'google_family' => 'Plus Jakarta Sans',
            'weights' => '400;500;600;700',
        ],
        'dm_sans' => [
            'label' => 'DM Sans',
            'stack' => '"DM Sans", sans-serif',
            'google_family' => 'DM Sans',
            'weights' => '400;500;600;700',
        ],
        'montserrat' => [
            'label' => 'Montserrat',
            'stack' => '"Montserrat", sans-serif',
            'google_family' => 'Montserrat',
            'weights' => '400;500;600;700',
        ],
        'manrope' => [
            'label' => 'Manrope',
            'stack' => '"Manrope", sans-serif',
            'google_family' => 'Manrope',
            'weights' => '400;500;600;700',
        ],
        'work_sans' => [
            'label' => 'Work Sans',
            'stack' => '"Work Sans", sans-serif',
            'google_family' => 'Work Sans',
            'weights' => '400;500;600;700',
        ],
        'playfair_display' => [
            'label' => 'Playfair Display',
            'stack' => '"Playfair Display", Georgia, serif',
            'google_family' => 'Playfair Display',
            'weights' => '400;500;600;700',
        ],
        'cormorant_garamond' => [
            'label' => 'Cormorant Garamond',
            'stack' => '"Cormorant Garamond", Georgia, serif',
            'google_family' => 'Cormorant Garamond',
            'weights' => '400;500;600;700',
        ],
        'merriweather' => [
            'label' => 'Merriweather',
            'stack' => '"Merriweather", Georgia, serif',
            'google_family' => 'Merriweather',
            'weights' => '400;700',
        ],
    ];

    /** @var array<int, string> */
    public const COLOR_KEYS = [
        'primary',
        'secondary',
        'success',
        'info',
        'warning',
        'danger',
        'dark',
        'light',
        'body_bg',
        'body_color',
        'heading_color',
        'dark_body_bg',
        'dark_body_color',
    ];

    /** @var array<int, string> */
    public const PART_KEYS = [
        'part_header',
        'part_footer',
        'part_card',
        'part_catalog',
        'part_product_detail',
    ];

    /** @var array<string, mixed>|null */
    private static ?array $cachedConfig = null;

    public static function resetCache(): void
    {
        self::$cachedConfig = null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function getDefaults(string $preset = 'electronics'): array
    {
        if (!isset(self::PRESETS[$preset])) {
            $preset = 'electronics';
        }
        $p = self::PRESETS[$preset];

        $defaults = [
            'preset' => $preset,
            'part_header' => 'preset',
            'part_footer' => 'preset',
            'part_card' => 'preset',
            'part_catalog' => 'preset',
            'part_product_detail' => 'preset',
            'color_mode' => $p['color_mode'],
            'show_theme_switcher' => (bool)$p['show_theme_switcher'],
            'show_offcanvas_cart' => (bool)$p['show_offcanvas_cart'],
            'free_shipping_threshold' => (float)$p['free_shipping_threshold'],
            'promo_topbar' => (bool)$p['promo_topbar'],
            'body_font' => $p['body_font'],
            'heading_font' => $p['heading_font'],
            'base_font_size' => $p['base_font_size'],
            'border_radius' => $p['border_radius'],
            'custom_vars' => [],
            'custom_css' => '',
        ];

        foreach (self::COLOR_KEYS as $colorKey) {
            $defaults[$colorKey] = $p['colors'][$colorKey];
        }

        return $defaults;
    }

    /**
     * @return array<string, mixed>
     */
    public static function getConfig(): array
    {
        if (self::$cachedConfig !== null) {
            return self::$cachedConfig;
        }

        $rawJson = self::readRawJsonFromStorage();
        $decoded = [];
        if ($rawJson !== '') {
            $parsed = json_decode($rawJson, true);
            if (is_array($parsed)) {
                $decoded = $parsed;
            }
        }

        $preset = isset($decoded['preset']) && is_string($decoded['preset']) && isset(self::PRESETS[$decoded['preset']])
            ? $decoded['preset']
            : 'electronics';

        $defaults = self::getDefaults($preset);
        $merged = $defaults;

        foreach (self::PART_KEYS as $partKey) {
            if (isset($decoded[$partKey]) && is_string($decoded[$partKey])) {
                $val = $decoded[$partKey];
                if ($val === 'preset' || isset(self::ALLOWED_PART_FAMILIES[$val])) {
                    $merged[$partKey] = $val;
                }
            }
        }

        if (isset($decoded['color_mode']) && is_string($decoded['color_mode'])) {
            $normalizedMode = self::normalizeColorMode($decoded['color_mode']);
            if ($normalizedMode !== null) {
                $merged['color_mode'] = $normalizedMode;
            }
        }
        foreach (['show_theme_switcher', 'show_offcanvas_cart', 'promo_topbar'] as $boolKey) {
            if (array_key_exists($boolKey, $decoded)) {
                $merged[$boolKey] = (bool)$decoded[$boolKey];
            }
        }
        if (isset($decoded['free_shipping_threshold']) && is_numeric($decoded['free_shipping_threshold'])) {
            $threshold = (float)$decoded['free_shipping_threshold'];
            $merged['free_shipping_threshold'] = max(0.0, min(100000.0, $threshold));
        }

        foreach (self::COLOR_KEYS as $colorKey) {
            if (isset($decoded[$colorKey]) && is_string($decoded[$colorKey])) {
                $hex = self::normalizeHex($decoded[$colorKey]);
                if ($hex !== null) {
                    $merged[$colorKey] = $hex;
                }
            }
        }

        foreach (['body_font', 'heading_font'] as $fontField) {
            if (isset($decoded[$fontField]) && is_string($decoded[$fontField])) {
                $fontKey = self::resolveFontKey($decoded[$fontField]);
                if ($fontKey !== null) {
                    $merged[$fontField] = $fontKey;
                }
            }
        }

        if (isset($decoded['base_font_size']) && is_string($decoded['base_font_size'])) {
            $size = self::normalizeCssDimension($decoded['base_font_size'], 0.75, 1.5, 12.0, 24.0);
            if ($size !== null) {
                $merged['base_font_size'] = $size;
            }
        }
        if (isset($decoded['border_radius']) && is_string($decoded['border_radius'])) {
            $radius = self::normalizeCssDimension($decoded['border_radius'], 0.0, 2.5, 0.0, 40.0);
            if ($radius !== null) {
                $merged['border_radius'] = $radius;
            }
        }

        if (isset($decoded['custom_vars']) && is_array($decoded['custom_vars'])) {
            $varsResult = self::sanitizeCustomVarsArray($decoded['custom_vars']);
            $merged['custom_vars'] = $varsResult['vars'];
        }
        if (isset($decoded['custom_css']) && is_string($decoded['custom_css'])) {
            $cssResult = self::sanitizeCustomCss($decoded['custom_css']);
            $merged['custom_css'] = $cssResult['css'];
        }

        self::$cachedConfig = $merged;
        return $merged;
    }

    /**
     * Validate and persist configuration to TABLE_CONFIGURATION (CARTZILLA8_SETTINGS_JSON).
     *
     * @param array<string, mixed> $input
     */
    public static function saveConfig(array $input, ?string &$error = null): bool
    {
        $error = null;
        $preset = isset($input['preset']) && is_string($input['preset']) ? trim($input['preset']) : 'electronics';
        if (!isset(self::PRESETS[$preset])) {
            $error = 'Invalid preset selected.';
            return false;
        }

        if (!empty($input['reset_defaults'])) {
            $normalized = self::getDefaults($preset);
            return self::persistNormalizedConfig($normalized, $error);
        }

        $normalized = self::getDefaults($preset);

        foreach (self::PART_KEYS as $partKey) {
            if (array_key_exists($partKey, $input)) {
                $val = trim((string)$input[$partKey]);
                if ($val !== 'preset' && !isset(self::ALLOWED_PART_FAMILIES[$val])) {
                    $error = "Invalid template part selection for {$partKey}.";
                    return false;
                }
                $normalized[$partKey] = $val;
            }
        }

        if (array_key_exists('color_mode', $input)) {
            $mode = self::normalizeColorMode((string)$input['color_mode']);
            if ($mode === null) {
                $error = 'Invalid color mode.';
                return false;
            }
            $normalized['color_mode'] = $mode;
        }

        foreach (['show_theme_switcher', 'show_offcanvas_cart', 'promo_topbar'] as $boolKey) {
            if (array_key_exists($boolKey, $input)) {
                $rawBool = $input[$boolKey];
                $normalized[$boolKey] = is_bool($rawBool)
                    ? $rawBool
                    : in_array(strtolower(trim((string)$rawBool)), ['1', 'true', 'on', 'yes'], true);
            } else {
                $normalized[$boolKey] = false;
            }
        }

        if (array_key_exists('free_shipping_threshold', $input)) {
            $rawThreshold = trim((string)$input['free_shipping_threshold']);
            if ($rawThreshold === '') {
                $normalized['free_shipping_threshold'] = 0.0;
            } elseif (!is_numeric($rawThreshold) || (float)$rawThreshold < 0 || (float)$rawThreshold > 100000) {
                $error = 'Free shipping threshold must be a number between 0 and 100000.';
                return false;
            } else {
                $normalized['free_shipping_threshold'] = round((float)$rawThreshold, 2);
            }
        }

        foreach (self::COLOR_KEYS as $colorKey) {
            if (array_key_exists($colorKey, $input)) {
                $hex = self::normalizeHex((string)$input[$colorKey]);
                if ($hex === null) {
                    $error = "Invalid hex color for {$colorKey}. Expected #RRGGBB.";
                    return false;
                }
                $normalized[$colorKey] = $hex;
            }
        }

        foreach (['body_font', 'heading_font'] as $fontField) {
            if (array_key_exists($fontField, $input)) {
                $fontKey = self::resolveFontKey((string)$input[$fontField]);
                if ($fontKey === null) {
                    $error = "Font '{$input[$fontField]}' is not in the allow-list.";
                    return false;
                }
                $normalized[$fontField] = $fontKey;
            }
        }

        if (array_key_exists('base_font_size', $input)) {
            $size = self::normalizeCssDimension((string)$input['base_font_size'], 0.75, 1.5, 12.0, 24.0);
            if ($size === null) {
                $error = 'Base font size must be between 0.75rem and 1.5rem (or 12px to 24px).';
                return false;
            }
            $normalized['base_font_size'] = $size;
        }

        if (array_key_exists('border_radius', $input)) {
            $radius = self::normalizeCssDimension((string)$input['border_radius'], 0.0, 2.5, 0.0, 40.0);
            if ($radius === null) {
                $error = 'Border radius must be between 0rem and 2.5rem (or 0px to 40px).';
                return false;
            }
            $normalized['border_radius'] = $radius;
        }

        if (array_key_exists('custom_vars', $input)) {
            $varsResult = is_array($input['custom_vars'])
                ? self::sanitizeCustomVarsArray($input['custom_vars'])
                : self::sanitizeCustomVars((string)$input['custom_vars']);
            if (!$varsResult['valid']) {
                $error = implode(' ', $varsResult['errors']);
                return false;
            }
            $normalized['custom_vars'] = $varsResult['vars'];
        }

        if (array_key_exists('custom_css', $input)) {
            $cssResult = self::sanitizeCustomCss((string)$input['custom_css']);
            if (!$cssResult['valid']) {
                $error = implode(' ', $cssResult['errors']);
                return false;
            }
            $normalized['custom_css'] = $cssResult['css'];
        }

        return self::persistNormalizedConfig($normalized, $error);
    }

    /**
     * @param array<string, mixed>|null $config
     */
    public static function getEffectivePreset(?array $config = null): string
    {
        $cfg = $config ?? self::getConfig();
        $preset = (string)($cfg['preset'] ?? 'electronics');
        return isset(self::PRESETS[$preset]) ? $preset : 'electronics';
    }

    /**
     * @param array<string, mixed>|null $config
     * @return array<string, mixed>
     */
    public static function getEffectiveParts(?array $config = null): array
    {
        $cfg = $config ?? self::getConfig();
        $preset = self::getEffectivePreset($cfg);
        $presetFamily = self::PRESETS[$preset]['part_family'];

        $resolvePart = static function (string $key) use ($cfg, $presetFamily): string {
            $val = (string)($cfg[$key] ?? 'preset');
            if ($val === 'preset' || !isset(self::ALLOWED_PART_FAMILIES[$val])) {
                return $presetFamily;
            }
            return $val;
        };

        return [
            'header' => $resolvePart('part_header'),
            'footer' => $resolvePart('part_footer'),
            'card' => $resolvePart('part_card'),
            'catalog' => $resolvePart('part_catalog'),
            'product_detail' => $resolvePart('part_product_detail'),
            'color_mode' => self::normalizeColorMode((string)($cfg['color_mode'] ?? 'auto')) ?? 'auto',
            'show_theme_switcher' => (bool)($cfg['show_theme_switcher'] ?? true),
            'show_offcanvas_cart' => (bool)($cfg['show_offcanvas_cart'] ?? true),
            'free_shipping_threshold' => (float)($cfg['free_shipping_threshold'] ?? 100.0),
            'promo_topbar' => (bool)($cfg['promo_topbar'] ?? true),
        ];
    }

    /**
     * Derive RGB, hover/active/emphasis, and light/dark subtle tokens from a hex color.
     *
     * @return array{
     *   hex: string,
     *   rgb: string,
     *   hover: string,
     *   active: string,
     *   emphasis: string,
     *   bg_subtle_light: string,
     *   border_subtle_light: string,
     *   bg_subtle_dark: string,
     *   border_subtle_dark: string,
     *   contrast: string
     * }
     */
    public static function derivePalette(string $hex): array
    {
        $normalized = self::normalizeHex($hex);
        if ($normalized === null) {
            throw new \InvalidArgumentException("Invalid hex color: {$hex}");
        }

        [$r, $g, $b] = self::hexToRgb($normalized);

        $hover = self::rgbToHex(self::mixRgb([$r, $g, $b], [0, 0, 0], 0.15));
        $active = self::rgbToHex(self::mixRgb([$r, $g, $b], [0, 0, 0], 0.20));
        $emphasis = self::rgbToHex(self::mixRgb([$r, $g, $b], [0, 0, 0], 0.38));

        $bgSubtleLight = self::rgbToHex(self::mixRgb([$r, $g, $b], [255, 255, 255], 0.90));
        $borderSubtleLight = self::rgbToHex(self::mixRgb([$r, $g, $b], [255, 255, 255], 0.80));

        // Cartzilla 8 dark body surface (#181d25)
        $darkSurface = [24, 29, 37];
        $bgSubtleDark = self::rgbToHex(self::mixRgb([$r, $g, $b], $darkSurface, 0.82));
        $borderSubtleDark = self::rgbToHex(self::mixRgb([$r, $g, $b], $darkSurface, 0.65));

        $luminance = (0.2126 * self::srgbLinear($r))
            + (0.7152 * self::srgbLinear($g))
            + (0.0722 * self::srgbLinear($b));
        $contrast = $luminance > 0.45 ? '#181d25' : '#ffffff';

        return [
            'hex' => $normalized,
            'rgb' => "{$r}, {$g}, {$b}",
            'hover' => $hover,
            'active' => $active,
            'emphasis' => $emphasis,
            'bg_subtle_light' => $bgSubtleLight,
            'border_subtle_light' => $borderSubtleLight,
            'bg_subtle_dark' => $bgSubtleDark,
            'border_subtle_dark' => $borderSubtleDark,
            'contrast' => $contrast,
        ];
    }

    /**
     * Parse and validate custom --cz-* CSS variable overrides from newline/semicolon text.
     *
     * @return array{vars: array<string, string>, valid: bool, errors: array<int, string>}
     */
    public static function sanitizeCustomVars(string $raw): array
    {
        $raw = str_replace("\0", '', $raw);
        $raw = trim($raw);
        if ($raw === '') {
            return ['vars' => [], 'valid' => true, 'errors' => []];
        }

        $vars = [];
        $errors = [];
        $lines = preg_split('/[\r\n;]+/', $raw) ?: [];

        foreach ($lines as $idx => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $colonPos = strpos($line, ':');
            if ($colonPos === false) {
                $errors[] = 'Line ' . ($idx + 1) . ' must use "--cz-name: value" syntax.';
                continue;
            }
            $name = trim(substr($line, 0, $colonPos));
            $value = trim(substr($line, $colonPos + 1));

            self::validateSingleCustomVar($name, $value, $vars, $errors);
        }

        return [
            'vars' => $vars,
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }

    /**
     * Validate and sanitize raw custom CSS, rejecting/stripping XSS and injection vectors.
     *
     * @return array{css: string, valid: bool, errors: array<int, string>}
     */
    public static function sanitizeCustomCss(string $raw): array
    {
        $clean = str_replace("\0", '', $raw);
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $clean) ?? '';
        $clean = trim($clean);

        if ($clean === '') {
            return ['css' => '', 'valid' => true, 'errors' => []];
        }

        $errors = [];

        // Normalize CSS comments and backslash hex escapes in an inspection copy to block obfuscation.
        $withoutComments = preg_replace('/\/\*.*?\*\//s', '', $clean) ?? $clean;
        $decodedEscapes = self::decodeCssEscapes($withoutComments);

        $checks = [
            [
                'pattern' => '/<\/?\s*(?:style|script|iframe|object|embed|svg|link|meta)\b[^>]*>/i',
                'message' => 'HTML tags such as <style> or <script> are not allowed in custom CSS.',
            ],
            [
                'pattern' => '/</',
                'message' => 'HTML angle bracket "<" is not allowed in custom CSS.',
            ],
            [
                'pattern' => '/@import\b/i',
                'message' => '@import rules are not allowed in custom CSS.',
            ],
            [
                'pattern' => '/@(?:charset|namespace)\b/i',
                'message' => '@charset and @namespace rules are not allowed in custom CSS.',
            ],
            [
                'pattern' => '/(?:javascript|vbscript)\s*:/i',
                'message' => 'javascript: and vbscript: URIs are not allowed in custom CSS.',
            ],
            [
                'pattern' => '/expression\s*\(/i',
                'message' => 'CSS expression() is not allowed.',
            ],
            [
                'pattern' => '/url\s*\(\s*[\'"]?\s*data\s*:/i',
                'message' => 'data: URLs inside url() are not allowed in custom CSS.',
            ],
            [
                'pattern' => '/(?:-moz-binding|behavior)\s*:/i',
                'message' => 'Legacy CSS script bindings (-moz-binding / behavior) are not allowed.',
            ],
        ];

        foreach ($checks as $check) {
            if (preg_match($check['pattern'], $clean) || preg_match($check['pattern'], $decodedEscapes)) {
                $errors[] = $check['message'];
            }
        }

        // Strip dangerous constructs from output as defense in depth.
        $sanitized = $errors !== [] ? $decodedEscapes : $withoutComments;
        $sanitized = preg_replace('/<\/?\s*(?:style|script|iframe|object|embed|svg|link|meta)\b[^>]*>/i', '', $sanitized) ?? '';
        $sanitized = str_replace('<', '', $sanitized);
        $sanitized = preg_replace('/@(?:import|charset|namespace)\b[^;\r\n]*(?:;|$)/im', '', $sanitized) ?? '';
        $sanitized = preg_replace('/url\s*\([^)]*(?:javascript|vbscript|data)\s*:[^)]*\)/i', 'none', $sanitized) ?? '';
        $sanitized = preg_replace('/(?:javascript|vbscript)\s*:[^\s;)]+/i', '', $sanitized) ?? '';
        $sanitized = preg_replace('/expression\s*\([^)]*\)/i', 'none', $sanitized) ?? '';
        $sanitized = preg_replace('/(?:-moz-binding|behavior)\s*:[^;]*(?:;|$)/i', '', $sanitized) ?? '';
        $sanitized = trim($sanitized);

        return [
            'css' => $sanitized,
            'valid' => $errors === [],
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * Compile :root, [data-bs-theme="dark"], .btn-* overrides, and typography rules.
     *
     * @param array<string, mixed>|null $config
     */
    public static function compileThemeCss(?array $config = null): string
    {
        $cfg = $config ?? self::getConfig();

        $palettes = [];
        foreach (['primary', 'secondary', 'success', 'info', 'warning', 'danger', 'dark', 'light'] as $key) {
            $palettes[$key] = self::derivePalette((string)($cfg[$key] ?? self::PRESETS['electronics']['colors'][$key]));
        }

        $bodyBg = self::normalizeHex((string)($cfg['body_bg'] ?? '#ffffff')) ?? '#ffffff';
        $bodyColor = self::normalizeHex((string)($cfg['body_color'] ?? '#4e5562')) ?? '#4e5562';
        $headingColor = self::normalizeHex((string)($cfg['heading_color'] ?? '#181d25')) ?? '#181d25';
        $darkBodyBg = self::normalizeHex((string)($cfg['dark_body_bg'] ?? '#181d25')) ?? '#181d25';
        $darkBodyColor = self::normalizeHex((string)($cfg['dark_body_color'] ?? '#cad0d9')) ?? '#cad0d9';

        $bodyBgRgb = implode(', ', self::hexToRgb($bodyBg));
        $bodyColorRgb = implode(', ', self::hexToRgb($bodyColor));
        $darkBodyBgRgb = implode(', ', self::hexToRgb($darkBodyBg));
        $darkBodyColorRgb = implode(', ', self::hexToRgb($darkBodyColor));

        $bodyFontKey = self::resolveFontKey((string)($cfg['body_font'] ?? 'inter')) ?? 'inter';
        $headingFontKey = self::resolveFontKey((string)($cfg['heading_font'] ?? 'inter')) ?? 'inter';
        $bodyFontStack = self::FONTS[$bodyFontKey]['stack'];
        $headingFontStack = self::FONTS[$headingFontKey]['stack'];

        $baseFontSize = self::normalizeCssDimension((string)($cfg['base_font_size'] ?? '1rem'), 0.75, 1.5, 12.0, 24.0) ?? '1rem';
        $borderRadius = self::normalizeCssDimension((string)($cfg['border_radius'] ?? '0.5rem'), 0.0, 2.5, 0.0, 40.0) ?? '0.5rem';

        $lines = [];
        $lines[] = ':root {';
        foreach ($palettes as $name => $p) {
            $lines[] = "  --cz-{$name}: {$p['hex']};";
            $lines[] = "  --cz-{$name}-rgb: {$p['rgb']};";
        }
        $lines[] = "  --cz-body-font-family: {$bodyFontStack};";
        $lines[] = "  --cz-heading-font-family: {$headingFontStack};";
        $lines[] = "  --cz-body-font-size: {$baseFontSize};";
        $lines[] = "  --cz-border-radius: {$borderRadius};";
        $lines[] = '  --cz-border-radius-sm: calc(var(--cz-border-radius) * 0.75);';
        $lines[] = '  --cz-border-radius-lg: calc(var(--cz-border-radius) * 1.5);';
        $lines[] = '  --cz-border-radius-xl: calc(var(--cz-border-radius) * 2);';
        $lines[] = '  --cz-border-radius-xxl: calc(var(--cz-border-radius) * 2.5);';
        $lines[] = '}';

        $lines[] = ':root:not([data-bs-theme="dark"]), [data-bs-theme="light"] {';
        foreach ($palettes as $name => $p) {
            $lines[] = "  --cz-{$name}-text-emphasis: {$p['emphasis']};";
            $lines[] = "  --cz-{$name}-bg-subtle: {$p['bg_subtle_light']};";
            $lines[] = "  --cz-{$name}-border-subtle: {$p['border_subtle_light']};";
        }
        $primary = $palettes['primary'];
        $lines[] = "  --cz-link-color: {$primary['hex']};";
        $lines[] = "  --cz-link-color-rgb: {$primary['rgb']};";
        $lines[] = "  --cz-link-hover-color: {$primary['hover']};";
        $lines[] = '  --cz-link-hover-color-rgb: ' . implode(', ', self::hexToRgb($primary['hover'])) . ';';
        $lines[] = "  --cz-body-bg: {$bodyBg};";
        $lines[] = "  --cz-body-bg-rgb: {$bodyBgRgb};";
        $lines[] = "  --cz-body-color: {$bodyColor};";
        $lines[] = "  --cz-body-color-rgb: {$bodyColorRgb};";
        $lines[] = "  --cz-heading-color: {$headingColor};";
        $lines[] = '}';

        $lines[] = '[data-bs-theme="dark"] {';
        $lines[] = "  --cz-body-bg: {$darkBodyBg};";
        $lines[] = "  --cz-body-bg-rgb: {$darkBodyBgRgb};";
        $lines[] = "  --cz-body-color: {$darkBodyColor};";
        $lines[] = "  --cz-body-color-rgb: {$darkBodyColorRgb};";
        $lines[] = '  --cz-heading-color: #ffffff;';
        foreach (['primary', 'secondary', 'success', 'info', 'warning', 'danger'] as $name) {
            $p = $palettes[$name];
            $darkEmphasis = self::rgbToHex(self::mixRgb(self::hexToRgb($p['hex']), [255, 255, 255], 0.35));
            $lines[] = "  --cz-{$name}-text-emphasis: {$darkEmphasis};";
            $lines[] = "  --cz-{$name}-bg-subtle: {$p['bg_subtle_dark']};";
            $lines[] = "  --cz-{$name}-border-subtle: {$p['border_subtle_dark']};";
        }
        $darkSurfacePalette = self::derivePalette($darkBodyBg);
        $lightInDarkEmphasis = self::rgbToHex(self::mixRgb(self::hexToRgb($palettes['light']['hex']), [255, 255, 255], 0.25));
        $lines[] = "  --cz-light-text-emphasis: {$lightInDarkEmphasis};";
        $lines[] = "  --cz-light-bg-subtle: {$darkBodyBg};";
        $lines[] = '  --cz-light-border-subtle: #333d4c;';
        $lines[] = '  --cz-dark-text-emphasis: #ffffff;';
        $lines[] = "  --cz-dark-bg-subtle: {$darkSurfacePalette['bg_subtle_dark']};";
        $lines[] = "  --cz-dark-border-subtle: {$darkSurfacePalette['border_subtle_dark']};";
        $darkLink = self::rgbToHex(self::mixRgb(self::hexToRgb($primary['hex']), [255, 255, 255], 0.35));
        $darkLinkRgb = implode(', ', self::hexToRgb($darkLink));
        $lines[] = "  --cz-link-color: {$darkLink};";
        $lines[] = "  --cz-link-color-rgb: {$darkLinkRgb};";
        $lines[] = "  --cz-link-hover-color: {$darkLink};";
        $lines[] = "  --cz-link-hover-color-rgb: {$darkLinkRgb};";
        $lines[] = '}';

        foreach (['primary', 'secondary', 'success', 'info', 'warning', 'danger', 'dark'] as $btnName) {
            $p = $palettes[$btnName];
            $lines[] = ".btn-{$btnName} {";
            $lines[] = "  --cz-btn-color: {$p['contrast']};";
            $lines[] = "  --cz-btn-bg: {$p['hex']};";
            $lines[] = "  --cz-btn-border-color: {$p['hex']};";
            $lines[] = "  --cz-btn-hover-color: {$p['contrast']};";
            $lines[] = "  --cz-btn-hover-bg: {$p['hover']};";
            $lines[] = "  --cz-btn-hover-border-color: {$p['active']};";
            $lines[] = "  --cz-btn-focus-shadow-rgb: {$p['rgb']};";
            $lines[] = "  --cz-btn-active-color: {$p['contrast']};";
            $lines[] = "  --cz-btn-active-bg: {$p['active']};";
            $lines[] = "  --cz-btn-active-border-color: {$p['emphasis']};";
            $lines[] = "  --cz-btn-disabled-color: {$p['contrast']};";
            $lines[] = "  --cz-btn-disabled-bg: {$p['hex']};";
            $lines[] = "  --cz-btn-disabled-border-color: {$p['hex']};";
            $lines[] = '}';

            $lines[] = ".btn-outline-{$btnName} {";
            $lines[] = "  --cz-btn-color: {$p['hex']};";
            $lines[] = "  --cz-btn-border-color: {$p['hex']};";
            $lines[] = "  --cz-btn-hover-color: {$p['contrast']};";
            $lines[] = "  --cz-btn-hover-bg: {$p['hex']};";
            $lines[] = "  --cz-btn-hover-border-color: {$p['hex']};";
            $lines[] = "  --cz-btn-focus-shadow-rgb: {$p['rgb']};";
            $lines[] = "  --cz-btn-active-color: {$p['contrast']};";
            $lines[] = "  --cz-btn-active-bg: {$p['hex']};";
            $lines[] = "  --cz-btn-active-border-color: {$p['hex']};";
            $lines[] = "  --cz-btn-disabled-color: {$p['hex']};";
            $lines[] = '  --cz-btn-disabled-bg: transparent;';
            $lines[] = "  --cz-btn-disabled-border-color: {$p['hex']};";
            $lines[] = '}';
        }

        $lines[] = 'body { font-family: var(--cz-body-font-family); }';
        $lines[] = 'h1, h2, h3, h4, h5, h6, .h1, .h2, .h3, .h4, .h5, .h6 { font-family: var(--cz-heading-font-family); }';

        return implode("\n", $lines);
    }

    /**
     * Compile user-defined --cz-* variable overrides and sanitized custom CSS.
     *
     * @param array<string, mixed>|null $config
     */
    public static function compileUserCss(?array $config = null): string
    {
        $cfg = $config ?? self::getConfig();
        $chunks = [];

        $vars = is_array($cfg['custom_vars'] ?? null) ? $cfg['custom_vars'] : [];
        $varsSanitized = self::sanitizeCustomVarsArray($vars);
        if ($varsSanitized['vars'] !== []) {
            $varLines = [':root {'];
            foreach ($varsSanitized['vars'] as $name => $value) {
                $varLines[] = "  {$name}: {$value};";
            }
            $varLines[] = '}';
            $chunks[] = implode("\n", $varLines);
        }

        $customCss = (string)($cfg['custom_css'] ?? '');
        if ($customCss !== '') {
            $cssSanitized = self::sanitizeCustomCss($customCss);
            if ($cssSanitized['css'] !== '') {
                $chunks[] = $cssSanitized['css'];
            }
        }

        return implode("\n\n", $chunks);
    }

    /**
     * Build a deduplicated Google Fonts stylesheet URL when body or heading uses a Google font.
     * Returns null when both fonts are local/system stacks.
     *
     * @param array<string, mixed>|null $config
     */
    public static function getGoogleFontsHref(?array $config = null): ?string
    {
        $cfg = $config ?? self::getConfig();
        $families = [];

        foreach (['body_font', 'heading_font'] as $field) {
            $key = self::resolveFontKey((string)($cfg[$field] ?? 'inter')) ?? 'inter';
            $meta = self::FONTS[$key];
            if ($meta['google_family'] !== null) {
                $families[$meta['google_family']] = $meta['weights'];
            }
        }

        if ($families === []) {
            return null;
        }

        $parts = [];
        foreach ($families as $family => $weights) {
            $encoded = str_replace(' ', '+', $family);
            $parts[] = 'family=' . $encoded . ':wght@' . $weights;
        }

        return 'https://fonts.googleapis.com/css2?' . implode('&', $parts) . '&display=swap';
    }

    /**
     * Format custom_vars array back into lines for Admin textarea editing.
     *
     * @param array<string, string> $vars
     */
    public static function formatCustomVarsForTextarea(array $vars): string
    {
        $lines = [];
        foreach ($vars as $name => $value) {
            $lines[] = "{$name}: {$value};";
        }
        return implode("\n", $lines);
    }

    public static function normalizeColorMode(string $mode): ?string
    {
        $normalized = strtolower(trim($mode));
        if ($normalized === 'system') {
            return 'auto';
        }
        return in_array($normalized, ['light', 'dark', 'auto'], true) ? $normalized : null;
    }

    public static function resolveFontKey(string $input): ?string
    {
        $normalized = strtolower(trim($input));
        if ($normalized === 'system') {
            return 'system_sans';
        }
        if (isset(self::FONTS[$normalized])) {
            return $normalized;
        }
        foreach (self::FONTS as $key => $meta) {
            if (strtolower($meta['label']) === $normalized || ($meta['google_family'] !== null && strtolower($meta['google_family']) === $normalized)) {
                return $key;
            }
        }
        return null;
    }

    private static function normalizeHex(string $hex): ?string
    {
        $hex = strtolower(trim($hex));
        if (preg_match('/^#([0-9a-f]{3})$/', $hex, $m)) {
            $c = $m[1];
            return '#' . $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
        }
        if (preg_match('/^#[0-9a-f]{6}$/', $hex)) {
            return $hex;
        }
        return null;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [
            (int)hexdec(substr($hex, 0, 2)),
            (int)hexdec(substr($hex, 2, 2)),
            (int)hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * @param array{0: int, 1: int, 2: int} $rgb
     */
    private static function rgbToHex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }

    /**
     * @param array{0: int, 1: int, 2: int} $base
     * @param array{0: int, 1: int, 2: int} $target
     * @return array{0: int, 1: int, 2: int}
     */
    private static function mixRgb(array $base, array $target, float $weight): array
    {
        $w = max(0.0, min(1.0, $weight));
        return [
            (int)round($base[0] * (1.0 - $w) + $target[0] * $w),
            (int)round($base[1] * (1.0 - $w) + $target[1] * $w),
            (int)round($base[2] * (1.0 - $w) + $target[2] * $w),
        ];
    }

    private static function srgbLinear(int $channel): float
    {
        $c = $channel / 255.0;
        return $c <= 0.03928 ? ($c / 12.92) : (($c + 0.055) / 1.055) ** 2.4;
    }

    private static function normalizeCssDimension(
        string $raw,
        float $minRem,
        float $maxRem,
        float $minPx,
        float $maxPx
    ): ?string {
        $val = strtolower(trim($raw));
        if ($val === '0') {
            return '0rem';
        }
        if (!preg_match('/^(\d+(?:\.\d+)?)(rem|px)$/', $val, $m)) {
            return null;
        }
        $num = (float)$m[1];
        $unit = $m[2];
        if ($unit === 'rem' && ($num < $minRem || $num > $maxRem)) {
            return null;
        }
        if ($unit === 'px' && ($num < $minPx || $num > $maxPx)) {
            return null;
        }
        return rtrim(rtrim(sprintf('%.4F', $num), '0'), '.') . $unit;
    }

    /**
     * @param array<mixed, mixed> $rawVars
     * @return array{vars: array<string, string>, valid: bool, errors: array<int, string>}
     */
    private static function sanitizeCustomVarsArray(array $rawVars): array
    {
        $vars = [];
        $errors = [];
        foreach ($rawVars as $name => $value) {
            self::validateSingleCustomVar(trim((string)$name), trim((string)$value), $vars, $errors);
        }
        return [
            'vars' => $vars,
            'valid' => $errors === [],
            'errors' => $errors,
        ];
    }

    /**
     * @param array<string, string> $vars
     * @param array<int, string> $errors
     */
    private static function validateSingleCustomVar(string $name, string $value, array &$vars, array &$errors): void
    {
        if (!preg_match('/^--cz-[a-z0-9-]{1,60}$/', $name)) {
            $errors[] = "Invalid CSS variable name '{$name}'. Must start with --cz- and use lowercase alphanumeric/hyphens.";
            return;
        }

        $cleanValue = str_replace("\0", '', $value);
        $decodedValue = self::decodeCssEscapes($cleanValue);
        if (
            $cleanValue === ''
            || strlen($cleanValue) > 200
            || preg_match('/[{};<>]/', $cleanValue)
            || preg_match('/(?:@import|javascript:|vbscript:|expression\s*\(|url\s*\(|-moz-binding|behavior\s*:)/i', $decodedValue)
            || !preg_match('/^[a-zA-Z0-9\s#(),.%+\-*\/"\'_]+$/', $cleanValue)
        ) {
            $errors[] = "Invalid or unsafe CSS value for '{$name}'.";
            return;
        }

        $vars[$name] = $cleanValue;
    }

    private static function decodeCssEscapes(string $css): string
    {
        $decoded = preg_replace_callback(
            '/\\\\([0-9a-fA-F]{1,6})\s?/',
            static function (array $m): string {
                $code = (int)hexdec($m[1]);
                if ($code <= 0 || $code > 0x10FFFF) {
                    return '';
                }
                return mb_chr($code, 'UTF-8') ?: '';
            },
            $css
        ) ?? $css;

        return preg_replace('/\\\\([^\r\n\f0-9a-fA-F])/', '$1', $decoded) ?? $decoded;
    }

    private static function readRawJsonFromStorage(): string
    {
        global $db;
        if (isset($db) && is_object($db) && method_exists($db, 'Execute') && method_exists($db, 'bindVars') && defined('TABLE_CONFIGURATION')) {
            $sql = 'SELECT configuration_value FROM ' . TABLE_CONFIGURATION . ' WHERE configuration_key = :key:';
            $sql = $db->bindVars($sql, ':key:', self::CONFIG_KEY, 'string');
            $res = $db->Execute($sql, 1);
            if ($res !== false && !$res->EOF) {
                return (string)$res->fields['configuration_value'];
            }
        }

        if (defined(self::CONFIG_KEY)) {
            return (string)constant(self::CONFIG_KEY);
        }

        return '';
    }

    /**
     * @param array<string, mixed> $normalized
     */
    private static function persistNormalizedConfig(array $normalized, ?string &$error = null): bool
    {
        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $error = 'Failed to encode theme configuration to JSON.';
            return false;
        }

        global $db;
        if (isset($db) && is_object($db) && method_exists($db, 'Execute') && method_exists($db, 'bindVars') && defined('TABLE_CONFIGURATION')) {
            $checkSql = 'SELECT configuration_id FROM ' . TABLE_CONFIGURATION . ' WHERE configuration_key = :key:';
            $checkSql = $db->bindVars($checkSql, ':key:', self::CONFIG_KEY, 'string');
            $check = $db->Execute($checkSql, 1);
            if ($check !== false && !$check->EOF) {
                $sql = 'UPDATE ' . TABLE_CONFIGURATION . '
                        SET configuration_value = :val:, last_modified = now()
                        WHERE configuration_key = :key:';
                $sql = $db->bindVars($sql, ':val:', $json, 'string');
                $sql = $db->bindVars($sql, ':key:', self::CONFIG_KEY, 'string');
                $db->Execute($sql);
            } else {
                $sql = 'INSERT INTO ' . TABLE_CONFIGURATION . '
                        (configuration_title, configuration_key, configuration_value, configuration_description, configuration_group_id, sort_order, date_added)
                        VALUES (:title:, :key:, :val:, :desc:, 0, 10, now())';
                $sql = $db->bindVars($sql, ':title:', 'Cartzilla 8 Theme Settings JSON', 'string');
                $sql = $db->bindVars($sql, ':key:', self::CONFIG_KEY, 'string');
                $sql = $db->bindVars($sql, ':val:', $json, 'string');
                $sql = $db->bindVars($sql, ':desc:', 'JSON payload storing Cartzilla 8 theme customization settings.', 'string');
                $db->Execute($sql);
            }
        }

        self::$cachedConfig = $normalized;
        return true;
    }
}
