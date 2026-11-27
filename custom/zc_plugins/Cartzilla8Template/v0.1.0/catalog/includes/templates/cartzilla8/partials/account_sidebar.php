<?php

declare(strict_types=1);
/**
 * Cartzilla 8 Partial - account_sidebar.php
 *
 * 2-column Account navigation sidebar with responsive < lg offcanvas drawer.
 */
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$cz8CurrentPage = (string)($current_page_base ?? ($_GET['main_page'] ?? 'account'));
$cz8CustomerName = trim((string)($_SESSION['customer_first_name'] ?? '') . ' ' . (string)($_SESSION['customer_last_name'] ?? ''));
if ($cz8CustomerName === '') {
    $cz8CustomerName = defined('TEXT_CZ8_MY_ACCOUNT') ? TEXT_CZ8_MY_ACCOUNT : 'Account';
}
$cz8Initial = strtoupper(substr($cz8CustomerName, 0, 1)) ?: 'A';
$cz8AccountMenuLabel = defined('TEXT_CZ8_ACCOUNT_MENU') ? TEXT_CZ8_ACCOUNT_MENU : 'Account menu';
$cz8CloseLabel = defined('TEXT_CZ8_CLOSE') ? TEXT_CZ8_CLOSE : 'Close';

$cz8AccountLinks = [
    [
        'pages' => [FILENAME_ACCOUNT],
        'icon' => 'ci-user',
        'label' => defined('TEXT_CZ8_ACCOUNT_OVERVIEW') ? TEXT_CZ8_ACCOUNT_OVERVIEW : 'Account overview',
        'href' => zen_href_link(FILENAME_ACCOUNT, '', 'SSL'),
    ],
    [
        'pages' => [FILENAME_ACCOUNT_HISTORY, FILENAME_ACCOUNT_HISTORY_INFO],
        'icon' => 'ci-shopping-bag',
        'label' => defined('TEXT_CZ8_ORDER_HISTORY') ? TEXT_CZ8_ORDER_HISTORY : 'Order history',
        'href' => zen_href_link(FILENAME_ACCOUNT_HISTORY, '', 'SSL'),
    ],
    [
        'pages' => [FILENAME_ACCOUNT_EDIT],
        'icon' => 'ci-edit',
        'label' => defined('TEXT_CZ8_ACCOUNT_INFO') ? TEXT_CZ8_ACCOUNT_INFO : 'Account details',
        'href' => zen_href_link(FILENAME_ACCOUNT_EDIT, '', 'SSL'),
    ],
    [
        'pages' => [FILENAME_ADDRESS_BOOK, FILENAME_ADDRESS_BOOK_PROCESS],
        'icon' => 'ci-map-pin',
        'label' => defined('TEXT_CZ8_ADDRESS_BOOK') ? TEXT_CZ8_ADDRESS_BOOK : 'Address book',
        'href' => zen_href_link(FILENAME_ADDRESS_BOOK, '', 'SSL'),
    ],
    [
        'pages' => [FILENAME_ACCOUNT_PASSWORD],
        'icon' => 'ci-lock',
        'label' => defined('TEXT_CZ8_CHANGE_PASSWORD') ? TEXT_CZ8_CHANGE_PASSWORD : 'Password',
        'href' => zen_href_link(FILENAME_ACCOUNT_PASSWORD, '', 'SSL'),
    ],
];

if ((int)zen_config('ACCOUNT_NEWSLETTER_STATUS') > 0) {
    $cz8AccountLinks[] = [
        'pages' => [FILENAME_ACCOUNT_NEWSLETTERS],
        'icon' => 'ci-mail',
        'label' => defined('TEXT_CZ8_NEWSLETTERS') ? TEXT_CZ8_NEWSLETTERS : 'Newsletters',
        'href' => zen_href_link(FILENAME_ACCOUNT_NEWSLETTERS, '', 'SSL'),
    ];
}

