# Design Spec — `NarvinMenus` (`v0.1.0`) & `Cartzilla8Template` Header/Footer Integration

**Date:** 2026-11-27
**Status:** Draft (Pending Builder Check & User Approval)
**Scope:** New standalone plugin `custom/zc_plugins/NarvinMenus/v0.1.0/` + integration into `custom/zc_plugins/Cartzilla8Template/v0.1.0/` + Docker dev bind mount in `compose.dev.yaml` + slot registration in `custom/.agents/skills/narvin-storefront-contracts/references/slots.md`.

---

## 1. Intent & Why

Currently, `Cartzilla8Template` hardcodes both its main navigation links (`Home`, `New Arrivals`, `Specials`, `Featured`, `All Products`, `Contact Us`) and its left "Categories" dropdown inside `partials/headers/header_electronics.php`, and hardcodes its 3 footer link columns (`Shop`, `Account`, `Information`) inside `partials/footers/footer_electronics.php`. There is no admin UI to edit navigation, reorder items, nest menus, mix Zen Cart pages/categories/PageBuilder landings/external URLs, or reuse menus across templates or content areas.

`NarvinMenus` solves this as a **standalone, template-agnostic Zen Cart 3.0 plugin** (`custom/zc_plugins/NarvinMenus/v0.1.0/`) so that:
- Store navigation lives independently of any single template (`Cartzilla8Template` now, and all future templates).
- Two protected system menus (`header` and `footer`) power template headers and footers automatically out of the box, while admins can create unlimited custom menus with slugs (`personalizado-1`, etc.).
- Menus can be rendered anywhere: via canonical `NOTIFY_NARVIN_MENU_RENDER` slots in template partials, via a `narvin_menu` widget in `NarvinPageBuilder`, and via `[menu:<slug>]` shortcodes inside `NarvinPageBuilder` text/HTML, Zen Cart banners, EZ-Pages, and Define Pages.
- Every template renders menus with its own markup and visual layouts (e.g., Cartzilla 8 Electronics left `categories_mega` flyout, top `navbar` dropdown/megamenu, or responsive accordion `footer_columns`) while `NarvinMenus` ships neutral, `--narvin-*`-tokenized fallback views.

---

## 2. Goals, Non-Goals & Anti-Goals

### Goals
1. **Standalone encapsulated plugin** under `custom/zc_plugins/NarvinMenus/v0.1.0/` following `versioning-zc-plugins` (`v0.1.0` pre-1.0) and `narvin-storefront-contracts`, with zero changes to `zencart/`.
2. **System + custom menus:** Two seeded, slug-protected system menus (`header`, `footer`) plus unlimited custom menus with unique validated slugs (`^[a-z0-9][a-z0-9_-]{0,63}$`).
3. **Hierarchical tree & dynamic category expansion:**
   - Manual nesting up to `MAX_DEPTH = 4` (with `MAX_ITEMS_PER_MENU = 200`).
   - Category nodes support single category, multiple selected categories, or all active root categories (`categories`), with `include_subcategories` toggle and `max_depth` (`1..3`) so subtrees expand dynamically from live catalog state without N+1 queries.
   - Multi-language item labels (`narvin_menu_item_descriptions`), automatically falling back to the translated Zen Cart category name when a `category` item's label is left blank (or using the configured store default language when a secondary language translation is absent).
4. **Six target types:**
   - `zc_page`: Zen Cart storefront pages (`index`, `products_new`, `specials`, `featured_products`, `products_all`, `contact_us`, `account`, `shopping_cart`, `login`, `search`, `brands`, `featured_categories`, `shippinginfo`, `privacy`, `conditions`, `site_map`, or custom `FILENAME_*` page key + optional query params).
   - `ezpage`: Zen Cart EZ-Page by `pages_id` (resolved cleanly via `zen_href_link(FILENAME_EZPAGES, 'id=...')` / core `alt_url` rules without double-encoding or core `" target="_blank"` suffix corruption).
   - `pb_page`: `NarvinPageBuilder` landing page by `slug` (`zen_href_link('pb_page', 'slug=...')`), detected dynamically if `TABLE_NARVIN_PB_LAYOUTS` exists (no hard dependency on `NarvinPageBuilder`).
   - `category`: Single category, selected list of category IDs, or all root categories, with optional automatic subcategory tree expansion and optional category thumbnails.
   - `url`: Internal relative path or external `http://` / `https://` / `mailto:` / `tel:` / `#anchor` URL (rejecting `javascript:`, `data:`, `vbscript:`), with `open_new_tab` option (`rel="noopener noreferrer" target="_blank"`).
   - `heading`: Non-linked group/section header (used for L1 footer column titles such as `Company` / `Shop` / `Account` / `Information`, or megamenu column headers).
5. **Visibility rules per item:** `all`, `guest`, or `logged_in` (so footer `Account` links show `Sign in` to guests and `Account` / `Order history` to logged-in non-guest-checkout customers).
6. **Two-tier layout system + template overrides:**
   - **Menu-level layout** (default on the menu record, overridable per render call/shortcode/widget): `navbar`, `footer_columns`, `list`, `inline`, plus any layout registered by templates via `NOTIFY_NARVIN_MENUS_REGISTER_LAYOUTS`.
   - **Item-level layout** (primarily on L1 items inside `navbar`): `auto`, `link`, `dropdown`, `megamenu`, `categories_mega`. In Cartzilla 8 Electronics, the left "Categories" button is a first-class L1 item inside the `header` menu configured with `item_layout = 'categories_mega'`.
