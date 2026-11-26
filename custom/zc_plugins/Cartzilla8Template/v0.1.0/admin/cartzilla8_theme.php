<?php

declare(strict_types=1);

use Zencart\Plugins\Catalog\Cartzilla8Template\Config\ThemeConfig;

require 'includes/application_top.php';

if (!zen_is_superuser() && !check_page(FILENAME_CARTZILLA8_THEME, [])) {
    zen_record_admin_activity('Attempted access to unauthorized page [cartzilla8_theme].', 'notice');
    zen_redirect(zen_href_link(FILENAME_DENIED, '', 'SSL'));
}

if (!class_exists(ThemeConfig::class)) {
    require_once dirname(__DIR__) . '/catalog/includes/classes/Config/ThemeConfig.php';
}

$isCartzilla8Selected = false;
$tplResult = $db->Execute(
    'SELECT template_id FROM ' . TABLE_TEMPLATE_SELECT . " WHERE template_dir = 'cartzilla8'",
    1
);
if ($tplResult !== false && !$tplResult->EOF) {
    $isCartzilla8Selected = true;
}

$formConfig = ThemeConfig::getConfig();
$rawCustomVarsText = ThemeConfig::formatCustomVarsForTextarea($formConfig['custom_vars'] ?? []);
$rawCustomCssText = (string)($formConfig['custom_css'] ?? '');
$activeTab = 'layout';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!function_exists('zen_request_has_valid_csrf_token') || !zen_request_has_valid_csrf_token()) {
        $messageStack->add_session(TEXT_CZ8_INVALID_CSRF, 'error');
        zen_redirect(zen_href_link(FILENAME_CARTZILLA8_THEME, '', 'SSL'));
    }

    $cz8Action = (string)($_POST['cz8_action'] ?? 'save');
    $requestedTab = (string)($_POST['cz8_active_tab'] ?? 'layout');
    if (in_array($requestedTab, ['layout', 'colors', 'typography', 'advanced'], true)) {
        $activeTab = $requestedTab;
    }

    if ($cz8Action === 'reset') {
        $resetError = null;
        $preset = (string)($_POST['preset'] ?? $formConfig['preset'] ?? 'electronics');
        if (ThemeConfig::saveConfig(['preset' => $preset, 'reset_defaults' => true], $resetError)) {
            zen_record_admin_activity('Cartzilla 8 theme settings reset to preset [' . $preset . '].', 'info');
            $messageStack->add_session(TEXT_CZ8_RESET_SUCCESS, 'success');
            zen_redirect(zen_href_link(FILENAME_CARTZILLA8_THEME, '', 'SSL'));
        }
        $messageStack->add($resetError ?: TEXT_CZ8_SAVE_ERROR, 'error');
    } else {
        $payload = [
            'preset' => (string)($_POST['preset'] ?? $formConfig['preset']),
            'part_header' => (string)($_POST['part_header'] ?? 'preset'),
            'part_footer' => (string)($_POST['part_footer'] ?? 'preset'),
            'part_card' => (string)($_POST['part_card'] ?? 'preset'),
            'part_catalog' => (string)($_POST['part_catalog'] ?? 'preset'),
            'part_product_detail' => (string)($_POST['part_product_detail'] ?? 'preset'),
            'color_mode' => (string)($_POST['color_mode'] ?? ($formConfig['color_mode'] ?? 'auto')),
            'show_theme_switcher' => !empty($_POST['show_theme_switcher']),
            'show_offcanvas_cart' => !empty($_POST['show_offcanvas_cart']),
            'promo_topbar' => !empty($_POST['promo_topbar']),
            'free_shipping_threshold' => (string)($_POST['free_shipping_threshold'] ?? '100'),
            'body_font' => (string)($_POST['body_font'] ?? 'inter'),
            'heading_font' => (string)($_POST['heading_font'] ?? 'inter'),
            'base_font_size' => (string)($_POST['base_font_size'] ?? '1rem'),
            'border_radius' => (string)($_POST['border_radius'] ?? '0.5rem'),
            'custom_vars' => (string)($_POST['cz8_user_vars'] ?? ''),
            'custom_css' => (string)($_POST['cz8_custom_css'] ?? ''),
        ];

        foreach (ThemeConfig::COLOR_KEYS as $colorKey) {
            $payload[$colorKey] = (string)($_POST[$colorKey] ?? $formConfig[$colorKey] ?? '#000000');
        }

        $saveError = null;
        if (ThemeConfig::saveConfig($payload, $saveError)) {
            zen_record_admin_activity('Cartzilla 8 theme settings updated.', 'info');
            $messageStack->add_session(TEXT_CZ8_SAVE_SUCCESS, 'success');
            zen_redirect(zen_href_link(FILENAME_CARTZILLA8_THEME, 'tab=' . urlencode($activeTab), 'SSL'));
        }

        $messageStack->add($saveError ?: TEXT_CZ8_SAVE_ERROR, 'error');
        $formConfig = array_merge($formConfig, $payload);
        $rawCustomVarsText = (string)($_POST['cz8_user_vars'] ?? '');
        $rawCustomCssText = (string)($_POST['cz8_custom_css'] ?? '');
    }
} elseif (!empty($_GET['tab']) && in_array((string)$_GET['tab'], ['layout', 'colors', 'typography', 'advanced'], true)) {
    $activeTab = (string)$_GET['tab'];
}

