# Narvin Storefront CSS Design Tokens (`--narvin-*`)

All private Zen Cart 3.0 storefront plugins (`NarvinWishlist`, `NarvinCompare`, etc.) and templates under `custom/` share a single canonical CSS variable contract prefixed with `--narvin-*`.

- **Plugins** consume `--narvin-*` with safe fallbacks and framework-agnostic classes (no `--bs-*`, `--cz-*`, or Bootstrap utility classes in plugin default markup/CSS).
- **Templates** map their own CSS framework (Cartzilla 8 `--cz-*`, Bootstrap 5 `--bs-*`, Bootstrap 4 `--primary`, custom `--zc-*`, or plain CSS) onto `--narvin-*` inside a stylesheet named `stylesheet_narvin_tokens.css` so Zen Cart's CSS loader includes it automatically.

---

## Canonical Token Reference

| Group | Token | Purpose | Recommended Plugin Fallback |
|---|---|---|---|
| **Brand & status** | `--narvin-primary` | Primary brand action color | `#1d4ed8` |
| | `--narvin-primary-contrast` | Foreground text/icon on `--narvin-primary` | `#ffffff` |
| | `--narvin-secondary` | Secondary brand action color | `#64748b` |
| | `--narvin-secondary-contrast` | Foreground text/icon on `--narvin-secondary` | `#ffffff` |
| | `--narvin-accent` | Active toggle/highlight (e.g. active wishlist heart) | `#dc2626` |
| | `--narvin-success` | Positive status / confirmation | `#16a34a` |
| | `--narvin-warning` | Warning / caution status | `#d97706` |
| | `--narvin-danger` | Error / destructive status | `#dc2626` |
| | `--narvin-primary-subtle` | Tinted background for primary callouts/badges | `#eff6ff` |
| | `--narvin-success-subtle` | Tinted background for success alerts/badges | `#f0fdf4` |
| | `--narvin-warning-subtle` | Tinted background for warning alerts/badges | `#fffbeb` |
| | `--narvin-danger-subtle` | Tinted background for danger alerts/badges | `#fef2f2` |
| **Surfaces** | `--narvin-surface` | Primary page/card background | `#ffffff` |
| | `--narvin-surface-alt` | Muted/secondary surface and hover tint | `#f1f5f9` |
| | `--narvin-surface-elevated` | Elevated panels (modals, dropdowns, toasts) | `#ffffff` |
| **Text** | `--narvin-text` | Primary body copy | `#1f2937` |
| | `--narvin-text-muted` | Secondary/helper copy | `#6b7280` |
| | `--narvin-heading-color` | Section and widget headings | `#111827` |
| **Borders & focus** | `--narvin-border` | Default divider/card/button border | `rgba(0, 0, 0, 0.12)` |
| | `--narvin-border-strong` | Input and interactive control border | `rgba(0, 0, 0, 0.25)` |
| | `--narvin-focus-ring` | `:focus-visible` box-shadow | `0 0 0 0.25rem rgba(29, 78, 216, 0.25)` |
| **Shape & elevation** | `--narvin-radius-sm` | Compact corners (badges, small buttons) | `0.375rem` |
| | `--narvin-radius` | Standard control/card corners | `0.5rem` |
| | `--narvin-radius-lg` | Large container/modal corners | `0.75rem` |
| | `--narvin-radius-pill` | Pill/circular buttons and badges | `9999px` |
| | `--narvin-shadow-sm` | Subtle elevation (cards, popovers) | `0 0.25rem 0.75rem rgba(0, 0, 0, 0.08)` |
| | `--narvin-shadow` | High elevation (modals, drawers, toasts) | `0 0.5rem 2rem rgba(0, 0, 0, 0.14)` |
| **Typography** | `--narvin-font-family` | Base UI font family | `system-ui, -apple-system, sans-serif` |
| | `--narvin-font-heading` | Heading font family | `var(--narvin-font-family)` |
| | `--narvin-font-size-sm` | Small UI label size | `0.875rem` |
| | `--narvin-font-size` | Base body font size | `1rem` |
| | `--narvin-font-size-lg` | Prominent button/title font size | `1.125rem` |
| **Controls, motion & layers** | `--narvin-control-height` | Standard icon/button control height | `2.5rem` |
| | `--narvin-transition` | Standard UI state transition | `150ms ease` |
| | `--narvin-z-dropdown` | Dropdown/popover z-index | `1000` |
| | `--narvin-z-modal` | Modal/drawer z-index | `1055` |
| | `--narvin-z-toast` | Toast notification z-index | `1090` |

