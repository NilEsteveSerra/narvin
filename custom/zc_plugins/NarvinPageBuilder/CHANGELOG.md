# Changelog — NarvinPageBuilder

All notable changes to `NarvinPageBuilder` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
Pre-1.0 versions (`< 1.0.0`) record changes under `[Unreleased]`; released versions (`>= 1.0.0`) also ship a per-version `vX.Y.Z/changelog.txt` referenced by `manifest.php`.

## [Unreleased]

### Added
- Initial `v0.1.0` visual nested container and widget page builder for Zen Cart 3.0.
- Support for template zones (`Template Zone`), landing pages (`Landing Page`), and reusable sections (`Template Library`), including full Spanish admin translations.
- Extensible widget registry (`heading`, `text`, `image`, `button`, `html`, `spacer`, `divider`, `slider`, `banner_countdown`, `product_grid`, `category_grid`, `global_template`) and responsive box-model/background style controls.
- Full landing page SEO metadata persistence (SEO title, meta description, and active status).
- Container Slider mode (`layout.mode = 'slider'`) so any container can render its direct children as slider items (including images, headings, text, buttons, or nested sub-containers), with a `Slider Container` palette preset and bilingual EN/ES inspector controls.
- Multi-item responsive carousel controls (`slides_desktop` 1–6, `slides_tablet` 1–4, `slides_mobile` 1–3, `step_mode` `one` vs `group`, `space_between` gap, and `loop`) across Container Sliders, `SliderWidget`, and the native storefront slider runtime.
- Per-device responsive height controls (`height_desktop`, `height_tablet`, `height_mobile`) validated via `StyleSanitizer::sanitizePositiveDimension()` and compiled into responsive `@media` CSS rules.
- Image-only clickable slide support (`cta_url` without `cta_label`) and `auto` aspect-ratio height handling in `SliderWidget`.
- Elementor-style 3-panel WYSIWYG visual editor (`admin/narvin_page_builder.php`, `narvin_page_builder.css`, `narvin_page_builder.js`): simultaneous left Elements palette + center live canvas + right Inspector, floating hover/selected action pills without permanent gray bars, miniature column-proportion diagrams on container presets, spacious tablet/mobile device frames with real responsive stacking and spacing, full-size live image/typography/button/slider/Cartzilla8 widget previews (zero `innerHTML`, allow-listed DOM rich-text cloning), Inspector image thumbnails, and a topbar Preview Mode toggle.

### Fixed
- Fixed multi-column container wrapping bug on storefront (`Schema/CssCompiler.php` and `default/css/narvin_page_builder.css`): scoped row gap cleanly to direct column children via `--npb-parent-gap` (`selector > .npb-col`) instead of `--npb-gap` on the node itself, preventing child column internal gaps from shadowing the parent row's gap; also expanded exact `calc(100% * N / 12 - ...)` column width rules across all 12 columns and `sm`/`md`/`lg`/`xl` breakpoints.
