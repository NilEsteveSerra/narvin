# NarvinMenus & Cartzilla8Template Integration Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build `NarvinMenus` (`v0.1.0`) as a standalone, template-agnostic Zen Cart 3.0 menu management plugin and wire `Cartzilla8Template` Electronics header/footer navigation to it while supporting `[menu:<slug>]` shortcodes in banners, PageBuilder, EZ-Pages, and Define Pages.

**Architecture:** `NarvinMenus` owns database tables (`narvin_menus`, `narvin_menu_items`, `narvin_menu_item_descriptions`), tree sanitization/resolution, layout registry (`NOTIFY_NARVIN_MENUS_REGISTER_LAYOUTS`), an optional `narvin_menu` widget for `NarvinPageBuilder`, and an HTML-aware `[menu:...]` body expander (`NOTIFY_PAGE_BODY_BEGIN` → `NOTIFY_FOOTER_END`). Templates decouple completely via `NOTIFY_NARVIN_MENU_RENDER` and overridable `templates/menus/tpl_narvin_menus_<layout>.php` partials, while `NarvinMenus` ships neutral `--narvin-*` fallback views.

**Tech Stack:** PHP 8.4 (Zen Cart 3.0 encapsulated `zc_plugins`), MariaDB 11.4 (`queryFactory::bindVars` / `zen_db_perform`), Vanilla ES6+ JS (zero `innerHTML`/`alert()`/`confirm()`), CSS (`--narvin-*` tokens), Bootstrap 5.3 (`Cartzilla8Template` overrides), CLI PHP tests + Docker Compose dev stack.

**Spec:** `docs/superpowers/specs/2026-11-27-narvin-menus-design.md`

---

## Global Constraints

- **Plugin Versioning (`versioning-zc-plugins`):** `NarvinMenus` starts at `custom/zc_plugins/NarvinMenus/v0.1.0/` (`'changelog' => ''` in `manifest.php`, changes under `## [Unreleased]` in `NarvinMenus/CHANGELOG.md`). `Cartzilla8Template` is `v0.1.0` (`< 1.0.0`), so its edits happen in place under `v0.1.0/` and are logged under `## [Unreleased]` in `Cartzilla8Template/CHANGELOG.md`.
- **Repository & Docker Boundaries:** Zero edits to `zencart/` (`git -C zencart status -sb` stays free of Narvin changes). Add an individual bind mount for `NarvinMenus` in `compose.dev.yaml` (never mount `custom/zc_plugins` as a whole). All plugin commits happen inside `custom/zc_plugins/`.
- **Storefront Contracts (`narvin-storefront-contracts`):** Zero `class_exists(...)` checks in templates to call `NarvinMenus`; communicate strictly via `NOTIFY_NARVIN_MENU_RENDER` (registered in `custom/.agents/skills/narvin-storefront-contracts/references/slots.md`). `NarvinMenus` default CSS/views use only `--narvin-*` tokens with fallbacks, `.narvin-menus-*` classes, inline `<svg>` icons, and `data-narvin-menus-*` JS hooks (zero `--bs-*`, `--cz-*`, `btn-icon`, `ci-*`, `bi-*`, `fa-*`).
- **Zen Cart 3.0 & Security:** PSR-12, `TABLE_*` / `FILENAME_*` constants, `$db->bindVars()` / `zen_db_perform()`, `zen_output_string_protected()` on output, `htmlspecialchars((string)$url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false)` on `zen_href_link()` URLs, `IS_ADMIN_FLAG` + `admin_id` + superuser/`check_page(FILENAME_NARVIN_MENUS, [])` + `POST` + `zen_request_has_valid_csrf_token()` on every `zcAjaxNarvinMenus` method, scoped `AdminRequestSanitizer` (`NULL_ACTION` only on `nm_tree_json` for POST `['ajax', 'narvin_menus']`), zero `innerHTML`/`insertAdjacentHTML`/`alert()`/`confirm()`.
- **Hard Limits:** `MAX_DEPTH = 4` (manual tree depth), `MAX_ITEMS_PER_MENU = 200`, `category` dynamic `max_depth` in `1..3`, `MAX_RECURSION_DEPTH = 2` in `ShortcodeExpander`, slug regex `^[a-z0-9][a-z0-9_-]{0,63}$`, layout key regex `^[a-z0-9_-]{1,64}$`.

---

## Review Focus

- **RF-1 (Shortcode HTML Context Safety):** `[menu:header]` inside `<script>`, `<style>`, `<textarea>`, `<input value="[menu:header]">`, `title="..."`, `<!-- [menu:header] -->`, `<pre>`, or `<code>` must remain literal and unexpanded; only text nodes expand (`Task 3`).
- **RF-2 (Disabled System Menu vs Absent Plugin):** When `NarvinMenus` is active and `header` or `footer` has `status = 0` or zero visible items, `NOTIFY_NARVIN_MENU_RENDER` must set `$slotItems['narvin_menus'] = ''` so `Cartzilla8Template` hides that menu rather than falling back to hardcoded links; only `$slotItems === []` triggers hardcoded fallback (`Task 3` & `Task 5`).
- **RF-3 (Unknown Slugs, Unknown Layouts & Recursion Loops):** `[menu:does-not-exist]` renders `''` cleanly; an unregistered/missing layout falls back to `'list'`; self-referential shortcodes stop at `MAX_RECURSION_DEPTH = 2` (`Task 2` & `Task 3`).
- **RF-4 (XSS, Malicious URLs, Oversized/Deep Trees, System Menu Tampering & Unauthenticated AJAX):** `javascript:`/`data:`/`vbscript:` URLs are rejected; labels/titles/classes escape XSS; depth > 4 or > 200 items are rejected/capped; renaming/deleting `header`/`footer` fails; unauthenticated/GET/bad-CSRF AJAX returns 403 (`Task 1` & `Task 4`).
- **RF-5 (Missing Translations, Inactive Categories & Visibility Filtering):** Missing secondary-language labels fall back to default language or live translated category name (with `''` label on `category` items resolving to the category name); inactive categories are omitted; `guest` vs `logged_in` visibility filters cleanly; zero PHP `E_ALL` diagnostics and single-query batched category fetch (`Task 2`).