> **Important CSS Cascade Rule:** CSS resolves `var(--...)` on the element where the token is declared. Whenever a template switches theme tokens on an attribute selector (such as `[data-bs-theme="dark"]`), repeat the selector on the `--narvin-*` declaration block so dark mode automatically propagates to every plugin.

---

## Template Adapters (Copy-Paste Recipes)

### 1. Cartzilla 8 (`--cz-*`, Bootstrap 5.3 compiled with `--cz-` prefix)

Already implemented in:
- [`Cartzilla8Template/.../css/stylesheet_narvin_tokens.css`](zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/templates/cartzilla8/css/stylesheet_narvin_tokens.css)
- [`ThemeConfig.php`](zc_plugins/Cartzilla8Template/v0.1.0/catalog/includes/classes/Config/ThemeConfig.php) emits `--cz-*-contrast` alongside `--cz-*` and `--cz-*-rgb`.

### 2. Bootstrap 5.3 (`--bs-*` + `[data-bs-theme="dark"]`)

```css
:root,
[data-bs-theme="light"],
[data-bs-theme="dark"] {
  --narvin-primary: var(--bs-primary, #0d6efd);
  --narvin-primary-contrast: #ffffff;
  --narvin-secondary: var(--bs-secondary, #6c757d);
  --narvin-secondary-contrast: #ffffff;
  --narvin-accent: var(--bs-danger, var(--bs-primary, #dc3545));
  --narvin-success: var(--bs-success, #198754);
  --narvin-warning: var(--bs-warning, #ffc107);
  --narvin-danger: var(--bs-danger, #dc3545);
  --narvin-primary-subtle: var(--bs-primary-bg-subtle, #cfe2ff);
  --narvin-success-subtle: var(--bs-success-bg-subtle, #d1e7dd);
  --narvin-warning-subtle: var(--bs-warning-bg-subtle, #fff3cd);
  --narvin-danger-subtle: var(--bs-danger-bg-subtle, #f8d7da);

  --narvin-surface: var(--bs-body-bg, #ffffff);
  --narvin-surface-alt: var(--bs-secondary-bg, #e9ecef);
  --narvin-surface-elevated: var(--bs-body-bg, #ffffff);

  --narvin-text: var(--bs-body-color, #212529);
  --narvin-text-muted: var(--bs-secondary-color, rgba(33, 37, 41, 0.75));
  --narvin-heading-color: var(--bs-heading-color, inherit);

  --narvin-border: var(--bs-border-color, #dee2e6);
  --narvin-border-strong: var(--bs-border-color, #adb5bd);
  --narvin-focus-ring: 0 0 0 var(--bs-focus-ring-width, 0.25rem) var(--bs-focus-ring-color, rgba(13, 110, 253, 0.25));

  --narvin-radius-sm: var(--bs-border-radius-sm, 0.25rem);
  --narvin-radius: var(--bs-border-radius, 0.375rem);
  --narvin-radius-lg: var(--bs-border-radius-lg, 0.5rem);
  --narvin-radius-pill: var(--bs-border-radius-pill, 50rem);
  --narvin-shadow-sm: var(--bs-box-shadow-sm, 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075));
  --narvin-shadow: var(--bs-box-shadow, 0 0.5rem 1rem rgba(0, 0, 0, 0.15));

  --narvin-font-family: var(--bs-body-font-family, system-ui, sans-serif);
  --narvin-font-heading: var(--bs-body-font-family, system-ui, sans-serif);
  --narvin-font-size-sm: calc(var(--bs-body-font-size, 1rem) * 0.875);
  --narvin-font-size: var(--bs-body-font-size, 1rem);
  --narvin-font-size-lg: calc(var(--bs-body-font-size, 1rem) * 1.125);

  --narvin-control-height: 2.5rem;
  --narvin-transition: 150ms ease;
  --narvin-z-dropdown: 1000;
  --narvin-z-modal: 1055;
  --narvin-z-toast: 1090;
}

[data-bs-theme="dark"] {
  --narvin-surface-elevated: var(--bs-tertiary-bg, #2b3035);
  --narvin-shadow-sm: 0 0.125rem 0.5rem rgba(0, 0, 0, 0.35);
  --narvin-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.5);
}

@media (prefers-reduced-motion: reduce) {
  :root {
    --narvin-transition: 0ms linear;
  }
}
```

### 3. Bootstrap 5.0–5.2 (`--bs-*` without `-subtle` / `secondary-bg` / `data-bs-theme`)

