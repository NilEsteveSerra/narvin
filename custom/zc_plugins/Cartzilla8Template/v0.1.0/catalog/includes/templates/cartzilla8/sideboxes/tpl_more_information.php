<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_more_information.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$domId = cz8_sidebox_dom_id($box_id ?? 'more_information');
$items = isset($more_information) && is_array($more_information) ? $more_information : [];
$content = cz8_render_sidebox_links_list($domId, $items);
