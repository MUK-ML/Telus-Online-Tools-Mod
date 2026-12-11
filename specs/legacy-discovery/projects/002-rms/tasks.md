# Tasks — RMS

Format: `[ID] [P?] [Story] description — file`. `[x]` = already implemented (as-built). `[ ]` = gap or improvement.

## Phase 1 — As-built (implementation map)
- [x] T001 [US1] SL handoff: token + passcode + link check, one-time token — `singleLogin_check_login.php`
- [x] T002 [US2] DB session handler and session tables — `php_libraries/class.session_database.php`, `application.functions.php` (`Start_Session`, `CreateSessionTable`, `PurgeSessionTable`)
- [x] T003 [US2] Idle check, fingerprint, SL last-activity sync — `application.functions.php` (`CheckSession`, `Update_SingleLogin_Last_Activity`)
- [x] T004 [US2] Heartbeat and logout — `check_session.php`
- [x] T005 [US3] Version list, details, summary — `req_versions.php`, `version_details.php`, `subject_summary.php`
- [x] T006 [US4] Create (with clone) and update version — `update_version.php`
- [x] T007 [US5] Subjects, general info — `req_editor.php`, `update_subject.php`, `update_general_info.php`
- [x] T008 [US5] Section headers and index helpers — `update_header.php`, `get_req_index.php`, `get_bullet_index.php`
- [x] T009 [US6] Requirement add/edit/remove/mass-move with revisioning — `update_req.php`
- [x] T010 [US6] Parent/child version rules — `update_req.php` (`checkParentVer`, `checkChildVer`)
- [x] T011 [US6] Editor and read-only view — `subject_requirements.php`, `subject_requirements_view.php`
- [x] T012 [US7] External requirements — `update_ext_req.php`, `show_ext.php`
- [x] T013 [US7] Visual aids, upload, resize, ClamAV — `update_diagram.php`, `ajaximage.php`, `show_diagram.php`, `storage.php`
- [x] T014 [US7] Authenticated image streaming — `cloudObjectData.php`
- [x] T015 [US8] Spec PDF export — `export_spec_to_pdf.php`, `fpdf/`
- [x] T016 [US8] CM Excel export — `export_cm_to_excel.php`
- [x] T017 [US8] Package zip and download — `storage.php`
- [x] T018 [US8] Delta generator — `delta_generator.php`, `delta_generator_result.php`
- [x] T019 [US9] User admin with SL linking, app version — `admin_tool.php`, `application.functions.php` (`linkSingleLoginAccount`)
- [x] T020 Prepared-statement DB wrapper with deadlock retry — `database/database.php`
- [x] T021 Validator and global sanitiser — `validator.php`, `globalsSanitization.php`, `php.ini`
- [x] T022 Security headers and cookie flags — `configuration.php`, `custom-apache.conf`, `php.ini`
- [x] T023 Docker, Apache, Helm, Skaffold, Cloud Deploy, Sonar workflow — `Dockerfile`, `cicd/`, `.github/workflows/`
- [x] T024 Probe — `healthz.php`

## Phase 2 — Security gaps (priority order)
- [ ] T101 Enforce role checks server-side on every write endpoint (use/extend `check_allow_user_type`) and define the role matrix (Q7) — `admin_tool.php`, `update_*.php`, `deleteObjectFromCloud.php`, exports (A1)
- [ ] T102 Restrict `deleteObjectFromCloud.php` and the `check=999` download to the `uploads/diagrams/` and per-user export prefixes; add CSRF and `exit` (A2)
- [ ] T103 Add CSRF to `update_req.php` types 3/4 and to logout; generate tokens with `random_bytes`, rotate per session (A3, A4)
- [ ] T104 Server-enforce version status (no reopening a Closed version, no member edits) — `update_version.php` (A5)
- [ ] T105 Escape all output (`htmlspecialchars`) in `show_diagram.php`, `show_ext.php`, `admin_tool.php`, `ajaximage.php`, `req_*.php`, summaries; add a CSP with nonces (A6)
- [ ] T106 Validate `subject_id` in `ajaximage.php` and the filename in `update_diagram.php` (A7)
- [ ] T107 Replace the regex blacklist by contextual encoding; keep the sanitiser only as defence in depth (A8)
- [ ] T108 Use SL `tools&do=login_validation` (or a shared library) instead of reading the SL DB; use separate DB users with least privilege (A9, Q6)
- [ ] T109 Move DB credentials and the SL passcode from build args/`SetEnv`/plaintext to Secret Manager / `envFrom` (A10)
- [ ] T110 Add `exit` after redirects in `index.php`; bind the fingerprint to more than the UA (A11, A12)
- [ ] T111 Remove the hard-coded PoC bucket URL in `configuration.php` (A13, Q4)
- [ ] T112 Add an audit log table for version, requirement, user and export actions (A14)

## Phase 3 — Quality
- [ ] T201 Wrap version clone and revision split in transactions; make failure paths roll back instead of `db_fail` die (A15)
- [ ] T202 Normalise `version`, `inscope_subject`, `brands`, `device_category`, `diagram`, `external_requirement` into join tables, with a migration (A16)
- [ ] T203 Fix `sonar-project.properties` (merged keys, wrong `sonar.sources`, JS-only) (A17)
- [ ] T204 Remove dead code: `else` TRPMS branch in `update_version.php`, `webservice` rewrite, `login/preferences/results_stats` JS, unused table constants, `rms/index.php`, `uploads/diagrams/*-temp.jpeg`, unused `$DB = new mysqli` handles (A18)
- [ ] T205 Deduplicate the revisioning code across `update_req.php`, `update_ext_req.php`, `update_diagram.php` (A19)
- [ ] T206 Add DDL/migrations to the repo and the account_status default (Q2)
- [ ] T207 Fix TypeError when `$_POST['token']` is missing; return JSON errors; use `getAffectedRows` only on writes (A20)
- [ ] T208 Make session cookie name come from one config constant (Q1)
- [ ] T209 Per-user export prefix and bucket lifecycle rule (Q12)
- [ ] T210 Reconcile `docs/02-rms/SDD.md` with this spec (D1–D8)

## Phase 4 — Rewrite readiness
- [ ] T301 Unit tests for revisioning (`checkParentVer`, `checkChildVer`, split-on-closed) and SL handoff
- [ ] T302 Golden-file tests for Spec/CM exports and Delta
- [ ] T303 Integration tests for the role matrix and CSRF on every endpoint
- [ ] T304 Extract a service layer and JSON API; replace comma-lists with relations
- [ ] T305 Version string in image label and `/healthz.php` payload (Q11)
