# Design Spec — Plugin 2: `Cartzilla8Template` (`v0.1.0`)

## 1. Intent & Why

Build **`Cartzilla8Template`**, a private encapsulated Zen Cart 3.0 storefront template plugin based on Cartzilla v3.0.0 (Bootstrap 5.3.3) under `custom/zc_plugins/Cartzilla8Template/v0.1.0/` (outside the public `zencart/` fork).

The goal is a completely modern, standalone e-commerce storefront where **every Zen Cart storefront page has a full Cartzilla 8 override**—preventing any visual fallback to legacy `template_default` markup or stylesheets—while supporting all 4 Cartzilla 8 store families and 5 home demos (**Electronics**, **Fashion v1**, **Fashion v2**, **Furniture**, **Grocery**) from a single configurable plugin deeply integrated with `NarvinPageBuilder`.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
- **Encapsulated Zen Cart 3.0 template plugin:** `manifest.php` declares `'template' => ['key' => 'cartzilla8', 'baseTemplate' => 'template_default']` purely as a technical safety net for `TemplateResolver`, while overriding **all** storefront views, common chrome, sideboxes, modalboxes, popups, and CSS/JS loaders so zero `template_default` HTML/CSS leaks to visitors.
- **Strict dependency on `NarvinPageBuilder`:** `ScriptedInstaller::validateInstall()` and `validateEnable()` verify `NarvinPageBuilder` is installed and enabled in `TABLE_PLUGIN_CONTROL` (matching `NarvinPageBuilder`'s `KNOWN_DEPENDENT_PLUGINS` guard in `validateDisable()`/`validateUninstall()`).
- **Dedicated Admin Customizer (`Tools → Cartzilla 8 Theme`, bilingual EN/ES, conditionally visible):** Dedicated Admin page `admin/cartzilla8_theme.php` (`toolsCartzilla8Theme` / `FILENAME_CARTZILLA8_THEME`) with **4 tabs**, visible in the Admin Tools menu **only when `cartzilla8` is selected in `TABLE_TEMPLATE_SELECT`** (via conditional `BOX_TOOLS_CARTZILLA8_THEME` definition in `admin/includes/languages/{english,spanish}/extra_definitions/lang.cartzilla8_menu.php`, plus a warning banner with link to *Tools → Template Selection* on direct URL access when inactive):
  - **Layout & Presets:** Master Preset (`electronics`, `fashion_v1`, `fashion_v2`, `furniture`, `grocery`), granular overrides (`preset` or explicit Header, Footer, Product Card, Catalog listing, Product Detail layout), Color Mode default (`system`, `light`, `dark`), Header Theme Switcher toggle, Offcanvas Cart toggle & Free Shipping progress bar threshold, Promo Topbar toggle & multi-language text/link.
  - **Colors (`:root`):** Hex pickers for Primary (`--cz-primary`), Secondary (`--cz-secondary`), Dark/Header (`--cz-dark`), Success, Info, Warning, Danger, plus Light & Dark Body Background, Body Text, Heading Text, and Link Color. `ThemeConfig` computes derived RGB triplets, darkened emphasis/hover shades, and light/dark `bg-subtle` / `border-subtle` tokens in PHP and emits `<style id="cz8-theme-tokens">` overriding `:root`, `[data-bs-theme=dark]`, and `.btn-*` / `.product-card:hover .product-card-button`—avoiding runtime PHP SCSS compilation (100% compatible with production `read_only: true` and `512m` memory cap).
  - **Typography & Shape (2 Independent Fonts):** Body font (`--cz-body-font-family`) and Heading font (`--cz-heading-font-family` applied to `h1`–`h6`, `.h1`–`.h6`, `.display-*`), each selectable from bundled local `Inter` (default, 0 external requests), system UI/serif stacks, or an allow-listed Google Fonts catalog (`Plus Jakarta Sans`, `DM Sans`, `Poppins`, `Outfit`, `Montserrat`, `Lato`, `Playfair Display`, `Roboto`, `Open Sans`) loaded only when chosen; plus Base Font Size (`--cz-body-font-size`) and Global Border Radius (`--cz-border-radius`).
  - **Advanced (`_user-variables` / Custom CSS):** Validated custom `--cz-*` variable overrides and custom CSS rules sanitized in PHP (rejecting `@import`, `javascript:`, `expression()`, `url(data:...)`, `</style>`), persisted in DB and emitted as `<style id="cz8-user-theme">` (no disk writes needed).
- **Deep `NarvinPageBuilder` integration:**
  - Embedded layout zones: `header_topbar`, `home_main`, `category_top`, `category_bottom`, `product_below_tabs`, `cart_below`, `footer_top`, `footer_bottom`.
  - Core widget view overrides under `templates/pagebuilder/widgets/`: `slider.php`, `product_grid.php`, `category_grid.php`, `banner_countdown.php`, `button.php` rendered with Bootstrap 5.3, Swiper, Timezz, and Cartzilla 8 cards.
  - 5 Cartzilla 8 exclusive widgets registered on `NOTIFY_NARVIN_PB_REGISTER_WIDGETS`:
    1. `cz8_hero_slider` (split/overlay hero slider tailored for Electronics, Fashion v1/v2, Furniture, Grocery)
    2. `cz8_bento_promo` (multi-tile asymmetric promo grid)
    3. `cz8_benefits_bar` (trust/shipping/payment icon strip using `ci-*` icons)
    4. `cz8_brand_strip` (clickable brand/manufacturer logos carousel/grid)
    5. `cz8_deal_countdown` (special offers banner/strip + Timezz countdown + product cards)
  - 5 seeded Page Builder page templates (inserted idempotently into `TABLE_NARVIN_PB_TEMPLATES` with `source_plugin = 'Cartzilla8Template'`): `cz8_home_electronics`, `cz8_home_fashion_v1`, `cz8_home_fashion_v2`, `cz8_home_furniture`, `cz8_home_grocery`, plus an initial active `home_main` zone scoped to `template_key = 'cartzilla8'`.
- **Versioning compliance (`custom/AGENTS.md` & `versioning-zc-plugins`):** Starts at **`v0.1.0/`**, `'changelog' => ''`, with `custom/zc_plugins/Cartzilla8Template/CHANGELOG.md` tracking pre-1.0 changes under `## [Unreleased]`.

### Non-Goals
- Do not build `CartzillaTemplate` (Cartzilla v2.5.1 — Plugin 3).
- Do not copy the 23 MB demo photography folder (`Plantillas/Cartzilla8/assets/img/`) into the plugin; use real Zen Cart catalog product/category images plus clean lightweight SVG placeholders when data is missing.
- Do not introduce Gulp, Pug, or Node build pipelines inside the plugin; ship Cartzilla 8's pre-compiled CSS/JS, fonts, icon font, and required minified runtime vendors only (`swiper`, `glightbox`, `drift-zoom`, `simplebar`, `choices.js`, `nouislider`, `timezz`, `list.js`).
- Do not modify any core files inside `zencart/`.

### Anti-Goals
- Never load `template_default/css/stylesheet.css`, `stylesheet_css_buttons.css`, or legacy table-based layouts.
- Never break Zen Cart form field names, `securityToken` CSRF tokens, `zen_href_link()`, multi-step checkout logic, product attributes, or payment/shipping observers.
- Never use unsafe JS DOM sinks (`innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `alert()`, `confirm()`).

---

## 3. Constraints

- **Verified Source Assets Path (Resolved):** Cartzilla v3.0.0 source files and pre-compiled assets live locally at `/Volumes/ExternalOffice/Projectes/Piensavirtual/Plantillas/Cartzilla8/` (including `assets/css/theme.min.css`, `theme.rtl.min.css`, `assets/js/theme.min.js`, `assets/js/theme-switcher.js`, `assets/fonts/`, `assets/icons/`, `assets/app-icons/`, and `assets/vendor/`). Runtime asset bundling copies only the compiled assets and required vendor runtime files (excluding the 23 MB demo `assets/img/` folder).
- **Repository & Docker boundaries:** All plugin files stay in `/Volumes/ExternalOffice/Projectes/Narvin/custom/zc_plugins/Cartzilla8Template/v0.1.0/`. Dev wiring requires an individual bind mount in `compose.dev.yaml` (`./custom/zc_plugins/Cartzilla8Template:/var/www/html/zc_plugins/Cartzilla8Template`). Production builds copy `custom/zc_plugins/` automatically via `infra/zencart/Dockerfile`. `git -C zencart status -sb` must remain free of private files.
- **PHP & Zen Cart standards:** `declare(strict_types=1);` (PHP 8.4), PSR-12, `TABLE_*` and `FILENAME_*` constants, parameterized SQL (`$db->bindVars()` / `zen_db_perform()`), `zen_output_string_protected()` on outputs.
- **Modern Web Guidance compliance:**
  - `dark-mode-toggle`: Synchronize `<meta name="color-scheme" content="light dark">`, CSS `:root:has(> head > meta[name="color-scheme"][content="..."])`, and Bootstrap's `data-bs-theme`; run a minimal `try/catch` inline script immediately after `<meta name="color-scheme">` to prevent FOUC; listen to `window` `storage` events for cross-tab sync; never clear a pinned preference on `matchMedia` system changes; respect system preference when set to `system` (with optional admin-pinned default).
  - `optimize-image-priority`: Apply `fetchpriority="high"` (never paired with `loading="lazy"`) only on the LCP hero slide image and main product image; apply `fetchpriority="low" loading="lazy"` on hidden carousel slides and mega-menu promo thumbnails; apply `loading="lazy"` alone on below-the-fold product cards and footer imagery.

---

## 4. Approaches Considered & Selection

1. **Approach A — Full modular (`NarvinPageBuilder`-first) with all 5 presets delivered in one pass:** High upfront scope before end-to-end checkout/storefront validation.
2. **Approach B — Closed PHP presets with Page Builder restricted to auxiliary zones:** Faster initial code, but loses visual Page Builder editing for hero/home sections.
3. **Approach C — Modular Approach A delivered in 2 verifiable milestones on `v0.1.0` (Selected):** Preserves full modularity, 100% page overrides, granular preset mixing, and full Page Builder home composition, split cleanly into:
   - **Milestone 1:** Complete architecture, dependency checks, configuration, assets/loaders, **100% of Zen Cart storefront page overrides** stylized in **Electronics**, AJAX offcanvas cart & search, all 5 Cartzilla 8 Page Builder widgets, 5 core widget overrides, and the `cz8_home_electronics` starter template active in `home_main`.
   - **Milestone 2:** Remaining 4 demo families (**Fashion v1**, **Fashion v2**, **Furniture**, **Grocery**) — dedicated headers, footers, product cards, catalog/detail layouts, and the 4 remaining Page Builder home templates on the same `v0.1.0` codebase.

---

## 5. Architecture & Override Scope

### 5.1 Plugin File Layout (`custom/zc_plugins/Cartzilla8Template/v0.1.0/`)
- `manifest.php`: `'pluginVersion' => 'v0.1.0'`, `'changelog' => ''`, `'template' => ['key' => 'cartzilla8', 'baseTemplate' => 'template_default']`.
- `CHANGELOG.md` (`custom/zc_plugins/Cartzilla8Template/CHANGELOG.md`): Keep a Changelog format with `## [Unreleased]`.
- `Installer/ScriptedInstaller.php` + `Installer/languages/{english,spanish}/main.php`:
  - `validateInstall()` & `validateEnable()` confirm `NarvinPageBuilder` is installed and enabled (`'Y'` / status `1`) in `TABLE_PLUGIN_CONTROL`.
  - `executeInstall()` creates hidden/storage configuration group + settings keys idempotently (`CARTZILLA8_SETTINGS_JSON` or keyed config entries), registers `toolsCartzilla8Theme` (`FILENAME_CARTZILLA8_THEME`, `BOX_TOOLS_CARTZILLA8_THEME`, `tools`), seeds Page Builder templates into `TABLE_NARVIN_PB_TEMPLATES` (`cz8_home_*`), and seeds active preset-scoped `home_main_*` zones scoped to `template_key = 'cartzilla8'` if absent.
  - `executeUninstall()` deregisters `toolsCartzilla8Theme`, removes Cartzilla 8 configuration keys and `source_plugin = 'Cartzilla8Template'` template seeds cleanly while preserving user-edited Page Builder layouts unless explicitly removed.
- `admin/cartzilla8_theme.php`, `admin/includes/extra_datafiles/cartzilla8_sanitizer.php`, `admin/includes/languages/{english,spanish}/cartzilla8_theme.php`, `admin/includes/languages/{english,spanish}/extra_definitions/lang.cartzilla8_menu.php`: 4-tab visual theme customizer whose menu entry only renders when `TABLE_TEMPLATE_SELECT` selects `'cartzilla8'`.
- `catalog/includes/classes/Config/ThemeConfig.php`: Resolves effective preset parts, derives light/dark `:root` + `.btn-*` palette tokens in PHP, validates 2-font allow-lists & Google Fonts stylesheet URL, sanitizes `_user-variables` / custom CSS, and compiles `<style id="cz8-theme-tokens">` & `<style id="cz8-user-theme">`.
- `catalog/includes/classes/Widgets/`: `HeroSliderWidget.php`, `BentoPromoWidget.php`, `BenefitsBarWidget.php`, `BrandStripWidget.php`, `DealCountdownWidget.php` (each extending `NarvinPageBuilder\Widgets\AbstractWidget` and sanitizing inputs strictly).
- `catalog/includes/classes/ajax/zcAjaxCartzilla8.php`: Catalog AJAX endpoints:
  - `cartSummary` (`GET` or `POST`): returns sanitized cart count, subtotal, free-shipping progress %, and item rows from `$_SESSION['cart']`.
  - `cartAdd`, `cartUpdate`, `cartRemove` (`POST` + valid `securityToken` via `hash_equals`): mutates `$_SESSION['cart']` via Zen Cart cart methods and returns updated JSON summary.
  - `liveSearch` (`GET` or `POST`): parameterized `$db->bindVars()` query returning up to 8 matching active products (`products_id`, `name`, `price_formatted`, `image`, `url`) with zero PII.
- `catalog/includes/classes/observers/auto.Cartzilla8Template.php`:
  - Registers the 5 custom widgets and template variants on `NOTIFY_NARVIN_PB_REGISTER_WIDGETS`.
  - Converts `zenCssButton` outputs via `NOTIFY_ZEN_CSS_BUTTON_SUBMIT` and `NOTIFY_ZEN_CSS_BUTTON_BUTTON` into Bootstrap 5.3 buttons (`<button type="submit" class="btn ...">`, `<span class="btn ...">`) without inline `onmouseover`/`onmouseout` JS handlers.
  - Conditionally enqueues Cartzilla 8 CSS, icon fonts, theme JS, and only page-relevant vendor assets via `NOTIFY_HTML_HEAD_END` / template loaders.

### 5.2 Template Directory & 100% Override Coverage (`catalog/includes/templates/cartzilla8/`)
- `template_info.php` & `template_settings.php`: Template metadata (`$template_name = 'Cartzilla 8'`), responsive grid classes, single-column layout support flags.
- `assets/`: `css/theme.min.css`, `css/theme.rtl.min.css`, `js/theme.min.js`, `fonts/`, `icons/` (`cartzilla-icons.min.css`, `cartzilla-icons.woff2`), `app-icons/`, and runtime-only vendor files (`swiper`, `glightbox`, `drift-zoom`, `simplebar`, `choices.js`, `nouislider`, `timezz`, `list.js`).
- `css/stylesheet_cartzilla8_bridge.css`: Primary color CSS custom properties, `:root` `color-scheme` + `:has(> head > meta[name="color-scheme"][content="..."])` cascade bridge, Zen Cart alerts/pagination/attribute polish.
- `jscript/jscript_cartzilla8.js`: Vanilla ES6+ controller for offcanvas cart AJAX, live search popover, quantity steppers, Drift/GLightbox/Swiper/Choices initialization, and 2-state/3-state dark-mode toggle synchronization (zero `innerHTML`/`insertAdjacentHTML`/`document.write`).
- `common/`: Complete overrides for `html_header.php`, `html_header_css_loader.php` (never loads `template_default/css/*`), `html_header_js_loader.php`, `main_template_vars.php`, `tpl_main_page.php`, `tpl_header.php`, `tpl_footer.php`, `tpl_box_default_left.php`, `tpl_box_default_right.php`, `tpl_box_default_single.php`, `tpl_box_header.php`, `tpl_columnar_display.php`, `tpl_list_box_content.php`, `tpl_tabular_display.php`.
- `partials/`: Shared helper partials to keep all ~100 overrides DRY (`page_shell_start.php`, `page_shell_end.php`, `breadcrumb.php`, `pagination.php`, `account_sidebar.php`, `checkout_steps.php`, `offcanvas_cart.php`, `offcanvas_categories.php`), plus preset partials:
  - `headers/header_{electronics,fashion,furniture,grocery}.php`
  - `footers/footer_{electronics,fashion,furniture,grocery}.php`
  - `cards/product_card_{electronics,fashion,furniture,grocery}.php`
- `templates/`: **Full override set covering every Zen Cart storefront template**:
  - **Home & Catalog:** `tpl_index_default.php`, `tpl_index_categories.php`, `tpl_index_product_list.php`, `tpl_products_all_default.php`, `tpl_products_new_default.php`, `tpl_specials_default.php`, `tpl_featured_products_default.php`, `tpl_featured_categories_default.php`, `tpl_brands_default.php`, `tpl_search_default.php`, `tpl_search_result_default.php`, `tpl_modules_product_listing.php`, `tpl_modules_category_row.php`, `tpl_modules_category_icon_display.php`, `tpl_modules_listing_display_order.php`, `tpl_modules_featured_products.php`, `tpl_modules_featured_categories.php`, `tpl_modules_specials_default.php`, `tpl_modules_whats_new.php`, `tpl_modules_upcoming_products.php`, `tpl_modules_categories_tabs.php`
  - **Product Detail & Reviews:** `tpl_product_info_display.php`, `tpl_product_info_display_details.php`, `tpl_product_info_noproduct.php`, `tpl_product_free_shipping_info_display.php`, `tpl_product_music_info_display.php`, `tpl_product_music_info_display_details.php`, `tpl_product_music_info_display_extra.php`, `tpl_document_general_info_display.php`, `tpl_document_product_info_display.php`, `tpl_modules_main_product_image.php`, `tpl_modules_additional_images.php`, `tpl_modules_attributes.php`, `tpl_modules_also_purchased_products.php`, `tpl_modules_products_quantity_discounts.php`, `tpl_modules_media_manager.php`, `tpl_products_next_previous.php`, `tpl_product_reviews_default.php`, `tpl_product_reviews_info_default.php`, `tpl_product_reviews_write_default.php`, `tpl_reviews_default.php`, `tpl_ask_a_question_default.php`
  - **Cart & Checkout:** `tpl_shopping_cart_default.php`, `tpl_modules_shipping_estimator.php`, `tpl_checkout_shipping_default.php`, `tpl_checkout_shipping_address_default.php`, `tpl_checkout_payment_default.php`, `tpl_checkout_payment_address_default.php`, `tpl_checkout_confirmation_default.php`, `tpl_ajax_checkout_confirmation_default.php`, `tpl_checkout_success_default.php`, `tpl_modules_checkout_address_book.php`, `tpl_modules_checkout_new_address.php`, `tpl_modules_order_totals.php`, `tpl_modules_downloads.php`, `tpl_modules_send_or_spend.php`, `tpl_order_status_default.php`, `tpl_payer_auth_frame_default.php`
  - **Auth & Customer Account:** `tpl_login_default.php`, `tpl_create_account_default.php`, `tpl_modules_create_account.php`, `tpl_create_account_success_default.php`, `tpl_logoff_default.php`, `tpl_password_forgotten_default.php`, `tpl_password_reset_default.php`, `tpl_account_default.php`, `tpl_account_edit_default.php`, `tpl_account_password_default.php`, `tpl_account_history_default.php`, `tpl_account_history_info_default.php`, `tpl_account_newsletters_default.php`, `tpl_account_notifications_default.php`, `tpl_address_book_default.php`, `tpl_address_book_process_default.php`, `tpl_modules_address_book_details.php`, `tpl_customers_authorization_default.php`, `tpl_time_out_default.php`
  - **Info, Gift/Coupon, System & Modals:** `tpl_contact_us_default.php`, `tpl_about_us_default.php`, `tpl_accessibility_default.php`, `tpl_conditions_default.php`, `tpl_privacy_default.php`, `tpl_shippinginfo_default.php`, `tpl_site_map_default.php`, `tpl_page_default.php`, `tpl_page_2_default.php`, `tpl_page_3_default.php`, `tpl_page_4_default.php`, `tpl_ezpages_bar_header.php`, `tpl_ezpages_bar_footer.php`, `tpl_page_not_found_default.php`, `tpl_down_for_maintenance_default.php`, `tpl_cookie_usage_default.php`, `tpl_download_time_out_default.php`, `tpl_unsubscribe_default.php`, `tpl_discount_coupon_default.php`, `tpl_gv_faq_default.php`, `tpl_gv_redeem_default.php`, `tpl_gv_send_default.php`, `tpl_info_shopping_cart_default.php`, `tpl_message_stack_default.php`, `tpl_popup_image_default.php`, `tpl_popup_image_additional_default.php`
  - **Sideboxes (`sideboxes/tpl_*.php`):** All 22 sidebox templates overridden using Cartzilla 8 accordion/card filters, sidebar menus, and offcanvas controls.
  - **Modals & Popups:** `modalboxes/tpl_image.php`, `modalboxes/tpl_image_additional.php`, `info_shopping_cart/tpl_main_page.php`, and all `popup_*/tpl_main_page.php` wrapped in clean Bootstrap 5.3 / Cartzilla 8 chrome.
  - **Page Builder Widget Overrides (`templates/pagebuilder/widgets/`):** `slider.php`, `product_grid.php`, `category_grid.php`, `banner_countdown.php`, `button.php`, plus views for the 5 `cz8_*` widgets.

---

### 5.3 Resolved Behavior & Architectural Decisions (Approved)
- **Preset-to-PageBuilder Homepage Resolution *(Approved)*:** `ScriptedInstaller` seeds reusable page templates (`cz8_home_electronics` in M1; `cz8_home_fashion_v1`, `cz8_home_fashion_v2`, `cz8_home_furniture`, `cz8_home_grocery` in M2) **and** active preset-scoped zones (`home_main_electronics`, etc., with `home_main` kept as an optional global override). `tpl_index_default.php` renders `home_main` if an admin explicitly populates it, otherwise `home_main_<active_preset>`.
- **Homepage Native Centerboxes Suppression *(Approved)*:** On `tpl_index_default.php`, when the resolved `home_main*` Page Builder zone renders non-empty HTML, Zen Cart's legacy `HEADING_TITLE`, customer greeting, `define_main_page`, and default Featured/Specials/New/Upcoming centerboxes are suppressed to prevent duplicate grids. If the zone is disabled or empty, `tpl_index_default.php` falls back gracefully to rendering those Zen Cart sections using Cartzilla 8 cards.
- **Full-Width vs Sidebar Columns *(Approved)*:** `tpl_main_page.php` enforces Cartzilla 8's responsive column discipline regardless of fresh Zen Cart's global left/right sidebox defaults:
  - **Full-width (no side columns):** Home (`index` without `cPath`), Product Info pages, Shopping Cart, Checkout steps, Auth pages, and `pb_page` landings.
  - **Filter Sidebar + Offcanvas Drawer (left column on desktop, slide-over filter drawer on `< lg`):** Category/product listing (`index` with `cPath`, `products_all`, `products_new`, `specials`, `featured_products`, `brands`, `search_result`).
  - **Dedicated Account Navigation Sidebar:** Logged-in Account pages use Cartzilla 8's `partials/account_sidebar.php` navigation column rather than generic sideboxes.
- **Non-Native Demo UI Controls & Conditional Admin Menu *(Approved)*:** Because Zen Cart 3.0 core has no Wishlist, Compare, or Store/Delivery-slot tables, header icons and product cards omit dead Wishlist, Compare, and Delivery-slot buttons, while retaining working Zen Cart actions (**AJAX Quick-Add to Cart**, **Quantity Stepper**, **Reviews link**, and read-only **Product Quick View modal** via `zcAjaxCartzilla8::quickView`). Admin **Tools → Cartzilla 8 Theme** is visible in the menu only when `cartzilla8` is active in `TABLE_TEMPLATE_SELECT`.

---

## 6. Security & Verification Plan

### Security Measures (`mandatory-secure-web-skills`)
- **XSS Prevention:** Escape every database, config, and user string with `zen_output_string_protected()` / `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`; always quote HTML attributes; construct dynamic client-side nodes (cart offcanvas rows, search suggestions) exclusively via `document.createElement()`, `textContent`, `setAttribute()`, and `replaceChildren()` (no `innerHTML`, `insertAdjacentHTML`, `document.write`, `alert()`, or `confirm()`).
- **CSRF Protection (`zcAjaxCartzilla8`):** Enforce `POST` and valid `$_SESSION['securityToken']` check (`hash_equals`) before mutating the cart (`cartAdd`, `cartUpdate`, `cartRemove`). Preserve `zen_draw_hidden_field('securityToken', ...)` in every overridden form.
- **SQL Injection & Path Traversal Defense:** Use `$db->bindVars()` exclusively for custom queries (`liveSearch`) and strict allow-lists (`ThemeConfig`) for resolving header/footer/card/widget variant partial files—never interpolate config or query values into `require` paths.
- **Zero Remote Runtime CDNs:** Bundle fonts, `cartzilla-icons`, CSS, JS, and vendor libraries locally under `assets/` with Apache directory rules already enforced by `zencart/zc_plugins/.htaccess`.

### Verification Plan
1. Static PHP syntax check (`php -l`) across every PHP file in `custom/zc_plugins/Cartzilla8Template/v0.1.0/`.
2. Dev stack validation (`make dev-up`) verifying `Cartzilla8Template` + `NarvinPageBuilder` + Zen Cart's 6 built-in plugins all appear cleanly and `git -C zencart status -sb` stays free of private files.
3. Dependency guard test in Zen Cart `PluginManager`: confirm installing/enabling `Cartzilla8Template` fails closed when `NarvinPageBuilder` is disabled, succeeds when enabled, and `NarvinPageBuilder` blocks disabling while `Cartzilla8Template` is enabled.
4. Full storefront HTTP 200 & zero `template_default/css/` leak audit across: Home, Category/Product Listing, Product Info, Search, Cart, Login/Create Account, Contact Us, Account History, Checkout pages, 404, and Page Builder Landing Pages (`main_page=pb_page`).
5. Browser/security checks: CSRF rejection on `zcAjaxCartzilla8` mutating actions without token, SQLi payload check on `liveSearch`, static grep confirming zero `innerHTML`/`insertAdjacentHTML`/`document.write`, and production verification (`make prod-build`, `tests/test_compose_config.sh`, `tests/test_zencart_image.sh`).

---

## 7. What's Left to the Builder

- Exact helper factoring of shared wrappers (`partials/page_shell_start.php`, `partials/account_sidebar.php`, `partials/checkout_steps.php`) to keep all ~100 overrides clean and non-repetitive.
- Exact Bootstrap 5.3 markup layout details on minor utility/legal/GV pages (`gv_faq`, `unsubscribe`, `cookie_usage`, `accessibility`, `shippinginfo`) consistent with the shared Cartzilla 8 shell.
- Exact visual demo copy/SVG placeholders for the 5 seeded `cz8_home_*` Page Builder presets until replaced with real catalog items.
