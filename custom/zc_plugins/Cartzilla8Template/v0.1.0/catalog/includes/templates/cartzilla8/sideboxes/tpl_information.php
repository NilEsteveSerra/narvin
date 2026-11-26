<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_information.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'information');
$items = isset($information) && is_array($information) ? $information : [];
$content = cz8_render_sidebox_links_list($domId, $items);