$colorFields = [
    'primary' => TEXT_CZ8_COLOR_PRIMARY,
    'secondary' => TEXT_CZ8_COLOR_SECONDARY,
    'success' => TEXT_CZ8_COLOR_SUCCESS,
    'info' => TEXT_CZ8_COLOR_INFO,
    'warning' => TEXT_CZ8_COLOR_WARNING,
    'danger' => TEXT_CZ8_COLOR_DANGER,
    'dark' => TEXT_CZ8_COLOR_DARK,
    'light' => TEXT_CZ8_COLOR_LIGHT,
    'body_bg' => TEXT_CZ8_COLOR_BODY_BG,
    'body_color' => TEXT_CZ8_COLOR_BODY_COLOR,
    'heading_color' => TEXT_CZ8_COLOR_HEADING_COLOR,
    'dark_body_bg' => TEXT_CZ8_COLOR_DARK_BODY_BG,
    'dark_body_color' => TEXT_CZ8_COLOR_DARK_BODY_COLOR,
];

$partFields = [
    'part_header' => TEXT_CZ8_PART_HEADER,
    'part_footer' => TEXT_CZ8_PART_FOOTER,
    'part_card' => TEXT_CZ8_PART_CARD,
    'part_catalog' => TEXT_CZ8_PART_CATALOG,
    'part_product_detail' => TEXT_CZ8_PART_PRODUCT_DETAIL,
];

