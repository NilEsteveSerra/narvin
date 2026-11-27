<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Page Template - tpl_page_not_found_default.php
 *
 * 404 page styled after Cartzilla 8 Electronics 404 layout.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$headingText = strip_tags((string)(defined('HEADING_TITLE') ? HEADING_TITLE : 'Page Not Found'));
$subtitleText = defined('TEXT_CZ8_404_SUBTITLE') ? TEXT_CZ8_404_SUBTITLE : 'The page you are looking for may have been moved, deleted, or is temporarily unavailable.';
$homeLabel = defined('TEXT_CZ8_GO_HOME') ? TEXT_CZ8_GO_HOME : 'Go to homepage';
$searchPlaceholder = defined('TEXT_CZ8_SEARCH_PLACEHOLDER') ? TEXT_CZ8_SEARCH_PLACEHOLDER : 'Search the products...';
$showDefine = (zen_config('DEFINE_PAGE_NOT_FOUND_STATUS') === '1' && !empty($define_page) && is_file((string)$define_page));
$showAccountLinks = isset($tplSetting) && is_object($tplSetting) && ($tplSetting->SHOW_ACCOUNT_LINKS_ON_SITE_MAP ?? '') === 'Yes';
?>
<div class="centerColumn container pb-5 mb-2 mb-md-3 mb-lg-4" id="pageNotFound">
    <div class="card border rounded-4 p-4 p-md-5 text-center mb-5 bg-body-tertiary">
        <div class="mx-auto" style="max-width: 38rem;">
            <div class="display-1 fw-bold text-primary lh-1 mb-3">404</div>
            <h1 id="pageNotFoundHeading" class="h2 mb-3"><?= zen_output_string_protected($headingText) ?></h1>
            <p class="text-body-secondary mb-4"><?= zen_output_string_protected($subtitleText) ?></p>

            <?php if ($showDefine) { ?>
                <div id="pageNotFoundMainContent" class="content fs-sm text-body-secondary mb-4">
                    <?php require $define_page; ?>
                </div>
            <?php } ?>

            <?= zen_draw_form('quick_find_404', zen_href_link(FILENAME_SEARCH_RESULT, '', 'NONSSL', false), 'get', 'class="mx-auto mb-4" style="max-width: 28rem;"') ?>
                <?= zen_draw_hidden_field('main_page', FILENAME_SEARCH_RESULT) ?>
                <?= zen_draw_hidden_field('search_in_description', '1') ?>
                <?php if (function_exists('zen_hide_session_id')) {
                    echo zen_hide_session_id();
                } ?>
                <div class="input-group">
                    <input type="search" name="keyword" class="form-control" placeholder="<?= zen_output_string_protected($searchPlaceholder) ?>" aria-label="<?= zen_output_string_protected($searchPlaceholder) ?>">
                    <button type="submit" class="btn btn-primary" aria-label="<?= zen_output_string_protected(defined('TEXT_CZ8_GO') ? TEXT_CZ8_GO : 'Go') ?>">
                        <i class="ci-search" aria-hidden="true"></i>
                    </button>
                </div>
            <?= '</form>' ?>

            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a class="btn btn-primary" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <i class="ci-home me-2" aria-hidden="true"></i>
                    <?= zen_output_string_protected($homeLabel) ?>
                </a>
                <div class="buttonRow back d-inline-block">
                    <?= zen_back_link() ?>
                    <span class="btn btn-outline-secondary"><?= zen_output_string_protected(defined('BUTTON_BACK_ALT') ? BUTTON_BACK_ALT : 'Back') ?></span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div id="siteMapList" class="row g-4">
        <div class="col-lg-4">
            <div class="card border rounded-4 p-4 h-100">
                <h2 class="h6 border-bottom pb-2 mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_SITEMAP_CATEGORIES') ? TEXT_CZ8_SITEMAP_CATEGORIES : 'Catalog Categories') ?></h2>
                <div class="cz8-sitemap-tree fs-sm">
                    <?= isset($zen_SiteMapTree) && is_object($zen_SiteMapTree) ? $zen_SiteMapTree->buildTree() : '' ?>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card border rounded-4 p-4 h-100">
                <h2 class="h6 border-bottom pb-2 mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_SITEMAP_SHOP_ACCOUNT') ? TEXT_CZ8_SITEMAP_SHOP_ACCOUNT : 'Shop & Account') ?></h2>
                <ul class="list-unstyled vstack gap-2 fs-sm mb-0">
                    <?php if ($showAccountLinks) { ?>
                        <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_ACCOUNT)) ?></a></li>
                        <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SHOPPING_CART), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_SHOPPING_CART)) ?></a></li>
                        <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CHECKOUT_SHIPPING), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_CHECKOUT_SHIPPING)) ?></a></li>
                    <?php } ?>
                    <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SEARCH), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_ADVANCED_SEARCH)) ?></a></li>
                    <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCTS_NEW), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_PRODUCTS_NEW)) ?></a></li>
                    <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SPECIALS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_SPECIALS)) ?></a></li>
                    <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_REVIEWS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)PAGE_REVIEWS)) ?></a></li>
                </ul>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card border rounded-4 p-4 h-100">
                <h2 class="h6 border-bottom pb-2 mb-3"><?= zen_output_string_protected(strip_tags((string)(defined('BOX_HEADING_INFORMATION') ? BOX_HEADING_INFORMATION : 'Information'))) ?></h2>
                <ul class="list-unstyled vstack gap-2 fs-sm mb-0">
                    <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SHIPPING), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)BOX_INFORMATION_SHIPPING)) ?></a></li>
                    <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRIVACY), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)BOX_INFORMATION_PRIVACY)) ?></a></li>
                    <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CONDITIONS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)BOX_INFORMATION_CONDITIONS)) ?></a></li>
                    <li><a class="text-body text-decoration-none" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CONTACT_US), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(strip_tags((string)BOX_INFORMATION_CONTACT)) ?></a></li>
                </ul>
            </div>
        </div>
    </div>
</div>