```css
:root {
  --narvin-primary: var(--bs-primary, #0d6efd);
  --narvin-primary-contrast: #ffffff;
  --narvin-secondary: var(--bs-secondary, #6c757d);
  --narvin-secondary-contrast: #ffffff;
  --narvin-accent: var(--bs-danger, #dc3545);
  --narvin-success: var(--bs-success, #198754);
  --narvin-warning: var(--bs-warning, #ffc107);
  --narvin-danger: var(--bs-danger, #dc3545);
  --narvin-primary-subtle: #cfe2ff;
  --narvin-success-subtle: #d1e7dd;
  --narvin-warning-subtle: #fff3cd;
  --narvin-danger-subtle: #f8d7da;

  --narvin-surface: var(--bs-body-bg, #ffffff);
  --narvin-surface-alt: var(--bs-gray-100, #f8f9fa);
  --narvin-surface-elevated: var(--bs-body-bg, #ffffff);

  --narvin-text: var(--bs-body-color, #212529);
  --narvin-text-muted: var(--bs-gray-600, #6c757d);
  --narvin-heading-color: var(--bs-body-color, #212529);

  --narvin-border: var(--bs-gray-300, #dee2e6);
  --narvin-border-strong: var(--bs-gray-400, #ced4da);
  --narvin-focus-ring: 0 0 0 0.25rem rgba(var(--bs-primary-rgb, 13, 110, 253), 0.25);

  --narvin-radius-sm: 0.25rem;
  --narvin-radius: 0.375rem;
  --narvin-radius-lg: 0.5rem;
  --narvin-radius-pill: 50rem;
  --narvin-shadow-sm: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
  --narvin-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);

  --narvin-font-family: var(--bs-body-font-family, system-ui, sans-serif);
  --narvin-font-heading: var(--bs-body-font-family, system-ui, sans-serif);
  --narvin-font-size-sm: 0.875rem;
  --narvin-font-size: var(--bs-body-font-size, 1rem);
  --narvin-font-size-lg: 1.125rem;

  --narvin-control-height: 2.5rem;
  --narvin-transition: 150ms ease;
  --narvin-z-dropdown: 1000;
  --narvin-z-modal: 1055;
  --narvin-z-toast: 1090;
}

@media (prefers-reduced-motion: reduce) {
  :root {
    --narvin-transition: 0ms linear;
  }
}
```

### 4. Bootstrap 4 (`--primary`, no `--bs-*` surface/radius variables)

```css
:root {
  --narvin-primary: var(--primary, #007bff);
  --narvin-primary-contrast: #ffffff;
  --narvin-secondary: var(--secondary, #6c757d);
  --narvin-secondary-contrast: #ffffff;
  --narvin-accent: var(--danger, #dc3545);
  --narvin-success: var(--success, #28a745);
  --narvin-warning: var(--warning, #ffc107);
  --narvin-danger: var(--danger, #dc3545);
  --narvin-primary-subtle: #cce5ff;
  --narvin-success-subtle: #d4edda;
  --narvin-warning-subtle: #fff3cd;
  --narvin-danger-subtle: #f8d7da;

  --narvin-surface: #ffffff;
  --narvin-surface-alt: var(--light, #f8f9fa);
  --narvin-surface-elevated: #ffffff;

  --narvin-text: #212529;
  --narvin-text-muted: var(--secondary, #6c757d);
  --narvin-heading-color: #212529;

  --narvin-border: #dee2e6;
  --narvin-border-strong: #ced4da;
  --narvin-focus-ring: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);

  --narvin-radius-sm: 0.2rem;
  --narvin-radius: 0.25rem;
  --narvin-radius-lg: 0.3rem;
  --narvin-radius-pill: 50rem;
  --narvin-shadow-sm: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
  --narvin-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);

  --narvin-font-family: var(--font-family-sans-serif, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif);
  --narvin-font-heading: var(--font-family-sans-serif, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif);
  --narvin-font-size-sm: 0.875rem;
  --narvin-font-size: 1rem;
  --narvin-font-size-lg: 1.25rem;

  --narvin-control-height: 2.375rem;
  --narvin-transition: 150ms ease;
  --narvin-z-dropdown: 1000;
  --narvin-z-modal: 1050;
  --narvin-z-toast: 1080;
}

@media (prefers-reduced-motion: reduce) {
  :root {
    --narvin-transition: 0ms linear;
  }
}
```

### 5. Custom / Non-Bootstrap Template (`--zc-*` or plain CSS)

