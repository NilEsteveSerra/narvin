<?php

declare(strict_types=1);

namespace {

/**
 * CLI unit & rendering tests for Cartzilla8Template Task 7:
 * - File presence & static security/asset checks across ALL 37 Task 7 templates/partials
 * - EN/ES lang.cartzilla8.php key parity
 * - Full rendering tests under error_reporting(E_ALL) with zero PHP warnings/notices:
 *   * partials/checkout_steps.php (cart, shipping, payment, confirm, success)
 *   * partials/account_sidebar.php (active link, offcanvas drawer, conditional links)
 *   * Cart & Checkout: shopping_cart (populated & empty + cart_below PB zone),
 *     shipping_estimator (logged-in, guest, virtual, empty quotes),
 *     checkout_shipping (quotes & free shipping & no-shipping), checkout_shipping_address,
 *     checkout_payment (credit selection, multiple/single payment, credit card fields, COD, conditions, special checkout),
 *     checkout_payment_address, checkout_confirmation, ajax_checkout_confirmation,
 *     checkout_success (embedded history info without nested sidebar + notifications + GV),
 *     checkout_address_book, checkout_new_address, order_totals, downloads (active & on-hold),
 *     send_or_spend, order_status (lookup & populated with XSS check), payer_auth_frame
 *   * Auth & Account: login (split & normal + SHOW_SPLIT_LOGIN_PAGE), create_account,
 *     modules_create_account, create_account_success, logoff, password_forgotten,
 *     password_reset (valid & token_error), account (populated & empty orders),
 *     account_edit, account_password, account_history (populated + pagination & empty),
 *     account_history_info (standalone with sidebar + notifier hooks + XSS escaping),
 *     account_newsletters, account_notifications (specific & global),
 *     address_book, address_book_process (add, edit, delete), modules_address_book_details,
 *     customers_authorization, time_out (logged out & logged in)
 */

error_reporting(E_ALL);
$phpDiagnostics = [];
set_error_handler(static function (int $severity, string $message, string $file, int $line) use (&$phpDiagnostics): bool {
    $phpDiagnostics[] = sprintf('[%d] %s (%s:%d)', $severity, $message, basename($file), $line);
    return true;
});

$mockModDir = __DIR__ . '/_mock_modules_t7';
if (!is_dir($mockModDir)) {
    mkdir($mockModDir, 0775, true);
}
file_put_contents($mockModDir . '/shipping_estimator.php', "<?php\nrequire dirname(__DIR__, 2) . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/tpl_modules_shipping_estimator.php';\n");
file_put_contents($mockModDir . '/checkout_address_book.php', "<?php\n// mock checkout_address_book module\n");
file_put_contents($mockModDir . '/downloads.php', "<?php\n// mock downloads module\n");
file_put_contents($mockModDir . '/send_or_spend.php', "<?php\n// mock send_or_spend module\n");
file_put_contents($mockModDir . '/upcoming_products.php', "<?php echo '<div class=\"mock-upcoming\">Upcoming</div>';\n");

register_shutdown_function(static function () use ($mockModDir): void {
    foreach (glob($mockModDir . '/*.php') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($mockModDir);
});

define('IS_ADMIN_FLAG', false);
define('IS_AJAX_REQUEST', false);
define('DIR_FS_CATALOG', dirname(__DIR__) . '/zencart/');
define('DIR_FS_ADMIN', dirname(__DIR__) . '/zencart/admin/');
define('DIR_WS_CATALOG', '/');
define('DIR_WS_IMAGES', 'images/');
define('DIR_WS_MODULES', $mockModDir . '/');
define('DIR_WS_TEMPLATE', 'custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/');
define('CHARSET', 'utf-8');
define('HTTP_SERVER', 'https://localhost');

define('TABLE_PRODUCTS', 'products');
define('TABLE_CUSTOMERS', 'customers');
define('TABLE_ADDRESS_BOOK', 'address_book');
define('TABLE_CONFIGURATION', 'configuration');
define('TABLE_NARVIN_PB_LAYOUTS', 'narvin_pb_layouts');
define('TABLE_NARVIN_PB_LAYOUT_CONTENT', 'narvin_pb_layout_content');
define('TABLE_NARVIN_PB_TEMPLATES', 'narvin_pb_templates');

define('FILENAME_DEFAULT', 'index');
define('FILENAME_SHOPPING_CART', 'shopping_cart');
define('FILENAME_POPUP_SHIPPING_ESTIMATOR', 'popup_shipping_estimator');
define('FILENAME_CHECKOUT_SHIPPING', 'checkout_shipping');
define('FILENAME_CHECKOUT_SHIPPING_ADDRESS', 'checkout_shipping_address');
define('FILENAME_CHECKOUT_PAYMENT', 'checkout_payment');
define('FILENAME_CHECKOUT_PAYMENT_ADDRESS', 'checkout_payment_address');
define('FILENAME_CHECKOUT_CONFIRMATION', 'checkout_confirmation');
define('FILENAME_CHECKOUT_SUCCESS', 'checkout_success');
define('FILENAME_LOGIN', 'login');
define('FILENAME_LOGOFF', 'logoff');
define('FILENAME_CREATE_ACCOUNT', 'create_account');
define('FILENAME_CREATE_ACCOUNT_SUCCESS', 'create_account_success');
define('FILENAME_PASSWORD_FORGOTTEN', 'password_forgotten');
define('FILENAME_PASSWORD_RESET', 'password_reset');
define('FILENAME_ACCOUNT', 'account');
define('FILENAME_ACCOUNT_EDIT', 'account_edit');
define('FILENAME_ACCOUNT_PASSWORD', 'account_password');
define('FILENAME_ACCOUNT_HISTORY', 'account_history');
define('FILENAME_ACCOUNT_HISTORY_INFO', 'account_history_info');
define('FILENAME_ACCOUNT_NEWSLETTERS', 'account_newsletters');
define('FILENAME_ACCOUNT_NOTIFICATIONS', 'account_notifications');
define('FILENAME_ADDRESS_BOOK', 'address_book');
define('FILENAME_ADDRESS_BOOK_PROCESS', 'address_book_process');
define('FILENAME_ORDER_STATUS', 'order_status');
define('FILENAME_CONTACT_US', 'contact_us');
define('FILENAME_GV_SEND', 'gv_send');
define('FILENAME_UPCOMING_PRODUCTS', 'upcoming_products');
define('FILENAME_PRODUCT_INFO', 'product_info');

define('SQL_SHOW_SHOPPING_CART_EMPTY', 'mock_empty_cart_boxes');
define('ORDER_STATUS_DISPLAY_PAYMENT', 'true');
define('ORDER_STATUS_DISPLAY_SHIPPING', 'true');
define('ORDER_STATUS_DISPLAY_PRODUCTS', 'true');
define('CART_SHIPPING_METHOD_ZIP_REQUIRED', 'true');

define('HEADING_TITLE', 'Test Page Heading');
define('HEADING_TITLE_LOGGED_IN', 'Already Signed In');
define('HEADING_TITLE_MODIFY_ENTRY', 'Modify Address');
define('HEADING_TITLE_DELETE_ENTRY', 'Delete Address');
define('HEADING_TITLE_ADD_ENTRY', 'Add New Address');
define('TEXT_CART_HELP', 'Help');
define('TABLE_HEADING_PRODUCTS', 'Products');
define('TABLE_HEADING_PRICE', 'Unit Price');
define('TABLE_HEADING_QUANTITY', 'Qty');
define('TABLE_HEADING_TOTAL', 'Total');
define('SUB_TITLE_SUB_TOTAL', 'Sub-Total:');
define('TEXT_CART_EMPTY', 'Your shopping cart is empty.');
define('OUT_OF_STOCK_CAN_CHECKOUT', 'Items marked out of stock can still be checked out.');
define('OUT_OF_STOCK_CANT_CHECKOUT', 'Items marked out of stock cannot be checked out.');
define('TEXT_OPTION_DIVIDER', ': ');
define('ARIA_DELETE_ITEM_FROM_CART', 'Delete item');
define('ICON_IMAGE_UPDATE', 'button_update_cart.gif');
define('ICON_UPDATE_ALT', 'Update Cart');
define('ICON_TRASH_ALT', 'Remove');
define('BUTTON_IMAGE_CHECKOUT', 'button_checkout.gif');
define('BUTTON_CHECKOUT_ALT', 'Checkout');
define('BUTTON_CONTINUE_SHOPPING_ALT', 'Continue Shopping');
define('BUTTON_SHIPPING_ESTIMATOR_ALT', 'Estimate Shipping');
define('CART_SHIPPING_OPTIONS', 'Estimate Shipping Costs');
define('CART_SHIPPING_METHOD_ADDRESS', 'Address:');
define('CART_SHIPPING_METHOD_TO', 'Ship To:');
define('CART_SHIPPING_METHOD_TEXT', 'Available Shipping Methods');
define('CART_SHIPPING_METHOD_RATES', 'Rates');
define('CART_SHIPPING_QUOTE_CRITERIA', 'Quotes based on:');
define('CART_SHIPPING_METHOD_FREE_TEXT', 'Free Shipping');
define('CART_SHIPPING_METHOD_ALL_DOWNLOADS', 'All Downloads');
define('FREE_SHIPPING_DESCRIPTION', 'Free shipping for orders over %s');
define('FREE_SHIPPING_TITLE', 'Free Shipping');
define('TEXT_NO_SHIPPING_AVAILABLE_ESTIMATOR', 'No shipping quotes available.');
define('ENTRY_COUNTRY', 'Country:');
define('ENTRY_COUNTRY_TEXT', '*');
define('ENTRY_STATE', 'State/Province:');
define('ENTRY_STATE_TEXT', '*');
define('ENTRY_POST_CODE', 'Post/Zip Code:');
define('ENTRY_POST_CODE_TEXT', '*');
define('ENTRY_FIRST_NAME', 'First Name:');
define('ENTRY_FIRST_NAME_TEXT', '*');
define('ENTRY_LAST_NAME', 'Last Name:');
define('ENTRY_LAST_NAME_TEXT', '*');
define('ENTRY_COMPANY', 'Company Name:');
define('ENTRY_COMPANY_TEXT', '');
define('ENTRY_STREET_ADDRESS', 'Street Address:');
define('ENTRY_STREET_ADDRESS_TEXT', '*');
define('ENTRY_SUBURB', 'Address Line 2:');
define('ENTRY_SUBURB_TEXT', '');
define('ENTRY_CITY', 'City:');
define('ENTRY_CITY_TEXT', '*');
define('ENTRY_GENDER_TEXT', '*');
define('ENTRY_TELEPHONE_NUMBER', 'Telephone:');
define('ENTRY_TELEPHONE_NUMBER_TEXT', '*');
define('ENTRY_FAX_NUMBER', 'Fax:');
define('ENTRY_FAX_NUMBER_TEXT', '');
define('ENTRY_DATE_OF_BIRTH', 'Date of Birth:');
define('ENTRY_DATE_OF_BIRTH_TEXT', '* (mm/dd/yyyy)');
define('ENTRY_EMAIL_ADDRESS', 'Email Address:');
define('ENTRY_EMAIL_ADDRESS_TEXT', '*');
define('ENTRY_EMAIL', 'Email Address:');
define('ENTRY_ORDER_NUMBER', 'Order Number:');
define('ENTRY_NICK', 'Nick Name:');
define('ENTRY_NICK_TEXT', '');
define('ENTRY_PASSWORD', 'Password:');
define('ENTRY_PASSWORD_TEXT', '*');
define('ENTRY_PASSWORD_CURRENT', 'Current Password:');
define('ENTRY_PASSWORD_CURRENT_TEXT', '*');
define('ENTRY_PASSWORD_NEW', 'New Password:');
define('ENTRY_PASSWORD_NEW_TEXT', '*');
define('ENTRY_PASSWORD_CONFIRMATION', 'Confirm Password:');
define('ENTRY_PASSWORD_CONFIRMATION_TEXT', '*');
define('ENTRY_EMAIL_PREFERENCE', 'Email Format');
define('ENTRY_EMAIL_HTML_DISPLAY', 'HTML');
define('ENTRY_EMAIL_TEXT_DISPLAY', 'TEXT-Only');
define('ENTRY_NEWSLETTER', 'Subscribe to our newsletter');
define('ENTRY_NEWSLETTER_TEXT', '');
define('ENTRY_CUSTOMERS_REFERRAL', 'Referral Code:');
define('ENTRY_REQUIRED_SYMBOL', '*');
define('MALE', 'Male');
define('FEMALE', 'Female');
define('FORM_REQUIRED_INFORMATION', '* Required information');
define('TITLE_SHIPPING_ADDRESS', 'Shipping Address:');
define('TEXT_CHOOSE_SHIPPING_DESTINATION', 'Your order will be shipped to the address at the left.');
define('HEADING_SHIPPING_METHOD', 'Shipping Method:');
define('TEXT_CHOOSE_SHIPPING_METHOD', 'Please select the preferred shipping method.');
define('TEXT_ENTER_SHIPPING_INFORMATION', 'This is currently the only shipping method available.');
define('TITLE_NO_SHIPPING_AVAILABLE', 'Not Available At This Time');
define('TEXT_NO_SHIPPING_AVAILABLE', 'Sorry, we are not shipping to your region at this time.');
define('HEADING_ORDER_COMMENTS', 'Special Instructions or Order Comments');
define('TITLE_CONTINUE_CHECKOUT_PROCEDURE', 'Continue to Step 3');
define('TEXT_CONTINUE_CHECKOUT_PROCEDURE', '- choose your payment method.');
define('TEXT_CREATE_NEW_SHIPPING_ADDRESS', 'Use the form below to create a new shipping address.');
define('TABLE_HEADING_ADDRESS_BOOK_ENTRIES', '...Or Choose From Your Address Book');
define('TITLE_PLEASE_SELECT', 'New Address');
define('TITLE_BILLING_ADDRESS', 'Billing Address:');
define('TEXT_SELECTED_BILLING_DESTINATION', 'Your billing address is shown to the left.');
define('TITLE_PAYMENT_ADDRESS', 'Billing Address:');
define('TEXT_SELECTED_PAYMENT_DESTINATION', 'Your billing address is shown above.');
define('TABLE_HEADING_NEW_PAYMENT_ADDRESS', '...Or Choose From Your Address Book');
define('TEXT_YOUR_TOTAL', 'Your Total');
define('HEADING_PAYMENT_METHOD', 'Payment Method');
define('TEXT_ACCEPTED_CREDIT_CARDS', 'We accept: ');
define('TEXT_SELECT_PAYMENT_METHOD', 'Please select a payment method for this order.');
define('TEXT_NO_PAYMENT_OPTIONS_AVAILABLE', 'No payment options available.');
define('TEXT_INFO_COD_FEES', 'COD fees may apply.');
define('TABLE_HEADING_CONDITIONS', 'Terms and Conditions');
define('TEXT_CONDITIONS_DESCRIPTION', 'Please acknowledge the terms and conditions.');
define('TEXT_CONDITIONS_CONFIRM', 'I have read and agreed to the terms and conditions.');
define('ERROR_CONDITIONS_NOT_ACCEPTED', "You haven't accepted terms & conditions");
define('HEADING_BILLING_ADDRESS', 'Billing Address');
define('HEADING_DELIVERY_ADDRESS', 'Shipping Address');
define('NO_COMMENTS_TEXT', 'None');
define('HEADING_PRODUCTS', 'Shopping Cart Contents');
define('HEADING_TAX', 'Tax');
define('TEXT_YOUR_ORDER_NUMBER', 'Your Order Number is: ');
define('TEXT_CHECKOUT_LOGOFF_GUEST', 'Note: To complete your order, a temporary account was created.');
define('TEXT_CHECKOUT_LOGOFF_CUSTOMER', 'Thank you for shopping. Please click the Log Off button.');
define('TEXT_CONTACT_STORE_OWNER', 'Please direct any questions to customer service.');
define('TEXT_NOTIFY_PRODUCTS', 'Please notify me of updates to these products');
define('TEXT_THANKS_FOR_SHOPPING', 'Thanks for shopping with us online!');
define('HEADING_DOWNLOAD', 'To download your files click the download button:');
define('DOWNLOADS_CONTROLLER_ON_HOLD_MSG', 'NOTE: Downloads are not available until payment has been confirmed');
define('TABLE_HEADING_PRODUCT_NAME', 'Product Name');
define('TABLE_HEADING_BYTE_SIZE', 'File Size');
define('TABLE_HEADING_DOWNLOAD_FILENAME', 'Filename');
define('TABLE_HEADING_DOWNLOAD_DATE', 'Link Expires');
define('TABLE_HEADING_DOWNLOAD_COUNT', 'Remaining');
define('TEXT_DOWNLOADS_UNLIMITED', 'Unlimited');
define('TEXT_DOWNLOADS_UNLIMITED_COUNT', '---');
define('FOOTER_DOWNLOAD', 'You can also download your products later at %s');
define('HEADER_TITLE_MY_ACCOUNT', 'My Account');
define('BOX_HEADING_GIFT_VOUCHER', 'Gift Certificate Account');
define('TEXT_SEND_OR_SPEND', 'You have a balance available in your Gift Certificate account.');
define('TEXT_BALANCE_IS', 'Your current balance is: ');
define('SUB_HEADING_TITLE', 'Order Information');
define('ORDER_HEADING_DIVIDER', ' - ');
define('HEADING_ORDER_NUMBER', 'Order #%s');
define('HEADING_ORDER_DATE', 'Order Date:');
define('HEADING_QUANTITY', 'Qty.');
define('HEADING_TOTAL', 'Total');
define('QUANTITY_SUFFIX', ' ea. ');
define('CART_QUANTITY_SUFFIX', 'x');
define('HEADING_ORDER_HISTORY', 'Status History & Comments');
define('TABLE_HEADING_STATUS_DATE', 'Date');
define('TABLE_HEADING_STATUS_ORDER_STATUS', 'Order Status');
define('TABLE_HEADING_STATUS_COMMENTS', 'Comments');
define('TEXT_LOOKUP_INSTRUCTIONS', 'Enter your order number and email address.');
define('TEXT_MISSING_SHIPPING_INFO', 'WARNING: Missing Shipping Information');
define('TEXT_3DS_PAYER_AUTH_FRAME_TITLE_MESSAGE', 'Please complete 3-D Secure authentication with your card issuer.');
define('HEADING_NEW_CUSTOMER_SPLIT', 'New Customers');
define('TEXT_NEW_CUSTOMER_INTRODUCTION_SPLIT', 'Create an account to shop faster.');
define('TEXT_NEW_CUSTOMER_POST_INTRODUCTION_DIVIDER', 'or');
define('TEXT_NEW_CUSTOMER_POST_INTRODUCTION_SPLIT', 'Create a Customer Profile with us.');
define('HEADING_RETURNING_CUSTOMER_SPLIT', 'Returning Customers');
define('TEXT_RETURNING_CUSTOMER_SPLIT', 'In order to continue, please login.');
define('TEXT_VISITORS_CART', 'Note: Your Visitors Cart contents will be merged with your Members Cart.');
define('HEADING_RETURNING_CUSTOMER', 'Returning Customers: Please Log In');
define('HEADING_NEW_CUSTOMER', 'New? Please Provide Your Billing Information');
define('TEXT_NEW_CUSTOMER_INTRODUCTION', 'Create a customer profile.');
define('TEXT_PASSWORD_FORGOTTEN', 'Forgot your password?');
define('TEXT_ORIGIN_LOGIN', 'NOTE: If you already have an account, please <a href="%s">login</a>.');
define('CATEGORY_PERSONAL', 'Personal Details');
define('CATEGORY_COMPANY', 'Company Details');
define('TABLE_HEADING_PRIVACY_CONDITIONS', 'Privacy Statement');
define('TEXT_PRIVACY_CONDITIONS_DESCRIPTION', 'Please acknowledge our privacy statement.');
define('TEXT_PRIVACY_CONDITIONS_CONFIRM', 'I have read and agreed to the privacy statement.');
define('TABLE_HEADING_ADDRESS_DETAILS', 'Address Details');
define('TABLE_HEADING_PHONE_FAX_DETAILS', 'Additional Contact Details');
define('TABLE_HEADING_DATE_OF_BIRTH', 'Verify Your Age');
define('TABLE_HEADING_LOGIN_DETAILS', 'Login Details');
define('TABLE_HEADING_REFERRAL_DETAILS', 'Were You Referred to Us?');
define('TEXT_ACCOUNT_CREATED', 'Your account has been created!');
define('PRIMARY_ADDRESS_TITLE', 'Primary Address');
define('PRIMARY_ADDRESS_DESCRIPTION', 'This address is used as the pre-selected shipping and billing address.');
define('ADDRESS_BOOK_TITLE', 'Address Book Entries');
define('TEXT_MAXIMUM_ENTRIES', 'NOTE: A maximum of %s address book entries allowed.');
define('PRIMARY_ADDRESS', '(primary address)');
define('SET_AS_PRIMARY', 'Set as primary address.');
define('DELETE_ADDRESS_DESCRIPTION', 'Are you sure you would like to delete the selected address?');
define('TEXT_MAIN', 'Sample main text.');
define('TEXT_INFORMATION', 'Your session has expired.');
define('TEXT_INFORMATION_LOGGED_IN', 'You are currently logged in.');
define('CUSTOMERS_AUTHORIZATION_STATUS_TEXT', 'To verify your authorization status, click Continue.');
define('OVERVIEW_SHOW_ALL_ORDERS', '(show all orders)');
define('OVERVIEW_PREVIOUS_ORDERS', 'Previous Orders');
define('TABLE_HEADING_DATE', 'Date');
define('TABLE_HEADING_ORDER_NUMBER', 'Order #');
define('TABLE_HEADING_SHIPPED_TO', 'Ship To');
define('TABLE_HEADING_STATUS', 'Status');
define('TABLE_HEADING_VIEW', 'View');
define('TEXT_NUMBER_SYMBOL', '#');
define('MY_ACCOUNT_TITLE', 'My Account');
define('MY_ACCOUNT_INFORMATION', 'View or change my account information.');
define('MY_ACCOUNT_ADDRESS_BOOK', 'View or change entries in my address book.');
define('MY_ACCOUNT_PASSWORD', 'Change my account password.');
define('EMAIL_NOTIFICATIONS_TITLE', 'Email Notifications');
define('EMAIL_NOTIFICATIONS_NEWSLETTERS', 'Subscribe or unsubscribe from newsletters.');
define('EMAIL_NOTIFICATIONS_PRODUCTS', 'View or change my product notification list.');
define('TEXT_ORDER_NUMBER', 'Order #');
define('TEXT_ORDER_STATUS', 'Status: ');
define('TEXT_ORDER_DATE', 'Order Date:');
define('TEXT_ORDER_PRODUCTS', 'Products:');
define('TEXT_ORDER_COST', 'Order Cost:');
define('TEXT_NO_PURCHASES', 'You have not yet made any purchases.');
define('TEXT_DISPLAY_NUMBER_OF_ORDERS', 'Displaying %d to %d (of %d orders)');
define('MY_NEWSLETTERS_GENERAL_NEWSLETTER', 'General Newsletter');
define('MY_NEWSLETTERS_GENERAL_NEWSLETTER_DESCRIPTION', 'Receive store news and special offers.');
define('MY_NOTIFICATIONS_DESCRIPTION', 'Manage your product notifications.');
define('GLOBAL_NOTIFICATIONS_TITLE', 'Global Product Notifications');
define('GLOBAL_NOTIFICATIONS_DESCRIPTION', 'Receive notifications on all available products.');
define('NOTIFICATIONS_TITLE', 'Product Notifications');
define('NOTIFICATIONS_DESCRIPTION', 'To remove a product notification, uncheck it and click Update.');
define('NOTIFICATIONS_NON_EXISTING', 'There are currently no products marked to be notified on.');
define('BUTTON_IMAGE_UPDATE', 'button_update.gif');
define('BUTTON_UPDATE_ALT', 'Update');
define('BUTTON_IMAGE_CONTINUE', 'button_continue.gif');
define('BUTTON_CONTINUE_ALT', 'Continue');
define('BUTTON_IMAGE_CONTINUE_CHECKOUT', 'button_continue_checkout.gif');
define('BUTTON_IMAGE_CONFIRM_ORDER', 'button_confirm_order.gif');
define('BUTTON_CONFIRM_ORDER_ALT', 'Confirm Order');
define('BUTTON_IMAGE_CREATE_ACCOUNT', 'button_create_account.gif');
define('BUTTON_CREATE_ACCOUNT_ALT', 'Sign Up');
define('BUTTON_IMAGE_LOGIN', 'button_login.gif');
define('BUTTON_LOGIN_ALT', 'Sign In');
define('BUTTON_IMAGE_SUBMIT', 'button_submit.gif');
define('BUTTON_SUBMIT_ALT', 'Submit');
define('BUTTON_IMAGE_DELETE', 'button_delete.gif');
define('BUTTON_DELETE_ALT', 'Delete');
define('BUTTON_DELETE_SMALL_ALT', 'Delete');
define('BUTTON_EDIT_SMALL_ALT', 'Edit');
define('BUTTON_VIEW_SMALL_ALT', 'View');
define('BUTTON_BACK_ALT', 'Back');
define('BUTTON_CHANGE_ADDRESS_ALT', 'Change Address');
define('BUTTON_CONTACT_US_TEXT', 'Contact Us');
define('BUTTON_MY_ORDERS_TEXT', 'My Orders');
define('BUTTON_LOG_OFF_ALT', 'Log Off');
define('BUTTON_DOWNLOAD_ALT', 'Download');
define('BUTTON_SEND_A_GIFT_CERT_ALT', 'Send a Gift Certificate');
define('BUTTON_ADD_ADDRESS_ALT', 'Add Address');

class base
{
}

class MockNotifier
{
    public array $events = [];

    public function notify(string $eventID, mixed $param1 = [], mixed &$param2 = null, mixed &$param3 = null): void
    {
        $this->events[] = $eventID;
        if ($eventID === 'NOTIFY_ACCOUNT_HISTORY_INFO_EXTRA_COLUMN_HEADING') {
            $param2 = [['text' => 'Tracking']];
        } elseif ($eventID === 'NOTIFY_ACCOUNT_HISTORY_INFO_EXTRA_COLUMN_DATA') {
            $param2 = [['text' => 'TRK-123']];
        } elseif ($eventID === 'NOTIFY_INVOICE_ADDITIONAL_DATA_MIDDLE') {
            $param2 = 'Extra Invoice Note';
        } elseif ($eventID === 'NOTIFY_ACCOUNT_HISTORY_INFO_OSH_HEADINGS') {
            $param2 = ['Updated By'];
        } elseif ($eventID === 'NOTIFY_ACCOUNT_HISTORY_INFO_OSH_DATA') {
            $param2 = (($param1['orders_status_name'] ?? '') === 'Pending')
                ? ['<script>bad()</script>']
                : ['<b>Admin</b>'];
        }
    }
}

class MockResult implements IteratorAggregate
{
    public array $rows;
    private int $idx = 0;
    public array $fields = [];
    public bool $EOF = true;

    public function __construct(array $rows)
    {
        $this->rows = array_values($rows);
        $this->sync();
    }

    private function sync(): void
    {
        $this->EOF = !isset($this->rows[$this->idx]);
        $this->fields = $this->EOF ? [] : $this->rows[$this->idx];
    }

    public function RecordCount(): int
    {
        return count($this->rows);
    }

    public function MoveNext(): void
    {
        $this->idx++;
        $this->sync();
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->rows);
    }
}

class queryFactory
{
    public array $map = [];

