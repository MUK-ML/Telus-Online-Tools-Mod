# Legacy UI Parity Checklist

Use one copy of this checklist for each migrated legacy project. Keep
`Legacy/share-online/` read-only. Link evidence to source paths and symbols, and
label each finding **Confirmed**, **Inferred**, or **Unknown**. Do not invent
missing behavior or substitute branding.

## Project and source mapping

- [ ] Record the legacy project name and the original page/route being migrated.
- [ ] Identify the relevant PHP/HTML templates and their rendering entry points.
- [ ] Identify the relevant CSS and JavaScript files and their responsibilities.
- [ ] Record source paths, symbols, and the behavior each item confirms.
- [ ] Mark missing or ambiguous evidence **Unknown** and record a follow-up question.

## Visual identity and layout

- [ ] Identify original fonts and how they are loaded.
- [ ] Record colors, design tokens, spacing, and typography where evidenced.
- [ ] Locate logos, images, icons, and other assets; record provenance and reuse
      permission where applicable.
- [ ] Describe page layout, content hierarchy, and responsive breakpoints/behavior.
- [ ] Compare the React implementation against the legacy page at relevant viewport
      sizes; record any approved visual differences.

## Navigation and interactions

- [ ] Record navigation ownership, links, actions, and return paths.
- [ ] Document form fields, validation, error/success feedback, and keyboard behavior.
- [ ] Record loading, empty, confirmation, and failure states.
- [ ] Identify role/permission-gated controls and their evidence.
- [ ] Capture relevant input/output behavior and business-rule references.
- [ ] Add automated parity checks for applicable workflows and interactions.

## Review and disposition

- [ ] Link each requirement to implementation and test evidence.
- [ ] Separate **Confirmed**, **Inferred**, and **Unknown** findings.
- [ ] List intentional behavior or visual differences with explicit approval evidence.
- [ ] Record reviewer, review date, unresolved risks, and required follow-up work.