---

## File Structure

### New Plugin: `custom/zc_plugins/NarvinMenus/`
- `custom/zc_plugins/NarvinMenus/CHANGELOG.md` — Keep-a-Changelog `[Unreleased]` log.
- `custom/zc_plugins/NarvinMenus/v0.1.0/manifest.php` — Plugin metadata (`v0.1.0`, `Tools`, `zcVersions => ['v300']`).
- `custom/zc_plugins/NarvinMenus/v0.1.0/database_tables.php` — `TABLE_NARVIN_MENUS`, `TABLE_NARVIN_MENU_ITEMS`, `TABLE_NARVIN_MENU_ITEM_DESCRIPTIONS`.
- `custom/zc_plugins/NarvinMenus/v0.1.0/filenames.php` — `FILENAME_NARVIN_MENUS`.
- `custom/zc_plugins/NarvinMenus/v0.1.0/Installer/ScriptedInstaller.php` + `Installer/languages/{english,spanish}/main.php` — Schema DDL, idempotent EN/ES `header` & `footer` seeding, admin page registration, uninstall warning & cleanup.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Schema/MenuSanitizer.php` — Pure validation/sanitization of menu metadata, slugs, URLs, `config_json`, tree depth/size.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Database/MenuRepository.php` — Parameterized CRUD + transactional `saveTree()` + system-menu protection (`is_system = 1`) + request cache.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/LayoutRegistry.php` — Built-in menu/item layouts + `NOTIFY_NARVIN_MENUS_REGISTER_LAYOUTS` extensibility.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Resolver/MenuTreeResolver.php` — Batched category/EZ-Page/PB-landing lookup, multi-lang label fallback, visibility filter, active-branch computation.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/MenuRenderer.php` — `TemplateResolver` inheritance view lookup + `render($slug, $layoutOverride, $context)` + fallback to `'list'`.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/ShortcodeExpander.php` — Fast-path + HTML-aware `[menu:<slug>]` / `[menu:<slug> layout="..."]` expander with recursion guard.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Widgets/MenuWidget.php` — Optional `NarvinPageBuilder` widget (`narvin_menu`), loaded only when `AbstractWidget` exists.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/ajax/zcAjaxNarvinMenus.php` — Admin CSRF/RBAC-guarded JSON endpoints (`listMenus`, `getMenu`, `saveMenu`, `deleteMenu`, `saveTree`, `getPickerData`).
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/observers/auto.NarvinMenus.php` — Storefront hooks (`NOTIFY_HTML_HEAD_END`, `NOTIFY_NARVIN_MENU_RENDER`, `NOTIFY_NARVIN_PB_REGISTER_WIDGETS`, `NOTIFY_PAGE_BODY_BEGIN`, `NOTIFY_FOOTER_END`).
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/languages/{english,spanish}/extra_definitions/lang.narvin_menus.php` — Catalog fallback labels.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/css/narvin_menus.css` — Neutral `--narvin-*` styles.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/jscript/narvin_menus.js` — Neutral `data-narvin-menus-*` keyboard/toggle behavior.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/menus/tpl_narvin_menus_{navbar,footer_columns,list,inline}.php` — Neutral template-overridable views.
- `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/pagebuilder/widgets/narvin_menu.php` — Neutral PageBuilder widget view.
- `custom/zc_plugins/NarvinMenus/v0.1.0/admin/narvin_menus.php` — Two-pane Admin UI + native `<dialog>` forms.
- `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/classes/observers/auto.NarvinMenusAdmin.php` — Registers `MenuWidget` on Admin `NOTIFY_NARVIN_PB_REGISTER_WIDGETS` + `MenuRepository`/`LayoutRegistry` defines.
- `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/extra_datafiles/narvin_menus_sanitizer.php` — Scoped `AdminRequestSanitizer` `NULL_ACTION` for `nm_tree_json`.
- `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/languages/{english,spanish}/{lang.narvin_menus.php,extra_definitions/lang.narvin_menus.php}` — EN/ES Admin copy.
- `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/{css,javascript}/narvin_menus.{css,js}` — Admin workspace styles & safe Vanilla JS tree editor.

### Modified Files
- `compose.dev.yaml` — Individual bind mount `./custom/zc_plugins/NarvinMenus:/var/www/html/zc_plugins/NarvinMenus`.
- `custom/.agents/skills/narvin-storefront-contracts/references/slots.md` — Register `NOTIFY_NARVIN_MENU_RENDER`.
- `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/menus/tpl_narvin_menus_{navbar,footer_columns,list,inline}.php` — Create Cartzilla 8 Bootstrap 5.3 menu layouts.
- `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/headers/header_electronics.php` — Emit `NOTIFY_NARVIN_MENU_RENDER` (`slug => 'header'`, `layout => ''`) with absent-plugin fallback.
- `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/footers/footer_electronics.php` — Emit `NOTIFY_NARVIN_MENU_RENDER` (`slug => 'footer'`, `layout => ''`) with absent-plugin fallback.
- `custom/zc_plugins/Cartzilla8Template/CHANGELOG.md` — Document integration under `## [Unreleased]`.
- `tests/test_narvin_menus.php` — Comprehensive CLI test suite covering Tasks 1–5 + RF-1..RF-5.

