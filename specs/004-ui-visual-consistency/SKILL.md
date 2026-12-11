---
name: online-portal-visual-style
description: >-
  Applies Online Portal / Online Tools shared font, color, background, and
  chrome styling for Single Login, Chamber, Project Charter, Issue Tracker,
  RMS, TRP, and future tool MFEs. Use when building or restyling UI, chrome,
  sidebars, headers, buttons, tables, or design tokens; when the user asks
  for visual consistency, TELUS purple styling, or font/color/background
  alignment across projects.
---

# Online Portal Visual Style

Keep all authenticated portal and tool UIs on the shared design tokens in
`src/Frontend/packages/ui/src/tokens.css`. Do not reintroduce legacy green nav
bars, serif title stacks, or per-tool Logout buttons in project chrome.

## Source of truth

- Tokens file: `src/Frontend/packages/ui/src/tokens.css`
- Import in CSS Modules: `@import "@telus/ui/tokens.css";`
- Root already loads tokens via `@telus/ui/tokens.css` in root-config
- Detailed token table: [tokens-reference.md](tokens-reference.md)

## Required look

| Role | Token / value |
|------|----------------|
| Brand purple | `--tot-color-brand` `#4b286d` |
| Strong brand | `--tot-color-brand-strong` `#3d2059` |
| Soft brand bg | `--tot-color-brand-soft` `#f3eaf9` |
| Page bg | `--tot-color-page` `#f2f4f7` |
| Surface / cards | `--tot-color-surface` `#fff` |
| Panel / section bars | `--tot-color-panel` `#e9edf0` |
| Body text | `--tot-color-text` `#263238` |
| Muted text | `--tot-color-text-muted` `#475467` |
| Borders | `--tot-color-border` `#dee2e6` |
| Primary action | `--tot-color-action` `#4b286d` (same as brand) |
| Danger / Sign Out | `--tot-color-danger` `#c12335` |
| Font | `--tot-font-family` system UI stack |
| Base size | `--tot-font-size` `13px` |

## Chrome patterns

1. **Online Portal shell** (`AuthenticatedChrome`): white top bar, purple brand
   text, left sidebar (Welcome, Projects, Admin Panel, Sign Out).
2. **Tool apps** (Chamber, Project Charter, Issue Tracker, RMS, TRP): purple
   header bar `#4b286d`, white brand + menu labels, menu items immediately after
   the project name (not a separate left app menu unless requested). Content
   filters (for example TRP Project List) may use an in-page left filter panel.
3. **Sign out**: only in Online Portal sidebar / portal user menu. Do not add
   Logout / Local Admin menus inside tool chrome.
4. **Tables**: purple `#4b286d` column headers, white body, panel grey section
   bars; secondary buttons light grey with border.

## Do / Don't

**Do**
- Use CSS variables from tokens for new styles
- Match Project Charter / RMS purple header + system font when porting Legacy
- Keep portal sidebar Sign Out after Admin Panel
- Prefer CSS Modules scoped to each app

**Don't**
- Use Legacy bright green `#66CC00` for primary nav
- Use Arial-only or serif logo stacks for new chrome
- Hardcode alternate purples (`#521c78`, `#431b57`) when tokens exist — map to
  `--tot-color-brand`
- Put tool-level Logout in project headers

## When restyling a Legacy screen

1. Preserve Legacy structure and labels.
2. Replace Legacy chrome colors with portal tokens.
3. Keep actions/content parity; drop duplicate auth chrome.
4. Embed via Online Portal when the tool is opened from the sidebar.

## Quick checklist

- [ ] `@import "@telus/ui/tokens.css"` (or inherited root tokens)
- [ ] Font family / 13px base from tokens
- [ ] Purple brand header or portal sidebar accents
- [ ] Primary buttons use `--tot-color-action`
- [ ] No green legacy nav / no in-tool Logout
- [ ] Focus outline uses `--tot-color-focus`
