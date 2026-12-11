# Tasks — TRP

Format: `[ID] [P?] [Story] description — file`

## Phase 1 — As-built (done)
- [x] T001 [US1] SL access_token handoff with atomic consume — `singleLogin_check_login.php`
- [x] T002 [US1] Unauthenticated redirect to SL — `index.php`
- [x] T003 [US2] DB-backed PHP sessions — `php_libraries/class.session_database.php`, `app_functions.php::Start_Session`
- [x] T004 [US2] Session check + LB-loss recovery — `app_functions.php::CheckSession`
- [x] T005 [US2] Heartbeat/timeout/logout — `check_session.php`
- [x] T006 [P] CSRF helpers — `app_functions.php`
- [x] T007 [P] DB wrapper + input sanitiser — `database/database.php`, `database/core.php`, `globalsSanitization.php`
- [x] T008 [US3] Project list API with OEM/external-lab filters — `api/getValidationProjectList.php`
- [x] T009 [US3] List UI + preferences — `validation_projectList.php`, `api/*UserPreference.php`
- [x] T010 [US4] Project form and create — `validation_projectForm.php`, `validation_updateProject.php`
- [x] T011 [US5] Project update, lab assignment, change log — `validation_updateProject.php`
- [x] T012 [US6] Validation dashboard, area, bundle — `validation_validationTool*.php`
- [x] T013 [US7] Result form + concurrency + MIN/IMEI validation — `validation_validationTool_resultForm.php`
- [x] T014 [US8] Comments, test-case update — `validationTool_TCGSubjectComment.php`, `update_testcase.php`
- [x] T015 [US9] Past results, summary, requirements — `past_results.php`, `test_result_summary.php`, `show_req.php`
- [x] T016 [US10] SCORE capture/history/ranking — `score_*.php`
- [x] T017 [US11] Admin users/OEM + SL linking — `admin_tool.php`, `app_functions.php::linkSingleLoginAccount`
- [x] T018 [US12] TRPMS version import — `admin_tool.php` check 6
- [x] T019 [US13] App version + change log — `admin_tool.php` check 7, `logs.php`
- [x] T020 [US14] Sibling scope API — `get_trp_array.php`
- [x] T021 Container/Helm/Cloud Deploy/Sonar — `Dockerfile`, `cicd/`, `.github/workflows/`
- [x] T022 Health probe — `healthz.php`

## Phase 2 — Security gaps
- [ ] T101 Replace direct SL DB access with SL HTTP `login_validation`; remove SL DB credentials — `singleLogin_check_login.php`, `app_functions.php`
- [ ] T102 Stop writing SL `users`/`users_references` from TRP; use SL API — `linkSingleLoginAccount`
- [ ] T103 Add CSRF to logout, heartbeat, `saveUserPreference`, admin check 1; replace Referer check — `check_session.php`, `api/saveUserPreference.php`, `admin_tool.php`, `app_functions.php::Disable_Direct_Access`
- [ ] T104 Remove baked-in secrets (ARG+SetEnv); use K8s/Secret Manager — `Dockerfile`, `skaffold*.yaml`
- [ ] T105 Replace static key in `get_trp_array.php` with service token; rotate key — `get_trp_array.php`
- [ ] T106 Authorise admin check 1 for session user only — `admin_tool.php`
- [ ] T107 Add CSP (nonce), HSTS, Referrer-Policy, Permissions-Policy; `expose_php=Off` — `custom-apache.conf`, `php.ini`
- [ ] T108 Unify session timeouts (3600/120 min/7200/gc) — `configuration.php`, `class.session_database.php`, `php.ini`
- [ ] T109 Move state change off GET-style "open area" materialisation or protect with CSRF — `validation_validationTool_TCGSubject.php`, `_scopeBundle.php`
- [ ] T110 Audit login/admin events into `audit` — `singleLogin_check_login.php`, `admin_tool.php`
- [ ] T111 Replace `rand()` with `random_int` — `app_functions.php::string_random_word`
- [ ] T112 Disable `file_uploads`, `allow_url_fopen`; trim php.ini — `php.ini`

## Phase 3 — Quality
- [ ] T201 Wrap version import in a transaction; replace `die()` — `admin_tool.php`
- [ ] T202 Wrap project create/update in transactions — `validation_updateProject.php`
- [ ] T203 Remove raw `$DB` mysqli usage; `sql_build_array_secure` identifier whitelist — `admin_tool.php`, `database/core.php`
- [ ] T204 Remove dead code (`.htaccess` webservice rule, `login.php`/`preferences.php` refs, unused upload paths) — `.htaccess`, `js/custom_jquery.js`, `configuration.php`
- [ ] T205 Split god-pages; extract authorisation helper — `validation_validationTool*.php`
- [ ] T206 Fix sanitiser data mangling (#327) — `globalsSanitization.php`, `database/core.php`
- [ ] T207 Pin image tags; rename `example-*` workflows; enable st/pr Cloud Deploy targets — `cicd/`, `.github/workflows/`
- [ ] T208 Add DDL baseline and migrations — new `db/`
- [ ] T209 Fix changelog DDL schema name typo — `changelog.php`

## Phase 4 — Rewrite readiness
- [ ] T301 Characterisation tests for handoff, visibility rules, result save, carry-forward
- [ ] T302 Normalise comma-list columns and lab-assignment string into join tables (preserve ids)
- [ ] T303 Define package-import port from TRPMS and RMS read port
- [ ] T304 Define sibling scope API contract and consumers (Q5)
- [ ] T305 Centralise roles/permissions instead of numeric `user_type` checks