    public function bindVars(string $sql, string $token, mixed $val, string $type): string
    {
        return str_replace($token, is_int($val) ? (string)$val : "'" . addslashes((string)$val) . "'", $sql);
    }

    public function Execute(string $sql): MockResult
    {
        foreach ($this->map as $needle => $rows) {
            if (str_contains($sql, $needle)) {
                return new MockResult($rows);
            }
        }
        return new MockResult([]);
    }
}

class MockTemplateResolver
{
    private string $base;

    public function __construct(string $base)
    {
        $this->base = $base;
    }

    public function get_template_dir(string $file, string $wsTemplate, string $page, string $dir, bool $includeDefaultDirs = true): string
    {
        return rtrim($this->base, '/') . '/' . trim($dir, '/');
    }
}

class MockMessageStack
{
    public array $messages = [];

    public function size(string $class): int
    {
        return isset($this->messages[$class]) ? 1 : 0;
    }

    public function output(string $class): string
    {
        return $this->messages[$class] ?? '';
    }
}

class MockCurrencies
{
    public function format(mixed $amount, bool $calculate = true, string $currency = 'USD', float $value = 1.0): string
    {
        return '$' . number_format((float)$amount, 2);
    }

    public function display_price(mixed $amount, mixed $tax = 0, mixed $qty = 1): string
    {
        return '$' . number_format((float)$amount * (float)$qty, 2);
    }

