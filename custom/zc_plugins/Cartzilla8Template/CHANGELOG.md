# Changelog — Cartzilla8Template

All notable changes to `Cartzilla8Template` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Pre-1.0 versions (`< 1.0.0`) record changes under `[Unreleased]`; released versions (`>= 1.0.0`) also ship a per-version `vX.Y.Z/changelog.txt` referenced by `manifest.php`.

## [Unreleased]

### Added
- Initial `v0.1.0` encapsulated Zen Cart 3.0 template plugin scaffolding (`manifest.php`, `filenames.php`, Docker bind mount).
- Dependency guard in `ScriptedInstaller` (`validateInstall()` and `validateEnable()`) requiring `NarvinPageBuilder` (`status = 1`), plus `CARTZILLA8_SETTINGS_JSON` default configuration key and `toolsCartzilla8Theme` admin page registration.
- Bilingual installer messages (`english` and `spanish`).
- Pre-compiled Cartzilla 8 runtime CSS, JS, fonts, icons, app-icons, and minified vendor assets (`swiper`, `glightbox`, `drift-zoom`, `simplebar`, `choices.js`, `nouislider`, `timezz`, `list.js`), excluding demo `assets/img/` photography.
- `ThemeConfig` engine (`catalog/includes/classes/Config/ThemeConfig.php`) with 5 allow-listed presets, part inheritance, RGB/subtle/emphasis palette derivation, dual-font allow-list (local Inter/System + 9 Google Fonts), custom `--cz-*` variable validation, and XSS-hardened custom CSS sanitizer.
- Dedicated Admin Theme Customizer (`admin/cartzilla8_theme.php`), `AdminRequestSanitizer` exception (`cartzilla8_sanitizer.php`), bilingual EN/ES page translations (`lang.cartzilla8_theme.php`), and conditional Tools menu registration (`lang.cartzilla8_menu.php` active only when `cartzilla8` is selected in `TABLE_TEMPLATE_SELECT`).
- Base `cartzilla8` template chrome (`template_info.php`, `template_settings.php`), clean CSS/JS loaders (`common/html_header*.php` skipping `template_default/css/*`), `common/tpl_main_page.php` full-width vs listing filter sidebar layout discipline, and all 14 `common/*.php` templates.
- `zcObserverCartzilla8Template` (`catalog/includes/classes/observers/auto.Cartzilla8Template.php`) converting `zenCssButton()` buttons to clean Bootstrap 5 markup without inline mouse handlers and registering Cartzilla 8 variants with `NarvinPageBuilder`'s `WidgetRegistry`.
- `zcAjaxCartzilla8` (`catalog/includes/classes/ajax/zcAjaxCartzilla8.php`) providing CSRF-protected `cartSummary`, `cartAdd`, `cartUpdate`, `cartRemove`, `liveSearch`, and `quickView` endpoints with attribute-product guards and `$db->bindVars()` parameterization.
- `stylesheet_cartzilla8_bridge.css` and safe ES6+ `jscript_cartzilla8.js` (2-state/3-state dark mode switcher with FOUC prevention and cross-tab sync, offcanvas cart, live search, quick view, and vendor hydration using zero unsafe DOM sinks).
- Shared and Electronics partials (`page_shell_start/end`, `breadcrumb`, `pagination`, `offcanvas_cart`, `offcanvas_categories`, `quick_view_modal`, `headers/header_electronics`, `footers/footer_electronics`, `cards/product_card_electronics`, `cards/product_card_renderer`) plus bilingual EN/ES `lang.cartzilla8.php`.
- Five exclusive `NarvinPageBuilder` widgets (`HeroSliderWidget`/`cz8_hero_slider`, `BentoPromoWidget`/`cz8_bento_promo`, `BenefitsBarWidget`/`cz8_benefits_bar`, `BrandStripWidget`/`cz8_brand_strip`, `DealCountdownWidget`/`cz8_deal_countdown`) registered via `NOTIFY_NARVIN_PB_REGISTER_WIDGETS` with `getCustomViewPath()` admin-preview fallback and strict `HtmlSanitizer` settings validation.
- Five Cartzilla 8 core `NarvinPageBuilder` widget view overrides (`slider.php`, `product_grid.php`, `category_grid.php`, `banner_countdown.php`, `button.php`) using Swiper, Timezz, `ci-*` icons, `render_cartzilla8_product_card()`, and LCP/lazy image loading priorities (`fetchpriority="high"` on first LCP slide only; `fetchpriority="low" loading="lazy"` on hidden slides; `loading="lazy"` below the fold).
- Idempotent Electronics homepage seeding in `ScriptedInstaller` (`cz8_home_electronics` in `TABLE_NARVIN_PB_TEMPLATES` and active `home_main_electronics` zone in `TABLE_NARVIN_PB_LAYOUTS` / `TABLE_NARVIN_PB_LAYOUT_CONTENT` across installed languages), plus `validateUpgrade()` dependency check and `executeUninstall()` config group and seed cleanup.
- Task 5 storefront template overrides (`templates/`): `tpl_index_default.php` (`PageBuilderRenderer` `home_main` / `home_main_<preset>` integration with centerbox suppression and Cartzilla 8 fallback homepage), `tpl_index_categories.php` (`category_top` / `category_bottom` zones), `tpl_index_product_list.php`, `tpl_products_all_default.php`, `tpl_products_new_default.php`, `tpl_specials_default.php`, `tpl_featured_products_default.php`, `tpl_featured_categories_default.php`, `tpl_brands_default.php`, `tpl_search_default.php`, `tpl_search_result_default.php`, and all 10 `tpl_modules_*` overrides wired to `render_cartzilla8_product_card()`, `#shopFilters` mobile filter offcanvas drawer, and Bootstrap pagination.
- Task 5 sidebox overrides (`sideboxes/`): all 30 `tpl_*.php` sideboxes matching `template_default/sideboxes/` styled with Bootstrap 5.3 accordions, `.list-group-flush`, pills, input groups, and `ci-*` icons with full `zen_output_string_protected()` escaping and `loading="lazy"` images.

### Fixed
- Fixed PHP 8 pass-by-reference fatal error in `common/main_template_vars.php` by initializing `$body_code = $body_code ?? '';` before passing `$body_code` to `$zco_notifier->notify('NOTIFY_MAIN_TEMPLATE_VARS_END', $template_dir, $body_code)`.
- Fixed `sideboxes/tpl_ezpages.php` handling of core `page_open_new_window == '1'` links (`" rel="noreferrer noopener" target="_blank`), `sideboxes/tpl_whos_online.php` `&nbsp;` + `<br>` normalization, and `templates/tpl_index_product_list.php` nested `$cPath` leaf resolution with `$db->bindVars()`.
