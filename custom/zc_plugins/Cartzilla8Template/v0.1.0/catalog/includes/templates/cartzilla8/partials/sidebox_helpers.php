<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - sidebox_helpers.php
 *
 * Shared rendering helpers for Cartzilla 8 sidebox templates so markup stays
 * DRY, Bootstrap 5.3 compliant, and consistently escaped.
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!function_exists('cz8_esc')) {
    function cz8_esc(mixed $value): string
    {
        if (function_exists('zen_output_string_protected')) {
            return zen_output_string_protected($value);
        }
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('cz8_esc_url')) {
    function cz8_esc_url(mixed $url): string
    {
        return htmlspecialchars((string)$url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }
}

if (!function_exists('cz8_sidebox_dom_id')) {
    function cz8_sidebox_dom_id(mixed $boxId, string $suffix = 'Content'): string
    {
        $raw = str_replace('_', '-', (string)($boxId ?? 'sidebox')) . $suffix;
        return cz8_esc($raw);
    }
}

if (!function_exists('cz8_render_sidebox_product_item')) {
    /**
     * @param array<string, mixed> $data
     */
    function cz8_render_sidebox_product_item(array $data, string $priceHtml, string $badge = ''): string
    {
        $pid = (int)($data['products_id'] ?? 0);
        $name = (string)($data['products_name'] ?? '');
        $masterCat = (int)($data['master_categories_id'] ?? 0);
        $cPathParam = $masterCat > 0 && function_exists('zen_get_generated_category_path_rev')
            ? 'cPath=' . zen_get_generated_category_path_rev($masterCat) . '&products_id=' . $pid
            : 'products_id=' . $pid;
        $infoPage = function_exists('zen_get_info_page') ? zen_get_info_page($pid) : 'product_info';
        $href = function_exists('zen_href_link')
            ? zen_href_link($infoPage, $cPathParam)
            : ('index.php?main_page=product_info&products_id=' . $pid);
        $rawImg = trim((string)($data['products_image'] ?? ''));
        $imgSrc = $rawImg !== '' ? ((defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/') . ltrim($rawImg, '/')) : '';

        $html = '<a href="' . cz8_esc($href) . '" class="d-flex align-items-center gap-3 p-2 rounded-3 bg-body-tertiary text-decoration-none hover-effect-scale">';
        $html .= '<span class="flex-shrink-0 rounded-2 bg-body d-inline-flex align-items-center justify-content-center overflow-hidden" style="width: 56px; height: 56px;">';
        if ($imgSrc !== '') {
            $html .= '<img src="' . cz8_esc($imgSrc) . '" alt="' . cz8_esc($name) . '" width="56" height="56" class="w-100 h-100 object-fit-contain p-1 hover-effect-target" loading="lazy">';
        } else {
            $html .= '<i class="ci-image fs-4 text-body-secondary" aria-hidden="true"></i>';
        }
        $html .= '</span>';
        $html .= '<span class="min-w-0 flex-grow-1">';
        if ($badge !== '') {
            $html .= '<span class="badge bg-danger bg-opacity-10 text-danger mb-1">' . cz8_esc($badge) . '</span>';
        }
        $html .= '<span class="d-block fs-sm fw-medium text-body-emphasis text-truncate">' . cz8_esc($name) . '</span>';
        if ($priceHtml !== '') {
            $html .= '<span class="d-block fs-xs fw-semibold text-body mt-1">' . $priceHtml . '</span>';
        }
        $html .= '</span>';
        $html .= '</a>';

        return $html;
    }
}

if (!function_exists('cz8_render_sidebox_select_form')) {
    /**
     * @param array<int, array<string, mixed>> $options
     */
    function cz8_render_sidebox_select_form(
        string $domContentId,
        string $formName,
        string $hiddenTypefilter,
        string $selectName,
        array $options,
        mixed $selected,
        string $ariaLabel,
        string $sizeAttr = '',
        string $extraAttrs = ''
    ): string {
        $action = function_exists('zen_href_link') ? zen_href_link(FILENAME_DEFAULT, '', '', false) : 'index.php';
        $goLabel = defined('TEXT_CZ8_GO') ? TEXT_CZ8_GO : 'Go';
        $selectId = 'select-' . preg_replace('/[^a-zA-Z0-9_-]/', '', $selectName);

        $html = '<div id="' . cz8_esc($domContentId) . '" class="sideBoxContent cz8-sidebox-select">';
        $html .= function_exists('zen_draw_form')
            ? zen_draw_form($formName, $action, 'get', 'class="sidebox-select-form"')
            : '<form name="' . cz8_esc($formName) . '" action="' . cz8_esc($action) . '" method="get" class="sidebox-select-form">';
        $html .= function_exists('zen_draw_hidden_field')
            ? zen_draw_hidden_field('main_page', FILENAME_DEFAULT)
            : '<input type="hidden" name="main_page" value="' . cz8_esc(FILENAME_DEFAULT) . '">';
        if ($hiddenTypefilter !== '') {
            $html .= function_exists('zen_draw_hidden_field')
                ? zen_draw_hidden_field('typefilter', $hiddenTypefilter)
                : '<input type="hidden" name="typefilter" value="' . cz8_esc($hiddenTypefilter) . '">';
        }
        if (function_exists('zen_hide_session_id')) {
            $html .= zen_hide_session_id();
        }
        $html .= '<label class="visually-hidden" for="' . cz8_esc($selectId) . '">' . cz8_esc($ariaLabel) . '</label>';
        $html .= '<div class="input-group input-group-sm">';
        $selectAttrs = 'id="' . cz8_esc($selectId) . '" class="form-select form-select-sm" aria-label="' . cz8_esc($ariaLabel) . '" onchange="this.form.submit()"';
        if ($sizeAttr !== '') {
            $selectAttrs .= ' ' . $sizeAttr;
        }
        if ($extraAttrs !== '') {
            $selectAttrs .= ' ' . trim($extraAttrs);
        }
        if (function_exists('zen_draw_pull_down_menu')) {
            $html .= zen_draw_pull_down_menu($selectName, $options, $selected, $selectAttrs);
        } else {
            $html .= '<select name="' . cz8_esc($selectName) . '" ' . $selectAttrs . '>';
            foreach ($options as $opt) {
                $val = (string)($opt['id'] ?? '');
                $txt = (string)($opt['text'] ?? '');
                $sel = ((string)$selected === $val) ? ' selected' : '';
                $html .= '<option value="' . cz8_esc($val) . '"' . $sel . '>' . cz8_esc($txt) . '</option>';
            }
            $html .= '</select>';
        }
        $html .= '<button type="submit" class="btn btn-outline-secondary" aria-label="' . cz8_esc($goLabel) . '"><i class="ci-arrow-right" aria-hidden="true"></i></button>';
        $html .= '</div></form></div>';

        return $html;
    }
}

if (!function_exists('cz8_render_sidebox_links_list')) {
    /**
     * @param array<int, string> $items Pre-rendered anchor tags from Zen Cart sidebox modules
     */
    function cz8_render_sidebox_links_list(string $domContentId, array $items): string
    {
        $html = '<div id="' . cz8_esc($domContentId) . '" class="sideBoxContent">';
        $html .= '<ul class="list-group list-group-flush">';
        foreach ($items as $itemHtml) {
            $html .= '<li class="list-group-item px-0 py-2 bg-transparent border-bottom d-flex align-items-center gap-2">'
                . '<i class="ci-chevron-right fs-xs text-body-tertiary flex-shrink-0" aria-hidden="true"></i>'
                . '<span class="min-w-0 flex-grow-1">' . (string)$itemHtml . '</span>'
                . '</li>';
        }
        $html .= '</ul></div>';
        return $html;
    }
}

if (!function_exists('cz8_render_sidebox_category_tree')) {
    /**
     * @param array<int, array<string, mixed>> $boxCategories
     */
    function cz8_render_sidebox_category_tree(
        string $domContentId,
        array $boxCategories,
        bool $isDocumentBox = false,
        mixed $tplSetting = null,
        mixed $db = null
    ): string {
        $showSubAlways = $isDocumentBox || ((int)($tplSetting->SHOW_CATEGORIES_SUBCATEGORIES_ALWAYS ?? 1) === 1);
        $showCounts = function_exists('zen_config') && zen_config('SHOW_COUNTS') === 'true';
        $countZero = (string)($tplSetting->CATEGORIES_COUNT_ZERO ?? '0') === '1';

        $cleanName = static function (string $raw): string {
            $decoded = str_replace(['&nbsp;', "\xC2\xA0"], ' ', $raw);
            $trimmed = preg_replace('/^[\s|_>-]+/u', '', $decoded) ?? $decoded;
            return trim($trimmed);
        };

        // Group entries under their top-level parent category for accordion/tree display
        $groups = [];
        $currentGroupIdx = -1;
        foreach ($boxCategories as $cat) {
            if (!is_array($cat)) {
                continue;
            }
            $path = (string)($cat['path'] ?? '');
            if (!$isDocumentBox && function_exists('zen_get_product_types_to_category') && zen_get_product_types_to_category($path) === 3) {
                continue;
            }
            $isTop = (($cat['top'] ?? '') === 'true');
            if (!$isTop && !$showSubAlways) {
                continue;
            }
            $entry = [
                'name' => $cleanName((string)($cat['name'] ?? '')),
                'path' => $path,
                'top' => $isTop,
                'current' => !empty($cat['current']),
                'has_sub_cat' => !empty($cat['has_sub_cat']),
                'count' => isset($cat['count']) ? (int)$cat['count'] : null,
            ];
            if ($isTop || $currentGroupIdx < 0) {
                $groups[] = ['parent' => $entry, 'children' => []];
                $currentGroupIdx = count($groups) - 1;
            } else {
                $groups[$currentGroupIdx]['children'][] = $entry;
            }
        }

        $accordionId = preg_replace('/[^a-zA-Z0-9_-]/', '', $domContentId . '-acc') ?: 'cz8CatAcc';
        $toggleLabel = defined('TEXT_CZ8_TOGGLE_SUBCATEGORIES') ? TEXT_CZ8_TOGGLE_SUBCATEGORIES : 'Toggle subcategories';

        $html = '<div id="' . cz8_esc($domContentId) . '" class="sideBoxContent">';
        $html .= '<div class="accordion accordion-flush" id="' . cz8_esc($accordionId) . '">';

        foreach ($groups as $idx => $group) {
            $p = $group['parent'];
            $children = $group['children'];
            $href = function_exists('zen_href_link')
                ? zen_href_link(FILENAME_DEFAULT, $p['path'])
                : ('index.php?main_page=index&' . ltrim($p['path'], '&'));
            $isExpanded = $p['current'] || array_reduce($children, static fn (bool $carry, array $c): bool => $carry || $c['current'], false);
            $collapseId = $accordionId . '-item-' . $idx;
            $linkClass = 'flex-grow-1 py-2 text-decoration-none d-flex align-items-center justify-content-between ' . ($p['current'] ? 'fw-semibold text-primary' : 'text-body');

            $html .= '<div class="accordion-item border-bottom bg-transparent">';
            $html .= '<div class="d-flex align-items-center gap-2">';
            $html .= '<a class="' . cz8_esc($linkClass) . '" href="' . cz8_esc($href) . '">';
            $html .= '<span class="text-truncate">' . cz8_esc($p['name']) . '</span>';
            if ($showCounts && $p['count'] !== null && (($countZero && $p['count'] === 0) || $p['count'] >= 1)) {
                $html .= '<span class="badge bg-body-secondary text-body-secondary rounded-pill ms-2">' . (int)$p['count'] . '</span>';
            }
            $html .= '</a>';
            if ($children !== []) {
                $html .= '<button type="button" class="btn btn-icon btn-sm border-0 text-body-secondary flex-shrink-0" data-bs-toggle="collapse" data-bs-target="#' . cz8_esc($collapseId) . '" aria-expanded="' . ($isExpanded ? 'true' : 'false') . '" aria-controls="' . cz8_esc($collapseId) . '" aria-label="' . cz8_esc($toggleLabel) . '">'
                    . '<i class="ci-chevron-down fs-xs" aria-hidden="true"></i>'
                    . '</button>';
            }
            $html .= '</div>';

            if ($children !== []) {
                $html .= '<div id="' . cz8_esc($collapseId) . '" class="accordion-collapse collapse' . ($isExpanded ? ' show' : '') . '" data-bs-parent="#' . cz8_esc($accordionId) . '">';
                $html .= '<ul class="list-unstyled ps-3 pb-2 mb-0 d-flex flex-column gap-1">';
                foreach ($children as $child) {
                    $cHref = function_exists('zen_href_link')
                        ? zen_href_link(FILENAME_DEFAULT, $child['path'])
                        : ('index.php?main_page=index&' . ltrim($child['path'], '&'));
                    $cClass = 'd-flex align-items-center justify-content-between py-1 fs-sm text-decoration-none ' . ($child['current'] ? 'fw-semibold text-primary' : 'text-body-secondary');
                    $html .= '<li><a class="' . cz8_esc($cClass) . '" href="' . cz8_esc($cHref) . '">';
                    $html .= '<span class="text-truncate">' . cz8_esc($child['name']) . '</span>';
                    if ($showCounts && $child['count'] !== null && (($countZero && $child['count'] === 0) || $child['count'] >= 1)) {
                        $html .= '<span class="badge bg-body-secondary text-body-secondary rounded-pill ms-2">' . (int)$child['count'] . '</span>';
                    }
                    $html .= '</a></li>';
                }
                $html .= '</ul></div>';
            }
            $html .= '</div>';
        }

        $html .= '</div>';

        if (!$isDocumentBox) {
            $quickLinks = [];
            if (($tplSetting->SHOW_CATEGORIES_BOX_SPECIALS ?? '') === 'true' && is_object($db) && defined('TABLE_SPECIALS')) {
                $showThis = $db->Execute('SELECT products_id FROM ' . TABLE_SPECIALS . ' WHERE status = 1 LIMIT 1');
                if ($showThis && !$showThis->EOF && defined('FILENAME_SPECIALS')) {
                    $quickLinks[] = [
                        'href' => zen_href_link(FILENAME_SPECIALS),
                        'label' => defined('CATEGORIES_BOX_HEADING_SPECIALS') ? CATEGORIES_BOX_HEADING_SPECIALS : 'Specials',
                        'icon' => 'ci-percent',
                    ];
                }
            }
            if (($tplSetting->SHOW_CATEGORIES_BOX_PRODUCTS_NEW ?? '') === 'true' && is_object($db) && defined('TABLE_PRODUCTS') && function_exists('zen_get_new_date_range')) {
                $displayLimit = zen_get_new_date_range();
                $showThis = $db->Execute('SELECT products_id FROM ' . TABLE_PRODUCTS . ' p WHERE products_status = 1 ' . $displayLimit . ' LIMIT 1');
                if ($showThis && !$showThis->EOF && defined('FILENAME_PRODUCTS_NEW')) {
                    $quickLinks[] = [
                        'href' => zen_href_link(FILENAME_PRODUCTS_NEW),
                        'label' => defined('CATEGORIES_BOX_HEADING_WHATS_NEW') ? CATEGORIES_BOX_HEADING_WHATS_NEW : 'New Products',
                        'icon' => 'ci-zap',
                    ];
                }
            }
            if (($tplSetting->SHOW_CATEGORIES_BOX_FEATURED_PRODUCTS ?? '') === 'true' && is_object($db) && defined('TABLE_FEATURED')) {
                $showThis = $db->Execute('SELECT products_id FROM ' . TABLE_FEATURED . ' WHERE status = 1 LIMIT 1');
                if ($showThis && !$showThis->EOF && defined('FILENAME_FEATURED_PRODUCTS')) {
                    $quickLinks[] = [
                        'href' => zen_href_link(FILENAME_FEATURED_PRODUCTS),
                        'label' => defined('CATEGORIES_BOX_HEADING_FEATURED_PRODUCTS') ? CATEGORIES_BOX_HEADING_FEATURED_PRODUCTS : 'Featured',
                        'icon' => 'ci-star',
                    ];
                }
            }
            if (($tplSetting->SHOW_CATEGORIES_BOX_FEATURED_CATEGORIES ?? '') === 'true' && is_object($db) && defined('TABLE_FEATURED_CATEGORIES')) {
                $showThis = $db->Execute('SELECT categories_id FROM ' . TABLE_FEATURED_CATEGORIES . ' WHERE status = 1 LIMIT 1');
                if ($showThis && !$showThis->EOF && defined('FILENAME_FEATURED_CATEGORIES')) {
                    $quickLinks[] = [
                        'href' => zen_href_link(FILENAME_FEATURED_CATEGORIES),
                        'label' => defined('CATEGORIES_BOX_HEADING_FEATURED_CATEGORIES') ? CATEGORIES_BOX_HEADING_FEATURED_CATEGORIES : 'Featured Categories',
                        'icon' => 'ci-grid',
                    ];
                }
            }
            if (($tplSetting->SHOW_CATEGORIES_BOX_PRODUCTS_ALL ?? '') === 'true' && defined('FILENAME_PRODUCTS_ALL')) {
                $quickLinks[] = [
                    'href' => zen_href_link(FILENAME_PRODUCTS_ALL),
                    'label' => defined('CATEGORIES_BOX_HEADING_PRODUCTS_ALL') ? CATEGORIES_BOX_HEADING_PRODUCTS_ALL : 'All Products',
                    'icon' => 'ci-layers',
                ];
            }

            if ($quickLinks !== []) {
                $html .= '<div class="pt-3 mt-2 d-flex flex-column gap-2">';
                foreach ($quickLinks as $ql) {
                    $html .= '<a class="d-flex align-items-center gap-2 fs-sm text-body-emphasis text-decoration-none" href="' . cz8_esc($ql['href']) . '">'
                        . '<i class="' . cz8_esc($ql['icon']) . ' text-primary" aria-hidden="true"></i>'
                        . '<span>' . cz8_esc($ql['label']) . '</span>'
                        . '</a>';
                }
                $html .= '</div>';
            }
        }

        $html .= '</div>';
        return $html;
    }
}
