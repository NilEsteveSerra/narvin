<?php

declare(strict_types=1);

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets;

interface WidgetInterface
{
    public function getType(): string;

    public function getTitle(): string;

    public function getCategory(): string;

    public function getIcon(): string;

    public function getOwnerPlugin(): string;

    public function getVariants(): array;

    public function getSchema(): array;

    public function getDefaults(): array;

    public function sanitizeSettings(array $settings): array;

    public function render(array $node, array $context = []): string;
}
