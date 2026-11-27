# AGENTS.md — Private Extensions (`custom/`)

Mandatory rules for all AI coding agents working under `custom/`.

## 1. Mandatory Plugin Versioning Skill

Before creating, modifying, bugfixing, or releasing any plugin under `custom/zc_plugins/`, you **MUST** load and follow:

- [`versioning-zc-plugins`](.agents/skills/versioning-zc-plugins/SKILL.md) (`custom/.agents/skills/versioning-zc-plugins/SKILL.md`)

### Core Threshold Rule (Summary)

- **New plugins:** start at `v0.1.0/`.
- **Highest version `< 1.0.0` (`v0.1.0`..`v0.9.x`):** edit in place; do **not** create a new version directory. Record all changes under `## [Unreleased]` in `custom/zc_plugins/<PluginKey>/CHANGELOG.md`.
- **Highest version `>= 1.0.0`:** **never** edit an existing `vX.Y.Z/` directory in place. Copy `v<OLD>/` to `v<NEW>/` (`> 1.0.0`), apply edits only inside `v<NEW>/`, update `manifest.php` (`pluginVersion` and `'changelog' => 'changelog.txt'`), update both `CHANGELOG.md` and `v<NEW>/changelog.txt`, and run Admin → Modules → Plugin Manager → **Upgrade** (never Uninstall/Reinstall).

## 2. Mandatory Storefront Contracts Skill

Before creating or modifying any storefront template or storefront plugin under `custom/zc_plugins/` or `custom/templates/`, you **MUST** load and follow:

- [`narvin-storefront-contracts`](.agents/skills/narvin-storefront-contracts/SKILL.md) (`custom/.agents/skills/narvin-storefront-contracts/SKILL.md`)
- CSS design token reference: [`NARVIN_CSS_TOKENS.md`](NARVIN_CSS_TOKENS.md) (`custom/NARVIN_CSS_TOKENS.md`)

## 3. Repository & Docker Rules

- `custom/zc_plugins/` is tracked in its own independent Git repository (`https://github.com/NilEsteveSerra/plugins-zencart.git`) and ignored by the parent `Narvin/` repository. Make plugin commits inside `custom/zc_plugins/`.
- **Never** write private plugins, templates, secrets, or changelogs inside `zencart/` (keep `git -C zencart status -sb` clean).
- When adding a **new** plugin key under `custom/zc_plugins/<PluginKey>/`, add an individual bind mount in `compose.dev.yaml` under `services.zencart.volumes`:
  ```yaml
  - ./custom/zc_plugins/<PluginKey>:/var/www/html/zc_plugins/<PluginKey>
  ```
  Adding a new `vX.Y.Z/` subfolder inside an already-mounted `<PluginKey>/` does **not** require changing `compose.dev.yaml`.