7. **Three rendering channels:**
   - `NOTIFY_NARVIN_MENU_RENDER` slot in templates (`Cartzilla8Template` header & footer).
   - Optional `narvin_menu` widget registered into `NarvinPageBuilder` via `NOTIFY_NARVIN_PB_REGISTER_WIDGETS`.
   - Storefront HTML-aware shortcode expander supporting `[menu:<slug>]` and `[menu:<slug> layout="<layout>"]` anywhere inside `<body>` (Zen Cart banners, `NarvinPageBuilder` text/HTML widgets, EZ-Pages, Define Pages).
8. **Graceful standalone fallback:** If `NarvinMenus` is disabled or uninstalled, `Cartzilla8Template` falls back cleanly without errors or broken navigation.

### Non-Goals
- No drag-and-drop rich promo-card editor inside category flyout panels in `v0.1.0` (that belongs to a future enhancement or PageBuilder slot if desired).
- No core `zencart/` modifications (including `banner.php`, `application_top.php`, or `defined_paths.php`).
- No replacement of header utility controls (live search, theme switcher, account icon, cart offcanvas, language/currency switchers) or footer outer Brand/Contact block and copyright/IP bar; those remain owned by the template's fixed chrome.
- No per-menu-item ACL roles beyond `all | guest | logged_in`.

### Anti-Goals
- **No `class_exists(...)` coupling** inside `Cartzilla8Template` to call `NarvinMenus` classes directly; templates communicate strictly through `NOTIFY_NARVIN_MENU_RENDER` and overridable view partials.
- **No `--bs-*`, `--cz-*`, `btn-icon`, or `ci-*`/`bi-*`/`fa-*` classes** inside `NarvinMenus` default views or neutral CSS.
- **No corrupting HTML attributes, `<script>`, `<style>`, `<textarea>`, `<input>`, `<pre>`, or `<code>` tags** during `[menu:...]` shortcode expansion (critical so Admin or storefront forms/scripts containing literal `[menu:` text are never broken).
- **No N+1 SQL queries** per menu item when resolving categories, EZ-Pages, or PB landings.

---

## 3. Constraints

- **Repository Boundaries:** `NarvinMenus` lives under `custom/zc_plugins/NarvinMenus/v0.1.0/` (tracked in `NilEsteveSerra/plugins-zencart`). `compose.dev.yaml` must add an individual volume mount (`./custom/zc_plugins/NarvinMenus:/var/www/html/zc_plugins/NarvinMenus`). `zencart/` must remain untouched (`git -C zencart status -sb` clean).
- **Versioning (`versioning-zc-plugins`):** New plugin starts at `v0.1.0` (`'changelog' => ''` in `manifest.php`, `CHANGELOG.md` maintained with `## [Unreleased]`). `Cartzilla8Template` is currently `v0.1.0` (`< 1.0.0`), so its integration edits are also made in place under `v0.1.0/` and recorded in `Cartzilla8Template/CHANGELOG.md` under `## [Unreleased]`.
- **Storefront Contracts (`narvin-storefront-contracts`):**
  - Default plugin views live in `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/menus/tpl_narvin_menus_<layout>.php`, resolved via `$template->get_template_dir(...)` (and `TemplateResolver` inheritance chain).
  - Default plugin CSS uses only `--narvin-*` tokens with safe fallbacks, `.narvin-menus-*` classes, inline `<svg>` icons, and `data-narvin-menus-*` JS hooks.
  - Canonical slot `NOTIFY_NARVIN_MENU_RENDER` must be registered in `custom/.agents/skills/narvin-storefront-contracts/references/slots.md`.
- **Zen Cart 3.0 & Security Standards:** PSR-12, `TABLE_*` / `FILENAME_*` constants, `$db->bindVars()` / `zen_db_perform()`, `zen_output_string_protected()` on output, `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)` for `zen_href_link()` URLs, Admin RBAC + CSRF (`zen_request_has_valid_csrf_token()`) in `zcAjaxNarvinMenus` and `admin/narvin_menus.php`, scoped `AdminRequestSanitizer` (`NULL_ACTION` only for `nm_tree_json` on POST `['ajax', 'narvin_menus']`), zero `innerHTML` / `insertAdjacentHTML` / `alert()` / `confirm()` in JS.

---

## 4. Approaches Considered

