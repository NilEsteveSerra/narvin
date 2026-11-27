<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_page_default.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$pageFields = (isset($var_pageDetails) && is_object($var_pageDetails) && isset($var_pageDetails->fields) && is_array($var_pageDetails->fields))
    ? $var_pageDetails->fields
    : [];
$pageTitle = (string)($pageFields['pages_title'] ?? '');
$pageHtml = (string)($pageFields['pages_html_text'] ?? '');
$showPrevNext = isset($tplSetting) && is_object($tplSetting) ? (string)($tplSetting->EZPAGES_SHOW_PREV_NEXT_BUTTONS ?? '0') : '0';
$showToc = isset($tplSetting) && is_object($tplSetting) && ($tplSetting->EZPAGES_SHOW_TABLE_CONTENTS ?? '0') === '1'
    && isset($toc_links) && is_array($toc_links) && count($toc_links) > 1;
$currentEzId = (int)($_GET['id'] ?? 0);
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="ezPageDefault">
    <div class="card border rounded-4 p-4 p-md-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 border-bottom pb-3 mb-4">
            <h1 id="ezPagesHeading" class="h2 mb-0"><?= zen_output_string_protected($pageTitle) ?></h1>
            <?php if ($showPrevNext === '2' && ($counter ?? 0) > 1) { ?>
                <div id="navEZPageNextPrev" class="d-flex flex-wrap align-items-center gap-2">
                    <a href="<?= htmlspecialchars((string)(string)($prev_link ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= (string)($previous_button ?? '') ?></a>
                    <?= zen_back_link() . (string)($home_button ?? '') . '</a>' ?>
                    <a href="<?= htmlspecialchars((string)(string)($next_link ?? '#'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= (string)($next_item_button ?? '') ?></a>
                </div>
            <?php } elseif ($showPrevNext === '1') { ?>
                <div id="navEZPageNextPrev"><?= zen_back_link() . (string)($home_button ?? '') . '</a>' ?></div>
            <?php } ?>
        </div>

        <div class="row g-4">
            <?php if ($showToc) { ?>
                <aside class="col-lg-4 order-lg-2">
                    <div id="navEZPagesTOCWrapper" class="card border bg-body-tertiary rounded-4 p-4">
                        <h2 id="ezPagesTOCHeading" class="h6 mb-3"><?= zen_output_string_protected(strip_tags((string)(defined('TEXT_EZ_PAGES_TABLE_CONTEXT') ? TEXT_EZ_PAGES_TABLE_CONTEXT : (defined('TEXT_CZ8_EZPAGES_TOC') ? TEXT_CZ8_EZPAGES_TOC : 'Table of Contents')))) ?></h2>
                        <div id="navEZPagesTOC">
                            <ul class="list-group list-group-flush list">
                                <?php foreach ($toc_links as $link) {
                                    $linkId = (int)($link['pages_id'] ?? 0);
                                    $isCurrent = ($linkId === $currentEzId);
                                ?>
                                    <li class="list-group-item bg-transparent px-0 py-2">
                                        <a class="text-decoration-none d-flex align-items-center gap-2 <?= $isCurrent ? 'fw-semibold text-primary' : 'text-body' ?>"
                                           href="<?= htmlspecialchars((string)zen_ez_pages_link($linkId), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"
                                           <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                                            <i class="ci-chevron-right fs-xs <?= $isCurrent ? 'text-primary' : 'text-body-tertiary' ?>" aria-hidden="true"></i>
                                            <span><?= zen_output_string_protected((string)($link['pages_title'] ?? '')) ?></span>
                                        </a>
                                    </li>
                                <?php } ?>
                            </ul>
                        </div>
                    </div>
                </aside>
            <?php } ?>

            <div class="<?= $showToc ? 'col-lg-8 order-lg-1' : 'col-12' ?>">
                <div class="content fs-base lh-base"><?= $pageHtml ?></div>
            </div>
        </div>
    </div>
</div>
