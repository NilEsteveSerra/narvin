<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_banner_box2.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$content = '';
$group = (string)($banner_box_group ?? '');
if ($group !== '' && function_exists('zen_banner_exists') && ($banner = zen_banner_exists('dynamic', $group))) {
    $domId = cz8_sidebox_dom_id($box_id ?? 'banner_box2');
    $content .= '<div id="' . $domId . '" class="sideBoxContent text-center overflow-hidden rounded-3">';
    $content .= (string)zen_display_banner('static', $banner);
    $content .= '</div>';
}