| Approach | Summary | Trade-offs | Decision |
|---|---|---|---|
| **1. Standalone `NarvinMenus` + `NOTIFY_NARVIN_MENU_RENDER` + Template Partials + Safe Storefront Shortcode Expander** | Independent plugin owns DB tables, tree builder, Admin UI, PB widget, and safe HTML-aware `[menu:...]` expander between `NOTIFY_PAGE_BODY_BEGIN` and `NOTIFY_FOOTER_END`. Templates emit `NOTIFY_NARVIN_MENU_RENDER` slots and override `tpl_narvin_menus_<layout>.php`. | Small catalog-only `ob_start()` pass when active (short-circuits immediately via `str_contains($html, '[menu:')` if unused); requires careful HTML tokenizer to skip scripts/inputs/attributes. Zero `zencart/` core edits; banners, EZ-Pages, Define Pages, and PageBuilder text all work automatically in every future template. | **Selected** |
| **2. Explicit `NOTIFY_NARVIN_FILTER_HTML` wrappers only (no body buffer)** | Same plugin, but templates/widgets must explicitly call a filter notifier around `zen_display_banner()`, `TextWidget`, `HtmlWidget`, EZ-Pages, etc. | Avoids body buffer, but forces every future template to remember wrapping all 5+ banner positions and leaves EZ-Pages/Define Pages unsupported unless wrapped in every template override. | Rejected |
| **3. Embed menus inside `NarvinPageBuilder` or `Cartzilla8Template`** | Add menu tables to `NarvinPageBuilder` or keep menus inside `Cartzilla8Template`. | Couples site navigation to PageBuilder or to one template, violating Narvin's template-independent functional plugin architecture. | Rejected |

---

## 5. Detailed Design

### 5.1 Plugin Identity & File Layout

- **Plugin key:** `NarvinMenus` (`v0.1.0`)
- **Path:** `custom/zc_plugins/NarvinMenus/v0.1.0/`
- **Core plugin files:**
  - `manifest.php` (`pluginVersion => 'v0.1.0'`, `pluginGroups => ['Tools']`, `zcVersions => ['v300']`, `changelog => ''`)
  - `database_tables.php`
  - `filenames.php` (`FILENAME_NARVIN_MENUS` = `'narvin_menus'`)
  - `Installer/ScriptedInstaller.php` + `Installer/languages/{english,spanish}/main.php`
  - `admin/narvin_menus.php`
  - `admin/includes/extra_datafiles/narvin_menus_sanitizer.php`
  - `admin/includes/languages/{english,spanish}/{lang.narvin_menus.php,extra_definitions/lang.narvin_menus.php}`
  - `admin/includes/{css,javascript}/narvin_menus.{css,js}`
  - `catalog/includes/classes/Database/MenuRepository.php`
  - `catalog/includes/classes/Schema/MenuSanitizer.php`
  - `catalog/includes/classes/Resolver/MenuTreeResolver.php`
  - `catalog/includes/classes/Renderer/MenuRenderer.php`
  - `catalog/includes/classes/Renderer/LayoutRegistry.php`
  - `catalog/includes/classes/Renderer/ShortcodeExpander.php`
  - `catalog/includes/classes/Widgets/MenuWidget.php` (registered conditionally when `NarvinPageBuilder` fires `NOTIFY_NARVIN_PB_REGISTER_WIDGETS`)
  - `catalog/includes/classes/ajax/zcAjaxNarvinMenus.php`
  - `catalog/includes/classes/observers/auto.NarvinMenus.php`
  - `catalog/includes/languages/{english,spanish}/extra_definitions/lang.narvin_menus.php`
  - `catalog/includes/templates/default/css/narvin_menus.css`
  - `catalog/includes/templates/default/jscript/narvin_menus.js`
  - `catalog/includes/templates/default/templates/menus/tpl_narvin_menus_{navbar,footer_columns,list,inline}.php`
  - `catalog/includes/templates/default/templates/pagebuilder/widgets/narvin_menu.php`

### 5.2 Database Schema (`database_tables.php`)

1. **`TABLE_NARVIN_MENUS`** (`DB_PREFIX . 'narvin_menus'`):
   - `menu_id` `INT UNSIGNED NOT NULL AUTO_INCREMENT` (PK)
   - `slug` `VARCHAR(64) NOT NULL` (`UNIQUE KEY uq_nm_slug`)
   - `title` `VARCHAR(191) NOT NULL`
   - `default_layout` `VARCHAR(64) NOT NULL DEFAULT 'list'`
   - `is_system` `TINYINT(1) NOT NULL DEFAULT 0` (`1` for `header` and `footer`; blocks slug rename and menu deletion)
   - `status` `TINYINT(1) NOT NULL DEFAULT 1`
   - `created_at` `DATETIME NOT NULL`
   - `updated_at` `DATETIME NOT NULL`
   - `KEY idx_nm_status (status)`

2. **`TABLE_NARVIN_MENU_ITEMS`** (`DB_PREFIX . 'narvin_menu_items'`):
   - `item_id` `INT UNSIGNED NOT NULL AUTO_INCREMENT` (PK)
   - `menu_id` `INT UNSIGNED NOT NULL`
   - `parent_id` `INT UNSIGNED NOT NULL DEFAULT 0` (`0` = top-level L1)
   - `sort_order` `INT NOT NULL DEFAULT 0`
   - `target_type` `ENUM('zc_page','ezpage','pb_page','category','url','heading') NOT NULL DEFAULT 'url'`
   - `target_value` `VARCHAR(512) NOT NULL DEFAULT ''`
   - `item_layout` `VARCHAR(64) NOT NULL DEFAULT 'auto'`
   - `visibility` `ENUM('all','guest','logged_in') NOT NULL DEFAULT 'all'`
   - `config_json` `TEXT NOT NULL` (JSON object of sanitized item options)
   - `status` `TINYINT(1) NOT NULL DEFAULT 1`
   - `KEY idx_nmi_menu_parent_sort (menu_id, parent_id, sort_order)`
   - `KEY idx_nmi_menu_status (menu_id, status)`

