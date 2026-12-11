# Feature Specification: TRP (Test Results Platform / Validation Execution Tool) — as-built

**Feature Branch**: `004-trp` | **Status**: As-built (documented from code) | **Source**: `D:\share-online\online-tools-trp\online-tools-trp` (PHP 8.3 / Apache / MySQL, no framework) | **Secondary input**: `D:\share-online\docs\04-trp\{SDD,TDD}.md`

TRP is the execution and results tool of the TELUS device-validation suite. It creates validation projects, binds them to imported TRPMS test-package versions, assigns labs, lets testers capture test results, captures SCORE metrics and rankings, and provides admin user/version management. It has **no local credentials**: identity comes from Single Login (SL, spec `001-single-login`).

## User Scenarios & Testing

### US1 — Sign in through Single Login (P1)
- **Given** a user holds a one-time `access_token` from SL (≤60 s old) **When** the browser requests `singleLogin_check_login.php?access_token=…` **Then** TRP locks the SL `sessions` row, verifies token, passcode and age, clears the token, resolves the TRP user via `users_references`, fills `$_SESSION`, creates a TRP `sessions` row and redirects to `/TRP/`.
- **Given** the token is reused, expired, or the session row is missing **Then** TRP redirects to SL with `message_code=token_expired|session_not_found`.
- **Given** the SL user has no TRP link, or the TRP user has `account_status=0` **Then** redirect to SL with `not_found` / `disabled`.
- **Given** a request to `/TRP/` with no session **Then** the browser is redirected to `DOMAIN_URL` (SL).

### US2 — Session lifecycle, heartbeat and logout (P1)
- **Given** a signed-in page **When** the client posts `log=1` to `check_session.php` **Then** TRP returns `session_1` and refreshes `last_activity` on both TRP and SL `sessions`.
- **Given** idle time exceeds the limit **Then** `session_2`/timeout and redirect to SL with `message_code=timeout`.
- **Given** the load balancer routed to a pod without the PHP session **Then** `CheckSession()` rebuilds `$_SESSION` from the TRP `sessions` row (session id + IP + fingerprint).
- **Given** the user clicks Logout (`log=3`) **Then** TRP answers `singleLogin_logout::{SL}/index.php?…message_code=logout`.

### US3 — Browse and filter the project list (P1)
- **Given** a signed-in user **When** the Project List loads **Then** `api/getValidationProjectList.php` returns projects grouped by vendor with brand, device lead, phase, version, completed phases and multi-brand flag.
- **Given** the user is an OEM (type 7) **Then** only projects of vendors whose `vendor_user_id` list contains the user are returned.
- **Given** the user is an external tester (`tester_type=',2,4,'`) **Then** only projects whose `lab_assignment` mentions the user's lab are returned; no `ext_lab` → empty list.
- **Given** filters (cancelled, years 1/3/5/all, vendor, device lead) change **Then** they are saved via `api/saveUserPreference.php` and restored via `getUserPreference.php`.

### US4 — Create a validation project (P1)
- **Given** an Admin or Device Lead **When** they submit Add Project (updateType=1) with a valid CSRF token **Then** one project row is created per selected brand, a `version_control` row (latest version) and a `lab_assignment` string (`{subject}-{user_type},` / `sb.{bundle}-{user_type},`) are created, `db_changes_log` rows are written, and multi-brand relations are inserted into `mb_relation` for non-primary brands.
- **Given** vendor/name/brand already exist **Then** the project is not duplicated (updateResult 0).
- **Given** a field fails validation **Then** an error list is returned and nothing is saved.

### US5 — Edit a project and change scope/lab assignment (P1)
- **Given** an authorised user **When** they submit updateType=2 **Then** changed fields (prime, folder, in-scope subjects/bundles, details, phase, status, enabled, version, SW, HW) are diffed, updated, lab assignment is re-derived (existing assignments preserved), and each change is logged.
- **Given** the phase changes in the form **Then** updateType=3 returns the phase's version/SW/HW defaults.
- **Given** an external Device Lead (user_type 2 with `ext_lab≠0`) **Then** the lead drop-down is restricted to leads of the same external lab.

