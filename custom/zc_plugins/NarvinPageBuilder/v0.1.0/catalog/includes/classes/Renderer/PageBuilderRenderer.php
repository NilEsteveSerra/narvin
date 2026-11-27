<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer;

use queryFactory;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Database\LayoutRepository;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\CssCompiler;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\TreeSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry;
use Zencart\ResourceLoaders\TemplateResolver;

class PageBuilderRenderer
{
    private LayoutRepository $layoutRepo;
    private WidgetRegistry $registry;

    public function __construct(?queryFactory $db = null)
    {
        if ($db === null) {
            global $db;
        }
        $this->layoutRepo = new LayoutRepository($db);
        $this->registry = WidgetRegistry::getInstance();
    }

    public static function render(string $zoneKey, ?string $templateKey = null): string
    {
        global $db;
        if (!is_object($db) || !defined('TABLE_NARVIN_PB_LAYOUTS')) {
            return '';
        }
        return (new self($db))->renderZone($zoneKey, $templateKey);
    }

    public function renderZone(string $zoneKey, ?string $templateKey = null): string
    {
        $activeTemplate = $templateKey ?? (string)($GLOBALS['template_dir'] ?? '');
        $layout = $this->layoutRepo->findActiveZone($zoneKey, $activeTemplate);
        if ($layout === null) {
            return '';
        }

        $languageId = (int)($_SESSION['languages_id'] ?? $this->layoutRepo->getDefaultLanguageId());
        $content = $this->layoutRepo->getContent((int)$layout['layout_id'], $languageId, true);

        return $this->renderTree($content['tree'], [
            'language_id' => $languageId,
            'template_key' => $activeTemplate,
            'layout' => $layout,
        ]);
    }

    public function renderLandingBySlug(string $slug, ?string $templateKey = null): ?array
    {
        $activeTemplate = $templateKey ?? (string)($GLOBALS['template_dir'] ?? '');
        $layout = $this->layoutRepo->findActiveLandingBySlug($slug, $activeTemplate);
        if ($layout === null) {
            return null;
        }

        $languageId = (int)($_SESSION['languages_id'] ?? $this->layoutRepo->getDefaultLanguageId());
        $content = $this->layoutRepo->getContent((int)$layout['layout_id'], $languageId, true);
        $html = $this->renderTree($content['tree'], [
            'language_id' => $languageId,
            'template_key' => $activeTemplate,
            'layout' => $layout,
        ]);

        return [
            'layout' => $layout,
            'meta_title' => $content['meta_title'] !== '' ? $content['meta_title'] : $layout['title'],
            'meta_description' => $content['meta_description'],
            'html' => $html,
        ];
    }

    public function renderTree(array $tree, array $context = []): string
    {
        $sanitized = TreeSanitizer::sanitize($tree, $this->registry);
        $nodes = $sanitized['nodes'] ?? [];
        if ($nodes === []) {
            return '';
        }

        $css = empty($context['skip_style_tag']) ? CssCompiler::compileTree($sanitized) : '';
        $html = '';
        if ($css !== '') {
            $html .= "<style class=\"npb-layout-styles\">\n" . $css . "\n</style>\n";
        }

        $html .= '<div class="npb-root">';
        foreach ($nodes as $node) {
            $html .= $this->renderNode($node, $context, true);
        }
        $html .= '</div>';

        return $html;
    }

    private function renderNode(array $node, array $context, bool $isRoot = false): string
    {
        if (($node['node_type'] ?? '') === 'container') {
            return $this->renderContainer($node, $context, $isRoot);
        }

        $widgetType = (string)($node['widget_type'] ?? '');
        $widget = $this->registry->get($widgetType);
        if ($widget === null) {
            return '';
        }

        return $widget->render($node, $context);
    }