3. **`TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS`** (`DB_PREFIX . 'narvin_menu_item_descriptions'`):
   - `item_id` `INT UNSIGNED NOT NULL`
   - `language_id` `INT NOT NULL`
   - `label` `VARCHAR(191) NOT NULL DEFAULT ''`
   - `badge_text` `VARCHAR(64) NOT NULL DEFAULT ''` (reserved for optional short tag/badge if rendered by template)
   - `PRIMARY KEY (item_id, language_id)`

### 5.3 Target Types, `config_json` & Dynamic Category Expansion

`MenuSanitizer` validates every item against strict allow-lists before DB persistence:

| `target_type` | `target_value` format | Supported `config_json` keys | URL / Node Resolution |
|---|---|---|---|
| `zc_page` | Page key (`^[a-z0-9_]{1,64}$`, e.g., `index`, `products_new`, `specials`, `featured_products`, `products_all`, `contact_us`, `account`, `shopping_cart`, `login`, `search`, `brands`, `featured_categories`, `shippinginfo`, `privacy`, `conditions`, `site_map`) | `query_params` (`string`, sanitized query string without leading `?`/`&`), `connection` (`NONSSL`\|`SSL`), `icon`, `open_new_tab`, `css_class` | `zen_href_link($targetValue, $queryParams, $connection)` |
| `ezpage` | Positive integer string (`pages_id`) | `icon`, `open_new_tab`, `css_class` | Batch-fetched from `TABLE_EZPAGES` + `TABLE_EZPAGES_CONTENT`; respects `alt_url` / `alt_url_external` / `page_open_new_window` or `zen_href_link(FILENAME_EZPAGES, 'id=' . $id . ($chapter > 0 ? '&chapter=' . $chapter : ''))` |
| `pb_page` | Landing slug (`^[a-z0-9][a-z0-9_-]{0,119}$`) | `icon`, `open_new_tab`, `css_class` | `zen_href_link('pb_page', 'slug=' . $slug)` (renders inactive/empty if `TABLE_NARVIN_PB_LAYOUTS` unavailable or landing missing/disabled) |
| `category` | `'all'` (all active root categories), single int `'12'`, or comma-separated IDs `'12,15,22'` | `include_subcategories` (`bool`), `max_depth` (`int 1..3`, default `2`), `show_images` (`bool`, default `true`), `max_items` (`int 0..50`, `0` = unlimited), `icon`, `open_new_tab`, `css_class` | Single bound query loads all active categories + descriptions for `$languageId` once per request (`static` cache in `MenuTreeResolver`), builds parent/child map + `cPath` chains (`1`, `1_12`, `1_12_34`), and expands either:<br>• **Single category with blank label & `include_subcategories=false`**: resolves as one node using the translated category name.<br>• **Single category with explicit label (or `categories_mega` wrapper) + `include_subcategories=true`**: keeps wrapper node (linking to category or `#`) and populates `children` with its subcategory tree up to `max_depth`.<br>• **`target_value = 'all'` or multi-ID (`12,15`)**: expands each selected root/category into sibling nodes (with their subcategories nested under each if `include_subcategories=true`); if wrapped inside an L1 item such as `Categories` (`item_layout = 'categories_mega'`), those categories become the L2 entries inside the `Categories` drawer/dropdown. |
| `url` | Relative `/...`, `index.php?...`, `#...`, or `http://` / `https://` / `mailto:` / `tel:` (blocks `javascript:`, `data:`, `vbscript:`) | `icon`, `open_new_tab` (`bool`), `css_class` | Emitted verbatim after scheme validation & HTML escaping |
| `heading` | Empty | `icon`, `css_class`, `columns` (`int 1..4` hint for megamenu) | Non-link section/column heading (`<span>` / `<h6/>` / `<button>` in accordion) |

**Language & Active-State Rules (`MenuTreeResolver`):**
- Labels resolve in order: current session `language_id` -> store default language (`DEFAULT_LANGUAGE`) -> translated category/EZ-Page/PB title -> `target_value` fallback.
- Visibility filter evaluates `zen_is_logged_in() && !zen_in_guest_checkout()`: `guest` items show only when not logged in; `logged_in` items show only when logged in.
- Active state (`is_active` / `is_active_branch`): computed against `$current_page_base`, `$_GET['cPath']` (prefix/exact match on category leaf or ancestor), `$_GET['id']` (EZ-Page), and `$_GET['slug']` (`pb_page`), and propagated up to parent items (`is_active_branch = true`).
- `css_class` sanitized to `^[a-zA-Z0-9 _-]{0,100}$`; `icon` sanitized to `^[a-z0-9_-]{0,40}$` (neutral semantic icon key, e.g. `grid`, `computer`, `smartphone`, `tv`, `headphones`, `camera`, `gamepad`, `watch`, `speaker`, `home`, `zap`, `tag`).

### 5.4 Two-Tier Layout System & Template Override Contract

1. **Built-in Menu Layouts (Tier 1 — Menu / Render Zone):**
   - `navbar`: Horizontal navigation bar with L1 items, dropdowns, megamenus, and `categories_mega` items.
   - `footer_columns`: L1 `heading` (or link) items rendered as titled columns with L2 `ul > li` links beneath each column.
   - `list`: Vertical `ul > li` nested list (ideal for sidebars, banners, or PageBuilder content blocks).
   - `inline`: Horizontal compact link strip with optional separator (ideal for utility bars, sub-footers, or horizontal banners).

