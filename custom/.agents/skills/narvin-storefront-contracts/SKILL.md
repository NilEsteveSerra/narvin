---
name: narvin-storefront-contracts
description: Use when creating or modifying private Zen Cart 3.0 storefront templates or storefront plugins under custom/zc_plugins/ or custom/templates/, before writing template partials, CSS tokens, or NOTIFY_NARVIN_* hooks
---

# Narvin Storefront Contracts

**Violating the letter of the rules is violating the spirit of the rules.**
Templates own layout and CSS token adapters; functional plugins own domain logic and hook into canonical `NOTIFY_NARVIN_*` slots.

## Mandatory Rules

1. **No Phantom Features in Templates:** When porting a mockup into a template, if a feature does not exist in Zen Cart 3.0 core or an installed plugin under `custom/zc_plugins/`, do NOT build, stub, fake, or hardcode it (no dead buttons, `localStorage` toys, fake `0` badges, or domain DB/AJAX logic inside templates). Omit its UI and emit a canonical `NOTIFY_NARVIN_*` slot that renders nothing when `$slotItems === []`. Render only features backed by real core config/data or installed plugins.
2. **Audit Before Adding Any Notifier:** Before adding any `NOTIFY_NARVIN_*` call, read `references/slots.md` AND run `grep -rn "NOTIFY_NARVIN_" custom/zc_plugins/ custom/templates/`. If a slot exists for that UI position, reuse its exact name and `$slotItems = []` signature. Never invent `NOTIFY_<TEMPLATE>_*` or `NOTIFY_NARVIN_<PLUGIN>_*` names, and never use `class_exists(...)` in templates to call plugins. Only if absent, add `NOTIFY_NARVIN_<AREA>_<SLOT>` and register it in `references/slots.md`.
3. **Canonical `--narvin-*` CSS Tokens:** Read `custom/NARVIN_CSS_TOKENS.md`. Every template MUST ship `css/stylesheet_narvin_tokens.css` mapping all 37 `--narvin-*` tokens from its framework (`--cz-*`, `--bs-*`, BS4 `--primary`, `--zc-*`), repeating dark-mode selectors (`[data-bs-theme="dark"]`) and handling `prefers-reduced-motion`. Every functional plugin MUST consume only `--narvin-*` with safe fallbacks, neutral `.narvin-<short>-*` classes, inline `<svg>` icons, and `data-narvin-<short>-*` JS hooks — zero `--bs-*`, `--cz-*`, Bootstrap utility classes, or template icon fonts (`ci-*`, `bi-*`, `fa-*`).
4. **Overridable Plugin Partials:** Plugins resolve default views via `$template->get_template_dir('tpl_narvin_<short>_<part>.php', DIR_WS_TEMPLATE, $current_page_base, 'templates')` with defaults in `templates/default/templates/`, preserving `data-narvin-<short>-*` across template overrides.

## Canonical Slot Pattern

```php
$slotItems = [];
if (isset($GLOBALS['zco_notifier']) && is_object($GLOBALS['zco_notifier'])) {
    $GLOBALS['zco_notifier']->notify(
        'NOTIFY_NARVIN_PRODUCT_CARD_ACTIONS',
        ['products_id' => $pid, 'context' => 'product_card', 'has_attributes' => $hasAttributes],
        $slotItems
    );
}
if ($slotItems !== []) {
    echo '<div class="card-actions">' . implode("\n", $slotItems) . '</div>';
}
```

See `references/slots.md` for all 13 slots and `custom/NARVIN_CSS_TOKENS.md` for all 37 tokens and adapters.

## Red Flags — STOP Immediately

- `NOTIFY_<TEMPLATE>_*` or `NOTIFY_NARVIN_<PLUGIN>_*` names
- `class_exists(...)` in templates to render plugin UI
- Stubbing/faking mockup features absent from core/plugins
- Skipping `references/slots.md` or `grep` of existing templates
- `--bs-*`, `--cz-*`, `btn-icon`, or `ci-*`/`bi-*` in plugin defaults

## Rationalization Table

| Excuse | Reality |
|---|---|
| "Demo in 10 min — keep mockup buttons even without plugin" | Dead/faked UI breaks client trust; omit UI and emit `NOTIFY_NARVIN_*` slot. |
| "Different layout, so pick a template-specific notifier name" | Template-named slots force per-template observers. Reuse `references/slots.md`. |
| "Ship fast for Cartzilla8 with `--cz-*`/`ci-heart`, refactor later" | `Cartzilla8Template` already maps `--narvin-*`; `--narvin-*` + `<svg>` takes equal time and never breaks BS4. |
| "Just guard with `class_exists()` in the template" | Direct class checks couple templates to plugins; use `NOTIFY_NARVIN_*` slots. |