    private function renderContainer(array $node, array $context, bool $isRoot): string
    {
        $style = is_array($node['style'] ?? null) ? $node['style'] : [];
        $layout = is_array($style['layout'] ?? null) ? $style['layout'] : [];
        $classes = ['npb-container'];

        $width = (string)($layout['width'] ?? ($isRoot ? 'container' : ''));
        if ($width === 'container') {
            $classes[] = 'container';
        } elseif ($width === 'container-fluid') {
            $classes[] = 'container-fluid';
        } elseif ($width === 'boxed') {
            $classes[] = 'npb-boxed';
        }

        $colMap = [
            'col_xs' => 'col-',
            'col_sm' => 'col-sm-',
            'col_md' => 'col-md-',
            'col_lg' => 'col-lg-',
            'col_xl' => 'col-xl-',
        ];
        $hasCols = false;
        foreach ($colMap as $key => $prefix) {
            if (!empty($layout[$key])) {
                $classes[] = $prefix . (int)$layout[$key];
                $hasCols = true;
            }
        }
        if ($hasCols) {
            $classes[] = 'npb-col';
        }

        $isSlider = (($layout['mode'] ?? '') === 'slider');
        if ($isSlider) {
            $classes[] = 'npb-container-slider';
            if (!empty($layout['height_desktop']) || !empty($layout['height_tablet']) || !empty($layout['height_mobile'])) {
                $classes[] = 'npb-has-slide-height';
            }
            if (!empty($layout['min_height'])) {
                $classes[] = 'npb-has-slide-min-height';
            }
        } else {
            $direction = (string)($layout['direction'] ?? 'column');
            if ($direction === 'row') {
                $classes[] = 'npb-flex-row';
                $classes[] = ($layout['wrap'] ?? 'wrap') === 'nowrap' ? 'npb-flex-nowrap' : 'npb-flex-wrap';
            } else {
                $classes[] = 'npb-flex-col';
            }
        }

        if (!empty($style['text_align'])) {
            $classes[] = 'npb-text-' . $style['text_align'];
        }
        if (!empty($style['custom_classes'])) {
            $classes[] = (string)$style['custom_classes'];
        }

        $attrs = 'class="' . $this->esc(implode(' ', $classes)) . '"';
        if (!empty($node['id'])) {
            $attrs .= ' data-npb-id="' . $this->esc((string)$node['id']) . '"';
        }
        if (!empty($style['custom_id'])) {
            $attrs .= ' id="' . $this->esc((string)$style['custom_id']) . '"';
        }

        if ($isSlider) {
            $slideHtmlItems = [];
            if (!empty($node['children']) && is_array($node['children'])) {
                foreach ($node['children'] as $child) {
                    if (!is_array($child)) {
                        continue;
                    }
                    $renderedChild = $this->renderNode($child, $context, false);
                    if ($renderedChild !== '') {
                        $slideHtmlItems[] = $renderedChild;
                    }
                }
            }

            if ($slideHtmlItems === []) {
                return '<div ' . $attrs . '></div>';
            }

            $sliderDefaults = [
                'slides_desktop' => 1,
                'slides_tablet' => 1,
                'slides_mobile' => 1,
                'step_mode' => 'one',
                'space_between' => 16,
                'autoplay' => false,
                'interval_ms' => 5000,
                'loop' => true,
                'show_arrows' => true,
                'show_dots' => true,
            ];
            $sliderConfig = array_merge(
                $sliderDefaults,
                is_array($layout['slider'] ?? null) ? $layout['slider'] : []
            );
            $nodeId = (string)($node['id'] ?? '');
            $viewFile = $this->resolveContainerSliderView($context);
            if ($viewFile !== null && is_file($viewFile)) {
                ob_start();
                require $viewFile;
                $inner = (string)ob_get_clean();
            } else {
                $inner = implode('', $slideHtmlItems);
            }

            return '<div ' . $attrs . '>' . $inner . '</div>';
        }

        $inner = '';
        if (!empty($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    $inner .= $this->renderNode($child, $context, false);
                }
            }
        }

        return '<div ' . $attrs . '>' . $inner . '</div>';
    }

    private function resolveContainerSliderView(array $context): ?string
    {
        $templateKey = (string)($context['template_key'] ?? ($GLOBALS['template_dir'] ?? ''));

        if ($templateKey !== '' && class_exists(TemplateResolver::class)) {
            $resolver = new TemplateResolver();
            foreach ($resolver->getTemplateInheritanceChain($templateKey) as $candidateKey) {
                $fsPath = $resolver->getTemplateFilesystemPath($candidateKey);
                if ($fsPath !== null) {
                    $override = rtrim($fsPath, '/\\') . '/templates/pagebuilder/container_slider.php';
                    if (is_file($override)) {
                        return $override;
                    }
                }
            }
        }

        if (defined('DIR_WS_TEMPLATE') && defined('DIR_FS_CATALOG')) {
            $activeOverride = rtrim(DIR_FS_CATALOG, '/\\') . '/' . ltrim(DIR_WS_TEMPLATE, '/') . 'templates/pagebuilder/container_slider.php';
            if (is_file($activeOverride)) {
                return $activeOverride;
            }
        }

        $defaultView = dirname(__DIR__, 2) . '/templates/default/templates/pagebuilder/container_slider.php';
        return is_file($defaultView) ? $defaultView : null;
    }

    private function esc(string $value): string
    {
        if (function_exists('zen_output_string_protected')) {
            return \zen_output_string_protected($value);
        }
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
