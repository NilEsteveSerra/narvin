<?php

declare(strict_types=1);

use Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer\PageBuilderRenderer;

$zco_notifier->notify('NOTIFY_HEADER_START_PB_PAGE');

require DIR_WS_MODULES . zen_get_module_directory('require_languages.php');

$slugRaw = (string)($_GET['slug'] ?? '');
$slug = strtolower(trim($slugRaw));
if (preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
    $slug = '';
}

$npbLanding = null;
if ($slug !== '' && class_exists(PageBuilderRenderer::class)) {
    $renderer = new PageBuilderRenderer($db);
    $npbLanding = $renderer->renderLandingBySlug($slug, $template_dir ?? '');
}

if ($npbLanding === null) {
    http_response_code(404);
    define('META_TAG_TITLE', NAVBAR_TITLE_NOT_FOUND . ' - ' . TITLE);
    $breadcrumb->add(NAVBAR_TITLE_NOT_FOUND);
} else {
    define('META_TAG_TITLE', zen_output_string_protected((string)$npbLanding['meta_title']) . ' - ' . TITLE);
    if (!empty($npbLanding['meta_description'])) {
        define('META_TAG_DESCRIPTION', zen_output_string_protected((string)$npbLanding['meta_description']));
    }
    $breadcrumb->add(zen_output_string_protected((string)$npbLanding['layout']['title']));
}

$zco_notifier->notify('NOTIFY_HEADER_END_PB_PAGE');
