<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_search_default.php
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$sData = isset($sData) && is_array($sData) ? $sData : [];
$sKeyword = (string)($sData['keyword'] ?? '');
$sInDesc = !empty($sData['search_in_description']);
$sCatId = (string)($sData['categories_id'] ?? '');
$sIncSub = !empty($sData['inc_subcat']);
$sMfgId = (string)($sData['manufacturers_id'] ?? '');
$sPfrom = (string)($sData['pfrom'] ?? '');
$sPto = (string)($sData['pto'] ?? '');
$sDfrom = (string)($sData['dfrom'] ?? '');
$sDto = (string)($sData['dto'] ?? '');

$keywordPlaceholder = defined('KEYWORD_FORMAT_STRING') ? KEYWORD_FORMAT_STRING : 'keywords';
$pleaseSelect = defined('PLEASE_SELECT') ? PLEASE_SELECT : 'Please select';
$dobFormat = defined('DOB_FORMAT_STRING') ? DOB_FORMAT_STRING : 'mm/dd/yyyy';
$catOptions = function_exists('zen_get_categories')
    ? zen_get_categories([['id' => '', 'text' => defined('TEXT_ALL_CATEGORIES') ? TEXT_ALL_CATEGORIES : 'All Categories']], '0', '', '1')
    : [['id' => '', 'text' => 'All Categories']];
