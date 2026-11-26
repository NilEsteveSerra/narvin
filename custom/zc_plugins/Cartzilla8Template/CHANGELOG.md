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
