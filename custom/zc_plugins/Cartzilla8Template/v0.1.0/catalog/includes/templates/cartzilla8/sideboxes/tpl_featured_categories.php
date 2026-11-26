<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_featured_categories.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'featured_categories');
$imgPrefix = (defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/');
$content = '<div id="' . $domId . '" class="sideBoxContent d-flex flex-column gap-2">';
$featured_category_box_counter = 0;

if (isset($random_featured_categories) && is_object($random_featured_categories)) {
    while (!$random_featured_categories->EOF) {
        $fields = is_array($random_featured_categories->fields ?? null) ? $random_featured_categories->fields : [];
        $cid = (int)($fields['categories_id'] ?? 0);
        $data = class_exists('Category') && $cid > 0
            ? (new Category($cid))->withDefaultLanguage()->getData()
            : $fields;
        if (!empty($data['categories_id'])) {
            $featured_category_box_counter++;
            $catId = (int)$data['categories_id'];
            $catName = (string)($data['categories_name'] ?? '');
            $cPathStr = function_exists('zen_get_generated_category_path_rev')
                ? zen_get_generated_category_path_rev($catId)
                : (string)$catId;
            $href = zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cPathStr);
            $rawImg = trim((string)($data['categories_image'] ?? ''));

            $content .= '<a href="' . cz8_esc($href) . '" class="d-flex align-items-center gap-3 p-2 rounded-3 bg-body-tertiary text-decoration-none hover-effect-scale">';
            $content .= '<span class="flex-shrink-0 rounded-2 bg-body d-inline-flex align-items-center justify-content-center overflow-hidden" style="width: 48px; height: 48px;">';
            if ($rawImg !== '') {
                $content .= '<img src="' . cz8_esc($imgPrefix . ltrim($rawImg, '/')) . '" alt="' . cz8_esc($catName) . '" width="48" height="48" class="w-100 h-100 object-fit-contain p-1 hover-effect-target" loading="lazy">';
            } else {
                $content .= '<i class="ci-grid fs-5 text-body-secondary" aria-hidden="true"></i>';
            }
            $content .= '</span>';
            $content .= '<span class="fs-sm fw-medium text-body-emphasis text-truncate">' . cz8_esc($catName) . '</span>';
            $content .= '</a>';
        }
        $random_featured_categories->MoveNextRandom();
    }
}
$content .= '</div>';
