# Online Tools design tokens reference

Canonical CSS: `src/Frontend/packages/ui/src/tokens.css`

## Brand

| Token | Value | Use |
|-------|-------|-----|
| `--tot-color-brand` | `#4b286d` | Tool headers, active tabs, table headers, brand accents |
| `--tot-color-brand-strong` | `#3d2059` | Strong headings, secondary header cells |
| `--tot-color-brand-soft` | `#f3eaf9` | Active sidebar item, soft label cells |
| `--tot-color-brand-hover` | `#f3e8ff` | Dropdown item hover |

## Surfaces and text

| Token | Value | Use |
|-------|-------|-----|
| `--tot-color-text` | `#263238` | Body text |
| `--tot-color-text-muted` | `#475467` | Supporting copy |
| `--tot-color-text-subtle` | `#6c757d` | Breadcrumbs, footnotes |
| `--tot-color-surface` | `#fff` | Cards, chrome surfaces |
| `--tot-color-page` | `#f2f4f7` | Page background |
| `--tot-color-panel` | `#e9edf0` | Section bars, form label strips |
| `--tot-color-border` | `#dee2e6` | Default borders |
| `--tot-color-border-strong` | `#d0d5dd` | Inputs, stronger dividers |

## Actions and feedback

| Token | Value | Use |
|-------|-------|-----|
| `--tot-color-action` | `#4b286d` | Primary buttons (Save, Search, Edit) |
| `--tot-color-action-hover` | `#3d2059` | Primary hover |
| `--tot-color-link` | `#4b286d` | Text links |
| `--tot-color-focus` | `#4b286d` | Focus rings |
| `--tot-color-danger` | `#c12335` | Sign Out, destructive accents |
| `--tot-color-danger-soft` | `#fef3f2` | Danger hover background |
| `--tot-color-warning-bg` | `#fff3cd` | System message background |
| `--tot-color-warning-border` | `#ffecb5` | System message border |
| `--tot-color-warning-text` | `#664d03` | System message text |

## Typography and shape

| Token | Value |
|-------|-------|
| `--tot-font-family` | `system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif` |
| `--tot-font-size` | `13px` |
| `--tot-font-size-brand` | `1.15rem` |
| `--tot-radius-control` | `0.25rem` |
| `--tot-radius-panel` | `0.5rem` |

## Package usage

```json
"dependencies": {
  "@telus/ui": "0.1.0"
}
```

```css
@import "@telus/ui/tokens.css";

.page {
  background: var(--tot-color-page);
  color: var(--tot-color-text);
  font-family: var(--tot-font-family);
  font-size: var(--tot-font-size);
}
```
