<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - pagination.php
 *
 * Expects $cz8Split (or $listing_split) as a splitPageResults instance
 * and optional $cz8SplitParams (query string parameters like zen_get_all_get_params(['page', 'info', 'x', 'y'])).
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$splitObj = $cz8Split ?? ($listing_split ?? null);
if (!is_object($splitObj) || !isset($splitObj->number_of_pages) || (int)$splitObj->number_of_pages <= 1) {
    return;
}

$currentPage = max(1, (int)$splitObj->current_page_number);
$totalPages = (int)$splitObj->number_of_pages;
$mainPageTarget = (string)($_GET['main_page'] ?? FILENAME_DEFAULT);
$baseParams = isset($cz8SplitParams) ? (string)$cz8SplitParams : (function_exists('zen_get_all_get_params') ? zen_get_all_get_params(['page', 'info', 'x', 'y', 'main_page']) : '');
$baseParams = trim($baseParams, '&');
$paramPrefix = $baseParams !== '' ? $baseParams . '&' : '';
$maxLinks = max(3, (int)($max_display_page_links ?? 5));
$half = (int)floor($maxLinks / 2);
$startPage = max(1, $currentPage - $half);
$endPage = min($totalPages, $startPage + $maxLinks - 1);
if (($endPage - $startPage + 1) < $maxLinks) {
    $startPage = max(1, $endPage - $maxLinks + 1);
}
$connType = $request_type ?? 'NONSSL';
$pageLink = static function (int $p) use ($mainPageTarget, $paramPrefix, $connType): string {
    $qs = $paramPrefix . ($p > 1 ? 'page=' . $p : '');
    return zen_href_link($mainPageTarget, rtrim($qs, '&'), $connType);
};
?>
<nav class="border-top mt-4 pt-3" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_PAGINATION_LABEL') ? TEXT_CZ8_PAGINATION_LABEL : 'Pagination') ?>">
    <ul class="pagination pagination-lg justify-content-center mb-0">
        <li class="page-item<?= $currentPage <= 1 ? ' disabled' : '' ?>">
            <?php if ($currentPage > 1) { ?>
                <a class="page-link" href="<?= htmlspecialchars((string)$pageLink($currentPage - 1), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" aria-label="<?= zen_output_string_protected(defined('ARIA_PAGINATION_PREVIOUS_PAGE') ? ARIA_PAGINATION_PREVIOUS_PAGE : 'Previous') ?>">
                    <i class="ci-chevron-left"></i>
                </a>
            <?php } else { ?>
                <span class="page-link" aria-hidden="true"><i class="ci-chevron-left"></i></span>
            <?php } ?>
        </li>

        <?php if ($startPage > 1) { ?>
            <li class="page-item"><a class="page-link" href="<?= htmlspecialchars((string)$pageLink(1), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">1</a></li>
            <?php if ($startPage > 2) { ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php } ?>
        <?php } ?>

        <?php for ($p = $startPage; $p <= $endPage; $p++) { ?>
            <?php if ($p === $currentPage) { ?>
                <li class="page-item active" aria-current="page"><span class="page-link"><?= $p ?></span></li>
            <?php } else { ?>
                <li class="page-item"><a class="page-link" href="<?= htmlspecialchars((string)$pageLink($p), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= $p ?></a></li>
            <?php } ?>
        <?php } ?>

        <?php if ($endPage < $totalPages) { ?>
            <?php if ($endPage < $totalPages - 1) { ?>
                <li class="page-item disabled"><span class="page-link">...</span></li>
            <?php } ?>
            <li class="page-item"><a class="page-link" href="<?= htmlspecialchars((string)$pageLink($totalPages), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= $totalPages ?></a></li>
        <?php } ?>

        <li class="page-item<?= $currentPage >= $totalPages ? ' disabled' : '' ?>">
            <?php if ($currentPage < $totalPages) { ?>
                <a class="page-link" href="<?= htmlspecialchars((string)$pageLink($currentPage + 1), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" aria-label="<?= zen_output_string_protected(defined('ARIA_PAGINATION_NEXT_PAGE') ? ARIA_PAGINATION_NEXT_PAGE : 'Next') ?>">
                    <i class="ci-chevron-right"></i>
                </a>
            <?php } else { ?>
                <span class="page-link" aria-hidden="true"><i class="ci-chevron-right"></i></span>
            <?php } ?>
        </li>
    </ul>
</nav>
