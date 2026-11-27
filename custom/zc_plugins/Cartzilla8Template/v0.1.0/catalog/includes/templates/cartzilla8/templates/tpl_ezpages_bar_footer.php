<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_ezpages_bar_footer.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

require DIR_WS_MODULES . zen_get_module_directory('ezpages_bar_footer.php');

if (empty($var_linksList) || !is_array($var_linksList)) {
    return;
}
$sep = isset($tplSetting) && is_object($tplSetting) ? trim((string)($tplSetting->EZPAGES_SEPARATOR_FOOTER ?? '')) : '';
$total = count($var_linksList);
?>
<ul class="nav flex-wrap justify-content-center align-items-center gap-2 mb-0">
    <?php for ($i = 1; $i <= $total; $i++) {
        if (!isset($var_linksList[$i]) || !is_array($var_linksList[$i])) {
            continue;
        }
        $rawLink = (string)($var_linksList[$i]['link'] ?? '#');
        $openNewWindow = str_contains($rawLink, 'target="_blank') || str_contains($rawLink, '" rel="noreferrer noopener"');
        $cleanHref = $rawLink;
        if (str_contains($rawLink, '"')) {
            $quotePos = strpos($rawLink, '"');
            $cleanHref = $quotePos !== false ? trim(substr($rawLink, 0, $quotePos)) : $rawLink;
        }
        if ($cleanHref === '') {
            $cleanHref = '#';
        }
        $targetAttrs = $openNewWindow ? ' rel="noreferrer noopener" target="_blank"' : '';
        $linkName = (string)($var_linksList[$i]['name'] ?? '');
    ?>
        <?php if ($i > 1 && $sep !== '') { ?>
            <li class="text-body-tertiary fs-xs" aria-hidden="true"><?= zen_output_string_protected(strip_tags(html_entity_decode($sep, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?></li>
        <?php } ?>
        <li class="nav-item">
            <a class="nav-link px-2 py-1 fs-sm text-body-secondary" href="<?= htmlspecialchars((string)$cleanHref, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"<?= $targetAttrs ?>><?= zen_output_string_protected($linkName) ?></a>
        </li>
    <?php } ?>
</ul>
