---
name: versioning-zc-plugins
description: Use when creating, modifying, bugfixing, or releasing any private Zen Cart 3.0 plugin under custom/zc_plugins/, before editing plugin files.
---

# Versioning Private Zen Cart 3.0 Plugins

## Iron Rule

**Before editing any file under `custom/zc_plugins/<PluginKey>/`, check its highest `vX.Y.Z` directory.** Violating the letter of these rules is violating the spirit of the rules.

- **New plugins** start at `v0.1.0/`.
- **Highest version `< 1.0.0`** (`v0.1.0`..`v0.9.x`): edit in place (do NOT create a new version directory). Record every change under `## [Unreleased]` in `CHANGELOG.md`.
- **Highest version `>= 1.0.0`** (`v1.0.0` or higher): **NEVER edit `v<OLD>/` in place.** Copy `v<OLD>/` to `v<NEW>/` (`> 1.0.0`) first, edit only `v<NEW>/`, update dual changelogs, and upgrade via Admin → Modules → Plugin Manager → **Upgrade**.

## SemVer Bump Rules (When `>= 1.0.0`)

- `PATCH` (`v1.0.0` → `v1.0.1`): backwards-compatible bugfixes or minor CSS/text fixes.
- `MINOR` (`v1.0.0` → `v1.1.0`): backwards-compatible new features, widgets, routes, or config keys.
- `MAJOR` (`v1.0.0` → `v2.0.0`): breaking schema/API changes or plugin incompatibilities.

## 7-Step Bump Recipe (`>= 1.0.0`)

1. **Copy** `custom/zc_plugins/<PluginKey>/v<OLD>/` → `v<NEW>/`. Never mutate files inside `v<OLD>/`.
2. **Edit** only files inside `v<NEW>/`.
3. **Update `v<NEW>/manifest.php`**: set `'pluginVersion' => 'v<NEW>'` and `'changelog' => 'changelog.txt'`.
4. **Update `ScriptedInstaller::executeUpgrade($oldVersion)`** if the bump adds tables, columns, pages, or configuration keys. Keep it idempotent.
5. **Update `v<NEW>/changelog.txt`**: release notes for `v<NEW>` (plain text, `## v<NEW> - YYYY-MM-DD`, sections `Added` / `Changed` / `Fixed` / `Removed`).
6. **Prepend `custom/zc_plugins/<PluginKey>/CHANGELOG.md`** (Keep a Changelog format): add `## [v<NEW>] - YYYY-MM-DD` above older versions so cross-version history survives `v<OLD>/` cleanup.
7. **Apply in Zen Cart**: run Admin → Modules → Plugin Manager → **Upgrade** (never Uninstall/Reinstall on `>= 1.0.0`, which drops tables/data). Note: `compose.dev.yaml` binds `<PluginKey>/`, so `v<NEW>/` appears automatically.

## Pre-1.0 Rule (`< 1.0.0`)

1. Edit files directly inside `v0.x.y/`.
2. Maintain `custom/zc_plugins/<PluginKey>/CHANGELOG.md` with an `## [Unreleased]` section logging every change made.
3. Keep `'changelog' => ''` (or omit `changelog.txt`) until promoting to `v1.0.0`, when you move `[Unreleased]` into `## [v1.0.0]` and create `v1.0.0/changelog.txt`.

## Red Flags — STOP Immediately

- Editing any file inside `v1.0.0/` or higher without creating `v<NEW>/` first.
- Saying "the diff is only 2 lines" or "no DB migration needed".
- Relying on Git commits instead of `CHANGELOG.md` + `v<NEW>/changelog.txt`.
- Leaving `CHANGELOG.md` empty because a plugin is `< 1.0.0`.
- Suggesting Plugin Manager Uninstall + Install instead of **Upgrade** on `>= 1.0.0`.

## Rationalization Table

| Excuse | Reality |
|---|---|
| "Urgent 5-min demo — edit `v1.0.0/` directly, bump later" | Editing `v1.0.0/` breaks Zen Cart's versioned source-of-truth and masks what is deployed. Bump to `v1.0.1/` and click Upgrade (takes 10 seconds). |
| "It's just a 2-line fix with no DB migration" | Version bumps apply to ALL code changes once `>= 1.0.0`, regardless of diff size or DB schema impact. |
| "Git history is enough; changelogs add churn" | Zen Cart Plugin Manager reads `v<NEW>/changelog.txt`, and `CHANGELOG.md` preserves history after old version folders are cleaned up. |
| "Pre-1.0 plugins don't need a changelog yet" | `< 1.0.0` skips new version folders, NOT changelogs. Log every pre-1.0 change under `## [Unreleased]` in `CHANGELOG.md`. |