2. **Built-in Item Layouts (Tier 2 — Primarily L1 Items inside `navbar`):**
   - `auto`: `link` if no children, `dropdown` if children exist.
   - `link`: Single top-level link (ignores child dropdown rendering).
   - `dropdown`: Classic nested dropdown (`dropdown-menu` + `dropend` submenus in Cartzilla 8).
   - `megamenu`: Multi-column panel where L2 children render as column headers (`h6`) and L3 grandchildren as vertical `ul > li` links inside each column.
   - `categories_mega`: Trigger button + category flyout panel (e.g., Cartzilla 8 Electronics left `Categories` button: L2 categories appear in the vertical rail with icon/thumbnail and hover flyout panel showing L3 sub-headers + L4 links; on `< lg` screens opens collapsible/offcanvas list).

3. **Extensibility (`LayoutRegistry`):**
   - On first resolve, `LayoutRegistry` registers the 4 menu layouts and 5 item layouts above, then dispatches:
     ```php
     $GLOBALS['zco_notifier']->notify(
         'NOTIFY_NARVIN_MENUS_REGISTER_LAYOUTS',
         $this,
         $registryRef
     );
     ```
   - Templates or third-party plugins can call `$registry->registerMenuLayout($key, $label, $owner)` and `$registry->registerItemLayout($key, $label, $owner)` (key pattern `^[a-z0-9_-]{1,64}$`) so client-specific layouts (e.g., `footer_minimal`, `mega_with_icons`) appear automatically in the Admin Narvin Menus dropdowns and PageBuilder `narvin_menu` widget.

4. **View Partial Resolution Order (`MenuRenderer`):**
   - Requested layout slug is sanitized; if not registered in `LayoutRegistry` or no partial file exists, falls back to `'list'`.
   - Resolution order for `tpl_narvin_menus_<layout>.php`:
     1. `TemplateResolver::getTemplateInheritanceChain($activeTemplate)` checking `<templatePath>/templates/menus/tpl_narvin_menus_<layout>.php`.
     2. Active template `DIR_FS_CATALOG . DIR_WS_TEMPLATE . 'templates/menus/tpl_narvin_menus_<layout>.php'`.
     3. Plugin fallback: `NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/menus/tpl_narvin_menus_<layout>.php`.
   - Every view partial receives a clean immutable view array `$narvinMenu` (`menu`, `layout`, `area`, `items`, `current_page_base`).

### 5.5 Rendering Channels & Storefront Shortcode Safety