    public function get_decimal_places(string $currency = 'USD'): int
    {
        return 2;
    }
}

class MockCart
{
    public int $count = 2;
    public float $total = 75.00;
    public string $contentType = 'physical';

    public function count_contents(): int
    {
        return $this->count;
    }

    public function show_total(): float
    {
        return $this->total;
    }

    public function get_content_type(): string
    {
        return $this->contentType;
    }

    public function get_products(): array
    {
        return [];
    }
}

class MockPaymentModules
{
    public array $modules = ['moneyorder.php', 'authorizenet.php'];
    public bool $specialCheckout = false;

    public function javascript_validation(): string
    {
        return '<script>function check_form() { return true; }</script>';
    }

    public function in_special_checkout(): bool
    {
        return $this->specialCheckout;
    }

    public function selection(): array
    {
        return [
            [
                'id' => 'cod',
                'module' => 'Cash on Delivery',
                'text' => 'Pay on delivery',
            ],
            [
                'id' => 'authorizenet',
                'module' => 'Credit Card',
                'fields' => [
                    ['tag' => 'cc_owner', 'title' => 'Cardholder Name:', 'field' => '<input type="text" name="cc_owner" id="cc_owner" class="form-control">'],
                    ['tag' => 'cc_number', 'title' => 'Card Number:', 'field' => '<input type="text" name="cc_number" id="cc_number" class="form-control">'],
                ],
            ],
        ];
    }

    public function confirmation(): array
    {
        return [
            'title' => 'Credit Card Details',
            'fields' => [
                ['title' => 'Card Type:', 'field' => 'Visa'],
            ],
        ];
    }

    public function process_button(): string
    {
        return '<input type="hidden" name="mock_process_btn" value="1">';
    }

    public function process_button_ajax(): array
    {
        return [
            'ccFields' => ['x_card_num' => 'cc_number', 'x_exp' => ['name' => 'getExpDate', 'args' => "'12','2030'"]],
            'extraFields' => ['x_custom_xss' => '<script>x</script>'],
        ];
    }
}

class MockOrderTotalModules
{
    public function process(): array
    {
        return [];
    }

    public function output(): void
    {
        global $GLOBALS_CLASS_MOCK;
        $GLOBALS['ot_subtotal'] = (object)[
            'code' => 'ot_subtotal',
            'output' => [['title' => 'Sub-Total:', 'text' => '$75.00']],
        ];
        $GLOBALS['ot_total'] = (object)[
            'code' => 'ot_total',
            'output' => [['title' => 'Total:', 'text' => '<strong>$85.00</strong>']],
        ];
        $tmpl = dirname(__DIR__) . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/tpl_modules_order_totals.php';
        foreach (['ot_subtotal', 'ot_total'] as $class) {
            $size = count($GLOBALS[$class]->output);
            require $tmpl;
        }
    }

    public function credit_selection(): array
    {
        return [
            [
                'id' => 'ot_coupon',
                'module' => 'Discount Coupon',
                'redeem_instructions' => 'Enter your coupon code below.',
                'checkbox' => '<input type="checkbox" name="opt_credit" id="opt-credit" class="form-check-input">',
                'fields' => [
                    ['tag' => 'disc-ot_coupon', 'title' => 'Redemption Code:', 'field' => '<input type="text" name="dc_redeem_code" id="disc-ot_coupon" class="form-control">'],
                ],
            ],
        ];
    }
}

class splitPageResults
{
    public int $number_of_rows;
    public int $number_of_pages;
    public int $current_page_number;