$mfgOptions = (empty($skip_manufacturers) && function_exists('zen_get_manufacturers'))
    ? zen_get_manufacturers([['id' => '', 'text' => defined('TEXT_ALL_MANUFACTURERS') ? TEXT_ALL_MANUFACTURERS : 'All Manufacturers']], zen_config('PRODUCTS_MANUFACTURERS_STATUS'))
    : [];
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="searchDefault">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xl-9">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <h1 id="searchDefaultHeading" class="h2 mb-0"><?= zen_output_string_protected(defined('HEADING_TITLE_1') ? HEADING_TITLE_1 : 'Search') ?></h1>
                <?php if (defined('FILENAME_POPUP_SEARCH_HELP') && defined('TEXT_SEARCH_HELP_LINK')) { ?>
                <a href="<?= htmlspecialchars((string)zen_href_link(FILENAME_POPUP_SEARCH_HELP), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>" target="_blank" rel="noopener" class="fs-sm text-decoration-none d-inline-flex align-items-center gap-1">
                    <i class="ci-help-circle" aria-hidden="true"></i>
                    <span><?= zen_output_string_protected(TEXT_SEARCH_HELP_LINK) ?></span>
                </a>
                <?php } ?>
            </div>

            <?php
            if (isset($messageStack) && is_object($messageStack) && $messageStack->size('search') > 0) {
                echo $messageStack->output('search');
            }
            ?>

            <div class="card border rounded-4 p-4 p-md-5 bg-body">
                <?= zen_draw_form('search', zen_href_link(FILENAME_SEARCH_RESULT, '', '', false), 'get') . zen_hide_session_id() ?>
                <?= zen_draw_hidden_field('main_page', FILENAME_SEARCH_RESULT) ?>

                <div class="mb-4">
                    <h2 class="h5 mb-3"><?= zen_output_string_protected(defined('HEADING_SEARCH_CRITERIA') ? HEADING_SEARCH_CRITERIA : 'Search Criteria') ?></h2>
                    <div class="input-group input-group-lg mb-3">
                        <span class="input-group-text bg-transparent"><i class="ci-search" aria-hidden="true"></i></span>
                        <input type="search"
                               name="keyword"
                               id="searchKeyword"
                               value="<?= zen_output_string_protected($sKeyword) ?>"
                               class="form-control"
                               placeholder="<?= zen_output_string_protected($keywordPlaceholder) ?>"
                               aria-label="<?= zen_output_string_protected($keywordPlaceholder) ?>">
                    </div>
                    <div class="form-check">
                        <input class="form-check-input"
                               type="checkbox"
                               name="search_in_description"
                               value="1"
                               id="search-in-description"<?= $sInDesc ? ' checked' : '' ?>>
                        <label class="form-check-label" for="search-in-description">
                            <?= zen_output_string_protected(defined('TEXT_SEARCH_IN_DESCRIPTION') ? TEXT_SEARCH_IN_DESCRIPTION : 'Search In Product Descriptions') ?>
                        </label>
                    </div>
                </div>

                <div class="row g-3 g-md-4 mb-4">
                    <div class="<?= empty($skip_manufacturers) ? 'col-md-6' : 'col-12' ?>">
                        <label for="searchCategoryId" class="form-label fw-semibold"><?= zen_output_string_protected(defined('ENTRY_CATEGORIES') ? ENTRY_CATEGORIES : 'Limit to Category') ?></label>
                        <?= zen_draw_pull_down_menu('categories_id', $catOptions, $sCatId, 'id="searchCategoryId" class="form-select mb-2" aria-label="' . zen_output_string_protected($pleaseSelect) . '"') ?>
                        <div class="form-check">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="inc_subcat"
                                   value="1"
                                   id="inc-subcat"<?= $sIncSub ? ' checked' : '' ?>>
                            <label class="form-check-label fs-sm" for="inc-subcat">
                                <?= zen_output_string_protected(defined('ENTRY_INCLUDE_SUBCATEGORIES') ? ENTRY_INCLUDE_SUBCATEGORIES : 'Include Subcategories') ?>
                            </label>
                        </div>
                    </div>

                    <?php if (empty($skip_manufacturers)) { ?>
                    <div class="col-md-6">
                        <label for="searchMfgId" class="form-label fw-semibold"><?= zen_output_string_protected(defined('ENTRY_MANUFACTURERS') ? ENTRY_MANUFACTURERS : 'Limit to Manufacturer') ?></label>
                        <?= zen_draw_pull_down_menu('manufacturers_id', $mfgOptions, $sMfgId, 'id="searchMfgId" class="form-select" aria-label="' . zen_output_string_protected($pleaseSelect) . '"') ?>
                    </div>
                    <?php } ?>
                </div>

                <div class="row g-3 g-md-4 mb-4">
                    <div class="col-md-6">
                        <div class="p-3 bg-body-tertiary rounded-3 h-100">
                            <h3 class="h6 mb-3"><?= zen_output_string_protected(defined('ENTRY_PRICE_RANGE') ? ENTRY_PRICE_RANGE : 'Search by Price Range') ?></h3>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label for="pfrom" class="form-label fs-sm"><?= zen_output_string_protected(defined('ENTRY_PRICE_FROM') ? ENTRY_PRICE_FROM : 'Price From') ?></label>
                                    <input type="text" name="pfrom" id="pfrom" value="<?= zen_output_string_protected($sPfrom) ?>" class="form-control" inputmode="decimal">
                                </div>
                                <div class="col-6">
                                    <label for="pto" class="form-label fs-sm"><?= zen_output_string_protected(defined('ENTRY_PRICE_TO') ? ENTRY_PRICE_TO : 'Price To') ?></label>
                                    <input type="text" name="pto" id="pto" value="<?= zen_output_string_protected($sPto) ?>" class="form-control" inputmode="decimal">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-body-tertiary rounded-3 h-100">
                            <h3 class="h6 mb-3"><?= zen_output_string_protected(defined('ENTRY_DATE_RANGE') ? ENTRY_DATE_RANGE : 'Search by Date Added') ?></h3>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label for="dfrom" class="form-label fs-sm"><?= zen_output_string_protected(defined('ENTRY_DATE_FROM') ? ENTRY_DATE_FROM : 'Date From') ?></label>
                                    <input type="text" name="dfrom" id="dfrom" value="<?= zen_output_string_protected($sDfrom) ?>" class="form-control" placeholder="<?= zen_output_string_protected($dobFormat) ?>">
                                </div>
                                <div class="col-6">
                                    <label for="dto" class="form-label fs-sm"><?= zen_output_string_protected(defined('ENTRY_DATE_TO') ? ENTRY_DATE_TO : 'Date To') ?></label>
                                    <input type="text" name="dto" id="dto" value="<?= zen_output_string_protected($sDto) ?>" class="form-control" placeholder="<?= zen_output_string_protected($dobFormat) ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pt-2">
                    <a class="btn btn-outline-secondary rounded-pill px-4" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <i class="ci-arrow-left me-2" aria-hidden="true"></i><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?>
                    </a>
                    <button type="submit" class="btn btn-primary btn-lg rounded-pill px-5">
                        <i class="ci-search me-2" aria-hidden="true"></i><?= zen_output_string_protected(defined('BUTTON_SEARCH_ALT') ? BUTTON_SEARCH_ALT : 'Search') ?>
                    </button>
                </div>
                <?= '</form>' ?>
            </div>
        </div>
    </div>
</div>