1. **Canonical Storefront Slot (`NOTIFY_NARVIN_MENU_RENDER`):**
   - Registered in `custom/.agents/skills/narvin-storefront-contracts/references/slots.md`:
     - **Storefront Location:** Header navigation, footer link columns, or any template menu slot.
     - **Required `$context` Keys:** `['slug' => string, 'layout' => string, 'area' => string, 'current_page_base' => string]` (`layout` should be `''` when the slot wants to honor the menu's Admin-configured `default_layout`, or a non-empty layout key to force a specific layout; optional `'fallback_layout' => string` may be supplied).
     - **Payload:** `$slotItems['narvin_menus'] = string` HTML.
   - **Plugin-Active vs Plugin-Absent Signal *(Designer Call)*:** When `NarvinMenus` handles `NOTIFY_NARVIN_MENU_RENDER` and the requested `slug` exists in `narvin_menus` (even if `status = 0` or all items are inactive/hidden for the current visitor), `auto.NarvinMenus.php` still sets `$slotItems['narvin_menus'] = ''`. Thus:
     - `$slotItems === []` means `NarvinMenus` is **disabled or not installed** → template may render its standalone fallback.
     - `array_key_exists('narvin_menus', $slotItems)` with `''` means `NarvinMenus` is **active** and the admin intentionally disabled/emptied that menu → template renders no menu links (does **not** revert to hardcoded fallback links).
   - Observer `auto.NarvinMenus.php` attaches `NOTIFY_NARVIN_MENU_RENDER`, resolves `'layout'` (`$context['layout'] !== '' ? $context['layout'] : $menu['default_layout']`), and writes `$slotItems['narvin_menus']`.

2. **`NarvinPageBuilder` Optional Widget (`narvin_menu`):**
   - `auto.NarvinMenus.php` attaches `NOTIFY_NARVIN_PB_REGISTER_WIDGETS` (if `NarvinPageBuilder` is active, it calls this; if `NarvinPageBuilder` is absent, zero error and zero dependency).
   - `MenuWidget` implements `WidgetInterface` (loaded only when `WidgetInterface` exists) with settings:
     - `menu_slug` (select populated from `MenuRepository::getAllActive()`)
     - `layout` (select: `''` = Menu Default, or any registered menu layout from `LayoutRegistry`)
     - `css_class` (optional wrapper class)
   - View partial `templates/default/templates/pagebuilder/widgets/narvin_menu.php` renders via `MenuRenderer` (overridable by templates under `templates/pagebuilder/widgets/narvin_menu.php`).

3. **HTML-Aware Storefront Shortcode Expander (`ShortcodeExpander`):**
   - **Syntax:** `[menu:<slug>]` or `[menu:<slug> layout="<layout>"]` (slug `^[a-z0-9][a-z0-9_-]{0,63}$`, optional layout `^[a-z0-9_-]{1,64}$`; attribute quotes optional `"..."` or `'...'`). Unknown/inactive menu slugs render `''` cleanly without leaking raw `[menu:...]` tags to visitors.
   - **Lifecycle (Catalog only, `!IS_ADMIN_FLAG`):**
     - `auto.NarvinMenus.php` attaches `NOTIFY_PAGE_BODY_BEGIN` (calls `ob_start()` and records `$this->bufferActive = true`) and `NOTIFY_FOOTER_END` (calls `ob_get_clean()` and outputs `ShortcodeExpander::expand($html, ...)`). Also registers a PHP shutdown safety flush/cleanup or `ob_get_level()` check so fatal/redirect edge cases never corrupt output.
     - Additionally, `auto.NarvinMenus.php` skips buffering on AJAX/binary/non-HTML requests (`defined('IS_AJAX_REQUEST') && IS_AJAX_REQUEST`).
   - **Fast-path & HTML-safe tokenizer:**
     - If `!str_contains($html, '[menu:')`, returns `$html` immediately in $O(1)$ without scanning.
     - Otherwise, tokenizes HTML cleanly into tags/comments/text:
       - **Never expands inside** `<script>...</script>`, `<style>...</style>`, `<textarea>...</textarea>`, `<pre>...</pre>`, `<code>...</code>`, HTML comments `<!--...-->`, or inside any HTML tag's `<...>` attributes (such as `<input value="[menu:foo]">`, `title="..."`, `href="..."`).
       - **Expands only in text nodes** outside those skip contexts.
   - **Recursion guard:** Maintains an active render stack (`$activeSlugs`) and `MAX_RECURSION_DEPTH = 2` so even if a menu item/HTML block somehow references itself, expansion terminates safely.

### 5.6 Default Seeding on Install (`ScriptedInstaller`)

When `NarvinMenus` is installed:
1. Creates `narvin_menus`, `narvin_menu_items`, `narvin_menu_item_descriptions`.
2. Seeds **`header`** (`is_system = 1`, `default_layout = 'navbar'`, `status = 1`):
   - **Item 1:** `Categories` / `Categorías` (`target_type = 'category'`, `target_value = 'all'`, `item_layout = 'categories_mega'`, `config_json = {"include_subcategories":true,"max_depth":3,"show_images":true,"icon":"grid"}`)
   - **Item 2:** `Home` / `Inicio` (`target_type = 'zc_page'`, `target_value = 'index'`, `item_layout = 'link'`)
   - **Item 3:** `New Arrivals` / `Novedades` (`target_type = 'zc_page'`, `target_value = 'products_new'`, `item_layout = 'link'`)
   - **Item 4:** `Specials` / `Ofertas` (`target_type = 'zc_page'`, `target_value = 'specials'`, `item_layout = 'link'`)
   - **Item 5:** `Featured` / `Destacados` (`target_type = 'zc_page'`, `target_value = 'featured_products'`, `item_layout = 'link'`)
   - **Item 6:** `All Products` / `Todos los productos` (`target_type = 'zc_page'`, `target_value = 'products_all'`, `item_layout = 'link'`)
   - **Item 7:** `Contact Us` / `Contacto` (`target_type = 'zc_page'`, `target_value = 'contact_us'`, `item_layout = 'link'`, `config_json = {"connection":"SSL"}`)
3. Seeds **`footer`** (`is_system = 1`, `default_layout = 'footer_columns'`, `status = 1`) matching Cartzilla 8's 3-column footer:
   - **Column 1 (L1 `heading`):** `Shop` / `Tienda`
     - L2: `New Arrivals` (`zc_page: products_new`), `Specials` (`zc_page: specials`), `Featured` (`zc_page: featured_products`), `All Products` (`zc_page: products_all`), plus `Categories` (`category: all`, `include_subcategories: false`, `max_items: 2`)
   - **Column 2 (L1 `heading`):** `Account` / `Cuenta`
     - L2: `My Account` (`zc_page: account`, `visibility: logged_in`), `Order History` (`zc_page: account_history`, `visibility: logged_in`), `Sign In` (`zc_page: login`, `visibility: guest`), `View Cart` (`zc_page: shopping_cart`), `Checkout` (`zc_page: checkout_shipping`, `connection: SSL`)
   - **Column 3 (L1 `heading`):** `Information` / `Información`
     - L2: `Shipping & Returns` (`zc_page: shippinginfo`), `Privacy Notice` (`zc_page: privacy`), `Conditions of Use` (`zc_page: conditions`), `Site Map` (`zc_page: site_map`)
4. Seeding is idempotent (inserts only if `header`/`footer` slugs do not exist; supports all installed languages in `TABLE_LANGUAGES`, mapping `es` code to Spanish strings and other languages to English defaults).
5. `preUninstall()` returns a warning about dropping menu tables/data; `executeUninstall()` deregisters `toolsNarvinMenus` and drops the 3 tables.

### 5.7 `Cartzilla8Template` Integration

1. **Menu View Overrides under `Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/menus/`:**
   - `tpl_narvin_menus_navbar.php`:
     - Renders `categories_mega` items using Cartzilla 8's Electronics left Categories trigger (`dropdown` desktop hover/click + `offcanvas` `#cz8CategoriesOffcanvas` or responsive collapse `< lg`) showing category icons/thumbnails and nested subcategory flyout columns.
     - Renders horizontal `<ul class="navbar-nav flex-lg-row gap-lg-1 me-lg-auto">` for standard `link`, `dropdown` (nested `dropend`), and `megamenu` (multi-column `dropdown-menu rounded-4 p-4` matching Cartzilla 8's `Shop` megamenu pattern).
     - Marks `active` / `aria-current="page"` on active items/branches.
   - `tpl_narvin_menus_footer_columns.php`:
     - Renders Cartzilla 8's responsive `#footerLinks` accordion (`< sm` collapsible headers, `>= sm` multi-column grid `row row-cols-1 row-cols-sm-<N>` dynamically sized from visible column count `1..4`) where each L1 item (`heading` or `link`) is the column title and L2/L3 descendants render as `<ul class="nav flex-column gap-2 pt-sm-3 pb-3 mt-n1 mb-1">` links with `animate-underline`.
   - `tpl_narvin_menus_list.php`: Bootstrap 5 `<ul class="nav flex-column ...">` nested list suitable for sideboxes, banners, and PageBuilder blocks.
   - `tpl_narvin_menus_inline.php`: Bootstrap 5 horizontal `<ul class="nav flex-wrap align-items-center gap-2 ...">` suitable for utility bars, banners, and sub-footer links.
2. **Header Partial (`partials/headers/header_electronics.php`):**
   - Inside `<div class="navbar-nav align-items-lg-center w-100">`, fires `NOTIFY_NARVIN_MENU_RENDER` with `['slug' => 'header', 'layout' => '', 'area' => 'header_main', 'current_page_base' => $cz8CurrentPage]` *(Designer Call: passes `'layout' => ''` so the Admin-configured `default_layout` on `header`—seeded as `'navbar'`—always takes effect if changed to a custom template layout)*.
   - If `$slotItems !== []` (either non-empty HTML or `'narvin_menus' => ''` signaling an active `NarvinMenus` plugin with disabled/empty `header`), echoes `implode("\n", array_filter($slotItems, static fn (string $v): bool => $v !== ''))` (replacing the hardcoded Categories dropdown and `Home..Contact Us` `<ul>`, while keeping Language & Currency switchers right after).
   - Only when `$slotItems === []` (`NarvinMenus` absent/disabled) does it retain the existing hardcoded Categories + default nav fallback so the storefront never loses navigation.
3. **Footer Partial (`partials/footers/footer_electronics.php`):**
   - Keeps the fixed outer Cartzilla 8 chrome: left Brand/Contact column (`col-lg-4` / `col-md-4`) and bottom copyright + `SHOW_FOOTER_IP` bar, plus `NOTIFY_NARVIN_FOOTER_EXTRAS` slot if present.
   - Right link area (`col-lg-8` / `col-md-8`) fires `NOTIFY_NARVIN_MENU_RENDER` with `['slug' => 'footer', 'layout' => '', 'area' => 'footer_main', 'current_page_base' => $cz8CurrentPage]` *(Designer Call: passes `'layout' => ''` so switching `footer`'s `default_layout` in Admin from `footer_columns` to `list`, `inline`, or a client-specific layout works without template edits)*.
   - Renders `implode(...)` when `$slotItems !== []`; falls back to the existing 3 static columns (`Shop`, `Account`, `Information`) only when `$slotItems === []`.
4. **Navbar Sticky / Overflow Polish:**
   - Ensure `header_electronics.php` and `offcanvas_categories.php` work seamlessly whether `categories_mega` is present inside the `header` menu or triggered on `< lg` viewports (avoiding duplicate category queries when `NarvinMenus` handles it).

### 5.8 Admin UI (`admin/narvin_menus.php`) & Security Controls

- **Admin Navigation:** Registered under **Tools → Narvin Menus** (`toolsNarvinMenus`), bilingual EN/ES.
- **Layout:** Two-pane workspace:
  - **Left Pane (Menus):** Lists system menus (`header`, `footer` with "System" badge; slug read-only, delete disabled) and custom menus. Actions: "+ New Menu" (`<dialog>` modal for title, validated slug, default layout, status), edit settings, toggle status, delete custom menu (`<dialog>` confirmation), and a one-click copy pill showing `[menu:<slug>]` (plus `[menu:<slug> layout="list"]` hint).
  - **Right Pane (Tree Editor):**
    - Displays the hierarchical item tree for the selected menu with level indentation, target badge (`Page`, `Category`, `EZ-Page`, `PB Page`, `URL`, `Heading`), layout badge (`auto`, `categories_mega`, `megamenu`, `dropdown`, `link`), visibility badge, status toggle, reorder/indent controls (Up / Down / Indent / Outdent / Drag-and-Drop), Edit button, and Delete confirmation `<dialog>`.
    - **Item Inspector / Modal (`<dialog>`):**
      - Multi-language label tabs (populated from installed Zen Cart languages).
      - `target_type` selector that switches the target picker dynamically:
        - `zc_page`: searchable/grouped select of core Zen Cart pages + optional query params + SSL toggle.
        - `ezpage`: select of active EZ-Pages from `TABLE_EZPAGES`.
        - `pb_page`: select of active `NarvinPageBuilder` landings (shown when `TABLE_NARVIN_PB_LAYOUTS` exists).
        - `category`: mode selector (`all` root categories | single category picker | multi-category checklist), `include_subcategories` checkbox, `max_depth` (`1..3`), `show_images` checkbox, `max_items`.
        - `url`: URL input + `open_new_tab` checkbox.
        - `heading`: label-only section/column heading.
      - `item_layout` selector (`auto`, `link`, `dropdown`, `megamenu`, `categories_mega`, plus any template-registered item layouts).
      - `visibility` selector (`all`, `guest`, `logged_in`), neutral `icon` selector, optional `css_class`.
- **Security Controls:**
  - `zcAjaxNarvinMenus.php` enforces `IS_ADMIN_FLAG`, active `admin_id`, `zen_is_superuser() || check_page(FILENAME_NARVIN_MENUS, [])`, `POST`, and `zen_request_has_valid_csrf_token()` in `assertAdminAuthorized()` on every action (`saveMenu`, `deleteMenu`, `saveTree`, `getMenu`).
  - `admin/includes/extra_datafiles/narvin_menus_sanitizer.php` registers `AdminRequestSanitizer` `NULL_ACTION` strictly for `nm_tree_json` on `POST` to `pages => ['ajax', 'narvin_menus']`; `MenuSanitizer` parses and validates every field in PHP against strict allow-lists before DB writes.
  - Zero `innerHTML`, `insertAdjacentHTML`, `alert()`, or `confirm()` in `narvin_menus.js`; uses `document.createElement()` / `textContent` / `<template>` cloning and native `<dialog>`.

---

## 6. What's Left to the Builder

1. **Neutral Default Stylesheet (`narvin_menus.css`) & JS (`narvin_menus.js`):** Visual polish for the fallback `default` views using only `--narvin-*` tokens, `.narvin-menus-*` classes, inline `<svg>` carets/chevrons, and accessible keyboard navigation / `data-narvin-menus-*` toggles.
2. **Icon Mapping Table:** Choosing the exact list of neutral semantic icon keys (`grid`, `computer`, `smartphone`, `tv`, `headphones`, `camera`, `gamepad`, `watch`, `speaker`, `home`, `zap`, `tag`, `info`, etc.) and mapping them cleanly to `ci-*` inside `Cartzilla8Template`'s menu partials (and inline `<svg>` in `NarvinMenus` default views).
3. **Tree Reordering Ergonomics in Admin JS:** Exact drag-and-drop / Up-Down / Indent-Outdent implementation details in `narvin_menus.js`, provided `MAX_DEPTH = 4` is enforced, keyboard controls work, and zero `innerHTML` is used.
4. **In-Request Caching Internals:** Exact static cache structure in `MenuRepository` / `MenuTreeResolver` so repeated renders of the same menu or category tree in a single request perform one query.

---

## 7. Verification Plan

1. **PHP Syntax Lint:** `php -l` across all new files in `custom/zc_plugins/NarvinMenus/v0.1.0/` and modified files in `Cartzilla8Template/v0.1.0/`.
2. **Unit & Integration Test Suite (`tests/test_narvin_menus.php`):**
   - Schema & `ScriptedInstaller` install/idempotent seeding (`header` + `footer` across EN/ES)/uninstall checks.
   - `MenuSanitizer` validation (slug regex, URL scheme rejection for `javascript:` / `data:`, depth limit `MAX_DEPTH = 4`, layout allow-list, XSS payload escaping).
   - `MenuTreeResolver` tests: multi-language label fallback, blank-label category name resolution, `category` single/multi/`all` expansion with `include_subcategories` and `max_depth`, `visibility` (`guest` vs `logged_in`), active-branch detection, `ezpage` / `pb_page` resolution, and zero N+1 query count checks.
   - `ShortcodeExpander` tests: `[menu:slug]` and `[menu:slug layout="list"]`, unknown slug renders empty, skips `<script>`, `<style>`, `<textarea>`, `<input value="[menu:header]">`, `<code>`, `<pre>`, HTML comments, and enforces recursion guard (`MAX_RECURSION_DEPTH = 2`).
   - `Cartzilla8Template` override & fallback tests: `NOTIFY_NARVIN_MENU_RENDER` rendering `header` (`categories_mega` + horizontal items) and `footer` (`footer_columns` responsive accordion), plus clean fallback when `NarvinMenus` is absent.
   - `zcAjaxNarvinMenus` fail-closed tests: unauthenticated / missing CSRF / non-POST / unauthorized admin rejections.
   - Zero PHP `E_ALL` diagnostics across all rendering paths.
3. **Regression Suites:** Re-run existing `tests/test_cartzilla8_task*.php` and `tests/test_pagebuilder_sliders.php`.
4. **Live Docker Dev Verification:** Add bind mount in `compose.dev.yaml`, run `make dev-up`, install/enable `NarvinMenus` in Zen Cart Plugin Manager, verify:
   - Storefront `https://localhost:8443/` renders `header` (including `Categories` mega button + horizontal links) and `footer` columns from `NarvinMenus`.
   - Admin **Tools → Narvin Menus** edits items, creates a custom menu `[menu:promo-nav]`, and renders it inside a Zen Cart banner and a `NarvinPageBuilder` block.
5. **Repo Hygiene:** `make validate`, `git -C zencart status -sb` clean, and `NarvinMenus/CHANGELOG.md` + `Cartzilla8Template/CHANGELOG.md` updated under `## [Unreleased]`.