---

### Task 1: Plugin Scaffolding, DB Schema, `ScriptedInstaller`, `MenuSanitizer` & `MenuRepository`

**Files:**
- Modify: `compose.dev.yaml:10-15`
- Create: `custom/zc_plugins/NarvinMenus/CHANGELOG.md`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/manifest.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/database_tables.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/filenames.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/Installer/ScriptedInstaller.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/Installer/languages/english/main.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/Installer/languages/spanish/main.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Schema/MenuSanitizer.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Database/MenuRepository.php`
- Test: `tests/test_narvin_menus.php`

**Interfaces:**
- Produces:
  - `Zencart\Plugins\Catalog\NarvinMenus\Schema\MenuSanitizer`:
    - `public const MAX_DEPTH = 4;`
    - `public const MAX_ITEMS_PER_MENU = 200;`
    - `public static function sanitizeSlug(string $raw): string` (returns `''` if invalid against `^[a-z0-9][a-z0-9_-]{0,63}$`)
    - `public static function sanitizeLayoutKey(string $raw, array $allowed = [], string $fallback = 'list'): string`
    - `public static function sanitizeUrl(string $raw): ?string` (rejects `javascript:`, `data:`, `vbscript:`, control chars; allows `/...`, `index.php?...`, `#...`, `http://`, `https://`, `mailto:`, `tel:`)
    - `public static function sanitizePlainText(mixed $raw, int $maxLen = 191): string`
    - `public static function sanitizeCssClasses(mixed $raw): string` (`^[a-zA-Z0-9 _-]{0,100}$`)
    - `public static function sanitizeIconKey(mixed $raw): string` (`^[a-z0-9_-]{0,40}$`)
    - `public static function sanitizeMenuMeta(array $input, array $allowedMenuLayouts): array` (`['valid' => bool, 'errors' => string[], 'data' => array]`)
    - `public static function sanitizeTree(array $items, array $allowedItemLayouts): array` (`['valid' => bool, 'errors' => string[], 'items' => array]` — flat/nested normalized tree enforcing `MAX_DEPTH = 4` and `MAX_ITEMS_PER_MENU = 200`)
  - `Zencart\Plugins\Catalog\NarvinMenus\Database\MenuRepository`:
    - `public function __construct(?queryFactory $db = null)`
    - `public function getLanguages(): array` (`list<array{id: int, code: string, name: string, directory: string}>`)
    - `public function getDefaultLanguageId(): int`
    - `public function findAll(): array`
    - `public function findById(int $menuId): ?array`
    - `public function findBySlug(string $slug): ?array`
    - `public function createMenu(array $data): int`
    - `public function updateMenu(int $menuId, array $data): bool` (ignores slug change if `is_system === 1`)
    - `public function deleteMenu(int $menuId): bool` (returns `false` if `is_system === 1`)
    - `public function getRawItemsForMenu(int $menuId): array` (flat rows + descriptions keyed by `language_id`)
    - `public function saveTree(int $menuId, array $sanitizedItems): void` (replaces items + descriptions for `$menuId` cleanly)
    - `public static function resetCache(): void`

- [ ] **Step 1: Add individual bind mount in `compose.dev.yaml`**

Add `- ./custom/zc_plugins/NarvinMenus:/var/www/html/zc_plugins/NarvinMenus` right under `Cartzilla8Template` in `compose.dev.yaml` (`services.zencart.volumes`).

- [ ] **Step 2: Write failing tests for Task 1 + RF-4 in `tests/test_narvin_menus.php`**

Create `tests/test_narvin_menus.php` with lightweight Zen Cart `queryFactory` / `ScriptedInstallBase` mocks and Part 1 assertions:
- `test_sanitizer_rejects_bad_slugs_and_xss_urls`: asserts `MenuSanitizer::sanitizeSlug('Header Menu!') === ''`, `MenuSanitizer::sanitizeSlug('personalizado-1') === 'personalizado-1'`, `MenuSanitizer::sanitizeUrl('javascript:alert(1)') === null`, `MenuSanitizer::sanitizeUrl('data:text/html,<script>') === null`, `MenuSanitizer::sanitizeUrl('https://example.com/ok') === 'https://example.com/ok'`.
- `test_sanitizer_enforces_max_depth_and_max_items`: asserts a 5-level nested tree fails validation (`valid === false`) and > 200 items fails validation (`valid === false`).
- `test_installer_seeds_system_menus_idempotently`: runs `ScriptedInstaller::executeInstall()` twice against mock DB; asserts `header` (`is_system = 1`, `default_layout = 'navbar'`, 7 items including item 1 `categories_mega`) and `footer` (`is_system = 1`, `default_layout = 'footer_columns'`, 3 `heading` columns) exist once across EN and ES without duplicates.
- `test_repository_protects_system_menus`: asserts `deleteMenu($headerId) === false` and `updateMenu($headerId, ['slug' => 'hacked'])` preserves `slug === 'header'`, while custom menus support full create/update/saveTree/delete.

