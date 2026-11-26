<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Database\TemplateRepository;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer\PageBuilderRenderer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class GlobalTemplateWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'global_template';
    }

    public function getTitle(): string
    {
        return 'Global Section (Linked)';
    }

    public function getCategory(): string
    {
        return 'advanced';
    }

    public function getIcon(): string
    {
        return 'GLB';
    }

    public function getSchema(): array
    {
        return [
            ['name' => 'template_id', 'label' => 'Global Section Template', 'type' => 'global_template', 'default' => 0],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        return [
            'template_id' => self::sanitizeInt($settings['template_id'] ?? 0, 0, 9999999, 0),
        ];
    }

    protected function prepareViewData(array $settings, string $variant, array $context): array
    {
        global $db;
        $templateId = (int)($settings['template_id'] ?? 0);
        $visited = $context['rendered_global_ids'] ?? [];

        if ($templateId <= 0 || in_array($templateId, $visited, true) || !is_object($db)) {
            $settings['rendered_html'] = '';
            return $settings;
        }

        $repo = new TemplateRepository($db);
        $tpl = $repo->findById($templateId);
        if ($tpl === null || empty($tpl['is_global'])) {
            $settings['rendered_html'] = '';
            return $settings;
        }

        $childContext = $context;
        $childContext['rendered_global_ids'] = array_merge($visited, [$templateId]);

        $renderer = new PageBuilderRenderer($db);
        $settings['rendered_html'] = $renderer->renderTree($tpl['tree'], $childContext);
        return $settings;
    }
}
