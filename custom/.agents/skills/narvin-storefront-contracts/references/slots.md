# Canonical Narvin Storefront Slots (`NOTIFY_NARVIN_*`)

All storefront extension points shared across Narvin templates and functional plugins follow one uniform contract.

## 1. Standard PHP Slot Contract

Every UI slot MUST follow this exact shape (PHP 8 pass-by-reference safe, works inside top-level templates and helper functions):

```php
$slotItems = [];
if (isset($GLOBALS['zco_notifier']) && is_object($GLOBALS['zco_notifier'])) {
    $GLOBALS['zco_notifier']->notify(
        'NOTIFY_NARVIN_PRODUCT_CARD_ACTIONS',
        ['products_id' => $pid, 'context' => 'product_card', 'has_attributes' => $hasAttributes],
        $slotItems
    );
}
if ($slotItems !== []) {
    echo '<div class="card-actions">' . implode("\n", $slotItems) . '</div>';
}
```

- **Observers** append HTML keyed by plugin key: `$slotItems['narvin_wishlist'] = $html;` (or structured arrays where noted below).
- **Templates** render the wrapper **only** when `$slotItems !== []` so uninstalled plugins leave zero empty containers or spacing artifacts.

---

## 2. Canonical `NOTIFY_NARVIN_*` Slot Catalog

| Slot Name | Storefront Location | Required `$context` Keys | Render / Payload |
|---|---|---|---|
| `NOTIFY_NARVIN_HEADER_TOPBAR` | Top utility / promo bar in header | `['current_page_base' => string]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_HEADER_UTILITY_ICONS` | Header utility icon bar beside Account & Cart | `['current_page_base' => string, 'is_logged_in' => bool]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_PRODUCT_CARD_ACTIONS` | Action buttons on product cards (top-right/footer) | `['products_id' => int, 'context' => 'product_card', 'has_attributes' => bool]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_PRODUCT_CARD_BADGES` | Overlay badges on product card media | `['products_id' => int, 'context' => 'product_card']` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_PRODUCT_CARD_AFTER_PRICE` | Extra info below or beside card price | `['products_id' => int, 'context' => 'product_card']` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_PRODUCT_INFO_ACTIONS` | Secondary actions near Add to Cart on PDP | `['products_id' => int, 'context' => 'pdp', 'has_attributes' => bool]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_PRODUCT_INFO_AFTER_PRICE` | Extra blocks below PDP price | `['products_id' => int, 'context' => 'pdp']` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_PRODUCT_INFO_EXTRA_TABS` | Additional tabs on PDP | `['products_id' => int, 'context' => 'pdp']` | `$slotItems['<key>'] = ['id' => string, 'label' => string, 'html' => string]` |
| `NOTIFY_NARVIN_CART_FREE_SHIPPING` | Free shipping progress bar / notice area | `['area' => 'offcanvas_cart'\|'shopping_cart'\|'topbar', 'subtotal' => float]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_CART_ITEM_EXTRAS` | Per-item extras inside offcanvas cart & shopping cart rows | `['area' => 'offcanvas_cart'\|'shopping_cart', 'uprid' => string, 'products_id' => int, 'qty' => int]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_CART_FOOTER_EXTRAS` | Extra blocks in cart / offcanvas footer | `['area' => 'offcanvas_cart'\|'shopping_cart', 'subtotal' => float]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_ACCOUNT_NAV_ITEMS` | Customer account navigation menu / sidebar | `['current_page_base' => string]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_FOOTER_EXTRAS` | Extra storefront footer blocks | `['current_page_base' => string]` | `$slotItems['<key>'] = string` HTML |
| `NOTIFY_NARVIN_MENU_RENDER` | Header navigation, footer link columns, or template menu slot | `['slug' => string, 'layout' => string, 'area' => string, 'current_page_base' => string]` | `$slotItems['narvin_menus'] = string` HTML (set to `''` when menu exists in DB but is disabled/empty; unset when slug is unknown) |

---

## 3. Adding a New Slot (Only If Absent)

1. Audit this table and run `grep -rn "NOTIFY_NARVIN_" custom/zc_plugins/ custom/templates/`.
2. If an existing slot covers the same UI position, reuse its exact name and `$slotItems = []` contract.
3. Only if genuinely missing, name it `NOTIFY_NARVIN_<AREA>_<SLOT>` — **never** `NOTIFY_<TEMPLATE>_*` and **never** `NOTIFY_NARVIN_<PLUGIN>_*` — and add it to the table above in the same change.

---

## 4. Plugin Partial Override & `data-narvin-*` Contract

- **Template-overridable default partials:** Plugins place default views under `catalog/includes/templates/default/templates/tpl_narvin_<short>_<part>.php` and resolve them via:
  ```php
  $tplFile = $template->get_template_dir(
      'tpl_narvin_<short>_<part>.php',
      DIR_WS_TEMPLATE,
      $current_page_base,
      'templates'
  ) . '/tpl_narvin_<short>_<part>.php';
  ```
- **JS hooks:** Plugin JS binds exclusively to `data-narvin-<short>-*` attributes and dispatches `CustomEvent('narvin:<short>:<action>', { detail: ... })` so any template override preserves full functionality without coupling to CSS classes.
