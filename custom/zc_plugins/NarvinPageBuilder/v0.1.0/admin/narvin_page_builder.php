<?php

declare(strict_types=1);

use Zencart\Plugins\Catalog\NarvinPageBuilder\Database\LayoutRepository;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Database\TemplateRepository;
use Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\WidgetRegistry;
use Zencart\ResourceLoaders\TemplateResolver;

require 'includes/application_top.php';

if (!zen_is_superuser() && !check_page(FILENAME_NARVIN_PAGE_BUILDER, [])) {
    zen_record_admin_activity('Attempted access to unauthorized page [narvin_page_builder].', 'notice');
    zen_redirect(zen_href_link(FILENAME_DENIED, '', 'SSL'));
}

$layoutRepo = new LayoutRepository($db);
$templateRepo = new TemplateRepository($db);
$registry = WidgetRegistry::getInstance();

$action = (string)($_GET['action'] ?? '');
$editLayoutId = (int)($_GET['layout_id'] ?? 0);
$editingLayout = ($action === 'edit' && $editLayoutId > 0) ? $layoutRepo->findById($editLayoutId) : null;

$languages = $layoutRepo->getLanguages();
$defaultLangId = $layoutRepo->getDefaultLanguageId();
$activeLangId = (int)($_GET['lang_id'] ?? $defaultLangId);

$installedTemplates = [];
if (class_exists(TemplateResolver::class)) {
    $resolver = new TemplateResolver();
    foreach ($resolver->getSelectableTemplates(true) as $tplKey => $tplInfo) {
        $installedTemplates[] = [
            'key' => (string)$tplKey,
            'name' => (string)($tplInfo['name'] ?? $tplKey),
        ];
    }
}

$i18n = [];
foreach (get_defined_constants(true)['user'] ?? [] as $constName => $constValue) {
    if (str_starts_with($constName, 'TEXT_NPB_') && is_string($constValue)) {
        $i18n[strtolower(substr($constName, 9))] = $constValue;
    }
}

$bootstrap = [
    'mode' => $editingLayout !== null ? 'editor' : 'dashboard',
    'ajaxUrl' => 'ajax.php?act=ajaxNarvinPageBuilder',
    'dashboardUrl' => html_entity_decode(zen_href_link(FILENAME_NARVIN_PAGE_BUILDER, '', 'SSL'), ENT_QUOTES, 'UTF-8'),
    'catalogBaseUrl' => defined('HTTP_CATALOG_SERVER') ? rtrim(HTTP_CATALOG_SERVER . DIR_WS_CATALOG, '/') . '/' : '/',
    'securityToken' => (string)($_SESSION['securityToken'] ?? ''),
    'languages' => $languages,
    'defaultLanguageId' => $defaultLangId,
    'activeLanguageId' => $activeLangId,
    'installedTemplates' => $installedTemplates,
    'widgets' => $registry->exportForEditor(),
    'layouts' => $layoutRepo->findAll(),
    'templates' => $templateRepo->findAll(),
    'layout' => $editingLayout,
    'content' => $editingLayout !== null ? $layoutRepo->getContent($editLayoutId, $activeLangId, true) : null,
    'i18n' => $i18n,
];

$bootstrapJson = json_encode(
    $bootstrap,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);
if ($bootstrapJson === false) {
    $bootstrapJson = '{}';
}
?>
<!doctype html>
<html <?= HTML_PARAMS ?>>
<head>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>