    public function __construct(int $rows = 25, int $pages = 3, int $current = 2)
    {
        $this->number_of_rows = $rows;
        $this->number_of_pages = $pages;
        $this->current_page_number = $current;
    }

    public function display_count(string $format): string
    {
        return sprintf($format, 11, 20, $this->number_of_rows);
    }
}

$mockConfigValues = [
    'STOCK_ALLOW_CHECKOUT' => 'true',
    'MODULE_PAYMENT_PAYPALWPP_STATUS' => 'False',
    'MAX_ADDRESS_BOOK_ENTRIES' => '5',
    'ACCOUNT_GENDER' => 'true',
    'ACCOUNT_COMPANY' => 'true',
    'ENTRY_COMPANY_MIN_LENGTH' => '0',
    'ENTRY_FIRST_NAME_MIN_LENGTH' => '2',
    'ENTRY_LAST_NAME_MIN_LENGTH' => '2',
    'ENTRY_STREET_ADDRESS_MIN_LENGTH' => '5',
    'ACCOUNT_SUBURB' => 'true',
    'ENTRY_CITY_MIN_LENGTH' => '3',
    'ACCOUNT_STATE' => 'true',
    'ENTRY_STATE_MIN_LENGTH' => '2',
    'ENTRY_POSTCODE_MIN_LENGTH' => '4',
    'ENTRY_EMAIL_ADDRESS_MIN_LENGTH' => '6',
    'ENTRY_PASSWORD_MIN_LENGTH' => '7',
    'ENTRY_TELEPHONE_MIN_LENGTH' => '3',
    'ACCOUNT_FAX_NUMBER' => 'true',
    'ACCOUNT_DOB' => 'true',
    'ENTRY_DOB_MIN_LENGTH' => '10',
    'ACCOUNT_NEWSLETTER_STATUS' => '1',
    'CUSTOMERS_PRODUCTS_NOTIFICATION_STATUS' => '1',
    'CUSTOMERS_REFERRAL_STATUS' => '2',
    'DISPLAY_PRIVACY_CONDITIONS' => 'true',
    'MODULE_ORDER_TOTAL_INSTALLED' => 'ot_subtotal.php;ot_total.php',
    'MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING' => 'true',
    'MODULE_ORDER_TOTAL_SHIPPING_FREE_SHIPPING_OVER' => '100',
    'SHOW_ACCEPTED_CREDIT_CARDS' => '1',
    'MODULE_ORDER_TOTAL_COD_STATUS' => 'true',
    'DISPLAY_CONDITIONS_ON_CHECKOUT' => 'true',
    'DOWNLOAD_ENABLED' => 'true',
    'ACCOUNT_STATE_DRAW_INITIAL_DROPDOWN' => 'true',
    'CUSTOMERS_AUTHORIZATION_FILENAME' => 'default',
];

function zen_config(string $key, mixed $default = null): mixed
{
    global $mockConfigValues;
    return $mockConfigValues[$key] ?? $default;
}

function zen_output_string_protected(mixed $string): string
{
    return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function zen_output_string(mixed $string, bool $translate = false, bool $protected = false): string
{
    return $protected ? zen_output_string_protected($string) : (string)$string;
}

function zen_href_link(string $page = '', string $parameters = '', string $connection = 'NONSSL'): string
{
    return 'index.php?main_page=' . $page . ($parameters !== '' ? '&' . ltrim($parameters, '&') : '');
}

function zen_draw_form(string $name, string $action, string $method = 'post', string $parameters = ''): string
{
    $token = $_SESSION['securityToken'] ?? 'tok-test';
    $out = '<form name="' . zen_output_string_protected($name) . '" action="' . zen_output_string_protected($action) . '" method="' . zen_output_string_protected($method) . '"';
    if ($parameters !== '') {
        $out .= ' ' . $parameters;
    }
    $out .= '>';
    if (strtolower($method) === 'post') {
        $out .= '<input type="hidden" name="securityToken" value="' . zen_output_string_protected($token) . '">';
    }
    return $out;
}

function zen_hide_session_id(): string
{
    return '<input type="hidden" name="zenid" value="mock-sid">';
}

function zen_draw_hidden_field(string $name, mixed $value = '', string $parameters = ''): string
{
    return '<input type="hidden" name="' . zen_output_string_protected($name) . '" value="' . zen_output_string_protected((string)$value) . '"' . ($parameters !== '' ? ' ' . $parameters : '') . '>';
}

function zen_draw_input_field(string $name, mixed $value = '', string $parameters = '', string $type = 'text'): string
{
    return '<input type="' . zen_output_string_protected($type) . '" name="' . zen_output_string_protected($name) . '" value="' . zen_output_string_protected((string)$value) . '"' . ($parameters !== '' ? ' ' . $parameters : '') . '>';
}

function zen_draw_password_field(string $name, mixed $value = '', string $parameters = ''): string
{
    return zen_draw_input_field($name, $value, $parameters, 'password');
}

function zen_draw_textarea_field(string $name, mixed $width, mixed $height, mixed $text = '', string $parameters = ''): string
{
    return '<textarea name="' . zen_output_string_protected($name) . '"' . ($parameters !== '' ? ' ' . $parameters : '') . '>' . zen_output_string_protected((string)$text) . '</textarea>';
}

function zen_draw_radio_field(string $name, mixed $value = '', bool $checked = false, string $parameters = ''): string
{
    return '<input type="radio" name="' . zen_output_string_protected($name) . '" value="' . zen_output_string_protected((string)$value) . '"' . ($checked ? ' checked="checked"' : '') . ($parameters !== '' ? ' ' . $parameters : '') . '>';
}

function zen_draw_checkbox_field(string $name, mixed $value = '', bool $checked = false, string $parameters = ''): string
{
    return '<input type="checkbox" name="' . zen_output_string_protected($name) . '" value="' . zen_output_string_protected((string)$value) . '"' . ($checked ? ' checked="checked"' : '') . ($parameters !== '' ? ' ' . $parameters : '') . '>';
}

function zen_draw_pull_down_menu(string $name, array $values, mixed $default = '', string $parameters = ''): string
{
    $html = '<select name="' . zen_output_string_protected($name) . '"' . ($parameters !== '' ? ' ' . $parameters : '') . '>';
    foreach ($values as $v) {
        $id = (string)($v['id'] ?? '');
        $txt = (string)($v['text'] ?? '');
        $sel = ((string)$default === $id) ? ' selected="selected"' : '';
        $html .= '<option value="' . zen_output_string_protected($id) . '"' . $sel . '>' . zen_output_string_protected($txt) . '</option>';
    }
    $html .= '</select>';
    return $html;
}

function zen_get_country_list(string $name, mixed $selected = '', string $parameters = ''): string
{
    return zen_draw_pull_down_menu($name, [['id' => '223', 'text' => 'United States']], $selected, $parameters);
}

function zen_prepare_country_zones_pull_down(mixed $country = 223): array
{
    return [['id' => '12', 'text' => 'California']];
}

function zen_set_field_length(string $table, string $col, mixed $max = '40'): string
{
    return 'maxlength="' . (int)$max . '"';
}

function zen_image_submit(string $image, string $alt = '', string $parameters = ''): string
{
    return '<button type="submit"' . ($parameters !== '' ? ' ' . $parameters : '') . '>' . zen_output_string_protected($alt) . '</button>';
}

function zen_image(string $src, string $alt = ''): string
{
    return '<img src="' . zen_output_string_protected($src) . '" alt="' . zen_output_string_protected($alt) . '">';
}

function zen_back_link(): string
{
    return '<a href="index.php?main_page=index">';
}

function zen_get_module_directory(string $file): string
{
    return str_contains($file, '.php') ? $file : $file . '.php';
}

function zen_is_logged_in(): bool
{
    return !empty($_SESSION['customer_id']);
}

function zen_in_guest_checkout(): bool
{
    return false;
}

function zen_address_label(mixed $cid, mixed $aid, bool $html = false, string $boln = '', string $eoln = "\n"): string
{
    return 'Jane Doe' . $eoln . '123 Main St' . $eoln . 'Austin, TX 78701';
}

function zen_address_format(mixed $formatId, array $address, bool $html = false, string $boln = '', string $eoln = "\n"): string
{
    return zen_output_string_protected(($address['firstname'] ?? 'Jane') . ' ' . ($address['lastname'] ?? 'Doe')) . $eoln . zen_output_string_protected((string)($address['street_address'] ?? '123 Main St'));
}

function zen_get_address_format_id(int $countryId): int
{
    return 1;
}

function zen_count_shipping_modules(): int
{
    global $mockShippingCount;
    return $mockShippingCount ?? 2;
}

function zen_add_tax(mixed $price, mixed $tax): float
{
    return (float)$price * (1 + ((float)$tax / 100));
}

function zen_display_tax_value(mixed $val): string
{
    return number_format((float)$val, 2);
}

function zen_round(mixed $val, int $precision): float
{
    return round((float)$val, $precision);
}

function zen_get_cc_enabled(string $prefix = ''): string
{
    return 'Visa, Mastercard';
}

function zen_date_long(mixed $date): string
{
    return 'Thursday 26 November, 2026';
}

function zen_date_short(mixed $date): string
{
    return '11/26/2026';
}

function zen_get_zone_name(mixed $country, mixed $zone, string $default = ''): string
{
    return $default !== '' ? $default : 'California';
}

function zen_get_country_name(mixed $country): string
{
    return 'United States';
}

function zen_get_info_page(mixed $pid): string
{
    return 'product_info';
}

function zen_get_all_get_params(array $exclude = []): string
{
    return 'sort=20a';
}

} // end global namespace

namespace Zencart\Plugins\Catalog\NarvinPageBuilder\Renderer {
class PageBuilderRenderer
{
    public static string $mockCartBelow = '<section class="cz8-pb-cart-below">PB Cart Below Zone</section>';

