# Research: Chamber — as-built

> **Technology note (2026-12-14):** .NET rewrite alternatives below are
> historical discovery material. The active backend target is
> Node.js/TypeScript/NestJS.

## Why it exists
Internal tool to reserve six RF chambers with admin approval, replacing ad-hoc scheduling. Part of the Online Tools suite behind Single Login.

## Existing docs vs code
`D:\share-online\docs\10-chamber\SDD.md` is a generic, idealised description. Differences found in code:
- Claims atomic conflict checks — code is SELECT-then-INSERT, non-transactional.
- Describes export, ~60 s token via `login_validation` — no export; token is read straight from the SL DB.
- Describes cancel-pending verification flow — UI cancel sets `cancelled` immediately; `cancel_pending` only via admin form.
- Describes server-side booking restriction — only client JS.
- Health endpoint documented generically; actual `healthz.php`.

## Decisions observed
- No framework, `index.php?module=&do=` routing; module class constructors switch on `do`.
- Business statuses chosen by role at write time (admin→confirmed, others→tentative).
- Schedule hours stored as integers; one-hour granularity.
- `booking_history` stores JSON old/new snapshots; `audit` for operational trail.
- Changelog (`changelog.php`, #1–#104) shows iterative hardening (#84 CSRF, #88 mailer local-only, #92–#101 security, #103 no SL account creation for non-TELUS).

## Alternatives for a .NET rewrite
- Chambers as a table; booking with `(chamber, date, start, end)` and DB-level exclusion (transaction + `SELECT … FOR UPDATE` or unique hourly slot rows).
- Use SL `login_validation` HTTP API instead of DB coupling.
- Policy-based authorization (admin) and server-side restriction rules.
- Queue/outbox for email instead of loopback curl.
