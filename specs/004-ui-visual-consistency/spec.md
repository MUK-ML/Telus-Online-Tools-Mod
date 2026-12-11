# UI Visual Consistency

## Purpose

Define the shared Online Portal visual system so Single Login and tool MFEs
(Chamber, Project Charter, Issue Tracker, RMS, and later tools) keep consistent
fonts, colors, backgrounds, and chrome.

## Agent skill

Follow [SKILL.md](SKILL.md) when implementing or restyling UI. Token details are
in [tokens-reference.md](tokens-reference.md).

## Acceptance criteria

1. Authenticated UIs use `@telus/ui` design tokens for brand, page, text, action,
   and danger colors.
2. Tool project headers use purple brand chrome with white menu text; menu items
   sit after the project name.
3. Online Portal owns Sign Out in the left sidebar; tools do not ship their own
   Logout / Local Admin header menus.
4. Legacy green navigation and serif logo stacks are not used for new chrome.
5. Primary actions use TELUS blue (`--tot-color-action`).