### US6 — Execute tests by area / scope bundle (P1)
- **Given** a project with a version bound to the phase **When** a tester opens the Validation Tool **Then** progress per test area (TCG subject) and scope bundle is shown per phase.
- **Given** a tester opens an area/bundle **Then** missing `test_results` rows are materialised for in-scope test cases (filter on version, phase, brand, device category, tier, UE/SIM programme, multi-brand option) and unresolved results are carried forward.
- **Given** the user is not the project prime and the area/bundle is not assigned to their `user_type` **Then** edit controls are hidden (view-only).

### US7 — Capture a test result (P1)
- **Given** an allowed tester **When** they submit the result form with CSRF token, result type, SW, HW, 10-digit MIN, 14–15-digit IMEI and optional comment **Then** `test_results` is updated with `tester_id`, `modified_by`, `date_modified`.
- **Given** another user changed the row since the form was loaded (stale `date_modified`) **Then** the update is refused with "being modified by <name>".
- **Given** a non-admin chooses result `not_in_scope` **Then** it is refused (admin only).

### US8 — Test-area comments and test-case metadata (P2)
- **Given** an assigned tester/prime **When** they save or delete a comment (type 2/3) with CSRF **Then** `tcg_subject_test_comment` is written; users with `tester_type=','` can only read.
- **Given** a permitted user submits `update_testcase.php` **Then** `test_case_update` is updated/inserted with CSRF validation.

### US9 — Past results, summary and requirement popups (P2)
- **Given** a project **Then** `past_results.php`, `test_result_summary.php` and `show_req.php` show earlier-phase results, aggregated counts and the linked RMS requirement text.

### US10 — SCORE capture and rankings (P2)
- **Given** a tester with SCORE access (user types 1–6) **When** they capture values (`score_saved.php`, CSRF) **Then** `score_project_items` is inserted/updated and `score_history` records the change.
- **Given** a project and ranking type **Then** `score_show_ranking.php` / `score_ranking_project_details.php` / `score_history.php` render rankings and history.

### US11 — Administer users and OEM vendors (P2, admin only)
- **Given** an Admin **When** they search/edit/create a user (admin_tool check 2–5) **Then** TRP updates `users`, and `linkSingleLoginAccount()` upserts the SL `users_references` link (auto-creating an SL user for `telus.com` e-mails only).
- **Given** a non-admin calls `admin_tool.php` **Then** 403.

### US12 — Import a TRPMS version (P2, admin only)
- **Given** an Admin selects a TRPMS version not yet imported (check 6, CSRF) **Then** TRP upserts `tcg_subjects`, `tdg_requirement`, `test_cases` from `trpms_*`/`rms_*` tables and finally inserts the `versions` row.

### US13 — Application version and change log (P3)
- **Given** an Admin posts check 7 **Then** `configuration.site_application_version` is updated (regex, ≤50 chars, CSRF).
- **Given** a user opens Logs for a project **Then** `logs.php` lists `db_changes_log`.

### US14 — Keyed scope JSON for sibling tools (P3)
- **Given** a caller supplies the static `key` plus tier/category/brands **Then** `get_trp_array.php` returns per brand/version/phase the in-scope test areas and counts. (Not session authenticated; see analysis.)

### Edge cases
- SL token older than 60 s, replayed, or session row missing.
- SL user present but no `users_references` row for TRP's `site_id`.
- LB session loss (`trp_user_id` missing) – DB fallback.
- OEM user with no vendor mapping; external tester with empty `ext_lab`.
- Concurrent result edits (stale `date_modified`).
- Version import interrupted midway (no wrapping transaction).
- Non-`telus.com` user without an SL account (admin must ask SL admin).
- Comma-wrapped list columns (`,1,2,`) searched with `LIKE '%,x,%'`.

## Requirements

