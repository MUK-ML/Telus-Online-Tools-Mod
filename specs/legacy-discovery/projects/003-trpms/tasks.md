# Tasks — TRPMS

Format: `[ID] [P?] [Story] description — file`

## Phase 1 — As-built (done)
- [x] T001 [US1] SL token handoff, passcode check, user link — `singleLogin_check_login.php`, `app_functions.php`
- [x] T002 [US2] DB-backed session handler — `php_libraries\class.session_database.php`
- [x] T003 [US2] Idle timeout, fingerprint, session table — `configuration.php`, `app_functions.php`
- [x] T004 [US2] Heartbeat/logout — `check_session.php`
- [x] T005 [P] Hash-routed shell — `index.php`, `js\custom_jquery.js`
- [x] T006 [US3] Version list/details — `trp_versions.php`, `version_details.php`
- [x] T007 [US4] Version create/update/clone — `update_version.php`
- [x] T008 [US5] Test area CRUD — `update_subject.php`, `update_general_info.php`, `trp_editor.php`
- [x] T009 [US5] Section headers — `update_header.php`
- [x] T010 [US6] Test case add/update with closed-version fork — `update_testcase.php`, `subject_trp.php`
- [x] T011 [US6] Retire cascade to scope bundles — `update_testcase.php`
- [x] T012 [US7] Scope bundles — `update_scope_bundle.php`, `scope_bundle*.php`
- [x] T013 [US8] RTST — `app_functions.php`, `subject_summary.php`
- [x] T014 [US8] Delta generator — `delta_generator*.php`
- [x] T015 [US9] Req mapping checker/picker — `req_mapping_checker.php`, `req_map_check_result*.php`, `ajax_req_list.php`
- [x] T016 [US10] Excel export via GCS — `export_*_to_excel.php`, `storage.php`
- [x] T017 [US11] Admin users — `admin_tool.php`
- [x] T018 Input validator — `validator.php`
- [x] T019 Container/Helm/Skaffold/Cloud Deploy — `Dockerfile`, `cicd\`, `skaffold*.yaml`
- [x] T020 Health probe — `healthz.php`

## Phase 2 — Security gaps
- [ ] T101 Server-side role checks on `admin_tool.php` and all `update_*.php` (A1)
- [ ] T102 Replace `md5(time())` CSRF with random pool, `hash_equals`, Origin check (A2)
- [ ] T103 Add CSRF to `update_testcase.php` type 4 and read types; stop regenerating per page load
- [ ] T104 Include or replace `globalsSanitization.php`; nonce-based CSP, drop `unsafe-inline/eval`, add Referrer/Permissions-Policy (A4, A5)
- [ ] T105 Replace SL DB reads with S2S `login_validation`; remove SL DB credentials (A3)
- [ ] T106 Move passcode and DB creds out of the DB/image; stop `ARG`→`SetEnv` in `Dockerfile` (A6)
- [ ] T107 Scope export download/delete to the requesting user's files (A7)
- [ ] T108 Add Referer/CSRF checks to `delta_generator*.php`, `req_mapping_checker.php`, `help_*.php`
- [ ] T109 Convert string-built SQL to prepared (`get_all_ver_data`, `get_all_ver_scope_bundle_data`)
- [ ] T110 Escape `cloneVer` labels in `version_details.php`
- [ ] T111 Add `audit` table and writes (A8)
- [ ] T112 Fix double UPDATE in `admin_tool.php` check=4

## Phase 3 — Quality
- [ ] T201 Wrap reorder/clone/revision logic in transactions
- [ ] T202 Remove dead routes and stale comments (`login.php`, `results_stats.php`, `logs.php`, `reqVersions-0`)
- [ ] T203 Health check with DB ping; align path with platform standard
- [ ] T204 Make `/TRPMS` prefix and HTTPS/port configurable (`http_site_url`)
- [ ] T205 Remove `vendor\` from repo; add Composer install in build
- [ ] T206 Add automated tests for revision rules, RTST, scope bundle JSON
- [ ] T207 Handle NULL latest-draft version in scope-bundle writes
- [ ] T208 Remove unused `TRPMS\index.php`, `webservice.php` rule, legacy table names

## Phase 4 — Rewrite readiness
- [ ] T301 Obtain real DDL (Q3) and add migrations
- [ ] T302 Normalise CSV/JSON columns to relational tables
- [ ] T303 Immutable revision model
- [ ] T304 Role matrix confirmed (Q6) and mapped to SL claims
