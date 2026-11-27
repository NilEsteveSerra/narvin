<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\ResourceLoaders\TemplateResolver;

abstract class AbstractWidget implements WidgetInterface
{
    public function getOwnerPlugin(): string
    {
        return 'NarvinPageBuilder';
    }

    public function getVariants(): array
    {
        return [
            ['key' => 'default', 'label' => 'Default', 'owner' => 'NarvinPageBuilder'],
        ];
    }

    public function getDefaults(): array
    {
        $defaults = [];
        foreach ($this->getSchema() as $field) {
            if (!isset($field['name'])) {
                continue;
            }
            $defaults[$field['name']] = $field['default'] ?? '';
        }
        return $defaults;
    }

    public function render(array $node, array $context = []): string
    {
        $viewFile = $this->resolveViewFile($context);
        if ($viewFile === null || !is_file($viewFile)) {
            return '';
        }

        $widget = $this;
        $nodeId = (string)($node['id'] ?? '');
        $variant = (string)($node['variant'] ?? 'default');
        $style = is_array($node['style'] ?? null) ? $node['style'] : [];
        $settings = array_merge($this->getDefaults(), is_array($node['settings'] ?? null) ? $node['settings'] : []);
        $data = $this->prepareViewData($settings, $variant, $context);
        $wrapperAttributes = $this->buildWrapperAttributes($node);

        ob_start();
        require $viewFile;
        return (string)ob_get_clean();
    }

    protected function prepareViewData(array $settings, string $variant, array $context): array
    {
        return $settings;
    }

    protected function getCustomViewPath(): ?string
    {
        return null;
    }

    protected function buildWrapperAttributes(array $node): string
    {
        $style = is_array($node['style'] ?? null) ? $node['style'] : [];
        $classes = ['npb-widget', 'npb-widget-' . $this->getType()];
        $variant = (string)($node['variant'] ?? 'default');
        if ($variant !== '' && $variant !== 'default') {
            $classes[] = 'npb-variant-' . $variant;
        }
        if (!empty($style['text_align'])) {
            $classes[] = 'npb-text-' . $style['text_align'];
        }
        if (!empty($style['custom_classes'])) {
            $classes[] = (string)$style['custom_classes'];
        }

        $attrs = 'class="' . self::esc(implode(' ', $classes)) . '"';
        if (!empty($node['id'])) {
            $attrs .= ' data-npb-id="' . self::esc((string)$node['id']) . '"';
        }
        if (!empty($style['custom_id'])) {
            $attrs .= ' id="' . self::esc((string)$style['custom_id']) . '"';
        }
        return $attrs;
    }

    protected function resolveViewFile(array $context = []): ?string
    {
        $type = $this->getType();
        $templateKey = (string)($context['template_key'] ?? ($GLOBALS['template_dir'] ?? ''));

        if ($templateKey !== '' && class_exists(TemplateResolver::class)) {
            $resolver = new TemplateResolver();
            foreach ($resolver->getTemplateInheritanceChain($templateKey) as $candidateKey) {
                $fsPath = $resolver->getTemplateFilesystemPath($candidateKey);
                if ($fsPath !== null) {
                    $override = rtrim($fsPath, '/\\') . '/templates/pagebuilder/widgets/' . $type . '.php';
                    if (is_file($override)) {
                        return $override;
                    }
                }
            }
        }

        if (defined('DIR_WS_TEMPLATE') && defined('DIR_FS_CATALOG')) {
            $activeOverride = rtrim(DIR_FS_CATALOG, '/\\') . '/' . ltrim(DIR_WS_TEMPLATE, '/') . 'templates/pagebuilder/widgets/' . $type . '.php';
            if (is_file($activeOverride)) {
                return $activeOverride;
            }
        }

        $customPath = $this->getCustomViewPath();
        if ($customPath !== null && is_file($customPath)) {
            return $customPath;
        }

        $defaultView = dirname(__DIR__, 2) . '/templates/default/templates/pagebuilder/widgets/' . $type . '.php';
        return is_file($defaultView) ? $defaultView : null;
    }

    protected static function esc(string $value): string
    {
        if (function_exists('zen_output_string_protected')) {
            return \zen_output_string_protected($value);
        }
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    protected static function sanitizeChoice(mixed $value, array $allowed, string $fallback): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $fallback;
    }

    protected static function sanitizeInt(mixed $value, int $min, int $max, int $fallback): int
    {
        if (!is_numeric($value)) {
            return $fallback;
        }
        return max($min, min($max, (int)$value));
    }

    protected static function sanitizeBool(mixed $value, bool $fallback = false): bool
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

    protected static function sanitizeText(mixed $value, int $maxLength = 500): string
    {
        return HtmlSanitizer::sanitizePlainText($value, $maxLength);
    }
}
