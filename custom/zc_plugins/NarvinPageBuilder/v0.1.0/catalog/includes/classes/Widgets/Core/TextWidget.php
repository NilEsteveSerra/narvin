<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\Core;

use Zencart\Plugins\Catalog\NarvinPageBuilder\Schema\HtmlSanitizer;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget;

class TextWidget extends AbstractWidget
{
    public function getType(): string
    {
        return 'text';
    }

    public function getTitle(): string
    {
        return 'Rich Text';
    }

    public function getCategory(): string
    {
        return 'basic';
    }

    public function getIcon(): string
    {
        return 'T';
    }

    public function getSchema(): array
    {
        return [
            [
                'name' => 'content',
                'label' => 'Content (safe HTML paragraphs, lists, links)',
                'type' => 'textarea',
                'rows' => 6,
                'default' => '<p>Add your descriptive copy here.</p>',
            ],
        ];
    }

    public function sanitizeSettings(array $settings): array
    {
        return [
            'content' => HtmlSanitizer::sanitizeRichText($settings['content'] ?? '<p></p>'),
        ];
    }
}