```css
:root {
  --narvin-primary: var(--zc-primary, #1d4ed8);
  --narvin-primary-contrast: var(--zc-primary-contrast, #ffffff);
  --narvin-secondary: var(--zc-secondary, #64748b);
  --narvin-secondary-contrast: var(--zc-secondary-contrast, #ffffff);
  --narvin-accent: var(--zc-accent, var(--zc-danger, #dc2626));
  --narvin-success: var(--zc-success, #16a34a);
  --narvin-warning: var(--zc-warning, #d97706);
  --narvin-danger: var(--zc-danger, #dc2626);
  --narvin-primary-subtle: var(--zc-primary-subtle, #eff6ff);
  --narvin-success-subtle: var(--zc-success-subtle, #f0fdf4);
  --narvin-warning-subtle: var(--zc-warning-subtle, #fffbeb);
  --narvin-danger-subtle: var(--zc-danger-subtle, #fef2f2);

  --narvin-surface: var(--zc-bg, #ffffff);
  --narvin-surface-alt: var(--zc-bg-alt, #f1f5f9);
  --narvin-surface-elevated: var(--zc-bg-elevated, var(--zc-bg, #ffffff));

  --narvin-text: var(--zc-text, #1f2937);
  --narvin-text-muted: var(--zc-text-muted, #6b7280);
  --narvin-heading-color: var(--zc-heading-color, var(--zc-text, #111827));

  --narvin-border: var(--zc-border, #e5e7eb);
  --narvin-border-strong: var(--zc-border-strong, #cbd5e1);
  --narvin-focus-ring: 0 0 0 0.2rem var(--zc-focus-ring-color, rgba(29, 78, 216, 0.25));

  --narvin-radius-sm: var(--zc-radius-sm, 0.375rem);
  --narvin-radius: var(--zc-radius, 0.5rem);
  --narvin-radius-lg: var(--zc-radius-lg, 0.75rem);
  --narvin-radius-pill: var(--zc-radius-pill, 9999px);
  --narvin-shadow-sm: var(--zc-shadow-sm, 0 2px 8px rgba(0, 0, 0, 0.06));
  --narvin-shadow: var(--zc-shadow, 0 8px 24px rgba(0, 0, 0, 0.12));

  --narvin-font-family: var(--zc-font-family, system-ui, -apple-system, sans-serif);
  --narvin-font-heading: var(--zc-font-heading, var(--zc-font-family, system-ui, -apple-system, sans-serif));
  --narvin-font-size-sm: var(--zc-font-size-sm, 0.875rem);
  --narvin-font-size: var(--zc-font-size, 1rem);
  --narvin-font-size-lg: var(--zc-font-size-lg, 1.125rem);

  --narvin-control-height: var(--zc-control-height, 2.5rem);
  --narvin-transition: var(--zc-transition, 150ms ease);
  --narvin-z-dropdown: var(--zc-z-dropdown, 1000);
  --narvin-z-modal: var(--zc-z-modal, 1055);
  --narvin-z-toast: var(--zc-z-toast, 1090);
}

@media (prefers-reduced-motion: reduce) {
  :root {
    --narvin-transition: 0ms linear;
  }
}
```

---

## Plugin Usage Example (Framework-Agnostic)

Plugins must use their own neutral prefix (e.g. `.narvin-wl-*`) and always provide fallback values on `var(--narvin-*, ...)`:

```css
.narvin-wl-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  min-height: var(--narvin-control-height, 2.5rem);
  padding: 0 0.875rem;
  font-family: var(--narvin-font-family, inherit);
  font-size: var(--narvin-font-size-sm, 0.875rem);
  color: var(--narvin-text, currentColor);
  background-color: var(--narvin-surface, #ffffff);
  border: 1px solid var(--narvin-border, rgba(0, 0, 0, 0.15));
  border-radius: var(--narvin-radius, 0.5rem);
  transition: color var(--narvin-transition, 150ms ease),
    background-color var(--narvin-transition, 150ms ease),
    border-color var(--narvin-transition, 150ms ease);
  cursor: pointer;
}

.narvin-wl-btn:hover {
  background-color: var(--narvin-surface-alt, rgba(0, 0, 0, 0.04));
}

.narvin-wl-btn:focus-visible {
  outline: none;
  box-shadow: var(--narvin-focus-ring, 0 0 0 0.25rem rgba(29, 78, 216, 0.25));
}

.narvin-wl-btn[data-in-wishlist="1"] {
  color: var(--narvin-accent, var(--narvin-primary, #dc2626));
  border-color: currentColor;
}
```
