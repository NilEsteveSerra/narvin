<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class HtmlWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'html';
    }

    public function getTitle(): string
    {
        return 'Custom HTML';
    }

    public function getCategory(): string
    {
        return 'advanced';
    }

    public function getIcon(): string
    {
        return '</>';
    }

    public function getSchema(): array
    {
        return [
            [
                'name' => 'raw_html',
                'label' => 'HTML Markup',
                'type' => 'textarea',
                'rows' => 8,
                'default' => '<div class="custom-block"><p>Custom HTML block</p></div>',
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        return [
            'raw_html' => HtmlSanitizer::sanitizeCustomHtml($settings['raw_html'] ?? '', true),
        ];
    }
}
