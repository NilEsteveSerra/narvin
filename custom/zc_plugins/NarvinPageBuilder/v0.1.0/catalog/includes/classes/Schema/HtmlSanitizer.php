<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Schema;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const RICH_TEXT_ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'ul', 'ol', 'li', 'a', 'span', 'small', 'blockquote',
        'h2', 'h3', 'h4', 'h5', 'h6',
    ];

    private const RICH_TEXT_ALLOWED_ATTRS = [
        'a' => ['href', 'title', 'target', 'rel', 'class'],
        '*' => ['class'],
    ];

    private const CUSTOM_HTML_FORBIDDEN_TAGS = [
        'script', 'iframe', 'frame', 'frameset', 'object', 'embed',
        'applet', 'base', 'meta', 'link', 'style', 'form', 'input', 'textarea', 'select', 'button',
    ];

    public static function sanitizePlainText(mixed $value, int $maxLength = 500): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $text = strip_tags((string)$value);
        $text = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $text) ?? '');
        if ($maxLength > 0 && mb_strlen($text) > $maxLength) {
            return mb_substr($text, 0, $maxLength);
        }
        return $text;
    }

    public static function sanitizeUrl(mixed $url): string
    {
        if (!is_scalar($url)) {
            return '';
        }
        $raw = trim((string)$url);
        if ($raw === '') {
            return '';
        }

        // Remove ASCII control characters and whitespace tricks used to disguise schemes
        $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', $raw) ?? '';
        if ($normalized === '') {
            return '';
        }

        if (str_starts_with($normalized, '#')) {
            return preg_match('/^#[a-zA-Z0-9_-]*$/', $normalized) === 1 ? $normalized : '';
        }

        // Relative paths (reject protocol-relative //evil.com and backslashes)
        if (!str_contains($normalized, ':')) {
            if (str_starts_with($normalized, '//') || str_contains($raw, '\\')) {
                return '';
            }
            return $raw;
        }

        $scheme = strtolower((string)parse_url($normalized, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
            return '';
        }

        return $raw;
    }

    public static function sanitizeImageSrc(mixed $src): string
    {
        if (!is_scalar($src)) {
            return '';
        }
        $raw = trim((string)$src);
        if ($raw === '' || str_contains($raw, '\\') || preg_match('/[\x00-\x1F\x7F"\'<>]/', $raw) === 1) {
            return '';
        }

        $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', $raw) ?? '';
        if (!str_contains($normalized, ':')) {
            if (str_starts_with($normalized, '//') || str_contains($normalized, '..')) {
                return '';
            }
            return $raw;
        }

        $scheme = strtolower((string)parse_url($normalized, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        return $raw;
    }

    public static function sanitizeClassList(mixed $classes): string
    {
        if (!is_scalar($classes)) {
            return '';
        }
        $tokens = preg_split('/\s+/', trim((string)$classes)) ?: [];
        $valid = [];
        foreach ($tokens as $token) {
            if ($token !== '' && preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $token) === 1) {
                $valid[$token] = $token;
            }
        }
        return implode(' ', $valid);
    }

    public static function sanitizeRichText(mixed $html): string
    {
        if (!is_scalar($html)) {
            return '';
        }
        $raw = trim((string)$html);
        if ($raw === '') {
            return '';
        }

        return self::filterWithDom($raw, false);
    }

    public static function sanitizeCustomHtml(mixed $html, bool $allowScripts = false): string
    {
        if (!is_scalar($html)) {
            return '';
        }
        $raw = trim((string)$html);
        if ($raw === '') {
            return '';
        }

        if ($allowScripts && function_exists('zen_config') && zen_config('NARVIN_PB_ALLOW_RAW_HTML_SCRIPTS', 'false') === 'true') {
            return $raw;
        }

        return self::filterWithDom($raw, true);
    }

    private static function filterWithDom(string $html, bool $permissiveTags): string
    {
        $prevUseErrors = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="npb-root">' . $html . '</div></body></html>';
        $doc->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        $root = $doc->getElementById('npb-root');
        if ($root === null) {
            return '';
        }

        self::cleanNodeChildren($root, $permissiveTags);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $doc->saveHTML($child);
        }

        return trim($output);
    }

    private static function cleanNodeChildren(DOMNode $parent, bool $permissiveTags): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            self::cleanNodeChildren($child, $permissiveTags);

            if ($permissiveTags) {
                if (in_array($tag, self::CUSTOM_HTML_FORBIDDEN_TAGS, true)) {
                    $parent->removeChild($child);
                    continue;
                }
                self::cleanPermissiveAttributes($child);
            } else {
                if (!in_array($tag, self::RICH_TEXT_ALLOWED_TAGS, true)) {
                    // Unwrap disallowed tag while keeping sanitized inner children
                    while ($child->firstChild !== null) {
                        $parent->insertBefore($child->firstChild, $child);
                    }
                    $parent->removeChild($child);
                    continue;
                }
                self::cleanRichTextAttributes($child, $tag);
            }
        }
    }

    private static function cleanRichTextAttributes(DOMElement $el, string $tag): void
    {
        $allowed = array_merge(self::RICH_TEXT_ALLOWED_ATTRS['*'], self::RICH_TEXT_ALLOWED_ATTRS[$tag] ?? []);
        $attrs = [];
        foreach ($el->attributes as $attr) {
            $attrs[] = $attr->nodeName;
        }

        foreach ($attrs as $name) {
            $lower = strtolower($name);
            if (!in_array($lower, $allowed, true)) {
                $el->removeAttribute($name);
                continue;
            }

            $value = $el->getAttribute($name);
            if ($lower === 'href') {
                $safeHref = self::sanitizeUrl($value);
                if ($safeHref === '') {
                    $el->removeAttribute($name);
                } else {
                    $el->setAttribute('href', $safeHref);
                }
            } elseif ($lower === 'class') {
                $safeClass = self::sanitizeClassList($value);
                if ($safeClass === '') {
                    $el->removeAttribute($name);
                } else {
                    $el->setAttribute('class', $safeClass);
                }
            } elseif ($lower === 'target') {
                if ($value !== '_blank') {
                    $el->removeAttribute($name);
                }
            }
        }

        if ($tag === 'a' && $el->getAttribute('target') === '_blank') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private static function cleanPermissiveAttributes(DOMElement $el): void
    {
        $attrs = [];
        foreach ($el->attributes as $attr) {
            $attrs[] = $attr->nodeName;
        }

        foreach ($attrs as $name) {
            $lower = strtolower($name);
            if (str_starts_with($lower, 'on') || $lower === 'srcdoc' || $lower === 'style') {
                $el->removeAttribute($name);
                continue;
            }
            if (in_array($lower, ['href', 'src', 'action', 'formaction', 'poster'], true)) {
                $safeUrl = self::sanitizeUrl($el->getAttribute($name));
                if ($safeUrl === '') {
                    $el->removeAttribute($name);
                } else {
                    $el->setAttribute($name, $safeUrl);
                }
            } elseif ($lower === 'class') {
                $safeClass = self::sanitizeClassList($el->getAttribute($name));
                if ($safeClass === '') {
                    $el->removeAttribute($name);
                } else {
                    $el->setAttribute('class', $safeClass);
                }
            }
        }
    }
}