    public static function render(string $zone, string $templateDir = 'cartzilla8'): string
    {
        return $zone === 'cart_below' ? self::$mockCartBelow : '';
    }
}
}

namespace {

require_once __DIR__ . '/../custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Config/ThemeConfig.php';

$templateDir = dirname(__DIR__) . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8';
$langEnFile = dirname(__DIR__) . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/languages/english/lang.cartzilla8.php';
$langEsFile = dirname(__DIR__) . '/custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/languages/spanish/lang.cartzilla8.php';

$assertions = 0;
$failures = [];

$assertTrue = static function (bool $cond, string $msg) use (&$assertions, &$failures): void {
    $assertions++;
    if (!$cond) {
        $failures[] = $msg;
    }
};

$assertContains = static function (string $haystack, string $needle, string $msg) use (&$assertions, &$failures): void {
    $assertions++;
    if (!str_contains($haystack, $needle)) {
        $failures[] = $msg . " (expected to contain: {$needle})";
    }
};

$assertNotContains = static function (string $haystack, string $needle, string $msg) use (&$assertions, &$failures): void {
    $assertions++;
    if (str_contains($haystack, $needle)) {
        $failures[] = $msg . " (did not expect: {$needle})";
    }
};

// 1. Verify EN/ES lang.cartzilla8.php key parity and load EN defines
$langEn = require $langEnFile;
$langEs = require $langEsFile;
$assertTrue(is_array($langEn) && is_array($langEs), 'EN and ES lang files must return arrays');
$missingInEs = array_diff(array_keys($langEn), array_keys($langEs));
$missingInEn = array_diff(array_keys($langEs), array_keys($langEn));
$assertTrue($missingInEs === [], 'No EN keys missing in ES: ' . implode(', ', $missingInEs));
$assertTrue($missingInEn === [], 'No ES keys missing in EN: ' . implode(', ', $missingInEn));
foreach ($langEn as $k => $v) {
    $assertTrue(trim((string)$v) !== '', "EN key {$k} non-empty");
    if (!defined($k)) {
        define($k, (string)$v);
    }
}
foreach ($langEs as $k => $v) {
    $assertTrue(trim((string)$v) !== '', "ES key {$k} non-empty");
}

// 2. Verify all 37 Task 7 files exist + static security/asset checks
$expectedFiles = [
    $templateDir . '/partials/checkout_steps.php',
    $templateDir . '/partials/account_sidebar.php',
    $templateDir . '/templates/tpl_shopping_cart_default.php',
    $templateDir . '/templates/tpl_modules_shipping_estimator.php',
    $templateDir . '/templates/tpl_checkout_shipping_default.php',
    $templateDir . '/templates/tpl_checkout_shipping_address_default.php',
    $templateDir . '/templates/tpl_checkout_payment_default.php',
    $templateDir . '/templates/tpl_checkout_payment_address_default.php',
    $templateDir . '/templates/tpl_checkout_confirmation_default.php',
    $templateDir . '/templates/tpl_ajax_checkout_confirmation_default.php',
    $templateDir . '/templates/tpl_checkout_success_default.php',
    $templateDir . '/templates/tpl_modules_checkout_address_book.php',
    $templateDir . '/templates/tpl_modules_checkout_new_address.php',
    $templateDir . '/templates/tpl_modules_order_totals.php',
    $templateDir . '/templates/tpl_modules_downloads.php',
    $templateDir . '/templates/tpl_modules_send_or_spend.php',
    $templateDir . '/templates/tpl_order_status_default.php',
    $templateDir . '/templates/tpl_payer_auth_frame_default.php',
    $templateDir . '/templates/tpl_login_default.php',
    $templateDir . '/templates/tpl_create_account_default.php',
    $templateDir . '/templates/tpl_modules_create_account.php',
    $templateDir . '/templates/tpl_create_account_success_default.php',
    $templateDir . '/templates/tpl_logoff_default.php',
    $templateDir . '/templates/tpl_password_forgotten_default.php',
    $templateDir . '/templates/tpl_password_reset_default.php',
    $templateDir . '/templates/tpl_account_default.php',
    $templateDir . '/templates/tpl_account_edit_default.php',
    $templateDir . '/templates/tpl_account_password_default.php',
    $templateDir . '/templates/tpl_account_history_default.php',
    $templateDir . '/templates/tpl_account_history_info_default.php',
    $templateDir . '/templates/tpl_account_newsletters_default.php',
    $templateDir . '/templates/tpl_account_notifications_default.php',
    $templateDir . '/templates/tpl_address_book_default.php',
    $templateDir . '/templates/tpl_address_book_process_default.php',
    $templateDir . '/templates/tpl_modules_address_book_details.php',
    $templateDir . '/templates/tpl_customers_authorization_default.php',
    $templateDir . '/templates/tpl_time_out_default.php',
];
$assertTrue(count($expectedFiles) === 37, 'Exactly 37 Task 7 files listed');
foreach ($expectedFiles as $f) {
    $assertTrue(is_file($f), 'File exists: ' . basename($f));
    $src = (string)file_get_contents($f);
    $assertNotContains($src, 'javascript:', 'No javascript: URI in ' . basename($f));
    $assertNotContains($src, 'template_default', 'No template_default reference in ' . basename($f));
    $assertNotContains($src, 'assets/img/', 'No assets/img/ reference in ' . basename($f));
    $assertTrue(!preg_match('/\b(alert|confirm)\s*\(/', $src), 'No inline alert()/confirm() in ' . basename($f));
}

// Shared globals setup
$db = new queryFactory();
$template = new MockTemplateResolver($templateDir);
$messageStack = new MockMessageStack();
$currencies = new MockCurrencies();
$zco_notifier = new MockNotifier();
$tplSetting = (object)[
    'SHOW_SHOPPING_CART_UPDATE' => 3,
    'SHOW_SHIPPING_ESTIMATOR_BUTTON' => '1',
    'DEFINE_CHECKOUT_SUCCESS_STATUS' => 0,
    'USE_SPLIT_LOGIN_MODE' => 'False',
];

$_SESSION = [
    'securityToken' => 'sec-tok-abc123',
    'customer_id' => 42,
    'customer_first_name' => 'Ada',
    'customer_last_name' => 'Lovelace',
    'customer_default_address_id' => 10,
    'sendto' => 10,
    'billto' => 11,
    'shipping' => ['id' => 'flat_flat', 'extras' => ['note' => 'Leave at door']],
    'payment' => 'authorizenet',
    '3Dsecure_auth_url' => 'https://acs.example.test/3ds?x="><script>xss</script>',
];

$render = static function (string $file, array $vars = []) use ($templateDir): string {
    extract($vars, EXTR_SKIP);
    global $db, $template, $messageStack, $currencies, $zco_notifier, $tplSetting, $current_page_base, $current_page;
    ob_start();
    require $file;
    return (string)ob_get_clean();
};

// 3. Test partials/checkout_steps.php across all 5 states
foreach (['cart', 'shipping', 'payment', 'confirm', 'success'] as $step) {
    $html = $render($templateDir . '/partials/checkout_steps.php', ['cz8CheckoutStep' => $step]);
    $assertContains($html, 'Checkout progress', "checkout_steps renders nav for {$step}");
    $assertContains($html, 'd-flex flex-row', "checkout_steps forces horizontal flex-row on <ol> for {$step}");
    if ($step !== 'success') {
        $assertContains($html, 'aria-current="step"', "checkout_steps sets aria-current for {$step}");
    } else {
        $assertNotContains($html, 'aria-current="step"', 'checkout_steps success marks all steps completed');
        $assertTrue(substr_count($html, 'ci-check') === 4, 'checkout_steps success shows 4 checkmarks');
    }
}

// 4. Test partials/account_sidebar.php
$current_page_base = FILENAME_ACCOUNT_HISTORY;
$html = $render($templateDir . '/partials/account_sidebar.php');
$assertContains($html, 'id="accountSidebar"', 'account_sidebar has offcanvas drawer');
$assertContains($html, 'data-bs-target="#accountSidebar"', 'account_sidebar has mobile drawer trigger');
$assertContains($html, 'Ada Lovelace', 'account_sidebar displays customer name');
$assertContains($html, 'main_page=account_history" aria-current="page"', 'account_sidebar highlights active link');
$assertContains($html, 'main_page=logoff', 'account_sidebar includes sign out link');

// 5. Test tpl_shopping_cart_default.php (populated + popup estimator + inline estimator + empty)
$current_page_base = FILENAME_SHOPPING_CART;
$_SESSION['cart'] = new MockCart();
$productArray = [
    [
        'rowClass' => 'rowEven',
        'linkProductsName' => 'index.php?main_page=product_info&products_id=101',
        'productsImage' => '<img src="images/phone.jpg" alt="Phone">',
        'productsName' => 'Smartphone X',
        'flagStockCheck' => '',
        'attributeHiddenField' => '<input type="hidden" name="id[101][1]" value="5">',
        'attributes' => [
            ['products_options_name' => 'Color', 'products_options_values_name' => '<b>Black</b><script>xss()</script>'],
        ],
        'productsPriceEach' => '$75.00',
        'productsPrice' => '$75.00',
        'flagShowFixedQuantity' => false,
        'quantityField' => '<input type="text" name="cart_quantity[]" value="1">',
        'showMinUnits' => '',
        'buttonUpdate' => '<button type="submit">Update</button><input type="hidden" name="products_id[]" value="101">',
        'buttonDelete' => true,
        'checkBoxDelete' => true,
        'id' => '101',
    ],
];
$html = $render($templateDir . '/templates/tpl_shopping_cart_default.php', [
    'flagHasCartContents' => true,
    'flagAnyOutOfStock' => true,
    'totalsDisplay' => '1 item - $75.00',
    'cartShowTotal' => '$75.00',
    'define_page' => '',
    'productArray' => $productArray,
]);
$assertContains($html, 'id="shoppingCartForm"', 'shopping_cart renders form');
$assertContains($html, 'name="securityToken"', 'shopping_cart form has securityToken');
$assertContains($html, 'name="zenid"', 'shopping_cart form has zen_hide_session_id');
$assertContains($html, 'data-cz8-cart-qty-dec="1"', 'shopping_cart has qty stepper');
$assertContains($html, 'name="cart_quantity[]"', 'shopping_cart preserves cart_quantity[]');
$assertContains($html, 'name="products_id[]"', 'shopping_cart preserves products_id[]');
$assertContains($html, 'name="id[101][1]"', 'shopping_cart preserves attributeHiddenField');
$assertNotContains($html, '<script>xss()</script>', 'shopping_cart escapes attribute value');
$assertContains($html, 'data-cz8-popup-window="1"', 'shopping_cart uses data-cz8-popup-window for shipping estimator');
$assertContains($html, 'Add $25.00 more to qualify for Free Shipping!', 'shopping_cart shows free shipping progress');
$assertContains($html, 'PB Cart Below Zone', 'shopping_cart renders cart_below PageBuilder zone');

// Empty cart state
$db->map['mock_empty_cart_boxes'] = [['configuration_key' => 'SHOW_SHOPPING_CART_EMPTY_UPCOMING']];
$tplSetting->SHOW_SHIPPING_ESTIMATOR_BUTTON = '2';
$htmlEmpty = $render($templateDir . '/templates/tpl_shopping_cart_default.php', [
    'flagHasCartContents' => false,
    'productArray' => [],
]);
$assertContains($htmlEmpty, 'id="cartEmptyText"', 'empty shopping_cart renders empty heading');
$assertContains($htmlEmpty, 'mock-upcoming', 'empty shopping_cart runs centerbox');
$assertContains($htmlEmpty, 'PB Cart Below Zone', 'empty shopping_cart renders cart_below PageBuilder zone');

// 6. Test tpl_modules_shipping_estimator.php (logged-in multi-address & guest)
$order = (object)[
    'delivery' => ['format_id' => 1, 'postcode' => '78701', 'country_id' => 223, 'firstname' => 'Ada', 'lastname' => 'Lovelace', 'street_address' => '123 Main'],
    'billing' => ['format_id' => 1, 'firstname' => 'Ada', 'lastname' => 'Lovelace', 'street_address' => '123 Main'],
    'info' => [
        'total' => 85.00,
        'shipping_method' => 'Flat Rate (Best Way)',
        'payment_method' => 'Credit Card',
        'comments' => '<script>alert(1)</script>Leave at gate',
        'tax_groups' => ['CA' => 8.25, 'NY' => 4.0],
        'date_purchased' => '2026-11-26 10:00:00',
        'currency' => 'USD',
        'currency_value' => 1.0,
    ],
    'products' => [
        [
            'id' => 101,
            'qty' => 2,
            'name' => 'Smartphone X',
            'tax' => 8.25,
            'final_price' => 37.50,
            'onetime_charges' => 0,
            'rowClass' => 'rowEven',
            'attributes' => [
                ['option' => 'Color', 'value' => '<img src=x onerror=xss>Blue'],
            ],
        ],
    ],
    'totals' => [
        ['title' => 'Sub-Total:', 'text' => '$75.00'],
        ['title' => 'Total:', 'text' => '$85.00'],
    ],
    'statuses' => [
        ['date_added' => '2026-11-26', 'orders_status_name' => 'Pending', 'comments' => '<b>CustomerXSS</b>'],
        ['date_added' => '2026-11-26', 'orders_status_name' => 'Processing', 'comments' => '<strong>Shipped</strong>'],
    ],
];
$quotes = [
    ['id' => 'flat', 'module' => 'Flat Rate', 'tax' => 0, 'methods' => [['id' => 'flat', 'title' => 'Best Way', 'cost' => 10.00]]],
    ['id' => 'ups', 'module' => 'UPS', 'tax' => 0, 'methods' => [['id' => 'ground', 'title' => 'Ground', 'cost' => 15.00]]],
];
$htmlEst = $render($templateDir . '/templates/tpl_modules_shipping_estimator.php', [
    'show_in' => FILENAME_SHOPPING_CART,
    'selected_shipping' => ['id' => 'flat_flat'],
    'addresses' => new MockResult([['id' => 10], ['id' => 11]]),
    'addresses_array' => [['id' => '10', 'text' => 'Home'], ['id' => '11', 'text' => 'Office']],
    'selected_address' => '10',
    'order' => $order,
    'quotes' => $quotes,
    'free_shipping' => 0,
]);
$assertContains($htmlEst, 'id="seAddressPulldown"', 'shipping_estimator shows address dropdown');
$assertContains($htmlEst, 'shipincart_submit()', 'shipping_estimator preserves shipincart_submit hook');
$assertContains($htmlEst, 'id="seQuoteResults"', 'shipping_estimator renders quote table');

// Guest estimator
$savedCid = $_SESSION['customer_id'];
unset($_SESSION['customer_id']);
$htmlEstGuest = $render($templateDir . '/templates/tpl_modules_shipping_estimator.php', [
    'selected_country' => 223,
    'state_zone_id' => 12,
    'selectedState' => 'CA',
    'postcode' => '78701',
    'order' => $order,
    'quotes' => [],
    'free_shipping' => 0,
]);
$assertContains($htmlEstGuest, 'update_zone(this.form)', 'guest shipping_estimator preserves update_zone');
$assertContains($htmlEstGuest, 'id="noShippingAvailable"', 'guest shipping_estimator shows empty quotes alert');
$_SESSION['customer_id'] = $savedCid;

// 7. Test checkout_shipping + checkout_shipping_address + checkout_address_book + checkout_new_address
$current_page_base = FILENAME_CHECKOUT_SHIPPING;
$htmlShip = $render($templateDir . '/templates/tpl_checkout_shipping_default.php', [
    'displayAddressEdit' => true,
    'editShippingButtonLink' => 'index.php?main_page=checkout_shipping_address',
    'quotes' => $quotes,
    'free_shipping' => false,
    'comments' => 'Handle with care',
]);
$assertContains($htmlShip, 'name="checkout_address"', 'checkout_shipping renders checkout_address form');
$assertContains($htmlShip, 'id="ship-flat-flat"', 'checkout_shipping renders radio id');
$assertContains($htmlShip, 'name="comments"', 'checkout_shipping renders comments textarea');

$htmlShipFree = $render($templateDir . '/templates/tpl_checkout_shipping_default.php', [
    'displayAddressEdit' => false,
    'quotes' => $quotes,
    'free_shipping' => true,
]);
$assertContains($htmlShipFree, 'value="free_free"', 'checkout_shipping free shipping emits free_free hidden field');

$current_page_base = FILENAME_CHECKOUT_SHIPPING_ADDRESS;
$addresses = [
    ['address_book_id' => 10, 'firstname' => 'Ada', 'lastname' => '<xss>', 'country_id' => 223, 'address' => ['firstname' => 'Ada', 'lastname' => 'L', 'street_address' => '123 Main']],
    ['address_book_id' => 11, 'firstname' => 'Grace', 'lastname' => 'Hopper', 'country_id' => 223, 'address' => ['firstname' => 'Grace', 'lastname' => 'H', 'street_address' => '456 Oak']],
];
$htmlShipAddr = $render($templateDir . '/templates/tpl_checkout_shipping_address_default.php', [
    'process' => false,
    'error' => false,
    'addresses_count' => 2,
    'addresses' => $addresses,
    'selected_country' => 223,
    'flag_show_pulldown_states' => true,
]);
$assertContains($htmlShipAddr, 'id="checkoutNewAddress"', 'checkout_shipping_address includes new address form');
$assertContains($htmlShipAddr, 'id="defaultSelected"', 'checkout_shipping_address marks selected address book entry');
$assertNotContains($htmlShipAddr, '<xss>', 'checkout_address_book escapes lastname');

// 8. Test checkout_payment + checkout_payment_address + order_totals
$current_page_base = FILENAME_CHECKOUT_PAYMENT;
$_GET['credit_class_error_code'] = 'ot_coupon';
$_GET['credit_class_error'] = '<script>bad</script>Invalid coupon';
$payment_modules = new MockPaymentModules();
$order_total_modules = new MockOrderTotalModules();
$htmlPay = $render($templateDir . '/templates/tpl_checkout_payment_default.php', [
    'payment_modules' => $payment_modules,
    'order_total_modules' => $order_total_modules,
    'order' => $order,
    'gv_balance' => 0,
]);
$assertContains($htmlPay, 'function check_form()', 'checkout_payment emits javascript_validation()');
$assertContains($htmlPay, 'name="checkout_payment"', 'checkout_payment renders form');
$assertContains($htmlPay, 'id="checkoutOrderTotals"', 'checkout_payment renders order totals');
$assertContains($htmlPay, 'id="otsubtotal"', 'order_totals renders ot_subtotal');
$assertContains($htmlPay, 'id="ottotal"', 'order_totals renders ot_total');
$assertNotContains($htmlPay, '<script>bad</script>', 'checkout_payment escapes credit_class_error');
$assertContains($htmlPay, 'id="pmt-authorizenet"', 'checkout_payment renders payment radio');
$assertContains($htmlPay, 'id="cc_owner"', 'checkout_payment renders credit card subfield');
$assertContains($htmlPay, 'id="conditions"', 'checkout_payment renders conditions checkbox');
$assertContains($htmlPay, 'oninput="this.setCustomValidity(\'\')"', 'checkout_payment preserves oninput clear');
$assertContains($htmlPay, 'onchange="this.setCustomValidity(\'\')"', 'checkout_payment includes onchange clear');
$hasOninvalidAttr = preg_match('/id="conditions"[^>]*\boninvalid="([^"]*)"/', $htmlPay, $oninvalidMatch) === 1;
$assertTrue($hasOninvalidAttr, 'checkout_payment conditions checkbox renders oninvalid attribute');
if ($hasOninvalidAttr) {
    $decodedOninvalid = html_entity_decode($oninvalidMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $assertNotContains($decodedOninvalid, "setCustomValidity('", 'checkout_payment oninvalid must not use single-quoted JS string');
    $hasSetValidityCall = preg_match('/^this\.setCustomValidity\((.*)\)$/s', $decodedOninvalid, $argMatch) === 1;
    $assertTrue(
        $hasSetValidityCall && json_decode($argMatch[1], true) === ERROR_CONDITIONS_NOT_ACCEPTED,
        'checkout_payment oninvalid passes valid JSON-encoded ERROR_CONDITIONS_NOT_ACCEPTED with apostrophe'
    );
}
$assertContains($htmlPay, 'submitFunction(', 'checkout_payment preserves submitFunction onclick');
unset($_GET['credit_class_error_code'], $_GET['credit_class_error']);

$current_page_base = FILENAME_CHECKOUT_PAYMENT_ADDRESS;
$htmlPayAddr = $render($templateDir . '/templates/tpl_checkout_payment_address_default.php', [
    'process' => false,
    'addresses_count' => 2,
    'addresses' => $addresses,
    'selected_country' => 223,
    'flag_show_pulldown_states' => true,
]);
$assertContains($htmlPayAddr, 'id="checkoutPayAddressDefault"', 'checkout_payment_address renders');

// 9. Test checkout_confirmation + ajax_checkout_confirmation
$current_page_base = FILENAME_CHECKOUT_CONFIRMATION;
$htmlConf = $render($templateDir . '/templates/tpl_checkout_confirmation_default.php', [
    'flagDisablePaymentAddressChange' => false,
    'payment_title' => 'Credit Card',
    'credit_covers' => false,
    'payment_modules' => $payment_modules,
    'order_total_modules' => $order_total_modules,
    'order' => $order,
    'editShippingButtonLink' => 'index.php?main_page=checkout_shipping_address',
    'flagAnyOutOfStock' => false,
    'form_action_url' => 'index.php?main_page=checkout_process',
]);
$assertContains($htmlConf, 'id="checkoutConfirmDefault"', 'checkout_confirmation renders');
$assertContains($htmlConf, 'id="btn_submit"', 'checkout_confirmation renders confirm button');
$assertContains($htmlConf, 'mock_process_btn', 'checkout_confirmation emits process_button');
$assertNotContains($htmlConf, '<script>alert(1)</script>', 'checkout_confirmation escapes comments');
$assertNotContains($htmlConf, '<img src=x onerror=xss>', 'checkout_confirmation escapes attribute value');

$htmlAjaxConf = $render($templateDir . '/templates/tpl_ajax_checkout_confirmation_default.php', [
    'flagDisablePaymentAddressChange' => false,
    'payment_modules' => $payment_modules,
    'order_total_modules' => $order_total_modules,
    'order' => $order,
    'editShippingButtonLink' => 'index.php?main_page=checkout_shipping_address',
    'flagAnyOutOfStock' => false,
    'form_action_url' => 'index.php?main_page=checkout_process',
    'authorizenet' => (object)['title' => 'Credit Card (AJAX)'],
]);
$GLOBALS['authorizenet'] = (object)['title' => 'Credit Card (AJAX)'];
$htmlAjaxConf = $render($templateDir . '/templates/tpl_ajax_checkout_confirmation_default.php', [
    'flagDisablePaymentAddressChange' => false,
    'payment_modules' => $payment_modules,
    'order_total_modules' => $order_total_modules,
    'order' => $order,
    'editShippingButtonLink' => 'index.php?main_page=checkout_shipping_address',
    'flagAnyOutOfStock' => false,
    'form_action_url' => 'index.php?main_page=checkout_process',
]);
$assertContains($htmlAjaxConf, 'id="processButtonHolder"', 'ajax_checkout_confirmation renders processButtonHolder');
$assertContains($htmlAjaxConf, 'name="x_card_num"', 'ajax_checkout_confirmation renders ccFields hidden input');
$assertNotContains($htmlAjaxConf, '<script>x</script>', 'ajax_checkout_confirmation escapes extraFields');
$assertContains($htmlAjaxConf, 'name="flat_note"', 'ajax_checkout_confirmation passes shipping extras');

// 10. Test checkout_success + downloads + send_or_spend + order_status + payer_auth_frame
$current_page_base = FILENAME_CHECKOUT_SUCCESS;
$current_page = FILENAME_CHECKOUT_SUCCESS;
$downloads = [
    ['is_downloadable' => true, 'link_url' => 'index.php?main_page=download&id=1', 'filename' => 'ebook.pdf', 'products_name' => 'Manual PDF', 'filesize' => '2.4', 'filesize_units' => ' MB', 'unlimited_downloads' => false, 'expiry' => '2026-12-31', 'download_count' => 5],
];
$htmlSuccess = $render($templateDir . '/templates/tpl_checkout_success_default.php', [
    'customer_has_gv_balance' => true,
    'customer_gv_balance' => '$25.00',
    'zv_orders_id' => 9876,
    'additional_payment_messages' => '',
    'order' => $order,
    'downloadsNotAvailableYet' => false,
    'numberOfDownloads' => 1,
    'downloads' => $downloads,
    'show_footer_link_to_my_account' => true,
    'flag_show_products_notification' => true,
    'notificationsArray' => [['counter' => 1, 'products_id' => 101, 'products_name' => 'Smartphone X']],
]);
$assertContains($htmlSuccess, '9876', 'checkout_success shows order number');
$assertContains($htmlSuccess, 'id="sendSpendWrapper"', 'checkout_success includes send_or_spend');
$assertContains($htmlSuccess, 'id="headingDownloads"', 'checkout_success includes downloads');
$assertNotContains($htmlSuccess, 'id="accountSidebar"', 'checkout_success embedded history info does NOT render accountSidebar');
$assertContains($htmlSuccess, 'name="notify[]"', 'checkout_success renders product notifications form');

// Order status
$current_page_base = FILENAME_ORDER_STATUS;
$current_page = FILENAME_ORDER_STATUS;
$_POST['order_id'] = '<script>xss</script>9876';
$htmlStatus = $render($templateDir . '/templates/tpl_order_status_default.php', [
    'order' => $order,
    'statusArray' => $order->statuses,
    'downloadsNotAvailableYet' => true,
    'orderID' => '9876',
    'query_email_address' => 'ada@example.test',
    'spam_input_name' => 'anti_spam_field',
    'extra_validation_html' => '',
]);
$assertNotContains($htmlStatus, '<script>xss</script>', 'order_status escapes $_POST[order_id]');
$assertNotContains($htmlStatus, '<b>CustomerXSS</b>', 'order_status protects first customer comment');
$assertContains($htmlStatus, '<strong>Shipped</strong>', 'order_status preserves admin HTML comment');
$assertContains($htmlStatus, 'name="order_status"', 'order_status renders lookup form');
unset($_POST['order_id']);

// Payer auth frame
$html3ds = $render($templateDir . '/templates/tpl_payer_auth_frame_default.php');
$assertContains($html3ds, 'id="authFrame"', 'payer_auth_frame renders iframe');
$assertNotContains($html3ds, '<script>xss</script>', 'payer_auth_frame escapes 3Dsecure_auth_url');

// 11. Test Auth templates: login (split & normal), create_account, create_account_success, logoff, password_forgotten, password_reset, time_out, customers_authorization
$current_page_base = FILENAME_LOGIN;
$tplSetting->USE_SPLIT_LOGIN_MODE = 'True';
$htmlLoginSplit = $render($templateDir . '/templates/tpl_login_default.php', ['ec_button_enabled' => false, 'selected_country' => 223]);
$assertContains($htmlLoginSplit, 'name="create"', 'split login renders create form');
$assertContains($htmlLoginSplit, 'id="loginForm"', 'split login renders loginForm');

$tplSetting->USE_SPLIT_LOGIN_MODE = 'False';
$htmlLoginNormal = $render($templateDir . '/templates/tpl_login_default.php', [
    'ec_button_enabled' => false,
    'selected_country' => 223,
    'flag_show_pulldown_states' => true,
    'antiSpamFieldName' => 'caas_field',
    'display_nick_field' => true,
    'newsletter' => true,
    'email_format' => 'HTML',
]);
$assertContains($htmlLoginNormal, 'id="createAccountForm"', 'normal login renders createAccountForm');
$assertContains($htmlLoginNormal, 'name="privacy_conditions"', 'normal login includes create_account module');

define('SHOW_SPLIT_LOGIN_PAGE', 'True');
$_SESSION['cart'] = new MockCart();
$htmlLoginFallbackSplit = $render($templateDir . '/templates/tpl_login_default.php', ['ec_button_enabled' => false, 'selected_country' => 223]);
$assertContains($htmlLoginFallbackSplit, 'name="create"', 'SHOW_SPLIT_LOGIN_PAGE with cart>0 renders split login');

// Special checkout (PayPal EC) in checkout_payment + virtual shipping_estimator + downloads on-hold + token_error
$payment_modules->specialCheckout = true;
$current_page_base = FILENAME_CHECKOUT_PAYMENT;
$htmlPaySpecial = $render($templateDir . '/templates/tpl_checkout_payment_default.php', [
    'payment_modules' => $payment_modules,
    'order_total_modules' => $order_total_modules,
    'order' => $order,
    'gv_balance' => 0,
]);
$assertContains($htmlPaySpecial, '<input type="hidden" name="payment" value="authorizenet">', 'special checkout emits hidden payment input');
$payment_modules->specialCheckout = false;

$_SESSION['cart']->contentType = 'virtual';
$htmlEstVirtual = $render($templateDir . '/templates/tpl_modules_shipping_estimator.php', [
    'order' => $order,
    'quotes' => [],
    'free_shipping' => 0,
]);
$assertContains($htmlEstVirtual, 'All Downloads', 'virtual cart shipping_estimator shows digital delivery message');
$_SESSION['cart']->contentType = 'physical';

$htmlDlHold = $render($templateDir . '/templates/tpl_modules_downloads.php', [
    'downloadsNotAvailableYet' => true,
    'numberOfDownloads' => 0,
    'downloads' => [],
]);
$assertContains($htmlDlHold, 'Downloads are not available until payment has been confirmed', 'downloads on-hold shows hold notice');

$htmlResetErr = $render($templateDir . '/templates/tpl_password_reset_default.php', ['token_error' => true, 'reset_token' => '']);
$assertNotContains($htmlResetErr, 'name="password_new"', 'password_reset hides form on token_error');

$current_page_base = FILENAME_CREATE_ACCOUNT;
$htmlCreate = $render($templateDir . '/templates/tpl_create_account_default.php', [
    'selected_country' => 223,
    'flag_show_pulldown_states' => true,
    'antiSpamFieldName' => 'caas_field',
    'display_nick_field' => false,
    'newsletter' => false,
    'email_format' => 'HTML',
]);
$assertContains($htmlCreate, 'id="createAcctDefault"', 'create_account renders');

$htmlCreateSuccess = $render($templateDir . '/templates/tpl_create_account_success_default.php', [
    'origin_href' => 'index.php?main_page=account',
    'addressArray' => [['address_book_id' => 10, 'firstname' => 'Ada', 'lastname' => 'Lovelace', 'format_id' => 1, 'address' => ['firstname' => 'Ada', 'lastname' => 'Lovelace', 'street_address' => '123 Main']]],
]);
$assertContains($htmlCreateSuccess, 'id="createAcctSuccess"', 'create_account_success renders');

$htmlLogoff = $render($templateDir . '/templates/tpl_logoff_default.php');
$assertContains($htmlLogoff, 'id="logoffDefault"', 'logoff renders');

$htmlForgot = $render($templateDir . '/templates/tpl_password_forgotten_default.php');
$assertContains($htmlForgot, 'name="password_forgotten"', 'password_forgotten renders form');

$htmlReset = $render($templateDir . '/templates/tpl_password_reset_default.php', ['token_error' => false, 'reset_token' => 'tok123']);
$assertContains($htmlReset, 'name="reset_token" value="tok123"', 'password_reset renders token');

$htmlTimeoutLoggedIn = $render($templateDir . '/templates/tpl_time_out_default.php');
$assertContains($htmlTimeoutLoggedIn, 'Already Signed In', 'time_out logged-in state renders');
unset($_SESSION['customer_id']);
$htmlTimeoutGuest = $render($templateDir . '/templates/tpl_time_out_default.php');
$assertContains($htmlTimeoutGuest, 'name="login"', 'time_out guest state renders login form');
$_SESSION['customer_id'] = 42;

$htmlCustAuth = $render($templateDir . '/templates/tpl_customers_authorization_default.php', [
    'customer_authorization_heading_title' => 'Authorization Pending',
    'main_content' => 'Please wait for approval.',
]);
$assertContains($htmlCustAuth, 'id="customerAuthDefault"', 'customers_authorization renders');

// 12. Test Customer Account templates: account, account_edit, account_password, account_history, account_history_info, account_newsletters, account_notifications, address_book, address_book_process
$current_page_base = FILENAME_ACCOUNT;
$htmlAcct = $render($templateDir . '/templates/tpl_account_default.php', [
    'ordersArray' => [
        ['orders_id' => 1001, 'date_purchased' => '2026-11-26', 'order_name' => 'Ada Lovelace', 'order_country' => 'United States', 'orders_status_name' => 'Delivered', 'order_total' => '$85.00'],
    ],
    'customer_has_gv_balance' => true,
    'customer_gv_balance' => '$15.00',
]);
$assertContains($htmlAcct, 'id="accountSidebar"', 'account renders accountSidebar');
$assertContains($htmlAcct, '#1001', 'account renders order row');

$htmlAcctEmpty = $render($templateDir . '/templates/tpl_account_default.php', ['ordersArray' => [], 'customer_has_gv_balance' => false]);
$assertContains($htmlAcctEmpty, 'You have not placed any orders yet.', 'account renders empty orders message');

$current_page_base = FILENAME_ACCOUNT_EDIT;
$accountMock = (object)['fields' => [
    'customers_firstname' => 'Ada',
    'customers_lastname' => 'Lovelace',
    'customers_dob' => '1990-01-01',
    'customers_email_address' => 'ada@example.test',
    'customers_telephone' => '555-0100',
    'customers_fax' => '',
]];
$htmlAcctEdit = $render($templateDir . '/templates/tpl_account_edit_default.php', [
    'account' => $accountMock,
    'male' => false,
    'female' => true,
    'customers_referral' => 'REF-1',
    'email_pref_html' => true,
    'email_pref_text' => false,
]);
$assertContains($htmlAcctEdit, 'name="account_edit"', 'account_edit renders form');
$assertContains($htmlAcctEdit, 'value="Ada"', 'account_edit populates firstname');

$current_page_base = FILENAME_ACCOUNT_PASSWORD;
$htmlAcctPass = $render($templateDir . '/templates/tpl_account_password_default.php');
$assertContains($htmlAcctPass, 'name="password_current"', 'account_password renders current password field');

$current_page_base = FILENAME_ACCOUNT_HISTORY;
$htmlHist = $render($templateDir . '/templates/tpl_account_history_default.php', [
    'accountHistory' => [
        ['orders_id' => 1001, 'orders_status_name' => 'Delivered', 'date_purchased' => '2026-11-26', 'order_type' => 'Shipped To:', 'order_name' => 'Ada Lovelace', 'product_count' => 2, 'order_total' => '$85.00'],
    ],
    'history_split' => new splitPageResults(25, 3, 2),
]);
$assertContains($htmlHist, 'Order #1001', 'account_history renders order card');
$assertContains($htmlHist, '<ul class="pagination', 'account_history renders Bootstrap pagination');

$htmlHistEmpty = $render($templateDir . '/templates/tpl_account_history_default.php', ['accountHistory' => []]);
$assertContains($htmlHistEmpty, 'id="noAcctHistoryDefault"', 'account_history renders empty state');

$current_page_base = FILENAME_ACCOUNT_HISTORY_INFO;
$current_page = FILENAME_ACCOUNT_HISTORY_INFO;
$_GET['order_id'] = '<script>xss</script>1001';
$htmlHistInfo = $render($templateDir . '/templates/tpl_account_history_info_default.php', [
    'order' => $order,
    'downloadsNotAvailableYet' => false,
    'numberOfDownloads' => 0,
    'downloads' => [],
]);
$assertContains($htmlHistInfo, 'id="accountSidebar"', 'standalone account_history_info renders accountSidebar');
$assertNotContains($htmlHistInfo, '<script>xss</script>', 'account_history_info escapes $_GET[order_id]');
$assertContains($htmlHistInfo, 'Tracking', 'account_history_info fires NOTIFY_ACCOUNT_HISTORY_INFO_EXTRA_COLUMN_HEADING');
$assertContains($htmlHistInfo, 'Extra Invoice Note', 'account_history_info fires NOTIFY_INVOICE_ADDITIONAL_DATA_MIDDLE');
$assertNotContains($htmlHistInfo, '<script>bad()</script>', 'account_history_info escapes protected OSH extra data');
$assertContains($htmlHistInfo, '&lt;script&gt;bad()&lt;/script&gt;', 'account_history_info outputs escaped OSH extra data');
$assertContains($htmlHistInfo, '<b>Admin</b>', 'account_history_info allows trusted admin OSH extra data');
unset($_GET['order_id']);

$current_page_base = FILENAME_ACCOUNT_NEWSLETTERS;
$htmlNews = $render($templateDir . '/templates/tpl_account_newsletters_default.php', [
    'newsletter' => (object)['fields' => ['customers_newsletter' => '1']],
]);
$assertContains($htmlNews, 'name="newsletter_general"', 'account_newsletters renders checkbox');

$current_page_base = FILENAME_ACCOUNT_NOTIFICATIONS;
$htmlNotif = $render($templateDir . '/templates/tpl_account_notifications_default.php', [
    'global' => (object)['fields' => ['global_product_notifications' => '0']],
    'flag_global_notifications' => '0',
    'flag_products_check' => true,
    'notificationsArray' => [['counter' => 1, 'products_id' => 101, 'products_name' => 'Smartphone X']],
]);
$assertContains($htmlNotif, 'name="product_global"', 'account_notifications renders global checkbox');
$assertContains($htmlNotif, 'name="notify[]"', 'account_notifications renders product notify checkbox');

$current_page_base = FILENAME_ADDRESS_BOOK;
$htmlAddrBook = $render($templateDir . '/templates/tpl_address_book_default.php', [
    'addressArray' => [['address_book_id' => 10, 'firstname' => 'Ada', 'lastname' => 'Lovelace', 'format_id' => 1, 'address' => ['firstname' => 'Ada', 'lastname' => 'Lovelace', 'street_address' => '123 Main']]],
]);
$assertContains($htmlAddrBook, 'id="addressBookDefault"', 'address_book renders');
$assertContains($htmlAddrBook, 'Primary', 'address_book shows Primary badge');

$current_page_base = FILENAME_ADDRESS_BOOK_PROCESS;
$entryMock = (object)['fields' => [
    'entry_gender' => 'f',
    'entry_firstname' => 'Ada',
    'entry_lastname' => 'Lovelace',
    'entry_company' => 'Analytical Engines',
    'entry_street_address' => '123 Main',
    'entry_suburb' => '',
    'entry_city' => 'Austin',
    'entry_state' => 'TX',
    'entry_postcode' => '78701',
    'entry_country_id' => 223,
    'entry_zone_id' => 12,
]];
$_GET['edit'] = '11';
$htmlAddrEdit = $render($templateDir . '/templates/tpl_address_book_process_default.php', [
    'entry' => $entryMock,
    'selected_country' => 223,
    'flag_show_pulldown_states' => true,
]);
$assertContains($htmlAddrEdit, 'name="action" value="update"', 'address_book_process edit renders action=update');
$assertContains($htmlAddrEdit, 'name="primary"', 'address_book_process edit renders Set as primary');
unset($_GET['edit']);

$_GET['delete'] = '11';
$htmlAddrDel = $render($templateDir . '/templates/tpl_address_book_process_default.php');
$assertContains($htmlAddrDel, 'name="delete_address"', 'address_book_process delete renders delete_address form');
$assertContains($htmlAddrDel, 'name="delete" value="11"', 'address_book_process delete renders hidden delete id');
unset($_GET['delete']);

// 13. Shared .col-md-6 state/zone container & span.alert regression checks across all 4 address/estimator modules
$assertSharedStateColumn = static function (string $html, string $label, bool $expectNoInputGroup = false) use ($assertTrue, $assertNotContains): void {
    $prevErrors = libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($prevErrors);

    $xpath = new DOMXPath($dom);
    $zoneCols = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' col-md-6 ')][.//select[@id='stateZone']]");
    $stateCols = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' col-md-6 ')][.//input[@id='state']]");
    $assertTrue($zoneCols !== false && $zoneCols->length === 1, "{$label}: exactly 1 .col-md-6 wraps #stateZone");
    $assertTrue($stateCols !== false && $stateCols->length === 1, "{$label}: exactly 1 .col-md-6 wraps #state");

    if ($zoneCols !== false && $zoneCols->length === 1 && $stateCols !== false && $stateCols->length === 1) {
        $sharedCol = $zoneCols->item(0);
        $assertTrue($sharedCol !== null && $stateCols->item(0) !== null && $sharedCol->isSameNode($stateCols->item(0)), "{$label}: #stateZone and #state share the SAME .col-md-6 container");
        $zoneLabels = $xpath->query(".//label[@id='zoneLabel']", $sharedCol);
        $stateLabels = $xpath->query(".//label[@id='stateLabel']", $sharedCol);
        $assertTrue($zoneLabels !== false && $zoneLabels->length === 1, "{$label}: #zoneLabel resides in shared .col-md-6");
        $assertTrue($stateLabels !== false && $stateLabels->length === 1, "{$label}: #stateLabel resides in shared .col-md-6");

        $alertSpans = $xpath->query(".//label[@id='zoneLabel']/following-sibling::span[contains(concat(' ', normalize-space(@class), ' '), ' alert ')][1]", $sharedCol);
        $assertTrue(
            $alertSpans !== false && $alertSpans->length === 1 && trim((string)$alertSpans->item(0)?->textContent) === ENTRY_STATE_TEXT,
            "{$label}: #zoneLabel has sibling span.alert rendering ENTRY_STATE_TEXT"
        );
    }

    if ($expectNoInputGroup) {
        $inputGroupCols = $xpath->query("//div[contains(concat(' ', normalize-space(@class), ' '), ' input-group ')][.//input[@id='state']]");
        $assertTrue($inputGroupCols !== false && $inputGroupCols->length === 0, "{$label}: #state is not wrapped in unhidden div.input-group");
        $assertNotContains($html, 'id="stText"', "{$label}: legacy #stText span removed");
    }
};

$assertSharedStateColumn($htmlCreate, 'tpl_modules_create_account');
$assertSharedStateColumn($htmlAddrEdit, 'tpl_modules_address_book_details');
$assertSharedStateColumn($htmlShipAddr, 'tpl_modules_checkout_new_address');
$assertSharedStateColumn($htmlEstGuest, 'tpl_modules_shipping_estimator', true);

// Non-pulldown fallback check for shipping_estimator & create_account
$savedCid2 = $_SESSION['customer_id'];
unset($_SESSION['customer_id']);
$mockConfigValues['ACCOUNT_STATE_DRAW_INITIAL_DROPDOWN'] = 'false';
$htmlEstNoPulldown = $render($templateDir . '/templates/tpl_modules_shipping_estimator.php', [
    'selected_country' => 223,
    'state_zone_id' => 0,
    'selectedState' => 'Texas',
    'postcode' => '78701',
    'order' => $order,
    'quotes' => [],
    'free_shipping' => 0,
]);
$assertContains($htmlEstNoPulldown, ENTRY_STATE, 'shipping_estimator non-pulldown renders ENTRY_STATE label');
$assertNotContains($htmlEstNoPulldown, 'id="stateZone"', 'shipping_estimator non-pulldown omits #stateZone');
$mockConfigValues['ACCOUNT_STATE_DRAW_INITIAL_DROPDOWN'] = 'true';
$_SESSION['customer_id'] = $savedCid2;

// Assert zero E_ALL diagnostics across the entire run
$assertTrue($phpDiagnostics === [], 'Zero PHP E_ALL diagnostics: ' . implode(' | ', $phpDiagnostics));

if ($failures !== []) {
    fwrite(STDERR, "FAILURES (" . count($failures) . "):\n- " . implode("\n- ", $failures) . "\n");
    exit(1);
}

echo "OK: Cartzilla8 Task 7 tests passed ({$assertions} assertions, 0 E_ALL diagnostics).\n";
}
