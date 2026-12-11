# Research — TRP

- **Document-as-is**: code is the source of truth; `docs/04-trp/SDD.md` and `TDD.md` used as secondary input.
- **SDD discrepancies**: SDD NFR-001 lists "fingerprint" as a control, but the changelog (#318) says it was removed while `CheckSession` fallback still matches it. SDD says the handoff resolves the SL session "by cookie or token search" — confirmed, but via **direct SL DB access**, not SL's HTTP API. SDD does not mention that TRP **writes** SL `users`/`users_references`.
- **Handoff design**: `SELECT … FOR UPDATE` in a transaction guarantees single use; token located by `session_id` or by `LIKE '%"access_token":"…"%'` on the JSON column when no session id is available.
- **Session model**: PHP sessions in MySQL; session is closed immediately after start (#316), so writers must reopen. TRP `sessions` row acts as LB-loss recovery record.
- **Authorisation model**: numeric `user_type`, `tester_type` comma list, `external_lab`; per-area `lab_assignment` string tokens (`{subject}-{type},`, `sb.{bundle}-{type},`) with `scope_override`.
- **Catalog flow**: RMS → TRPMS authoring → TRP admin import (check 6) → projects bind versions via `version_control` → results materialised on demand.
- **Technical debt**: comma-delimited ID columns with `LIKE`, god-pages, `die()` on error, weak Referer check, static API key, `rand()` for fallback usernames, baked-in secrets.
- **Alternatives considered for rewrite**: normalise list columns to join tables; SL HTTP validation; service-to-service tokens for sibling API; migrate to a framework with CSRF middleware (see tasks Phase 4).
- **Not found in repo**: DDL, tests, `webservice.php`, `login.php`, `preferences.php`, runtime `uploads/`.
