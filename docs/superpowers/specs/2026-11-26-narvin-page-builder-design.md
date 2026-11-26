# Design Spec — Plugin 1: `NarvinPageBuilder` (`v1.0.0`)

## 1. Overview & Boundaries
- **Location:** `/Volumes/ExternalOffice/Projectes/Narvin/custom/zc_plugins/NarvinPageBuilder/v1.0.0/` (outside the public `zencart/` fork).
- **Docker wiring:** Individual bind mount in `compose.dev.yaml` (`./custom/zc_plugins/NarvinPageBuilder:/var/www/html/zc_plugins/NarvinPageBuilder`). Automatic production packaging via `infra/zencart/Dockerfile`.
- **Purpose:** Encapsulated Zen Cart 3.0 visual page builder (Elementor-style nested containers & extensible widgets) supporting multi-language zone overrides and standalone landing pages (`index.php?main_page=pb_page&slug=...`), shared as a dependency by `Cartzilla8Template` and `CartzillaTemplate`.

## 2. Database Schema (`database_tables.php`)
- `TABLE_NARVIN_PB_LAYOUTS` (`narvin_pb_layouts`): `layout_id`, `layout_key`, `layout_type` (`zone|landing`), `title`, `slug`, `template_key` (optional per-template override), `status`, `sort_order`, `created_at`, `updated_at`.
- `TABLE_NARVIN_PB_LAYOUT_CONTENT` (`narvin_pb_layout_content`): composite key `(layout_id, language_id)`, `tree_json` (MEDIUMTEXT), `meta_title`, `meta_description`, `updated_at`. Fallback to store default language when a secondary language has no saved content.
- `TABLE_NARVIN_PB_TEMPLATES` (`narvin_pb_templates`): `template_id`, `template_key`, `name`, `scope` (`page|section`), `category`, `source_plugin`, `tree_json`, `is_global` (supports linked global sections), `created_at`, `updated_at`.

## 3. Node Tree, Styling & Compilation
- **Recursive Node Model:** `['version' => 1, 'nodes' => [...]]` supporting `container` (nestable up to `MAX_DEPTH = 6`, `MAX_NODES = 250`) and `widget`.
- **Per-Node Style & Advanced Controls (`StyleSanitizer` + `CssCompiler`):**
  - Responsive spacing (`mt/mr/mb/ml/pt/pr/pb/pl`) across `desktop`, `tablet` (`<=991.98px`), `mobile` (`<=767.98px`).
  - Background (color, gradient, image, size, position, repeat, overlay color + opacity).
  - Typography/border/shadow (`text_color`, `text_align`, `border` width/style/color/radius, `shadow`).
  - Container layout (`width` container/container-fluid/full/boxed, `max_width`, `direction` row/column, `wrap`, `justify`, `align`, `gap`, `col_xs/sm/md/lg/xl`, `min_height`).
  - Advanced (`custom_id`, `custom_classes`, `hide_on` mobile/tablet/desktop).
- **Scoped CSS Output:** `CssCompiler` outputs `[data-npb-id="..."]` CSS rules in `<style class="npb-layout-styles">` rather than inline `style="..."`.

## 4. Extensible Widget Registry & Core Widgets
- `WidgetRegistry` registers 11 core widgets and dispatches `NOTIFY_NARVIN_PB_REGISTER_WIDGETS` so template plugins (`Cartzilla8Template`, `CartzillaTemplate`) or third-party plugins can register custom widgets or template variants and override widget view files via `pagebuilder/widgets/<type>.php`.
- **11 Core Widgets:** `heading`, `text`, `image`, `button`, `html`, `spacer_divider`, `slider`, `banner_countdown`, `product_grid`, `category_grid`, `global_template`.

## 5. Admin Visual Editor & Security Controls
- **Admin UI:** Dashboard (Zones, Landings, Template Library) + 3-panel visual drag-and-drop editor (Toolbar with language & device preview + Undo/Redo, Palette/Schema Inspector with Content/Style/Advanced tabs, Canvas with drag-and-drop nesting + native `<dialog>` modals).
- **Security Controls:**
  - `zcAjaxNarvinPageBuilder` enforces `IS_ADMIN_FLAG`, active `admin_id`, page/superuser RBAC, `POST` method, and CSRF (`zen_request_has_valid_csrf_token()`) inside `assertAdminAuthorized()` on every method.
  - Parameterized SQL (`bindVars` / `zen_db_perform`), `zen_output_string_protected()` on outputs, strict JSON allow-list sanitization (`TreeSanitizer`, `StyleSanitizer`, `HtmlSanitizer`).
  - `AdminRequestSanitizer` scoped `NULL_ACTION` only on `npb_tree_json` / `npb_import_json` for POST to `['ajax', 'narvin_page_builder']`.
  - Safe media uploads in `images/pagebuilder/` (`finfo` + `getimagesize`, allow-list `jpg/jpeg/png/webp/gif`, 5 MB cap, random hex filenames, `realpath` confinement, `.htaccess` blocking PHP execution).
  - Zero `innerHTML`/`insertAdjacentHTML`/`alert()`/`confirm()` in Vanilla JS; compliant native `<dialog>` elements.

## 6. Verification Plan
- PHP syntax lint on all plugin PHP files.
- Dev stack mount check (`make dev-up`) confirming `NarvinPageBuilder` and Zen Cart's 6 built-in plugins coexist.
- Real Zen Cart `BasePluginInstaller` install/dependent-disable verification, schema/widget/sanitizer/CSS compiler/landing page (`main_page=pb_page&slug=demo-builder`) end-to-end checks, unauthenticated AJAX fail-closed check, and `make prod-build` + `tests/test_compose_config.sh` + `tests/test_zencart_image.sh`.
