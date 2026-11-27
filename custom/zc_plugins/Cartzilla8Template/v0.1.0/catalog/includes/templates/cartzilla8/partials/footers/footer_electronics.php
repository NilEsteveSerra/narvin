<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - footers/footer_electronics.php
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8FooterCats = [];
if (isset($db) && is_object($db) && method_exists($db, 'bindVars') && defined('TABLE_CATEGORIES')) {
    $langId = (int)($_SESSION['languages_id'] ?? 1);
    $sql = 'SELECT c.categories_id, cd.categories_name '
        . 'FROM ' . TABLE_CATEGORIES . ' c '
        . 'INNER JOIN ' . TABLE_CATEGORIES_DESCRIPTION . ' cd '
        . '  ON cd.categories_id = c.categories_id AND cd.language_id = :langId: '
        . 'WHERE c.parent_id = 0 AND c.categories_status = 1 '
        . 'ORDER BY c.sort_order ASC, cd.categories_name ASC '
        . 'LIMIT 6';
    $sql = $db->bindVars($sql, ':langId:', $langId, 'integer');
    $res = $db->Execute($sql);
    if ($res !== false) {
        foreach ($res as $row) {
            $cz8FooterCats[] = [
                'id' => (int)$row['categories_id'],
                'name' => (string)$row['categories_name'],
            ];
        }
    }
}
?>
<footer class="footer position-relative bg-dark mt-auto" data-bs-theme="dark">
    <span class="position-absolute top-0 start-0 w-100 h-100 bg-body d-none d-block-dark"></span>
    <div class="container position-relative z-1 pt-sm-2 pt-md-3 pt-lg-4">
        <div class="border-top border-secondary border-opacity-25 py-5">
            <div class="row g-4">
                <div class="col-lg-4">
                    <a class="d-inline-flex align-items-center gap-2 text-white text-decoration-none fs-5 fw-bold mb-3" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <i class="ci-zap text-primary"></i>
                        <span><?= zen_output_string_protected(zen_config('STORE_NAME')) ?></span>
                    </a>
                    <p class="fs-sm text-body mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_FOOTER_GOT_QUESTIONS') ? TEXT_CZ8_FOOTER_GOT_QUESTIONS : 'Got questions? Contact us') ?></p>
                    <a class="btn btn-outline-light btn-sm" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CONTACT_US, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                        <i class="ci-mail me-2"></i><?= zen_output_string_protected(defined('TEXT_CZ8_NAV_CONTACT') ? TEXT_CZ8_NAV_CONTACT : 'Contact Us') ?>
                    </a>
                </div>

                <div class="col-6 col-sm-4 col-lg-2 offset-lg-1">
                    <h6 class="text-white mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_FOOTER_SHOP') ? TEXT_CZ8_FOOTER_SHOP : 'Shop') ?></h6>
                    <ul class="nav flex-column gap-2 fs-sm">
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCTS_NEW), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_NAV_NEW') ? TEXT_CZ8_NAV_NEW : 'New Arrivals') ?></a></li>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SPECIALS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_NAV_SPECIALS') ? TEXT_CZ8_NAV_SPECIALS : 'Specials') ?></a></li>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_FEATURED_PRODUCTS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_NAV_FEATURED') ? TEXT_CZ8_NAV_FEATURED : 'Featured') ?></a></li>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRODUCTS_ALL), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_NAV_ALL') ? TEXT_CZ8_NAV_ALL : 'All Products') ?></a></li>
                        <?php foreach (array_slice($cz8FooterCats, 0, 2) as $cat) { ?>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_DEFAULT, 'cPath=' . $cat['id']), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected($cat['name']) ?></a></li>
                        <?php } ?>
                    </ul>
                </div>

                <div class="col-6 col-sm-4 col-lg-2">
                    <h6 class="text-white mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_FOOTER_ACCOUNT') ? TEXT_CZ8_FOOTER_ACCOUNT : 'Account') ?></h6>
                    <ul class="nav flex-column gap-2 fs-sm">
                        <?php if (zen_is_logged_in() && !zen_in_guest_checkout()) { ?>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_MY_ACCOUNT') ? TEXT_CZ8_MY_ACCOUNT : 'Account') ?></a></li>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_ACCOUNT_HISTORY, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_ORDER_HISTORY') ? TEXT_CZ8_ORDER_HISTORY : 'Order history') ?></a></li>
                        <?php } else { ?>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_LOGIN, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_SIGN_IN') ? TEXT_CZ8_SIGN_IN : 'Sign in') ?></a></li>
                        <?php } ?>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SHOPPING_CART), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_VIEW_CART') ? TEXT_CZ8_VIEW_CART : 'View cart') ?></a></li>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CHECKOUT_SHIPPING, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_CHECKOUT') ? TEXT_CZ8_CHECKOUT : 'Checkout') ?></a></li>
                    </ul>
                </div>

                <div class="col-12 col-sm-4 col-lg-3">
                    <h6 class="text-white mb-3"><?= zen_output_string_protected(defined('TEXT_CZ8_FOOTER_COMPANY') ? TEXT_CZ8_FOOTER_COMPANY : 'Information') ?></h6>
                    <ul class="nav flex-column gap-2 fs-sm">
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SHIPPING), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_FOOTER_SHIPPING') ? TEXT_CZ8_FOOTER_SHIPPING : 'Shipping & Returns') ?></a></li>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_PRIVACY), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_FOOTER_PRIVACY') ? TEXT_CZ8_FOOTER_PRIVACY : 'Privacy Notice') ?></a></li>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_CONDITIONS), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_FOOTER_CONDITIONS') ? TEXT_CZ8_FOOTER_CONDITIONS : 'Conditions of Use') ?></a></li>
                        <li><a class="nav-link fw-normal p-0" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_SITE_MAP), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"><?= zen_output_string_protected(defined('TEXT_CZ8_FOOTER_SITEMAP') ? TEXT_CZ8_FOOTER_SITEMAP : 'Site Map') ?></a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="d-md-flex align-items-center justify-content-between border-top border-secondary border-opacity-25 py-4 text-center text-md-start">
            <p class="text-body fs-xs mb-2 mb-md-0">
                <?= defined('FOOTER_TEXT_BODY') ? FOOTER_TEXT_BODY : ('&copy; ' . date('Y') . ' ' . zen_output_string_protected(zen_config('STORE_NAME'))) ?>
            </p>
            <?php if (!empty($tplSetting->SHOW_FOOTER_IP) && $tplSetting->SHOW_FOOTER_IP === '1') { ?>
                <div class="text-body fs-xs"><?= zen_output_string_protected((defined('TEXT_YOUR_IP_ADDRESS') ? TEXT_YOUR_IP_ADDRESS : 'Your IP:') . ' ' . ($_SERVER['REMOTE_ADDR'] ?? '')) ?></div>
            <?php } ?>
        </div>
    </div>
</footer>
