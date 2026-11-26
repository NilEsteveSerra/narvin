# `Cartzilla8Template` (`v0.1.0`) — Milestone 1 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build and verify Milestone 1 of `Cartzilla8Template` (`v0.1.0`): the encapsulated Zen Cart 3.0 storefront template plugin with conditional Admin Theme Customizer (`:root` colors, 2 independent fonts, `--cz-*` & custom CSS), `NarvinPageBuilder` integration (5 exclusive widgets, 5 core widget overrides, seeded `home_main_electronics` zone), AJAX offcanvas cart / live search / quick view, and **100% storefront page overrides** styled in Cartzilla 8 Electronics with zero `template_default/css/` leaks.

**Architecture:** Encapsulated `zc_plugins/Cartzilla8Template/v0.1.0/` template plugin (`template.key = 'cartzilla8'`, `baseTemplate = 'template_default'` technical fallback only), depending strictly on `NarvinPageBuilder`. Admin settings persist as JSON in `TABLE_CONFIGURATION`, `ThemeConfig` compiles derived `:root` / `[data-bs-theme=dark]` / `.btn-*` CSS tokens dynamically in PHP (safe for `read_only: true` prod), and clean shared layout partials keep ~100 Zen Cart template overrides DRY.

**Tech Stack:** PHP 8.4 (`declare(strict_types=1);`), Zen Cart 3.0 (`ScriptedInstaller`, `TemplateResolver`, `PageLoader`, `zcAjax`, observers), Bootstrap 5.3.3 (`theme.min.css`, `theme.min.js`, `cartzilla-icons`, `swiper`, `glightbox`, `drift-zoom`, `simplebar`, `choices.js`, `nouislider`, `timezz`, `list.js`), Vanilla ES6+ JS, MariaDB 11.4, Docker Compose / Caddy 2.