- [ ] **Step 3: Run test to verify it fails**

Run: `php tests/test_narvin_menus.php`
Expected: FAIL because `MenuSanitizer`, `MenuRepository`, and `ScriptedInstaller` do not exist yet.

- [ ] **Step 4: Create plugin manifests, tables, filenames, `CHANGELOG.md`, `ScriptedInstaller`, `MenuSanitizer` & `MenuRepository`**

- Create `manifest.php`, `database_tables.php`, `filenames.php`, `CHANGELOG.md`, `Installer/languages/{english,spanish}/main.php`, and `Installer/ScriptedInstaller.php` (creating all 3 tables from Spec §5.2, registering `toolsNarvinMenus`, idempotently seeding `header` & `footer` across installed languages, `preUninstall()` warning, `executeUninstall()` cleanup).
- Implement `MenuSanitizer` and `MenuRepository` matching the `Interfaces` block above, using `$db->bindVars()` / `zen_db_perform()` exclusively.

- [ ] **Step 5: Run lint & Part 1 tests to verify they pass**

Run: `php -l custom/zc_plugins/NarvinMenus/v0.1.0/manifest.php custom/zc_plugins/NarvinMenus/v0.1.0/database_tables.php custom/zc_plugins/NarvinMenus/v0.1.0/filenames.php custom/zc_plugins/NarvinMenus/v0.1.0/Installer/ScriptedInstaller.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Schema/MenuSanitizer.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Database/MenuRepository.php && php tests/test_narvin_menus.php`
Expected: Zero syntax errors, all Part 1 assertions PASS, `Total failures: 0`.

- [ ] **Step 6: Commit Task 1**

```bash
git -C custom/zc_plugins add NarvinMenus/
git -C custom/zc_plugins commit -m "feat(narvin-menus): scaffold v0.1.0 plugin, schema, installer, sanitizer, and repository"
git add compose.dev.yaml tests/test_narvin_menus.php
git commit -m "chore(narvin-menus): add dev bind mount and Task 1 tests"
```

---

### Task 2: `LayoutRegistry`, `MenuTreeResolver`, `MenuRenderer` & Neutral Default Views