### Functional
| ID | Requirement | Implemented in |
|----|-------------|----------------|
| FR-001 | Authenticate via SL `access_token` handoff (single use, 60 s, passcode check) | `singleLogin_check_login.php` |
| FR-002 | Redirect unauthenticated users to SL | `index.php`, `app_functions.php::CheckSession` |
| FR-003 | DB-backed PHP sessions, LB-loss recovery from `sessions` table | `app_functions.php::Start_Session/CheckSession`, `php_libraries/class.session_database.php` |
| FR-004 | Heartbeat, timeout and logout endpoint | `check_session.php`, `app_functions.php::Update_SingleLogin_Last_Activity` |
| FR-005 | CSRF token create/validate (`hash_equals`, rotate after write) | `app_functions.php::create_csrf_token/validate_csrf_token` |
| FR-006 | Project list with role-based visibility | `api/getValidationProjectList.php`, `validation_projectList.php` |
| FR-007 | Persist/restore list filter preferences | `api/saveUserPreference.php`, `api/getUserPreference.php` |
| FR-008 | Create project per brand + version_control + lab_assignment + mb_relation + change log | `validation_updateProject.php` (updateType 1), `validation_projectForm.php` |
| FR-009 | Edit project with diff/audit, lab-assignment re-derivation | `validation_updateProject.php` (updateType 2/3) |
| FR-010 | Validation dashboard by phase, area and scope bundle | `validation_validationTool.php` |
| FR-011 | Area and scope-bundle result listing, materialise results, carry-forward | `validation_validationTool_TCGSubject.php`, `validation_validationTool_scopeBundle.php`, `app_functions.php::get_*scope*` |
| FR-012 | Result form with MIN/IMEI validation and optimistic concurrency | `validation_validationTool_resultForm.php` |
| FR-013 | Area comments (save/delete) gated by assignment | `validationTool_TCGSubjectComment.php` |
| FR-014 | Test-case metadata update | `update_testcase.php` |
| FR-015 | Past results, summary, requirement popup | `past_results.php`, `test_result_summary.php`, `show_req.php` |
| FR-016 | SCORE capture, history, ranking | `score_capture.php`, `score_saved.php`, `score_history.php`, `score_results.php`, `score_show_ranking.php`, `score_ranking_project_details.php` |
| FR-017 | Admin user/OEM management with SL account linking | `admin_tool.php` (check 2–5), `app_functions.php::linkSingleLoginAccount` |
| FR-018 | Import TRPMS version into execution catalog | `admin_tool.php` (check 6) |
| FR-019 | Application version maintenance | `admin_tool.php` (check 7), `footer` via `config_load` |
| FR-020 | Project change-log viewer | `logs.php`, `db_changes_log` |
| FR-021 | Keyed scope/count JSON for sibling tools | `get_trp_array.php` |
| FR-022 | Health probe | `healthz.php` |
| FR-023 | Input hygiene prepend + prepared-statement wrapper | `globalsSanitization.php`, `database/database.php`, `database/core.php` |

### Non-functional
| ID | Requirement | Evidence |
|----|-------------|----------|
| NFR-001 | Secure cookies, strict session mode, SameSite=Lax | `php.ini` |
| NFR-002 | Optimistic concurrency on results | `validation_validationTool_resultForm.php` |
| NFR-003 | Audit of project mutations and SCORE changes | `db_changes_log`, `score_history` |
| NFR-004 | Horizontal scale: shared session store + health probes | Helm values, `php_session_store` |
| NFR-005 | Container runs as uid 1001, no privilege escalation | Helm values, Dockerfile |
| NFR-006 | Timezone America/Toronto; `max_execution_time` 30 s (3600 s for import) | `configuration.php`, `php.ini`, `admin_tool.php` |
| NFR-007 | No automated tests (gap) | repository |

### Key entities
`users`, `user_type`, `vendors`, `projects`, `phases`, `brands`, `device_category`, `realization_tier`, `versions`, `version_control`, `lab_assignment`, `mb_relation`, `tcg_subjects`, `tcg_group`, `tdg_requirement`, `test_cases`, `test_case_update`, `test_results`, `test_result_type`, `tcg_subject_test_comment`, `score_*`, `db_changes_log`, `configuration`, `sessions`, `php_session_store`, `project_list_preference`; read-only imports `trpms_*`, `rms_*`; SL tables `sessions`, `users`, `users_references`. See `data-model.md`.

## Success Criteria
- SC-001 A valid SL token logs a linked, enabled user in within one redirect; a replay fails.
- SC-002 OEM and external testers never see projects outside their vendor/lab.
- SC-003 Result saves are never silently overwritten (stale-timestamp refusal).
- SC-004 Every project mutation produces a `db_changes_log` row.
- SC-005 State-changing writes require a valid CSRF token (**not fully met** – see analysis A4).

## Assumptions
Unresolved items are in `clarifications.md`. DDL is not in the repository; the schema is inferred from queries and changelog.
