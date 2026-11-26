<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Sidebox Template - tpl_banner_box_all.php
 */

require_once dirname(__DIR__) . '/partials/sidebox_helpers.php';

$content = '';
if (isset($db) && is_object($db) && defined('TABLE_BANNERS') && function_exists('zen_build_banners_group') && function_exists('zen_display_banner')) {
    $newBannerSearch = zen_build_banners_group((string)($tplSetting->SHOW_BANNERS_GROUP_SET_ALL ?? ''));
    $sql = 'SELECT banners_id FROM ' . TABLE_BANNERS . ' WHERE status = 1 ' . $newBannerSearch . ' ORDER BY banners_sort_order';
    $bannersAll = $db->Execute($sql);
    if ($bannersAll && $bannersAll->RecordCount() > 0) {
        $domId = cz8_sidebox_dom_id($box_id ?? 'banner_box_all');
        $content .= '<div id="' . $domId . '" class="sideBoxContent d-flex flex-column gap-3 text-center">';
        while (!$bannersAll->EOF) {
            $content .= '<div class="overflow-hidden rounded-3">' . (string)zen_display_banner('static', $bannersAll->fields['banners_id']) . '</div>';
            $bannersAll->MoveNext();
        }
        $content .= '</div>';
    }
}
