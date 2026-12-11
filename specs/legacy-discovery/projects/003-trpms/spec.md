# Feature Specification: TRPMS — TRP Management System (as-built)

**Feature Branch**: `003-trpms` | **Status**: As-built (reverse-engineered, document-as-is) | **Source**: `D:\share-online\online-tools-trpms\online-tools-trpms` (read-only)

TRPMS is the **authoring** tool for TELUS Test Realization Packages (TRPs): versions, test areas ("subjects"), section headers, test cases, scope bundles, RTST tables, delta generator, requirement-mapping checker and Excel export. It does **not** execute tests (that is the TRP tool). Identity comes from Single Login (spec `001-single-login`); there is no local login.

## User Scenarios & Testing

### US1 — Sign in through Single Login (P1)
- **Given** a user holds a valid SL session, **When** SL redirects to `singleLogin_check_login.php?access_token=…`, **Then** the token (single-use, ≤ 60 s, `hash_equals`) and the SL passcode are verified, the SL user is mapped to a local `users` row, session variables are set and the browser is redirected to the app root.
- **Given** the token is expired / missing / mismatched, the user is unknown or `account_status` is disabled, **When** the handoff runs, **Then** the user is redirected to SL with `message_code` = `token_expired` / `session_not_found` / `key_error` / `not_found` / `disabled`.
- **Given** an SL user with no `users_references` link, **When** the handoff runs, **Then** `linkSingleLoginAccount()` links by e-mail if a matching local user exists; otherwise `not_found`.

### US2 — Session lifecycle (P1)
- **Given** a signed-in user idle > 3600 s, **When** any page or `check_session.php` runs, **Then** `CheckSession()` fails and redirects to SL (`key_error`).
- **Given** the User-Agent fingerprint changes mid-session, **Then** the session is rejected.
- **When** the UI posts `log=3` to `check_session.php`, **Then** the local session row is purged, SL `sessions` is touched (`module='trpms'`) and the browser is sent to SL logout.

### US3 — Browse TRP versions (P1)
- **Given** an authenticated user, **When** opening `#trpVersions-N`, **Then** `trp_versions.php` lists Open (status 0) and Closed (status 1) versions; details open in `version_details.php`, summary in `subject_summary.php`.

### US4 — Create, edit, close and clone a version (P1)
- **Given** a user (UI-gated to user_type 1 and 5), **When** submitting `update_version.php` `updateType=1` with a name, optional RMS version and in-scope subjects, **Then** a `trpms_versions` row is created; if `cloneVer` is set, test-case `version_control` membership and scope-bundle version rows are copied from the source version.
- **When** `updateType=2`, **Then** name, RMS link, subjects, details and status (Open/Closed) are updated.

### US5 — Manage test areas and section headers (P1)
- **When** a user creates a test area (`update_subject.php`) with a unique acronym `^[a-zA-Z0-9\s.-]+$`, **Then** a `trpms_subjects` row is inserted; a duplicate returns "Test Area Name already exist.".
- **When** `update_general_info.php` is posted, **Then** acronym/description are updated.
- **When** `update_header.php` `updateType` 1/2 runs, **Then** a header is inserted/updated under `parent_id` and sibling `header_index` values ≥ the target are shifted; type 3 returns the index drop-down HTML.

### US6 — Author test cases with revision rules (P1)
- **Given** a test case, **When** `update_testcase.php` `updateType=1`, **Then** a new row gets `subject_ref_id = max+1` per subject, `Version=1`, derived `inscope_phases` and order indices are renumbered.
- **When** `updateType=2` and nothing changed, **Then** "All fields are identical…" is returned.
- **When** changed and the row belongs to **no Closed** version, **Then** it is updated in place; **if it belongs to a Closed version**, a new row (`Version+1`) is inserted for the Open versions and the old row keeps only the closed ids.
- **When** only `versions` membership changed, **Then** only `version_control` is updated.
- **When** the test case is retired from the latest Open version, **Then** it is removed from that version's scope-bundle JSON.
- **When** `updateType=4`, **Then** a batch of test cases is moved to another header (same open/closed fork rule).

### US7 — Scope bundles (P2)
- **When** `update_scope_bundle.php` `updateType=1`, **Then** a bundle and an empty `trpms_scope_bundle_versions` row for the latest Open version are created.
- **When** type 2, **Then** selected test cases are merged (de-duplicated) into the per-subject JSON for the latest Open version; types 3/4 remove one/many.
- `scope_bundle.php` edits, `scope_bundle_view.php` views, `update_general_info_scope_bundle.php` renames.

### US8 — RTST tables, help and delta generator (P2)
- **When** `subject_summary.php` / `scope_bundle*.php` render, **Then** `render_rtst_table()` computes Required Test Scope/Time per phase / device category / brand (tier ≥ 2).
- **When** `delta_generator.php` → `delta_generator_result.php` compares two versions, **Then** New / Modified / Retired counts and rows are listed per test area.

### US9 — Requirement mapping checker (P2)
- **When** `req_mapping_checker.php` → `req_map_check_result*.php` runs for a version with an RMS link, **Then** test cases whose mapped RMS requirements changed/are missing are listed; `ajax_req_list.php` powers the requirement picker.