if (zen_config('CUSTOMERS_PRODUCTS_NOTIFICATION_STATUS') === '1') {
    $cz8AccountLinks[] = [
        'pages' => [FILENAME_ACCOUNT_NOTIFICATIONS],
        'icon' => 'ci-bell',
        'label' => defined('TEXT_CZ8_PRODUCT_NOTIFICATIONS') ? TEXT_CZ8_PRODUCT_NOTIFICATIONS : 'Notifications',
        'href' => zen_href_link(FILENAME_ACCOUNT_NOTIFICATIONS, '', 'SSL'),
    ];
}

if (defined('FILENAME_ORDER_STATUS')) {
    $cz8AccountLinks[] = [
        'pages' => [FILENAME_ORDER_STATUS],
        'icon' => 'ci-search',
        'label' => defined('TEXT_CZ8_ORDER_STATUS') ? TEXT_CZ8_ORDER_STATUS : 'Order lookup',
        'href' => zen_href_link(FILENAME_ORDER_STATUS, '', 'SSL'),
    ];
}
?>
<aside class="col-lg-3">
    <div class="d-lg-none mb-3">
        <button type="button" class="btn btn-outline-secondary w-100 justify-content-between" data-bs-toggle="offcanvas" data-bs-target="#accountSidebar" aria-controls="accountSidebar">
            <span class="d-inline-flex align-items-center gap-2">
                <i class="ci-menu" aria-hidden="true"></i>
                <span><?= zen_output_string_protected($cz8AccountMenuLabel) ?></span>
            </span>
            <i class="ci-chevron-right" aria-hidden="true"></i>
        </button>
    </div>

    <div class="offcanvas-lg offcanvas-start pe-lg-0 pe-xl-4" id="accountSidebar" tabindex="-1" aria-labelledby="accountSidebarLabel">
        <div class="offcanvas-header d-lg-block py-3 p-lg-0">
            <div class="d-flex align-items-center">
                <div class="h5 d-flex justify-content-center align-items-center flex-shrink-0 text-primary bg-primary-subtle lh-1 rounded-circle mb-0" style="width: 3rem; height: 3rem;">
                    <?= zen_output_string_protected($cz8Initial) ?>
                </div>
                <div class="min-w-0 ps-3">
                    <h5 class="h6 mb-0 text-truncate" id="accountSidebarLabel"><?= zen_output_string_protected($cz8CustomerName) ?></h5>
                    <div class="fs-xs text-body-secondary mt-1"><?= zen_output_string_protected(defined('TEXT_CZ8_MY_ACCOUNT') ? TEXT_CZ8_MY_ACCOUNT : 'Account') ?></div>
                </div>
            </div>
            <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#accountSidebar" aria-label="<?= zen_output_string_protected($cz8CloseLabel) ?>"></button>
        </div>

        <div class="offcanvas-body d-block pt-2 pt-lg-4 pb-lg-0">
            <nav class="list-group list-group-borderless" aria-label="<?= zen_output_string_protected($cz8AccountMenuLabel) ?>">
                <?php foreach ($cz8AccountLinks as $item) {
                    $isActive = in_array($cz8CurrentPage, $item['pages'], true);
                ?>
                    <a class="list-group-item list-group-item-action d-flex align-items-center<?= $isActive ? ' active pe-none' : '' ?>" href="<?= htmlspecialchars((string)$item['href'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                        <i class="<?= zen_output_string_protected($item['icon']) ?> fs-base opacity-75 me-2" aria-hidden="true"></i>
                        <span><?= zen_output_string_protected($item['label']) ?></span>
                    </a>
                <?php } ?>
                <div class="border-top my-2"></div>
                <a class="list-group-item list-group-item-action d-flex align-items-center text-danger" href="<?= htmlspecialchars((string)zen_href_link(FILENAME_LOGOFF, '', 'SSL'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) ?>">
                    <i class="ci-log-out fs-base opacity-75 me-2" aria-hidden="true"></i>
                    <span><?= zen_output_string_protected(defined('TEXT_CZ8_SIGN_OUT') ? TEXT_CZ8_SIGN_OUT : 'Sign out') ?></span>
                </a>
            </nav>
        </div>
    </div>
</aside>