**Spec:** [2026-11-26-cartzilla8-template-design.md](file:///Volumes/ExternalOffice/Projectes/Narvin/docs/superpowers/specs/2026-11-26-cartzilla8-template-design.md)

## Global Constraints

- **Versioning (`custom/AGENTS.md` + `versioning-zc-plugins`):** Starts at `custom/zc_plugins/Cartzilla8Template/v0.1.0/`, `'changelog' => ''` in `manifest.php`, maintaining `custom/zc_plugins/Cartzilla8Template/CHANGELOG.md` under `## [Unreleased]`.
- **Repo Isolation:** Never place private plugin files or edits inside `zencart/`; `git -C zencart status -sb` must remain clean. Wire dev container via individual bind mount in `compose.dev.yaml` (`./custom/zc_plugins/Cartzilla8Template:/var/www/html/zc_plugins/Cartzilla8Template`).
- **Zen Cart 3.0 & PHP 8.4:** `declare(strict_types=1);`, `TABLE_*` and `FILENAME_*` constants, `$db->bindVars()` / `zen_db_perform()` (never concatenated SQL), `zen_output_string_protected()` / `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`, `zen_href_link()`, preserve `securityToken` and core form names.
- **No `template_default` Leaks:** Never load `template_default/css/stylesheet.css`, `stylesheet_css_buttons.css`, or table-based legacy markup.
- **Prod `read_only: true` Compatibility:** Never compile SCSS or write CSS files inside `zc_plugins/` at runtime. All compiled runtime assets come pre-built from `/Volumes/ExternalOffice/Projectes/Piensavirtual/Plantillas/Cartzilla8/assets/` (excluding `assets/img/`), and theme CSS is injected via `<style id="...">`.
- **Client-Side Security (`mandatory-secure-web-skills`):** Zero `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `document.write`, `alert()`, or `confirm()` in custom JS; build dynamic nodes strictly via `document.createElement()`, `textContent`, `setAttribute()`, and `replaceChildren()`.
- **Modern Web Guidance:**
  - `dark-mode-toggle`: Tiny `try/catch` inline FOUC-prevention script directly after `<meta name="color-scheme" content="light dark">`, `:root:has(> head > meta[name="color-scheme"][content="..."])` + `data-bs-theme`, `storage` cross-tab sync, never erase stored override on `matchMedia` change.
  - `optimize-image-priority`: Apply `fetchpriority="high"` (never with `loading="lazy"`) only on LCP hero first slide and main product image; `fetchpriority="low" loading="lazy"` on hidden carousel slides / mega-menu thumbs; `loading="lazy"` alone on below-the-fold product cards / footer images.

## Review Focus

1. **Conditional Admin Menu & Direct Access When Inactive:** Switching `Template Selection` away from `cartzilla8` must hide **Tools → Cartzilla 8 Theme** from the Admin menu for superusers and profile admins, while visiting `cartzilla8_theme.php` directly must show a safe warning banner + link without fatal errors (*pinned in Task 2*).
2. **Custom CSS / `_user-variables` XSS & Tag Breakout Rejection:** Submitting `</style><script>alert(1)</script>`, `@import url(...)`, `javascript:`, or `expression(...)` in Advanced CSS settings must be stripped/rejected on save and never break `<style id="cz8-user-theme">` (*pinned in Task 2*).
3. **CSRF & SQLi Enforcement in `zcAjaxCartzilla8`:** Calling `cartAdd`, `cartUpdate`, or `cartRemove` via `GET` or `POST` without valid `$_SESSION['securityToken']` must fail closed (`HTTP 403`), and `liveSearch` with SQLi payloads must use `bindVars` cleanly (*pinned in Task 3*).
4. **AJAX Quick-Add on Products With Attributes:** Clicking quick-add on a product that has required Zen Cart attributes must return `{ok: false, requires_attributes: true, redirect_url}` and navigate cleanly rather than silently inserting invalid cart items (*pinned in Task 3*).
5. **Empty Store / Disabled `home_main` Fallback + Zero `template_default` Coverage Audit:** Disabling/emptying `home_main_electronics` or having 0 products must still render HTTP 200 without PHP notices or `template_default/css/` tags across all storefront routes (*pinned in Task 5 & Task 8*).

---

### Task 1: Plugin Scaffolding, Docker Wiring, Compiled Runtime Assets & Dependency Installer

**Files:**
- Create: `custom/zc_plugins/Cartzilla8Template/CHANGELOG.md`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/manifest.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/filenames.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/Installer/ScriptedInstaller.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/Installer/languages/english/main.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/Installer/languages/spanish/main.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/assets/...` (compiled runtime CSS/JS/fonts/icons/app-icons and 8 minified vendors copied from `/Volumes/ExternalOffice/Projectes/Piensavirtual/Plantillas/Cartzilla8/assets/`)
- Modify: `compose.dev.yaml` (add individual bind mount for `Cartzilla8Template`)
- Test: Inline PHP CLI verification script executed inside `narvin-zencart-1` (fail-closed dependency check + clean install/uninstall verification)

**Interfaces:**
- Consumes: `NarvinPageBuilder` entry in `TABLE_PLUGIN_CONTROL` (`status = 1`), `Zencart\PluginSupport\ScriptedInstaller`, `Zencart\PluginManager\PluginManager`
- Produces: Plugin constants `FILENAME_CARTZILLA8_THEME`, `CARTZILLA8_SETTINGS_JSON`, Admin page key `toolsCartzilla8Theme`, `manifest.php` (`template.key = 'cartzilla8'`), bundled runtime assets under `catalog/includes/templates/cartzilla8/assets/`

- [ ] **Step 1: Write failing dependency & asset-manifest verification check**

Run a PHP CLI check (against non-existent `Cartzilla8Template` files) asserting:
1. `manifest.php` exists and defines `$manifest['template']['key'] === 'cartzilla8'`, `$manifest['pluginVersion'] === 'v0.1.0'`, `$manifest['changelog'] === ''`.
2. `ScriptedInstaller::validateInstall()` returns `false` when `NarvinPageBuilder` `status != 1` in `TABLE_PLUGIN_CONTROL` and `true` when `status == 1`.
3. Runtime asset files exist (`assets/css/theme.min.css`, `assets/js/theme.min.js`, `assets/icons/cartzilla-icons.min.css`, `assets/fonts/inter-variable-latin.woff2`, and minified files for `swiper`, `glightbox`, `drift-zoom`, `simplebar`, `choices.js`, `nouislider`, `timezz`, `list.js`) and `assets/img/` demo photos directory is NOT copied.

- [ ] **Step 2: Run check to verify expected failure**

Run via `docker compose exec -T zencart php -r "..."` -> Expected FAIL (`manifest.php` missing).

- [ ] **Step 3: Scaffold plugin metadata, dependency installer, and Docker bind mount**

1. Add `- ./custom/zc_plugins/Cartzilla8Template:/var/www/html/zc_plugins/Cartzilla8Template` to `services.zencart.volumes` in `compose.dev.yaml`.
2. Create `CHANGELOG.md` with Keep a Changelog header and initial `## [Unreleased]` entry.
3. Create `v0.1.0/manifest.php` (`pluginVersion => 'v0.1.0'`, `changelog => ''`, `template => ['key' => 'cartzilla8', 'baseTemplate' => 'template_default']`) and `v0.1.0/filenames.php` (defining `FILENAME_CARTZILLA8_THEME` as `'cartzilla8_theme'`).
4. Implement `ScriptedInstaller.php` (`validateInstall`, `validateEnable`, `executeInstall`, `executeUpgrade`, `executeUninstall`, plus `NarvinPageBuilder` status guard query and `CARTZILLA8_SETTINGS_JSON` default initialization + `zen_register_admin_page('toolsCartzilla8Theme', ...)`), along with bilingual `Installer/languages/{english,spanish}/main.php`.

- [ ] **Step 4: Bundle pre-compiled Cartzilla 8 runtime assets (excluding `assets/img/`)**

Copy from `/Volumes/ExternalOffice/Projectes/Piensavirtual/Plantillas/Cartzilla8/assets/`:
- `css/theme.min.css`, `css/theme.rtl.min.css`, `js/theme.min.js`, `js/theme-switcher.js`
- `fonts/*`, `icons/*`, `app-icons/*`
- Exact minified CSS/JS distributions from `vendor/`: `swiper/swiper-bundle.min.{css,js}`, `glightbox/dist/{css/glightbox.min.css,js/glightbox.min.js}`, `drift-zoom/dist/{drift-basic.min.css,Drift.min.js}`, `simplebar/dist/{simplebar.min.css,simplebar.min.js}`, `choices.js/public/assets/{styles/choices.min.css,scripts/choices.min.js}`, `nouislider/dist/{nouislider.min.css,nouislider.min.js}`, `timezz/dist/timezz.js`, `list.js/dist/list.min.js`.

- [ ] **Step 5: Recreate dev container & run verification check**

Run:
- `make dev-up`
- `find custom/zc_plugins/Cartzilla8Template/v0.1.0 -name '*.php' -print0 | xargs -0 -n1 docker compose exec -T zencart php -l`
- Re-run Step 1 check inside container -> Expected PASS (`validateInstall()` fails closed if `NarvinPageBuilder` is disabled, succeeds when enabled; `ResponsiveClassicPlugin` and built-in plugins stay visible).

- [ ] **Step 6: Commit**

```bash
git add compose.dev.yaml custom/zc_plugins/Cartzilla8Template
git commit -m "feat(cartzilla8): scaffold plugin v0.1.0, installer dependency guard, and runtime assets"
```

---

### Task 2: `ThemeConfig`, Color Derivation, Dual-Font Loader & Dedicated Admin Page (`cartzilla8_theme.php`)

**Files:**
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Config/ThemeConfig.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/admin/cartzilla8_theme.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/admin/includes/extra_datafiles/cartzilla8_sanitizer.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/admin/includes/languages/english/cartzilla8_theme.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/admin/includes/languages/spanish/cartzilla8_theme.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/admin/includes/languages/english/extra_definitions/lang.cartzilla8_menu.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/admin/includes/languages/spanish/extra_definitions/lang.cartzilla8_menu.php`
- Test: Inline PHP CLI test script executed inside `narvin-zencart-1` verifying palette math, custom CSS XSS rejection (`Review Focus #2`), font allow-lists, and conditional menu definition (`Review Focus #1`)

**Interfaces:**
- Consumes: `TABLE_CONFIGURATION` (`CARTZILLA8_SETTINGS_JSON`), `TABLE_TEMPLATE_SELECT`, `AdminRequestSanitizer`, `zen_request_has_valid_csrf_token()`
- Produces:
  - `ThemeConfig::getDefaults(): array`
  - `ThemeConfig::getConfig(): array`
  - `ThemeConfig::saveConfig(array $input, ?string &$error = null): bool`
  - `ThemeConfig::getEffectivePreset(): string`
  - `ThemeConfig::getEffectiveParts(): array` (`header`, `footer`, `card`, `catalog`, `product_detail`, `color_mode`, `show_theme_switcher`, `show_offcanvas_cart`, `free_shipping_threshold`, `promo_topbar`)
  - `ThemeConfig::derivePalette(string $hex): array` (`hex`, `rgb`, `hover`, `active`, `emphasis`, `bg_subtle_light`, `border_subtle_light`, `bg_subtle_dark`, `border_subtle_dark`)
  - `ThemeConfig::sanitizeCustomVars(string $raw): array` & `ThemeConfig::sanitizeCustomCss(string $raw): array`
  - `ThemeConfig::compileThemeCss(): string` & `ThemeConfig::compileUserCss(): string`
  - `ThemeConfig::getGoogleFontsHref(): ?string`

- [ ] **Step 1: Write failing unit tests for `ThemeConfig` + Security & Conditional Menu behavior**

Assertions to test via PHP CLI:
1. `derivePalette('#0d6efd')` computes valid `rgb` (`13, 110, 253`), darker `hover`/`emphasis`, and subtle light/dark hex tokens.
2. `compileThemeCss()` outputs `--cz-primary`, `--cz-body-font-family`, `--cz-heading-font-family`, `.btn-primary` (`--cz-btn-bg`, `--cz-btn-hover-bg`), and `h1, h2, h3, h4, h5, h6` font overrides.
3. **Review Focus #2:** `sanitizeCustomCss("</style><script>alert(1)</script> body { background: url(javascript:alert(1)); } @import 'evil.css'; .x { width: expression(1); }")` rejects/strips unsafe constructs and sets an explicit validation warning/error.
4. `getGoogleFontsHref()` returns `null` for `inter` and `system`, and returns an allow-listed `https://fonts.googleapis.com/css2?...` URL when body or heading font selects `Poppins` / `Playfair Display`.
5. **Review Focus #1:** Loading `lang.cartzilla8_menu.php` when `TABLE_TEMPLATE_SELECT` uses `responsive_classic` leaves `BOX_TOOLS_CARTZILLA8_THEME` undefined; switching to `cartzilla8` defines it cleanly.

- [ ] **Step 2: Run test script to verify expected failure**

Run via `docker compose exec -T zencart php -r "..."` -> Expected FAIL (`ThemeConfig` class not found).

- [ ] **Step 3: Implement `ThemeConfig.php`**

Implement allow-listed presets (`electronics`, `fashion_v1`, `fashion_v2`, `furniture`, `grocery`), part inheritance (`preset` or explicit `electronics|fashion|furniture|grocery`), RGB/HSL palette derivation, dual-font allow-list (`inter`, `system_sans`, `system_serif`, + 9 Google Fonts), custom `--cz-*` variable table validation, strict CSS sanitizer (rejecting `<style`, `</style`, `@import`, `javascript:`, `vbscript:`, `expression(`, `url(data:`), and DB JSON load/save via `$db->bindVars()`.

- [ ] **Step 4: Implement Admin Customizer (`admin/cartzilla8_theme.php`), sanitizer exception, and conditional menu**

1. Create `admin/includes/extra_datafiles/cartzilla8_sanitizer.php` adding scoped `NULL_ACTION` on `cz8_custom_css` and `cz8_user_vars` for `POST` on `['cartzilla8_theme']` so `ThemeConfig` receives raw CSS to validate/reject cleanly.
2. Create `admin/includes/languages/{english,spanish}/extra_definitions/lang.cartzilla8_menu.php` checking `TABLE_TEMPLATE_SELECT` (`template_dir = 'cartzilla8'`) before defining `BOX_TOOLS_CARTZILLA8_THEME`.
3. Create `admin/cartzilla8_theme.php` + EN/ES language files implementing the 4 tabs (Layout & Presets, Colors `:root`, Typography & Shape with 2 independent fonts, Advanced `--cz-*` variables & Custom CSS), CSRF validation, Reset to Preset Defaults button, and inactive-template warning banner linking to `FILENAME_TEMPLATE_SELECT`.

- [ ] **Step 5: Verify `php -l` and run all Task 2 tests**

Run PHP lint on all Task 2 files + Step 1 test assertions (including `Review Focus #1` and `#2`) inside `narvin-zencart-1` -> Expected PASS.

- [ ] **Step 6: Commit**

```bash
git add custom/zc_plugins/Cartzilla8Template/v0.1.0
git commit -m "feat(cartzilla8): add ThemeConfig palette/font engine and conditional Admin theme customizer"
```

---

### Task 3: Base Template Chrome, Clean CSS/JS Loaders, Button Observer, Electronics Partials & `zcAjaxCartzilla8`

**Files:**
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/template_info.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/template_settings.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/css/stylesheet_cartzilla8_bridge.css`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/jscript/jscript_cartzilla8.js`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/observers/auto.Cartzilla8Template.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/ajax/zcAjaxCartzilla8.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/common/` (`html_header.php`, `html_header_css_loader.php`, `html_header_js_loader.php`, `main_template_vars.php`, `tpl_main_page.php`, `tpl_header.php`, `tpl_footer.php`, `tpl_box_default_left.php`, `tpl_box_default_right.php`, `tpl_box_default_single.php`, `tpl_box_header.php`, `tpl_columnar_display.php`, `tpl_list_box_content.php`, `tpl_tabular_display.php`)
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/` (`page_shell_start.php`, `page_shell_end.php`, `breadcrumb.php`, `pagination.php`, `offcanvas_cart.php`, `offcanvas_categories.php`, `quick_view_modal.php`, `headers/header_electronics.php`, `footers/footer_electronics.php`, `cards/product_card_electronics.php`, `cards/product_card_renderer.php`)
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/languages/english/lang.cartzilla8.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/languages/spanish/lang.cartzilla8.php`
- Test: PHPUnit/CLI + curl tests against `zcAjaxCartzilla8` (`Review Focus #3` & `#4`), button observer output, and static JS DOM sink check

**Interfaces:**
- Consumes: `ThemeConfig`, `WidgetRegistry` (`NOTIFY_NARVIN_PB_REGISTER_WIDGETS`), Zen Cart `$_SESSION['cart']`, `$_SESSION['securityToken']`
- Produces:
  - `zcAjaxCartzilla8`: `cartSummary()`, `cartAdd()`, `cartUpdate()`, `cartRemove()`, `liveSearch()`, `quickView()` returning consistent JSON (`{ok, cart, shipping_progress, requires_attributes?, redirect_url?, results?, product?}`)
  - `partials/cards/product_card_renderer.php` + `render_cartzilla8_product_card(array $productData, array $options = []): string`
  - `auto.Cartzilla8Template.php` handling `NOTIFY_ZEN_CSS_BUTTON_SUBMIT`, `NOTIFY_ZEN_CSS_BUTTON_BUTTON`, `NOTIFY_HTML_HEAD_END`, `NOTIFY_NARVIN_PB_REGISTER_WIDGETS`

- [ ] **Step 1: Write failing tests for AJAX CSRF/SQLi/Attributes (`Review Focus #3` & `#4`) and Button Observer**

Test assertions:
1. Calling `zcAjaxCartzilla8::cartAdd()` via `GET` or without `securityToken` fails closed (`ok: false`, HTTP 403).
2. Calling `zcAjaxCartzilla8::cartAdd()` with valid token on a product that has attributes (`zen_has_product_attributes($pid)` is true) returns `{ok: false, requires_attributes: true, redirect_url: ...}` without adding an incomplete item.
3. Calling `zcAjaxCartzilla8::liveSearch()` with `' OR 1=1 --` returns empty `results` without SQL errors.
4. Dispatching `NOTIFY_ZEN_CSS_BUTTON_SUBMIT` yields `<button ... class="btn ..."` with zero inline `onmouseover` / `onmouseout`.

- [ ] **Step 2: Run tests to verify expected failures**

Run via `docker compose exec -T zencart php -r "..."` -> Expected FAIL (`zcAjaxCartzilla8` missing).

- [ ] **Step 3: Implement `auto.Cartzilla8Template.php`, `zcAjaxCartzilla8.php`, `stylesheet_cartzilla8_bridge.css`, and `jscript_cartzilla8.js`**

- `stylesheet_cartzilla8_bridge.css`: includes `:root { color-scheme: light dark; &:has(> head > meta[name="color-scheme"][content="dark"]) { color-scheme: dark; } &:has(> head > meta[name="color-scheme"][content="light"]) { color-scheme: light; } }`, CSS custom property fallbacks for heading font `--cz-heading-font-family`, Zen Cart alert/pagination/attribute polish.
- `jscript_cartzilla8.js`: Vanilla ES6+ modular controller using ONLY `createElement`/`textContent`/`setAttribute`/`replaceChildren` for offcanvas cart updates, live search dropdown, quick-view modal population, quantity steppers, Drift/GLightbox/Swiper/Choices hydration, and 2-state/3-state dark-mode switcher synced via `localStorage` + `window.addEventListener('storage', ...)`.

- [ ] **Step 4: Implement `common/*.php`, Electronics partials, `offcanvas_cart`, `offcanvas_categories`, `quick_view_modal`, and EN/ES language files**

- `html_header.php`: emits `<html ... data-bs-theme="...">`, `<meta name="color-scheme" content="light dark">`, inline `try/catch` FOUC-prevention script setting `meta[name="color-scheme"]` + `data-bs-theme`, loads `cartzilla-icons.min.css`, bundled `theme.min.css` (or RTL), conditional vendor stylesheets, optional allow-listed Google Fonts `<link>`, `<style id="cz8-theme-tokens">`, `<style id="cz8-user-theme">`, and `html_header_css_loader.php` (never loading `template_default/css/*`).
- `tpl_main_page.php`: applies full-width vs listing filter sidebar column discipline (`Review Focus #5` foundation) + renders `offcanvas_cart`, `offcanvas_categories`, and `quick_view_modal`.
- `headers/header_electronics.php`, `footers/footer_electronics.php`, `cards/product_card_electronics.php`: full Electronics markup mapped dynamically to Zen Cart categories, languages/currencies switcher, login/account menu, live search input, and cart counter badge (`fetchpriority="low" loading="lazy"` on hidden mega-menu thumbs; `loading="lazy"` on standard card thumbs).

- [ ] **Step 5: Run PHP lint, JS security grep, and AJAX/observer tests**

Run:
- `php -l` across new PHP files
- Static grep: `! grep -nE 'innerHTML|outerHTML|insertAdjacentHTML|document\.write|\balert\(|\bconfirm\(' custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/jscript/jscript_cartzilla8.js`
- Step 1 PHP/AJAX tests (including `Review Focus #3` & `#4`) -> Expected PASS.

- [ ] **Step 6: Commit**

```bash
git add custom/zc_plugins/Cartzilla8Template/v0.1.0
git commit -m "feat(cartzilla8): add base chrome, clean loaders, button observer, AJAX endpoints, and Electronics partials"
```

---

### Task 4: `NarvinPageBuilder` Integration — 5 Custom Cartzilla 8 Widgets, 5 Core Widget Overrides & `cz8_home_electronics` Seed

**Files:**
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Widgets/HeroSliderWidget.php` (`cz8_hero_slider`)
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Widgets/BentoPromoWidget.php` (`cz8_bento_promo`)
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Widgets/BenefitsBarWidget.php` (`cz8_benefits_bar`)
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Widgets/BrandStripWidget.php` (`cz8_brand_strip`)
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Widgets/DealCountdownWidget.php` (`cz8_deal_countdown`)
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/pagebuilder/widgets/` (`slider.php`, `product_grid.php`, `category_grid.php`, `banner_countdown.php`, `button.php`, `cz8_hero_slider.php`, `cz8_bento_promo.php`, `cz8_benefits_bar.php`, `cz8_brand_strip.php`, `cz8_deal_countdown.php`)
- Modify: `custom/zc_plugins/Cartzilla8Template/v0.1.0/Installer/ScriptedInstaller.php` (idempotently seed `cz8_home_electronics` in `TABLE_NARVIN_PB_TEMPLATES` and active `home_main_electronics` zone in `TABLE_NARVIN_PB_LAYOUTS` + `TABLE_NARVIN_PB_LAYOUT_CONTENT`)
- Modify: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/observers/auto.Cartzilla8Template.php` (instantiate and register all 5 widgets + template variants on `NOTIFY_NARVIN_PB_REGISTER_WIDGETS`)

**Interfaces:**
- Consumes: `WidgetRegistry`, `AbstractWidget`, `HtmlSanitizer`, `LayoutRepository`, `TemplateRepository`, `render_cartzilla8_product_card()`
- Produces: 5 custom widget classes extending `AbstractWidget`, 10 Bootstrap 5.3 widget views auto-resolved by `AbstractWidget::resolveViewFile()` when `cartzilla8` is active, seeded `cz8_home_electronics` template & `home_main_electronics` zone

- [ ] **Step 1: Write failing widget registration & LCP image priority tests**

Assertions via PHP CLI:
1. `WidgetRegistry::reset(); WidgetRegistry::getInstance()->exportForEditor()` includes `cz8_hero_slider`, `cz8_bento_promo`, `cz8_benefits_bar`, `cz8_brand_strip`, `cz8_deal_countdown`.
2. Rendering `cz8_hero_slider` with 2 slides emits `fetchpriority="high"` (and NO `loading="lazy"`) on slide 1, and `fetchpriority="low" loading="lazy"` on slide 2.
3. Rendering `product_grid` with `template_key = 'cartzilla8'` resolves `cartzilla8/templates/pagebuilder/widgets/product_grid.php` cleanly and renders valid Cartzilla 8 product cards even when DB returns 0 or N products.

- [ ] **Step 2: Run tests to verify expected failure**

Run via `docker compose exec -T zencart php -r "..."` -> Expected FAIL (custom widget classes missing).

- [ ] **Step 3: Implement the 5 Cartzilla 8 Widget classes + observer registration**

Create `HeroSliderWidget`, `BentoPromoWidget`, `BenefitsBarWidget`, `BrandStripWidget`, `DealCountdownWidget` with strict schema definitions and `sanitizeSettings()` / `HtmlSanitizer` validation; wire them in `auto.Cartzilla8Template.php`.

- [ ] **Step 4: Implement all 10 Page Builder widget views & update `ScriptedInstaller` home seeds**

Build all 10 views under `templates/pagebuilder/widgets/` using Swiper, Timezz, `ci-*` icons, and `product_card_renderer.php`, and add idempotent Electronics homepage seeding (`cz8_home_electronics` + `home_main_electronics`) to `ScriptedInstaller`.

- [ ] **Step 5: Run PHP lint and Page Builder widget / seed tests**

Verify `php -l`, run Step 1 test script, and test idempotent `ScriptedInstaller` seed execution -> Expected PASS.

- [ ] **Step 6: Commit**

```bash
git add custom/zc_plugins/Cartzilla8Template/v0.1.0
git commit -m "feat(cartzilla8): add 5 exclusive Cartzilla 8 Page Builder widgets, core overrides, and Electronics home seed"
```

---

### Task 5: Full Storefront Overrides — Home, Catalog, Search, Brands & All 22 Sideboxes

**Files:**
- Create under `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/`:
  - `tpl_index_default.php`, `tpl_index_categories.php`, `tpl_index_product_list.php`, `tpl_products_all_default.php`, `tpl_products_new_default.php`, `tpl_specials_default.php`, `tpl_featured_products_default.php`, `tpl_featured_categories_default.php`, `tpl_brands_default.php`, `tpl_search_default.php`, `tpl_search_result_default.php`
  - `tpl_modules_product_listing.php`, `tpl_modules_category_row.php`, `tpl_modules_category_icon_display.php`, `tpl_modules_listing_display_order.php`, `tpl_modules_featured_products.php`, `tpl_modules_featured_categories.php`, `tpl_modules_specials_default.php`, `tpl_modules_whats_new.php`, `tpl_modules_upcoming_products.php`, `tpl_modules_categories_tabs.php`
- Create under `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/sideboxes/`:
  - All 22 `tpl_*.php` sideboxes matching `template_default/sideboxes/` (accordion category tree, manufacturers/brands pills, price/currency/language cards, best sellers, featured, specials, whats new, search, etc.)

**Interfaces:**
- Consumes: `PageBuilderRenderer::render()`, `ThemeConfig::getEffectivePreset()`, `render_cartzilla8_product_card()`, `partials/breadcrumb.php`, `partials/pagination.php`
- Produces: Zero-legacy Home/Catalog/Search/Brand/Sidebox templates + responsive mobile filter Offcanvas (`#shopFilters`)

- [ ] **Step 1: Implement Home, Category, Listing, Search, Brand & Centerbox module templates**

Ensure `tpl_index_default.php` renders `PageBuilderRenderer::render('home_main', 'cartzilla8') ?: PageBuilderRenderer::render('home_main_' . $preset, 'cartzilla8')`, suppressing native centerboxes when non-empty and falling back cleanly (`Review Focus #5`) when empty/disabled. Ensure listing templates wrap filter sidebar (`column_left` + responsive offcanvas drawer on `< lg`), active filter/sort toolbar, Cartzilla 8 product grid, and Bootstrap pagination.

- [ ] **Step 2: Implement all 22 `sideboxes/tpl_*.php` overrides**

Convert every sidebox into Cartzilla 8 border-subtle accordion/card components (`btn`, `list-group`, `badge`, `form-select`, `ci-*` icons) with zero legacy table markup.

- [ ] **Step 3: Verify PHP lint and live storefront routes (Home, Fallback Empty Zone, Categories, New, Specials, Search, Brands)**

Activate `cartzilla8` in `Template Selection` (test mode/dev DB), curl storefront routes (`https://localhost/`, `?main_page=products_new`, `?main_page=specials`, `?main_page=search`, `?main_page=brands`, plus simulated empty `home_main_electronics` -> `Review Focus #5`), and assert HTTP 200, zero PHP notices, and zero `template_default/css/` links -> Expected PASS.

- [ ] **Step 4: Commit**

```bash
git add custom/zc_plugins/Cartzilla8Template/v0.1.0
git commit -m "feat(cartzilla8): override home, catalog, search, brands, and all 22 sidebox templates"
```

---

### Task 6: Full Storefront Overrides — Product Detail Types, Attributes, Gallery, Reviews & Modals/Popups

**Files:**
- Create under `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/`:
  - `tpl_product_info_display.php`, `tpl_product_info_display_details.php`, `tpl_product_info_noproduct.php`, `tpl_product_free_shipping_info_display.php`, `tpl_product_music_info_display.php`, `tpl_product_music_info_display_details.php`, `tpl_product_music_info_display_extra.php`, `tpl_document_general_info_display.php`, `tpl_document_product_info_display.php`
  - `tpl_modules_main_product_image.php`, `tpl_modules_additional_images.php`, `tpl_modules_attributes.php`, `tpl_modules_also_purchased_products.php`, `tpl_modules_products_quantity_discounts.php`, `tpl_modules_media_manager.php`, `tpl_products_next_previous.php`
  - `tpl_product_reviews_default.php`, `tpl_product_reviews_info_default.php`, `tpl_product_reviews_write_default.php`, `tpl_reviews_default.php`, `tpl_ask_a_question_default.php`
- Create: `modalboxes/tpl_image.php`, `modalboxes/tpl_image_additional.php`, `info_shopping_cart/tpl_main_page.php`, and all `popup_*/tpl_main_page.php` (`popup_attributes_qty_prices`, `popup_coupon_help`, `popup_cvv_help`, `popup_image`, `popup_image_additional`, `popup_search_help`, `popup_shipping_estimator`)

**Interfaces:**
- Consumes: `ThemeConfig`, Zen Cart product info modules, Swiper/GLightbox/Drift-Zoom assets, `PageBuilderRenderer::render('product_below_tabs', 'cartzilla8')`
- Produces: Complete Electronics 2-column gallery/buy-box + tabs product pages across all Zen Cart product types, preserving native `cart_quantity`, `id[...]`, `products_id`, `securityToken` form names

- [ ] **Step 1: Implement Product Info & Product Type display overrides (`partials/product_detail_electronics.php` + all product type templates)**

Ensure main product image sets `fetchpriority="high"` (never `loading="lazy"`), additional gallery thumbnails use Swiper + GLightbox/Drift triggers (`loading="lazy"`), and attributes preserve native Zen Cart radio/checkbox/select/text inputs styled as Bootstrap 5.3 controls.

- [ ] **Step 2: Implement Reviews, Ask-a-Question, Also-Purchased, Quantity Discounts, Media Manager & Modals/Popups**

Style reviews with Cartzilla 8 star rating bars, cards, and modals/popups with Bootstrap 5.3 framing without loading `template_default/css/`.

- [ ] **Step 3: Verify PHP lint and live Product Info / Reviews HTTP 200 rendering**

Run `php -l` across all new files and curl `product_info`, `reviews`, and `ask_a_question` routes (when catalog product exists) asserting HTTP 200 and zero `template_default/css/` links -> Expected PASS.

- [ ] **Step 4: Commit**

```bash
git add custom/zc_plugins/Cartzilla8Template/v0.1.0
git commit -m "feat(cartzilla8): override all product detail types, gallery/attributes, reviews, and popup templates"
```

---

### Task 7: Full Storefront Overrides — Shopping Cart, Checkout Flow, Auth & Customer Account

**Files:**
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/checkout_steps.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/account_sidebar.php`
- Create under `templates/`:
  - Cart & Checkout: `tpl_shopping_cart_default.php`, `tpl_modules_shipping_estimator.php`, `tpl_checkout_shipping_default.php`, `tpl_checkout_shipping_address_default.php`, `tpl_checkout_payment_default.php`, `tpl_checkout_payment_address_default.php`, `tpl_checkout_confirmation_default.php`, `tpl_ajax_checkout_confirmation_default.php`, `tpl_checkout_success_default.php`, `tpl_modules_checkout_address_book.php`, `tpl_modules_checkout_new_address.php`, `tpl_modules_order_totals.php`, `tpl_modules_downloads.php`, `tpl_modules_send_or_spend.php`, `tpl_order_status_default.php`, `tpl_payer_auth_frame_default.php`
  - Auth & Account: `tpl_login_default.php`, `tpl_create_account_default.php`, `tpl_modules_create_account.php`, `tpl_create_account_success_default.php`, `tpl_logoff_default.php`, `tpl_password_forgotten_default.php`, `tpl_password_reset_default.php`, `tpl_account_default.php`, `tpl_account_edit_default.php`, `tpl_account_password_default.php`, `tpl_account_history_default.php`, `tpl_account_history_info_default.php`, `tpl_account_newsletters_default.php`, `tpl_account_notifications_default.php`, `tpl_address_book_default.php`, `tpl_address_book_process_default.php`, `tpl_modules_address_book_details.php`, `tpl_customers_authorization_default.php`, `tpl_time_out_default.php`

**Interfaces:**
- Consumes: `ThemeConfig`, `partials/checkout_steps.php`, `partials/account_sidebar.php`, `PageBuilderRenderer::render('cart_below', 'cartzilla8')`, Zen Cart checkout & account form actions
- Produces: Complete 2-column Cartzilla 8 Cart/Checkout summary layout & 2-column Account layout with sticky sidebar nav, preserving all Zen Cart form field names, `securityToken`, and payment/shipping module hooks

- [ ] **Step 1: Implement shared `checkout_steps.php`, `account_sidebar.php`, Shopping Cart & Shipping Estimator overrides**

Preserve free-shipping progress bar, item quantity steppers, coupon/estimator panels, and sticky order totals card.

- [ ] **Step 2: Implement all Checkout, Order Status & Payment Auth Frame overrides**

Keep shipping/payment radio selections, credit card sub-fields, order comments, confirmation edit links, and Zen Cart order total rows intact inside Cartzilla 8 cards.

- [ ] **Step 3: Implement all Auth & Customer Account overrides**

Support Zen Cart split/combined login layout, form validation messages, password reset, account dashboard, responsive order history cards, notifications, and address book.

- [ ] **Step 4: Verify PHP lint and live Cart / Login / Create Account / Password Forgotten HTTP 200 rendering**

Run `php -l` and curl `shopping_cart`, `login`, `create_account`, `password_forgotten`, `order_status` routes asserting HTTP 200, `securityToken` hidden inputs present, and zero `template_default/css/` links -> Expected PASS.

- [ ] **Step 5: Commit**

```bash
git add custom/zc_plugins/Cartzilla8Template/v0.1.0
git commit -m "feat(cartzilla8): override shopping cart, checkout flow, auth, and customer account templates"
```

---

### Task 8: Remaining Info/GV/System Overrides, 100% Override Coverage Audit, Security Audit & Production Verification

**Files:**
- Create under `templates/`: `tpl_contact_us_default.php`, `tpl_about_us_default.php`, `tpl_accessibility_default.php`, `tpl_conditions_default.php`, `tpl_privacy_default.php`, `tpl_shippinginfo_default.php`, `tpl_site_map_default.php`, `tpl_page_default.php`, `tpl_page_2_default.php`, `tpl_page_3_default.php`, `tpl_page_4_default.php`, `tpl_ezpages_bar_header.php`, `tpl_ezpages_bar_footer.php`, `tpl_page_not_found_default.php`, `tpl_down_for_maintenance_default.php`, `tpl_cookie_usage_default.php`, `tpl_download_time_out_default.php`, `tpl_unsubscribe_default.php`, `tpl_discount_coupon_default.php`, `tpl_gv_faq_default.php`, `tpl_gv_redeem_default.php`, `tpl_gv_send_default.php`, `tpl_info_shopping_cart_default.php`, `tpl_message_stack_default.php`, `tpl_popup_image_default.php`, `tpl_popup_image_additional_default.php`
- Modify: `custom/zc_plugins/Cartzilla8Template/CHANGELOG.md` (document complete Milestone 1 feature set under `## [Unreleased]`)

**Interfaces:**
- Consumes: `partials/page_shell_start.php`, `partials/page_shell_end.php`, all `template_default` PHP templates
- Produces: Complete 100% template override coverage, verified Milestone 1 release candidate on `v0.1.0` ready for live testing & Milestone 2

- [ ] **Step 1: Implement all remaining Info, EZ-Pages, Gift Voucher, Coupon, System & Message Stack overrides**

Style alerts via Bootstrap 5.3 `.alert`, 404 page matching `404-electronics.html`, Contact Us split form/info card, Site Map multi-column directory, and legal/GV pages using shared page shell.

- [ ] **Step 2: Run automated 100% `template_default` override coverage audit (`Review Focus #5`)**

Run a script comparing every `.php` file under `zencart/includes/templates/template_default/{common,sideboxes,templates,modalboxes,popup_*,info_shopping_cart}` against `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/` and assert ZERO uncovered storefront templates (allowing only install-gate templates `tpl_zc_install_suggested_default.php` and `tpl_zc_phpupgrade_default.php`).

- [ ] **Step 3: Run full security, functional, Docker & production build verification suite**

1. Update `custom/zc_plugins/Cartzilla8Template/CHANGELOG.md` under `## [Unreleased]`.
2. Full `php -l` across every `.php` file in `Cartzilla8Template/v0.1.0/`.
3. Static JS & PHP security scan (zero `innerHTML`/`insertAdjacentHTML`/`document.write`/`alert()`/`confirm()`; zero concatenated SQL queries).
4. Live storefront curl audit across Home, Category, Product, Search, Cart, Login, Contact Us, 404, and Page Builder Landing Page (`main_page=pb_page`) + AJAX CSRF & SQLi checks.
5. `git -C zencart status -sb` clean of private files.
6. `make prod-build && bash tests/test_compose_config.sh && bash tests/test_zencart_image.sh` (all PASS).

- [ ] **Step 4: Commit**

```bash
git add custom/zc_plugins/Cartzilla8Template/CHANGELOG.md custom/zc_plugins/Cartzilla8Template/v0.1.0
git commit -m "feat(cartzilla8): complete Milestone 1 overrides, coverage audit, and prod verification"
```