**Files:**
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/LayoutRegistry.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Resolver/MenuTreeResolver.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/MenuRenderer.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/languages/english/extra_definitions/lang.narvin_menus.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/languages/spanish/extra_definitions/lang.narvin_menus.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/css/narvin_menus.css`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/jscript/narvin_menus.js`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/menus/tpl_narvin_menus_navbar.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/menus/tpl_narvin_menus_footer_columns.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/menus/tpl_narvin_menus_list.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/menus/tpl_narvin_menus_inline.php`
- Modify: `tests/test_narvin_menus.php` (append Part 2 tests)

**Interfaces:**
- Consumes: `MenuRepository`, `MenuSanitizer`, `Zencart\ResourceLoaders\TemplateResolver`
- Produces:
  - `Zencart\Plugins\Catalog\NarvinMenus\Renderer\LayoutRegistry`:
    - `public static function getInstance(): self`
    - `public static function reset(): void`
    - `public function registerMenuLayout(string $key, string $label, string $owner = 'Custom'): void`
    - `public function registerItemLayout(string $key, string $label, string $owner = 'Custom'): void`
    - `public function getMenuLayouts(): array` (`array<string, array{key: string, label: string, owner: string}>`)
    - `public function getItemLayouts(): array`
    - `public function hasMenuLayout(string $key): bool`
  - `Zencart\Plugins\Catalog\NarvinMenus\Resolver\MenuTreeResolver`:
    - `public function __construct(MenuRepository $repo, ?queryFactory $db = null)`
    - `public function resolve(array $menu, int $languageId, array $runtimeContext = []): array` (returns nested `list<array{item_id: int, label: string, url: string, target_type: string, item_layout: string, icon: string, css_class: string, image: string, open_new_tab: bool, is_heading: bool, is_active: bool, is_active_branch: bool, children: array}>`)
    - `public static function resetCache(): void`
  - `Zencart\Plugins\Catalog\NarvinMenus\Renderer\MenuRenderer`:
    - `public function __construct(?MenuRepository $repo = null, ?MenuTreeResolver $resolver = null, ?LayoutRegistry $layouts = null)`
    - `public function render(string $slug, string $layoutOverride = '', array $context = []): ?array` (returns `null` if slug does not exist; `['exists' => true, 'active' => bool, 'html' => string, 'layout' => string]` when slug exists, with `'html' => ''` if disabled or empty)
    - `public function resolveViewFile(string $layout, string $templateKey = ''): ?string`

- [ ] **Step 1: Append failing Part 2 tests (including RF-3 layout fallback & RF-5) to `tests/test_narvin_menus.php`**

Add assertions:
- `test_layout_registry_supports_notifier_extension`: listener on `NOTIFY_NARVIN_MENUS_REGISTER_LAYOUTS` registers `'footer_minimal'` and `'mega_icons'`; `LayoutRegistry::getInstance()` returns built-ins + custom layouts.
- `test_tree_resolver_expands_categories_single_multi_all_with_batched_sql`: tests `category` with `'all'`, `'12,15'`, and single `'12'` (with blank label falling back to translated category name, `include_subcategories = true`, `max_depth = 2`, inactive category excluded), asserting category SQL executes at most once per request.
- `test_tree_resolver_visibility_language_fallback_and_active_branch`: tests `guest` vs `logged_in` filtering, secondary language missing description falling back to store default language, and `is_active` + `is_active_branch` propagation for matching `cPath`, `zc_page`, `ezpage`, and `pb_page`.
- `test_renderer_falls_back_to_list_for_unknown_layout_and_uses_narvin_tokens`: renders `navbar`, `footer_columns`, `list`, `inline`, and `'nonexistent_layout'` (asserting fallback to `list`), verifies zero `--bs-`, `--cz-`, `ci-`, `bi-`, `fa-`, `innerHTML`, and zero `E_ALL` warnings.

- [ ] **Step 2: Run test to verify Part 2 fails**

Run: `php tests/test_narvin_menus.php`
Expected: FAIL (`LayoutRegistry` / `MenuTreeResolver` / `MenuRenderer` not defined).

- [ ] **Step 3: Implement `LayoutRegistry`, `MenuTreeResolver`, `MenuRenderer`, catalog langs, neutral CSS/JS & 4 default views**

- `LayoutRegistry`: registers `navbar`, `footer_columns`, `list`, `inline` and item layouts `auto`, `link`, `dropdown`, `megamenu`, `categories_mega`, then dispatches `NOTIFY_NARVIN_MENUS_REGISTER_LAYOUTS`.
- `MenuTreeResolver`: batch-loads active categories (`TABLE_CATEGORIES` + `TABLE_CATEGORIES_DESCRIPTION`), EZ-Pages (`TABLE_EZPAGES` + `TABLE_EZPAGES_CONTENT`), and PB landings (`TABLE_NARVIN_PB_LAYOUTS` if defined) once per request; resolves URLs, multi-lang labels, visibility (`zen_is_logged_in() && !zen_in_guest_checkout()`), and active branch.
- `MenuRenderer`: resolves layout (`$layoutOverride !== '' ? $layoutOverride : $menu['default_layout']`), falls back to `'list'` if unregistered/missing view, checks `TemplateResolver::getTemplateInheritanceChain()`, `DIR_FS_CATALOG . DIR_WS_TEMPLATE`, then plugin `default/templates/menus/tpl_narvin_menus_<layout>.php`.
- Neutral views + `narvin_menus.css` + `narvin_menus.js`: strictly `--narvin-*` tokens with fallbacks, `.narvin-menus-*` classes, inline `<svg>`, `data-narvin-menus-*` hooks.

- [ ] **Step 4: Run lint & Part 1+2 tests to verify they pass**

Run: `php -l custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/LayoutRegistry.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Resolver/MenuTreeResolver.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/MenuRenderer.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/menus/*.php && php tests/test_narvin_menus.php`
Expected: Zero syntax errors, `Total failures: 0`.

- [ ] **Step 5: Commit Task 2**

```bash
git -C custom/zc_plugins add NarvinMenus/
git -C custom/zc_plugins commit -m "feat(narvin-menus): add LayoutRegistry, MenuTreeResolver, MenuRenderer, and neutral views"
git add tests/test_narvin_menus.php
git commit -m "test(narvin-menus): add Task 2 tree resolver and neutral renderer tests"
```

---

### Task 3: `ShortcodeExpander`, Optional `MenuWidget`, Storefront Observer & `slots.md` Registration

**Files:**
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/ShortcodeExpander.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Widgets/MenuWidget.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/pagebuilder/widgets/narvin_menu.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/observers/auto.NarvinMenus.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/classes/observers/auto.NarvinMenusAdmin.php`
- Modify: `custom/.agents/skills/narvin-storefront-contracts/references/slots.md:30-46`
- Modify: `tests/test_narvin_menus.php` (append Part 3 tests)

**Interfaces:**
- Consumes: `MenuRenderer`, `MenuRepository`, `LayoutRegistry`, `Zencart\Plugins\Catalog\NarvinPageBuilder\Widgets\AbstractWidget` (optional, only when loaded)
- Produces:
  - `Zencart\Plugins\Catalog\NarvinMenus\Renderer\ShortcodeExpander`:
    - `public const MAX_RECURSION_DEPTH = 2;`
    - `public static function expand(string $html, MenuRenderer $renderer, array $context = []): string`
  - `Zencart\Plugins\Catalog\NarvinMenus\Widgets\MenuWidget extends AbstractWidget` (loaded conditionally inside `NOTIFY_NARVIN_PB_REGISTER_WIDGETS` handler)
  - Canonical slot `NOTIFY_NARVIN_MENU_RENDER` documented in `references/slots.md`
  - Observer `zcObserverNarvinMenus` (`auto.NarvinMenus.php`) + `zcObserverNarvinMenusAdmin` (`auto.NarvinMenusAdmin.php`)

- [ ] **Step 1: Append failing Part 3 tests (RF-1, RF-2, RF-3, PB widget) to `tests/test_narvin_menus.php`**

Add assertions:
- `test_shortcode_expander_fast_path_and_html_skip_contexts` (RF-1): verifies `[menu:footer layout="inline"]` expands in normal `<div>` / banner HTML, while `[menu:header]` inside `<script>var x='[menu:header]';</script>`, `<style>/*[menu:header]*/</style>`, `<textarea>[menu:header]</textarea>`, `<input value="[menu:header]">`, `<a title="[menu:header]">x</a>`, `<pre>[menu:header]</pre>`, `<code>[menu:header]</code>`, and `<!-- [menu:header] -->` stays untouched.
- `test_shortcode_expander_unknown_slug_and_recursion_guard` (RF-3): `[menu:missing-slug]` becomes `''`; self-referential menu expansion terminates cleanly at `MAX_RECURSION_DEPTH = 2`.
- `test_observer_notify_narvin_menu_render_distinguishes_disabled_system_menu` (RF-2): when `header` has `status = 0` in `NarvinMenus`, firing `NOTIFY_NARVIN_MENU_RENDER` sets `$slotItems['narvin_menus'] === ''` (key exists); when `slug` does not exist in DB, `$slotItems` remains unmodified.
- `test_optional_menu_widget_registers_and_renders_via_pagebuilder`: firing `NOTIFY_NARVIN_PB_REGISTER_WIDGETS` registers `narvin_menu` in `WidgetRegistry` and renders a menu node cleanly through `PageBuilderRenderer`.

- [ ] **Step 2: Run test to verify Part 3 fails**

Run: `php tests/test_narvin_menus.php`
Expected: FAIL (`ShortcodeExpander` / `MenuWidget` / `zcObserverNarvinMenus` missing).

- [ ] **Step 3: Implement `ShortcodeExpander`, `MenuWidget`, `narvin_menu.php`, observers & update `slots.md`**

- `ShortcodeExpander::expand()`: O(1) `str_contains($html, '[menu:')` guard; HTML-aware tokenizer tracking tag state (`<...>`) and raw-text/skip elements (`script`, `style`, `textarea`, `pre`, `code`, `<!--...-->`) so only text nodes expand `[menu:([a-z0-9][a-z0-9_-]{0,63})(?:\s+layout=["\']([a-z0-9_-]{1,64})["\'])?]`; static active-slug & depth guard (`MAX_RECURSION_DEPTH = 2`).
- `MenuWidget` + `narvin_menu.php`: schema fields `menu_slug`, `layout`, `css_class`; `getCustomViewPath()` pointing to `NarvinMenus`'s `narvin_menu.php`.
- `auto.NarvinMenus.php`: guards with `detectZcPluginDetails(__DIR__)`; attaches `NOTIFY_HTML_HEAD_END` (links `narvin_menus.css` & `narvin_menus.js`), `NOTIFY_NARVIN_MENU_RENDER`, `NOTIFY_NARVIN_PB_REGISTER_WIDGETS`, `NOTIFY_PAGE_BODY_BEGIN` (`ob_start()` when `!IS_ADMIN_FLAG && !IS_AJAX_REQUEST`), `NOTIFY_FOOTER_END` (`ob_get_clean()` -> `ShortcodeExpander::expand()`).
- `auto.NarvinMenusAdmin.php`: guards with `IS_ADMIN_FLAG`, attaches `NOTIFY_NARVIN_PB_REGISTER_WIDGETS` so `narvin_menu` appears in Admin PageBuilder editor.
- `references/slots.md`: add `NOTIFY_NARVIN_MENU_RENDER` row to the catalog table.

- [ ] **Step 4: Run lint & Part 1–3 tests to verify they pass**

Run: `php -l custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Renderer/ShortcodeExpander.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/Widgets/MenuWidget.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/observers/auto.NarvinMenus.php custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/classes/observers/auto.NarvinMenusAdmin.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/templates/default/templates/pagebuilder/widgets/narvin_menu.php && php tests/test_narvin_menus.php`
Expected: Zero syntax errors, `Total failures: 0`.

- [ ] **Step 5: Commit Task 3**

```bash
git -C custom/zc_plugins add NarvinMenus/
git -C custom/zc_plugins commit -m "feat(narvin-menus): add ShortcodeExpander, optional MenuWidget, and storefront/admin observers"
git add custom/.agents/skills/narvin-storefront-contracts/references/slots.md tests/test_narvin_menus.php
git commit -m "docs(contracts): register NOTIFY_NARVIN_MENU_RENDER and add Task 3 tests"
```

---

### Task 4: Admin UI (`admin/narvin_menus.php`), `zcAjaxNarvinMenus`, Sanitizer Exception & EN/ES Translations

**Files:**
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/narvin_menus.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/extra_datafiles/narvin_menus_sanitizer.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/languages/english/extra_definitions/lang.narvin_menus.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/languages/english/lang.narvin_menus.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/languages/spanish/extra_definitions/lang.narvin_menus.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/languages/spanish/lang.narvin_menus.php`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/css/narvin_menus.css`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/javascript/narvin_menus.js`
- Create: `custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/ajax/zcAjaxNarvinMenus.php`
- Modify: `tests/test_narvin_menus.php` (append Part 4 tests)

**Interfaces:**
- Consumes: `MenuRepository`, `MenuSanitizer`, `LayoutRegistry`
- Produces:
  - `zcAjaxNarvinMenus` (`ALLOWED_METHODS = ['listMenus', 'getMenu', 'saveMenu', 'deleteMenu', 'saveTree', 'getPickerData']`): every method runs `assertAdminAuthorized()` (`IS_ADMIN_FLAG`, `$_SESSION['admin_id']`, `zen_is_superuser() || check_page(FILENAME_NARVIN_MENUS, [])`, `POST`, `zen_request_has_valid_csrf_token()`).
  - Admin page `FILENAME_NARVIN_MENUS` (`admin/narvin_menus.php`) outputting `<script type="application/json" id="nm-bootstrap-data">` + native `<dialog>` forms.

- [ ] **Step 1: Append failing Part 4 tests (AJAX security & tree persistence) to `tests/test_narvin_menus.php`**

Add assertions:
- `test_ajax_fail_closed_without_auth_post_or_csrf`: verifies `zcAjaxNarvinMenus` rejects missing `admin_id`, GET method, invalid CSRF token, and non-authorized admin user.
- `test_ajax_save_menu_save_tree_and_system_menu_protection`: verifies `saveMenu`, `saveTree` (including multi-language descriptions, `category` config, `visibility`), `getPickerData` (returns ZC pages, categories, EZ-Pages, and PB landings when available), and rejection when deleting/renaming `header` or `footer`.
- `test_admin_js_zero_unsafe_dom_sinks`: static scan on `admin/includes/javascript/narvin_menus.js` and `catalog/includes/templates/default/jscript/narvin_menus.js` confirming zero `innerHTML`, `outerHTML`, `insertAdjacentHTML`, `alert(`, `confirm(`.

- [ ] **Step 2: Run test to verify Part 4 fails**

Run: `php tests/test_narvin_menus.php`
Expected: FAIL (`zcAjaxNarvinMenus` / `narvin_menus.js` do not exist yet).

- [ ] **Step 3: Implement `zcAjaxNarvinMenus`, `narvin_menus_sanitizer.php`, `admin/narvin_menus.php`, Admin CSS/JS & EN/ES lang files**

- `narvin_menus_sanitizer.php`: registers `AdminRequestSanitizer` `NULL_ACTION` strictly for `'nm_tree_json'` (`method => 'post'`, `pages => ['ajax', 'narvin_menus']`).
- `zcAjaxNarvinMenus.php`: implements all 6 endpoints using `MenuSanitizer` + `MenuRepository` + `LayoutRegistry`.
- `admin/narvin_menus.php` + `narvin_menus.css` + `narvin_menus.js`: two-pane workspace (menu sidebar with system badges, `[menu:<slug>]` copy pill, new/edit/delete `<dialog>` + tree editor with Up/Down/Indent/Outdent + drag-and-drop, multi-language label tabs, dynamic target pickers, layout/visibility selectors, native `<dialog>` modals). Zero `innerHTML`/`alert()`/`confirm()`.

- [ ] **Step 4: Run lint & Part 1–4 tests to verify they pass**

Run: `php -l custom/zc_plugins/NarvinMenus/v0.1.0/admin/narvin_menus.php custom/zc_plugins/NarvinMenus/v0.1.0/admin/includes/extra_datafiles/narvin_menus_sanitizer.php custom/zc_plugins/NarvinMenus/v0.1.0/catalog/includes/classes/ajax/zcAjaxNarvinMenus.php && php tests/test_narvin_menus.php`
Expected: Zero syntax errors, `Total failures: 0`.

- [ ] **Step 5: Commit Task 4**

```bash
git -C custom/zc_plugins add NarvinMenus/
git -C custom/zc_plugins commit -m "feat(narvin-menus): add Admin workspace UI, CSRF-guarded AJAX handler, and EN/ES translations"
git add tests/test_narvin_menus.php
git commit -m "test(narvin-menus): add Task 4 admin AJAX security and JS safety tests"
```

---

### Task 5: `Cartzilla8Template` Menu Overrides & Header/Footer Integration

**Files:**
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/menus/tpl_narvin_menus_navbar.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/menus/tpl_narvin_menus_footer_columns.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/menus/tpl_narvin_menus_list.php`
- Create: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/menus/tpl_narvin_menus_inline.php`
- Modify: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/headers/header_electronics.php:40-69,252-328`
- Modify: `custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/footers/footer_electronics.php:11-86`
- Modify: `custom/zc_plugins/Cartzilla8Template/CHANGELOG.md`
- Modify: `tests/test_narvin_menus.php` (append Part 5 tests)

**Interfaces:**
- Consumes: `NOTIFY_NARVIN_MENU_RENDER` slot (`$context = ['slug', 'layout', 'area', 'current_page_base']`, `$slotItems['narvin_menus']`), `$narvinMenu` immutable view payload inside `tpl_narvin_menus_<layout>.php`.
- Produces: Cartzilla 8 Bootstrap 5.3 visual overrides for `navbar` (including Electronics left `categories_mega` flyout + `dropdown`/`dropend` + `megamenu` columns), `footer_columns` (responsive `#footerLinks` accordion `< sm` + `row-cols-sm-<N>` columns `>= sm`), `list`, and `inline`.

- [ ] **Step 1: Append failing Part 5 tests (Cartzilla 8 header/footer slot + RF-2 + layout switching) to `tests/test_narvin_menus.php`**

Add assertions:
- `test_cartzilla8_header_renders_narvin_menus_and_falls_back_when_absent`:
  - With `NarvinMenus` active: `header_electronics.php` renders `Categories` mega trigger + seeded `header` links without duplicating hardcoded links.
  - With `header` disabled (`status = 0`): `$slotItems['narvin_menus'] === ''` and `header_electronics.php` renders NO hardcoded nav links (RF-2).
  - With `NarvinMenus` inactive (`$slotItems === []`): `header_electronics.php` falls back cleanly to standalone Categories + default links.
- `test_cartzilla8_footer_renders_dynamic_columns_and_honors_admin_layout_switch`:
  - With `footer` seeded (`footer_columns`): renders `#footerLinks` accordion with `Shop`, `Account`, `Information`, respecting `guest` vs `logged_in` items.
  - Changing `footer`'s `default_layout` to `'list'` or `'inline'` in `MenuRepository` causes `footer_electronics.php` (which passes `'layout' => ''`) to render the `list` / `inline` Cartzilla 8 override directly.
  - With `footer` disabled (`status = 0`): hides footer link columns instead of reverting to hardcoded links (RF-2).

- [ ] **Step 2: Run test to verify Part 5 fails**

Run: `php tests/test_narvin_menus.php`
Expected: FAIL (`header_electronics.php` and `footer_electronics.php` still emit hardcoded links / Cartzilla 8 overrides missing).

- [ ] **Step 3: Implement Cartzilla 8 menu view overrides, wire `header_electronics.php` & `footer_electronics.php`, and update `CHANGELOG.md`**

- Create the 4 `tpl_narvin_menus_*.php` views under `Cartzilla8Template/.../templates/menus/`, mapping neutral icon keys (`grid`, `computer`, `smartphone`, `tv`, `headphones`, `camera`, `gamepad`, `watch`, `speaker`, `home`, `zap`, `tag`, etc.) to `ci-*` icons cleanly; for `categories_mega` on `< lg` viewports inside `#navbarNav`, render an accessible nested collapse/accordion directly from the resolved `NarvinMenus` tree (avoiding `#cz8CategoriesOffcanvas` so custom category selections and depth limits are respected).
- Update `header_electronics.php`: emit `NOTIFY_NARVIN_MENU_RENDER` with `['slug' => 'header', 'layout' => '', 'area' => 'header_main', 'current_page_base' => $cz8CurrentPage]`; render `$slotItems` when `$slotItems !== []` (only falling back to hardcoded Categories + nav when `$slotItems === []`, and skipping the fallback category DB query when `$slotItems !== []`).
- Update `footer_electronics.php`: keep outer Brand/Contact (`col-lg-4`) and bottom copyright/IP bar + `NOTIFY_NARVIN_FOOTER_EXTRAS`; emit `NOTIFY_NARVIN_MENU_RENDER` with `['slug' => 'footer', 'layout' => '', 'area' => 'footer_main', 'current_page_base' => $cz8CurrentPage]` inside the right link area (`col-lg-8`); fall back to the 3 static columns only when `$slotItems === []`.
- Update `Cartzilla8Template/CHANGELOG.md` and `NarvinMenus/CHANGELOG.md` under `## [Unreleased]`.

- [ ] **Step 4: Run lint, `test_narvin_menus.php`, and existing Cartzilla 8 & PageBuilder regression tests**

Run:
```bash
php -l custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/headers/header_electronics.php \
       custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/partials/footers/footer_electronics.php \
       custom/zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/templates/menus/*.php && \
php tests/test_narvin_menus.php && \
php tests/test_cartzilla8_task3.php && \
php tests/test_cartzilla8_task4.php && \
php tests/test_cartzilla8_task5.php && \
php tests/test_cartzilla8_task6.php && \
php tests/test_cartzilla8_task7.php && \
php tests/test_cartzilla8_task8.php && \
php tests/test_pagebuilder_sliders.php
```
Expected: All scripts exit `0` with zero `E_ALL` diagnostics.

- [ ] **Step 5: Commit Task 5**

```bash
git -C custom/zc_plugins add NarvinMenus/CHANGELOG.md Cartzilla8Template/
git -C custom/zc_plugins commit -m "feat(cartzilla8): integrate NarvinMenus header and footer layouts via NOTIFY_NARVIN_MENU_RENDER"
git add tests/test_narvin_menus.php
git commit -m "test(narvin-menus): add Task 5 Cartzilla8 integration and fallback tests"
```

---

### Task 6: Live Docker Dev Verification, Plugin Install & Repo Hygiene

**Files:**
- Verify only (no feature edits unless smoke testing uncovers a bug)

- [ ] **Step 1: Validate Docker Compose configs and rebuild dev stack**

Run:
```bash
make validate && make dev-up
```
Expected: `narvin-zencart-1` is `Healthy`, `APP_ENV=development`, and `/var/www/html/zc_plugins/NarvinMenus/v0.1.0/manifest.php` is mounted inside the container alongside the 6 core plugins, `NarvinPageBuilder`, and `Cartzilla8Template`.

- [ ] **Step 2: Install & enable `NarvinMenus` in Zen Cart Plugin Manager and verify live storefront + Admin**

- In Zen Cart Admin (`https://localhost:8443/admin/`) → **Modules → Plugin Manager**, install and enable `NarvinMenus` (`v0.1.0`).
- Open **Tools → Narvin Menus**, confirm `header` and `footer` are seeded, create a custom test menu (`slug = test-promo`), add a link/category item, save, and verify:
  - Storefront `https://localhost:8443/` renders `header` (including `Categories` mega menu + nav links) and `footer` columns from `NarvinMenus`.
  - Placing `[menu:test-promo]` in a Zen Cart Banner or `NarvinPageBuilder` block (and the `narvin_menu` widget) renders the custom menu cleanly on the storefront.
  - Cleanup temporary test banner/menu if not desired for demo data.

- [ ] **Step 3: Run repository hygiene & shell verification suite**

Run:
```bash
make test && git -C zencart status -sb
```
Expected: `make test` passes all shell suites; `git -C zencart status -sb` shows no Narvin plugin/template files.