### US10 — Excel export (P2)
- **When** `export_trp_to_excel.php` / `export_scope_bundle_to_excel.php` run (PhpSpreadsheet), **Then** workbooks are written to GCS under `uploads/temp/*.xlsx`; `check=999` downloads one file, `check=998` downloads a ZIP package; objects are deleted after download.

### US11 — Administer users (P3)
- **When** an Admin opens `admin_tool.php`, **Then** users can be searched (`check=2`), edited (3/4: `user_type`, `account_status`) and created (5, linked to SL by e-mail); app version config is editable.

### Edge cases
- Browser back/hash routes: dead routes (`login.php`, `results_stats.php`, `preferences.php`, `logs.php`) and stale default `reqVersions-0`.
- Multi-tab: CSRF token regenerates on each page load → older tab gets "Page token expired".
- CSV-in-column storage (`version_control`, `inscope_*`) matched with `LIKE '%,N,%'`.
- Reorder logic is non-transactional; partial failure leaves gaps.
- No Open version → `MAX(ver_id)` is NULL in scope-bundle writes.

## Requirements

### Functional

| ID | Requirement | Implemented in |
|----|-------------|----------------|
| FR-001 | Authenticate via SL token handoff; no local login | `singleLogin_check_login.php` |
| FR-002 | Direct SL DB read of `sessions` (token, user) and `users_references` mapping | `singleLogin_check_login.php`, `app_functions.php` (`linkSingleLoginAccount`) |
| FR-003 | DB-backed PHP sessions (`php_session_store_trpms`), cookie name from config | `class.session_database.php`, `app_functions.php` (`Start_Session`) |
| FR-004 | Idle timeout 3600 s, fingerprint (UA hash), session table purge | `configuration.php`, `app_functions.php` (`CheckSession`, `CreateSessionTable`, `PurgeSessionTable`) |
| FR-005 | Heartbeat / logout endpoint | `check_session.php`, `js\custom_jquery.js` |
| FR-006 | Hash-routed SPA shell | `index.php`, `js\custom_jquery.js` |
| FR-007 | Version list, details, create/edit/close/clone | `trp_versions.php`, `version_details.php`, `update_version.php` |
| FR-008 | Test area CRUD | `trp_editor.php`, `update_subject.php`, `update_general_info.php` |
| FR-009 | Nested section headers with ordering | `update_header.php`, `subject_trp.php` |
| FR-010 | Test case CRUD, scope fields, phase derivation, ordering | `subject_trp.php`, `update_testcase.php` |
| FR-011 | Closed-version immutability via new revision rows | `update_testcase.php` (types 2 and 4) |
| FR-012 | Retire-from-latest-draft cascades to scope bundles | `update_testcase.php` (end of type 2) |
| FR-013 | Scope bundle CRUD per version (JSON) | `scope_bundle.php`, `scope_bundle_view.php`, `update_scope_bundle.php`, `update_general_info_scope_bundle.php` |
| FR-014 | RTST computation/rendering | `app_functions.php` (`get_rtst_table_data*`, `render_rtst_table`), `subject_summary.php` |
| FR-015 | Delta generator | `delta_generator.php`, `delta_generator_result.php` |
| FR-016 | Requirement mapping checker and picker | `req_mapping_checker.php`, `req_map_check_result*.php`, `ajax_req_list.php`, `help_req_select.php` |
| FR-017 | Excel export TRP / scope bundle, single or ZIP | `export_trp_to_excel.php`, `export_scope_bundle_to_excel.php`, `storage.php` |
| FR-018 | Admin user management and config | `admin_tool.php` |
| FR-019 | Input validation helper | `validator.php` |
| FR-020 | Change log page | `changelog.php` |
| FR-021 | Health probe | `healthz.php` |
| FR-022 | CSRF token create/validate; referer check | `app_functions.php` (`create_csrf_token`, `validate_csrf_token`, `Disable_Direct_Access`) |
| FR-023 | `created_by/modified_by/last_modified` on catalog rows | all `update_*.php` |

### Non-functional
- **NFR-001 Security**: session cookie HttpOnly/Secure/SameSite=Lax (php.ini); HSTS and CSP set statically in `configuration.php`; Apache `frame-ancestors 'self'`.
- **NFR-002 Performance**: `max_execution_time=600`, `memory_limit=512M` for exports; N+1 queries in loops.
- **NFR-003 Availability**: k8s liveness/readiness on `/healthz.php` (no DB check).
- **NFR-004 Portability**: `php:8.3.36-apache`, port 8080, uid 1001, env-driven DB config.
- **NFR-005 Maintainability**: flat PHP pages, no tests, `vendor\` committed.

### Key entities
User/UserType, Version (`trpms_versions`), Subject (Test Area), Header, TestCase (with revisions), ScopeBundle, ScopeBundleVersion, TestEnvironment, Brand/Tier/DeviceCategory/Phase lookups, RMS tables (read-only here), Session. See `data-model.md`.

### Success Criteria
- SC-001: Valid SL handoff lands the user on the version list.
- SC-002: Editing a test case in a Closed version never alters the Closed row.
- SC-003: Export produces a `.xlsx` or ZIP downloadable once.
- SC-004: Expired/invalid sessions always end at SL.

### Assumptions
- SL and TRPMS share DB server credentials and the parent-domain `PHPSESSID` cookie (see Q1).
- RMS tables live in the same schema as TRPMS tables.
- Roles are a coarse UI concern; server enforcement is absent (see `analysis.md` A1).
