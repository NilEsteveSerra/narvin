<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_document_categories.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'document_categories');
$cats = isset($box_categories_array) && is_array($box_categories_array) ? $box_categories_array : [];
$content = cz8_render_sidebox_category_tree($domId, $cats, true, $tplSetting ?? null, $db ?? null);
