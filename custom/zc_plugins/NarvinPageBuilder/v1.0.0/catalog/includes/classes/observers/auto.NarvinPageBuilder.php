<?php

declare(strict_types=1);

use Zencart\Traits\InteractsWithPlugins;

class zcObserverNarvinPageBuilder extends base
{
    use InteractsWithPlugins;

    public function __construct()
    {
        $this->detectZcPluginDetails(__DIR__);
        if ($this->pluginManagerInstalledVersionDirectory === null) {
            return;
        }
        $this->attach($this, ['NOTIFY_HTML_HEAD_END']);
    }

    public function update(&$class, string $eventID, mixed $paramsArray = []): void
    {
        if ($eventID !== 'NOTIFY_HTML_HEAD_END') {
            return;
        }

        global $current_page_base;
        $this->linkCatalogStylesheet('narvin_page_builder.css', $current_page_base ?? null);
        $this->linkCatalogJscript('narvin_page_builder.js', $current_page_base ?? null);
    }
}