try {
    $primaryPalette = ThemeConfig::derivePalette((string)($formConfig['primary'] ?? '#f55266'));
} catch (\Throwable $e) {
    $primaryPalette = ThemeConfig::derivePalette('#f55266');
}
$compiledPreview = ThemeConfig::compileThemeCss(ThemeConfig::getConfig());
?>
<!doctype html>
<html <?= HTML_PARAMS ?>>
<head>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.cz8-admin-wrap { max-width: 1120px; margin: 16px auto; }
.cz8-panel { background: #fff; border: 1px solid #ddd; border-top: none; padding: 20px; border-radius: 0 0 4px 4px; }
.cz8-color-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; }
.cz8-color-card { border: 1px solid #e5e7eb; border-radius: 4px; padding: 12px; background: #fafafa; }
.cz8-color-inputs { display: flex; align-items: center; gap: 8px; margin-top: 6px; }
.cz8-color-inputs input[type="color"] { width: 44px; height: 34px; padding: 2px; border: 1px solid #ccc; border-radius: 4px; cursor: pointer; }
.cz8-swatches { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
.cz8-swatch { padding: 8px 12px; border-radius: 4px; font-size: 12px; font-family: monospace; border: 1px solid rgba(0,0,0,.15); }
.cz8-actions { margin-top: 18px; display: flex; gap: 12px; align-items: center; }
.cz8-mono { font-family: Menlo, Monaco, Consolas, monospace; font-size: 12px; }
.cz8-dialog { border: 1px solid #d1d5db; border-radius: 6px; padding: 0; max-width: 440px; width: 92%; box-shadow: 0 12px 32px rgba(0, 0, 0, .2); }
.cz8-dialog::backdrop { background: rgba(15, 23, 42, .45); }
.cz8-dialog-body { padding: 18px 20px; }
.cz8-dialog-title { margin: 0 0 8px; font-size: 18px; font-weight: 600; }
.cz8-dialog-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>

<div class="container-fluid cz8-admin-wrap">
    <h1><?= zen_output_string_protected(HEADING_TITLE) ?></h1>
    <p class="text-muted"><?= zen_output_string_protected(TEXT_CZ8_SUBTITLE) ?></p>

    <?php if (!$isCartzilla8Selected) { ?>
        <div class="alert alert-warning" role="alert">
            <strong><i class="fa fa-exclamation-triangle" aria-hidden="true"></i></strong>
            <?= zen_output_string_protected(TEXT_CZ8_INACTIVE_BANNER) ?>
            <a class="btn btn-xs btn-warning" style="margin-left: 8px;" href="<?= zen_output_string_protected(zen_href_link(FILENAME_TEMPLATE_SELECT, '', 'SSL')) ?>">
                <?= zen_output_string_protected(TEXT_CZ8_GO_TEMPLATE_SELECT) ?>
            </a>
        </div>
    <?php } ?>

    <?= zen_draw_form('cartzilla8_theme_form', FILENAME_CARTZILLA8_THEME, 'action=save', 'post', 'id="cartzilla8-theme-form"') ?>
        <input type="hidden" name="cz8_active_tab" id="cz8-active-tab" value="<?= zen_output_string_protected($activeTab) ?>">
        <input type="hidden" name="cz8_action" id="cz8-action-input" value="save">

        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation" class="<?= $activeTab === 'layout' ? 'active' : '' ?>">
                <a href="#cz8-tab-layout" aria-controls="cz8-tab-layout" role="tab" data-toggle="tab" data-cz8-tab="layout">
                    <?= zen_output_string_protected(TEXT_CZ8_TAB_LAYOUT) ?>
                </a>
            </li>
            <li role="presentation" class="<?= $activeTab === 'colors' ? 'active' : '' ?>">
                <a href="#cz8-tab-colors" aria-controls="cz8-tab-colors" role="tab" data-toggle="tab" data-cz8-tab="colors">
                    <?= zen_output_string_protected(TEXT_CZ8_TAB_COLORS) ?>
                </a>
            </li>
            <li role="presentation" class="<?= $activeTab === 'typography' ? 'active' : '' ?>">
                <a href="#cz8-tab-typography" aria-controls="cz8-tab-typography" role="tab" data-toggle="tab" data-cz8-tab="typography">
                    <?= zen_output_string_protected(TEXT_CZ8_TAB_TYPOGRAPHY) ?>
                </a>
            </li>
            <li role="presentation" class="<?= $activeTab === 'advanced' ? 'active' : '' ?>">
                <a href="#cz8-tab-advanced" aria-controls="cz8-tab-advanced" role="tab" data-toggle="tab" data-cz8-tab="advanced">
                    <?= zen_output_string_protected(TEXT_CZ8_TAB_ADVANCED) ?>
                </a>
            </li>
        </ul>

        <div class="tab-content cz8-panel">
            <!-- Tab 1: Layout & Presets -->
            <div role="tabpanel" class="tab-pane <?= $activeTab === 'layout' ? 'active' : '' ?>" id="cz8-tab-layout">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cz8-preset"><?= zen_output_string_protected(TEXT_CZ8_PRESET) ?></label>
                            <select name="preset" id="cz8-preset" class="form-control">
                                <?php foreach (ThemeConfig::PRESETS as $presetKey => $presetMeta) { ?>
                                    <option value="<?= zen_output_string_protected($presetKey) ?>" <?= ($formConfig['preset'] ?? 'electronics') === $presetKey ? 'selected' : '' ?>>
                                        <?= zen_output_string_protected((string)$presetMeta['label']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <p class="help-block"><?= zen_output_string_protected(TEXT_CZ8_PRESET_HELP) ?></p>
                        </div>

                        <div class="form-group">
                            <label for="cz8-color-mode"><?= zen_output_string_protected(TEXT_CZ8_COLOR_MODE) ?></label>
                            <select name="color_mode" id="cz8-color-mode" class="form-control">
                                <option value="light" <?= ($formConfig['color_mode'] ?? 'auto') === 'light' ? 'selected' : '' ?>><?= zen_output_string_protected(TEXT_CZ8_COLOR_MODE_LIGHT) ?></option>
                                <option value="dark" <?= ($formConfig['color_mode'] ?? 'auto') === 'dark' ? 'selected' : '' ?>><?= zen_output_string_protected(TEXT_CZ8_COLOR_MODE_DARK) ?></option>
                                <option value="auto" <?= ($formConfig['color_mode'] ?? 'auto') === 'auto' ? 'selected' : '' ?>><?= zen_output_string_protected(TEXT_CZ8_COLOR_MODE_AUTO) ?></option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="cz8-free-shipping"><?= zen_output_string_protected(TEXT_CZ8_FREE_SHIPPING_THRESHOLD) ?></label>
                            <input type="number" step="0.01" min="0" max="100000" name="free_shipping_threshold" id="cz8-free-shipping" class="form-control" value="<?= zen_output_string_protected((string)($formConfig['free_shipping_threshold'] ?? '100')) ?>">
                        </div>

                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="show_theme_switcher" value="1" <?= !empty($formConfig['show_theme_switcher']) ? 'checked' : '' ?>>
                                <?= zen_output_string_protected(TEXT_CZ8_SHOW_THEME_SWITCHER) ?>
                            </label>
                        </div>
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="show_offcanvas_cart" value="1" <?= !empty($formConfig['show_offcanvas_cart']) ? 'checked' : '' ?>>
                                <?= zen_output_string_protected(TEXT_CZ8_SHOW_OFFCANVAS_CART) ?>
                            </label>
                        </div>
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="promo_topbar" value="1" <?= !empty($formConfig['promo_topbar']) ? 'checked' : '' ?>>
                                <?= zen_output_string_protected(TEXT_CZ8_PROMO_TOPBAR) ?>
                            </label>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <?php foreach ($partFields as $partKey => $partLabel) { ?>
                            <div class="form-group">
                                <label for="cz8-<?= zen_output_string_protected($partKey) ?>"><?= zen_output_string_protected($partLabel) ?></label>
                                <select name="<?= zen_output_string_protected($partKey) ?>" id="cz8-<?= zen_output_string_protected($partKey) ?>" class="form-control">
                                    <option value="preset" <?= ($formConfig[$partKey] ?? 'preset') === 'preset' ? 'selected' : '' ?>>
                                        <?= zen_output_string_protected(TEXT_CZ8_PART_INHERIT) ?>
                                    </option>
                                    <?php foreach (ThemeConfig::ALLOWED_PART_FAMILIES as $famKey => $famLabel) { ?>
                                        <option value="<?= zen_output_string_protected($famKey) ?>" <?= ($formConfig[$partKey] ?? 'preset') === $famKey ? 'selected' : '' ?>>
                                            <?= zen_output_string_protected($famLabel) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Colors (:root) -->
            <div role="tabpanel" class="tab-pane <?= $activeTab === 'colors' ? 'active' : '' ?>" id="cz8-tab-colors">
                <div class="cz8-color-grid">
                    <?php foreach ($colorFields as $cKey => $cLabel) {
                        $cVal = (string)($formConfig[$cKey] ?? '#000000');
                        $pickerVal = preg_match('/^#[0-9a-fA-F]{6}$/', $cVal) ? $cVal : '#000000';
                        ?>
                        <div class="cz8-color-card">
                            <label for="cz8-color-text-<?= zen_output_string_protected($cKey) ?>"><?= zen_output_string_protected($cLabel) ?></label>
                            <div class="cz8-color-inputs">
                                <input type="color" value="<?= zen_output_string_protected($pickerVal) ?>" data-cz8-color-picker="<?= zen_output_string_protected($cKey) ?>" aria-label="<?= zen_output_string_protected($cLabel) ?>">
                                <input type="text" name="<?= zen_output_string_protected($cKey) ?>" id="cz8-color-text-<?= zen_output_string_protected($cKey) ?>" class="form-control cz8-mono" value="<?= zen_output_string_protected($cVal) ?>" maxlength="7" data-cz8-color-text="<?= zen_output_string_protected($cKey) ?>">
                            </div>
                        </div>
                    <?php } ?>
                </div>

                <hr>
                <h4><?= zen_output_string_protected(TEXT_CZ8_DERIVED_PREVIEW) ?></h4>
                <div class="cz8-swatches">
                    <span class="cz8-swatch" style="background: <?= zen_output_string_protected($primaryPalette['hex']) ?>; color: <?= zen_output_string_protected($primaryPalette['contrast']) ?>;">
                        base: <?= zen_output_string_protected($primaryPalette['hex']) ?>
                    </span>
                    <span class="cz8-swatch" style="background: <?= zen_output_string_protected($primaryPalette['hover']) ?>; color: <?= zen_output_string_protected($primaryPalette['contrast']) ?>;">
                        hover: <?= zen_output_string_protected($primaryPalette['hover']) ?>
                    </span>
                    <span class="cz8-swatch" style="background: <?= zen_output_string_protected($primaryPalette['active']) ?>; color: <?= zen_output_string_protected($primaryPalette['contrast']) ?>;">
                        active: <?= zen_output_string_protected($primaryPalette['active']) ?>
                    </span>
                    <span class="cz8-swatch" style="background: <?= zen_output_string_protected($primaryPalette['emphasis']) ?>; color: #fff;">
                        emphasis: <?= zen_output_string_protected($primaryPalette['emphasis']) ?>
                    </span>
                    <span class="cz8-swatch" style="background: <?= zen_output_string_protected($primaryPalette['bg_subtle_light']) ?>; color: <?= zen_output_string_protected($primaryPalette['emphasis']) ?>; border-color: <?= zen_output_string_protected($primaryPalette['border_subtle_light']) ?>;">
                        light-subtle: <?= zen_output_string_protected($primaryPalette['bg_subtle_light']) ?>
                    </span>
                    <span class="cz8-swatch" style="background: <?= zen_output_string_protected($primaryPalette['bg_subtle_dark']) ?>; color: #fff; border-color: <?= zen_output_string_protected($primaryPalette['border_subtle_dark']) ?>;">
                        dark-subtle: <?= zen_output_string_protected($primaryPalette['bg_subtle_dark']) ?>
                    </span>
                </div>
            </div>

            <!-- Tab 3: Typography & Shape -->
            <div role="tabpanel" class="tab-pane <?= $activeTab === 'typography' ? 'active' : '' ?>" id="cz8-tab-typography">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cz8-body-font"><?= zen_output_string_protected(TEXT_CZ8_BODY_FONT) ?></label>
                            <select name="body_font" id="cz8-body-font" class="form-control">
                                <?php foreach (ThemeConfig::FONTS as $fKey => $fMeta) { ?>
                                    <option value="<?= zen_output_string_protected($fKey) ?>" <?= ($formConfig['body_font'] ?? 'inter') === $fKey ? 'selected' : '' ?>>
                                        <?= zen_output_string_protected((string)$fMeta['label']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cz8-heading-font"><?= zen_output_string_protected(TEXT_CZ8_HEADING_FONT) ?></label>
                            <select name="heading_font" id="cz8-heading-font" class="form-control">
                                <?php foreach (ThemeConfig::FONTS as $fKey => $fMeta) { ?>
                                    <option value="<?= zen_output_string_protected($fKey) ?>" <?= ($formConfig['heading_font'] ?? 'inter') === $fKey ? 'selected' : '' ?>>
                                        <?= zen_output_string_protected((string)$fMeta['label']) ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                    </div>
                </div>
                <p class="help-block"><?= zen_output_string_protected(TEXT_CZ8_FONT_HELP) ?></p>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cz8-base-font-size"><?= zen_output_string_protected(TEXT_CZ8_BASE_FONT_SIZE) ?></label>
                            <input type="text" name="base_font_size" id="cz8-base-font-size" class="form-control cz8-mono" value="<?= zen_output_string_protected((string)($formConfig['base_font_size'] ?? '1rem')) ?>" placeholder="1rem">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="cz8-border-radius"><?= zen_output_string_protected(TEXT_CZ8_BORDER_RADIUS) ?></label>
                            <input type="text" name="border_radius" id="cz8-border-radius" class="form-control cz8-mono" value="<?= zen_output_string_protected((string)($formConfig['border_radius'] ?? '0.5rem')) ?>" placeholder="0.5rem">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab 4: Advanced (--cz-* & Custom CSS) -->
            <div role="tabpanel" class="tab-pane <?= $activeTab === 'advanced' ? 'active' : '' ?>" id="cz8-tab-advanced">
                <div class="form-group">
                    <label for="cz8-user-vars"><?= zen_output_string_protected(TEXT_CZ8_USER_VARS) ?></label>
                    <textarea name="cz8_user_vars" id="cz8-user-vars" rows="5" class="form-control cz8-mono" placeholder="--cz-card-border-radius: 1rem;"><?= zen_output_string_protected($rawCustomVarsText) ?></textarea>
                    <p class="help-block"><?= zen_output_string_protected(TEXT_CZ8_USER_VARS_HELP) ?></p>
                </div>

                <div class="form-group">
                    <label for="cz8-custom-css"><?= zen_output_string_protected(TEXT_CZ8_CUSTOM_CSS) ?></label>
                    <textarea name="cz8_custom_css" id="cz8-custom-css" rows="8" class="form-control cz8-mono"><?= zen_output_string_protected($rawCustomCssText) ?></textarea>
                    <p class="help-block"><?= zen_output_string_protected(TEXT_CZ8_CUSTOM_CSS_HELP) ?></p>
                </div>

                <div class="form-group">
                    <label for="cz8-compiled-preview"><?= zen_output_string_protected(TEXT_CZ8_COMPILED_PREVIEW) ?></label>
                    <textarea id="cz8-compiled-preview" rows="8" class="form-control cz8-mono" readonly><?= zen_output_string_protected($compiledPreview) ?></textarea>
                </div>
            </div>
        </div>

        <div class="cz8-actions">
            <button type="submit" class="btn btn-primary" id="cz8-save-btn">
                <i class="fa fa-save" aria-hidden="true"></i> <?= zen_output_string_protected(TEXT_CZ8_SAVE_BTN) ?>
            </button>
            <button type="button" class="btn btn-default" id="cz8-reset-btn">
                <i class="fa fa-undo" aria-hidden="true"></i> <?= zen_output_string_protected(TEXT_CZ8_RESET_BTN) ?>
            </button>
        </div>
    </form>

    <dialog id="cz8-reset-dialog" class="cz8-dialog" aria-labelledby="cz8-reset-dialog-title">
        <div class="cz8-dialog-body">
            <h2 id="cz8-reset-dialog-title" class="cz8-dialog-title"><?= zen_output_string_protected(TEXT_CZ8_CONFIRM_RESET_TITLE) ?></h2>
            <p><?= zen_output_string_protected(TEXT_CZ8_RESET_CONFIRM) ?></p>
            <div class="cz8-dialog-footer">
                <button type="button" class="btn btn-default" id="cz8-reset-cancel"><?= zen_output_string_protected(TEXT_CZ8_CANCEL) ?></button>
                <button type="button" class="btn btn-danger" id="cz8-reset-confirm"><?= zen_output_string_protected(TEXT_CZ8_CONFIRM) ?></button>
            </div>
        </div>
    </dialog>
</div>

<script>
(function () {
    var form = document.getElementById('cartzilla8-theme-form');
    var actionInput = document.getElementById('cz8-action-input');
    var saveBtn = document.getElementById('cz8-save-btn');
    var resetBtn = document.getElementById('cz8-reset-btn');
    var resetDialog = document.getElementById('cz8-reset-dialog');
    var resetCancel = document.getElementById('cz8-reset-cancel');
    var resetConfirm = document.getElementById('cz8-reset-confirm');

    if (saveBtn && actionInput) {
        saveBtn.addEventListener('click', function () {
            actionInput.value = 'save';
        });
    }
    if (resetBtn && resetDialog && typeof resetDialog.showModal === 'function') {
        resetBtn.addEventListener('click', function () {
            resetDialog.showModal();
        });
    }
    if (resetCancel && resetDialog) {
        resetCancel.addEventListener('click', function () {
            resetDialog.close();
        });
    }
    if (resetConfirm && form && actionInput) {
        resetConfirm.addEventListener('click', function () {
            actionInput.value = 'reset';
            if (resetDialog && resetDialog.open) {
                resetDialog.close();
            }
            form.submit();
        });
    }

    document.querySelectorAll('[data-cz8-tab]').forEach(function (tabLink) {
        tabLink.addEventListener('click', function () {
            var hidden = document.getElementById('cz8-active-tab');
            if (hidden) {
                hidden.value = tabLink.getAttribute('data-cz8-tab') || 'layout';
            }
        });
    });

    document.querySelectorAll('[data-cz8-color-picker]').forEach(function (picker) {
        var key = picker.getAttribute('data-cz8-color-picker');
        var textInput = document.querySelector('[data-cz8-color-text="' + key + '"]');
        if (!textInput) return;

        picker.addEventListener('input', function () {
            textInput.value = picker.value;
        });
        textInput.addEventListener('input', function () {
            if (/^#[0-9a-fA-F]{6}$/.test(textInput.value.trim())) {
                picker.value = textInput.value.trim();
            }
        });
    });
})();
</script>

<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