<div class="npb-admin" id="npb-admin-root">
<?php if ($editingLayout === null) { ?>
    <div class="npb-dash-header">
        <div>
            <h1><?= zen_output_string_protected(HEADING_TITLE) ?></h1>
            <p class="npb-muted"><?= zen_output_string_protected(TEXT_NPB_DASH_SUBTITLE) ?></p>
        </div>
        <div class="npb-dash-actions">
            <button type="button" class="npb-btn npb-btn-primary" id="npb-btn-new-zone">+ <?= zen_output_string_protected(TEXT_PB_NEW_ZONE) ?></button>
            <button type="button" class="npb-btn npb-btn-secondary" id="npb-btn-new-landing">+ <?= zen_output_string_protected(TEXT_PB_NEW_LANDING) ?></button>
            <button type="button" class="npb-btn npb-btn-ghost" id="npb-btn-import-json"><?= zen_output_string_protected(TEXT_PB_IMPORT_JSON) ?></button>
        </div>
    </div>

    <div class="npb-tabs" role="tablist">
        <button type="button" class="npb-tab is-active" data-dash-tab="zones"><?= zen_output_string_protected(TEXT_PB_TAB_ZONES) ?></button>
        <button type="button" class="npb-tab" data-dash-tab="landings"><?= zen_output_string_protected(TEXT_PB_TAB_LANDINGS) ?></button>
        <button type="button" class="npb-tab" data-dash-tab="templates"><?= zen_output_string_protected(TEXT_PB_TAB_TEMPLATES) ?></button>
    </div>

    <div id="npb-dash-zones" class="npb-panel-box"></div>
    <div id="npb-dash-landings" class="npb-panel-box npb-hidden"></div>
    <div id="npb-dash-templates" class="npb-panel-box npb-hidden"></div>
<?php } else { ?>
    <div class="npb-editor-shell" id="npb-editor-shell">
        <header class="npb-topbar">
            <div class="npb-topbar-left">
                <a href="<?= zen_output_string_protected(zen_href_link(FILENAME_NARVIN_PAGE_BUILDER, '', 'SSL')) ?>" class="npb-btn npb-btn-ghost">&larr; <?= zen_output_string_protected(TEXT_PB_BACK_TO_DASHBOARD) ?></a>
                <strong id="npb-editor-title"><?= zen_output_string_protected((string)$editingLayout['title']) ?></strong>
                <span class="npb-badge" id="npb-editor-key"><?= zen_output_string_protected((string)$editingLayout['layout_key']) ?></span>
            </div>
            <div class="npb-topbar-center">
                <label class="npb-inline-field">
                    <span><?= zen_output_string_protected(TEXT_NPB_LANGUAGE) ?>:</span>
                    <select id="npb-lang-select"></select>
                </label>
                <div class="npb-device-switch" role="group" aria-label="<?= zen_output_string_protected(TEXT_NPB_PREVIEW_DEVICE) ?>">
                    <button type="button" class="npb-btn npb-btn-xs is-active" data-device="desktop"><?= zen_output_string_protected(TEXT_NPB_DEVICE_DESKTOP) ?></button>
                    <button type="button" class="npb-btn npb-btn-xs" data-device="tablet"><?= zen_output_string_protected(TEXT_NPB_DEVICE_TABLET) ?></button>
                    <button type="button" class="npb-btn npb-btn-xs" data-device="mobile"><?= zen_output_string_protected(TEXT_NPB_DEVICE_MOBILE) ?></button>
                </div>
                <button type="button" class="npb-btn npb-btn-xs npb-btn-preview-toggle" id="npb-preview-toggle-btn"><?= zen_output_string_protected(TEXT_NPB_PREVIEW_MODE) ?></button>
                <button type="button" class="npb-btn npb-btn-xs" id="npb-undo-btn" title="<?= zen_output_string_protected(TEXT_NPB_UNDO) ?>" disabled><?= zen_output_string_protected(TEXT_NPB_UNDO) ?></button>
                <button type="button" class="npb-btn npb-btn-xs" id="npb-redo-btn" title="<?= zen_output_string_protected(TEXT_NPB_REDO) ?>" disabled><?= zen_output_string_protected(TEXT_NPB_REDO) ?></button>
            </div>
            <div class="npb-topbar-right">
                <button type="button" class="npb-btn npb-btn-ghost" id="npb-open-templates-btn"><?= zen_output_string_protected(TEXT_NPB_TEMPLATES) ?></button>
                <button type="button" class="npb-btn npb-btn-ghost" id="npb-save-page-tpl-btn"><?= zen_output_string_protected(TEXT_NPB_SAVE_AS_TEMPLATE) ?></button>
                <button type="button" class="npb-btn npb-btn-ghost" id="npb-layout-settings-btn"><?= zen_output_string_protected(TEXT_NPB_SETTINGS_SEO) ?></button>
                <span id="npb-save-status" class="npb-save-status"><?= zen_output_string_protected(TEXT_NPB_SAVED) ?></span>
                <button type="button" class="npb-btn npb-btn-primary" id="npb-save-btn"><?= zen_output_string_protected(TEXT_PB_SAVE) ?></button>
            </div>
        </header>

        <div class="npb-workspace" id="npb-workspace">
            <aside class="npb-sidebar npb-sidebar-left" id="npb-sidebar-left">
                <div class="npb-panel-header">
                    <strong><?= zen_output_string_protected(TEXT_NPB_ELEMENTS) ?></strong>
                </div>
                <div class="npb-sidebar-tabs">
                    <button type="button" class="is-active" id="npb-tab-palette"><?= zen_output_string_protected(TEXT_NPB_ELEMENTS) ?></button>
                    <button type="button" id="npb-tab-inspector"><?= zen_output_string_protected(TEXT_NPB_INSPECTOR) ?></button>
                </div>
                <div id="npb-palette-pane" class="npb-sidebar-body"></div>
            </aside>

            <main class="npb-canvas-stage" id="npb-canvas-stage">
                <div id="npb-canvas-viewport" class="npb-viewport npb-viewport-desktop" data-preview-device="desktop">
                    <div id="npb-canvas-root" class="npb-canvas-root"></div>
                </div>
            </main>

            <aside class="npb-sidebar npb-sidebar-right" id="npb-sidebar-right">
                <div class="npb-panel-header npb-panel-header-insp">
                    <button type="button" class="npb-btn npb-btn-xs npb-narrow-back-btn" id="npb-narrow-back-palette">&larr; <?= zen_output_string_protected(TEXT_NPB_ELEMENTS) ?></button>
                    <strong><?= zen_output_string_protected(TEXT_NPB_INSPECTOR) ?></strong>
                </div>
                <div id="npb-inspector-pane" class="npb-sidebar-body"></div>
            </aside>
        </div>
    </div>
<?php } ?>

    <div id="npb-toast" class="npb-toast npb-hidden" role="status" aria-live="polite"></div>

    <dialog id="npb-confirm-dialog" class="npb-dialog" aria-labelledby="npb-confirm-title">
        <form method="dialog" class="npb-dialog-inner">
            <h1 id="npb-confirm-title" class="npb-dialog-title"><?= zen_output_string_protected(TEXT_NPB_CONFIRM_ACTION) ?></h1>
            <p id="npb-confirm-message" class="npb-dialog-desc"></p>
            <div class="npb-dialog-footer">
                <button type="submit" value="confirm" class="npb-btn npb-btn-danger" id="npb-confirm-ok"><?= zen_output_string_protected(TEXT_NPB_DELETE) ?></button>
                <button type="submit" value="cancel" class="npb-btn npb-btn-ghost" autofocus><?= zen_output_string_protected(TEXT_NPB_CANCEL) ?></button>
            </div>
        </form>
    </dialog>

    <dialog id="npb-layout-dialog" class="npb-dialog" closedby="any" aria-labelledby="npb-layout-dialog-title">
        <div class="npb-dialog-inner">
            <div class="npb-dialog-head">
                <h1 id="npb-layout-dialog-title" class="npb-dialog-title"><?= zen_output_string_protected(TEXT_NPB_LAYOUT_SETTINGS) ?></h1>
                <button type="button" class="npb-dialog-close" data-close-dialog="npb-layout-dialog" aria-label="<?= zen_output_string_protected(TEXT_NPB_CLOSE) ?>">&times;</button>
            </div>
            <div id="npb-layout-dialog-body" class="npb-dialog-body"></div>
        </div>
    </dialog>

    <dialog id="npb-template-dialog" class="npb-dialog npb-dialog-lg" closedby="any" aria-labelledby="npb-template-dialog-title">
        <div class="npb-dialog-inner">
            <div class="npb-dialog-head">
                <h1 id="npb-template-dialog-title" class="npb-dialog-title"><?= zen_output_string_protected(TEXT_NPB_TEMPLATE_LIBRARY) ?></h1>
                <button type="button" class="npb-dialog-close" data-close-dialog="npb-template-dialog" aria-label="<?= zen_output_string_protected(TEXT_NPB_CLOSE) ?>">&times;</button>
            </div>
            <div id="npb-template-dialog-body" class="npb-dialog-body"></div>
        </div>
    </dialog>

    <dialog id="npb-media-dialog" class="npb-dialog npb-dialog-lg" closedby="any" aria-labelledby="npb-media-dialog-title">
        <div class="npb-dialog-inner">
            <div class="npb-dialog-head">
                <h1 id="npb-media-dialog-title" class="npb-dialog-title"><?= zen_output_string_protected(TEXT_NPB_MEDIA_LIBRARY) ?></h1>
                <button type="button" class="npb-dialog-close" data-close-dialog="npb-media-dialog" aria-label="<?= zen_output_string_protected(TEXT_NPB_CLOSE) ?>">&times;</button>
            </div>
            <div id="npb-media-dialog-body" class="npb-dialog-body"></div>
        </div>
    </dialog>
</div>

<script type="application/json" id="npb-bootstrap-data"><?= $bootstrapJson ?></script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
