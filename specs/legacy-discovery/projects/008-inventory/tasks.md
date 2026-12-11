# Tasks: Inventory (as-built + gaps)

## Phase 1 — As-built
- [x] T001 Front controller, config, DB handles — `index.php`, `application.*.php`
- [x] T002 DB session handler — `php_libraries\class.session_database.php`
- [x] T003 SL handoff — `modules\class.login.php`
- [x] T004 Session timeout/fingerprint/purge — `php_libraries\class.session_public.php`, `class.session.php`
- [x] T005 Request submission + email — `modules\class.index.php`
- [x] T006 My inventory — `modules\class.inventory.php`
- [x] T007 Own requests list/delete — `modules\class.requests.php`
- [x] T008 Special pools — `modules\class.special.php`
- [x] T009 Admin gate — `admin\modules\class.login.php`
- [x] T010 Asset lifecycle — `admin\modules\class.assets.php`
- [x] T011 Request fulfilment — `admin\modules\class.requests.php`
- [x] T012 Overdue reminders — `admin\modules\class.overdue.php`
- [x] T013 Models/vendors/special/users CRUD — `admin\modules\class.{models,vendors,special_inventory,users}.php`
- [x] T014 Exports — `admin\modules\class.export.php`, `export_extensions\*`
- [x] T015 Mail queue/mailer — `application.functions.php`, `mailer\*`
- [x] T016 Audit — `functions.main.php::system_set_audit`
- [x] T017 Container + deploy — `Dockerfile`, `custom-apache.conf`, `cicd\deployment\*`, `.github\workflows\*`

## Phase 2 — Security gaps
- [ ] T101 Enforce pool membership/manager on `special` `transfer-save`, `ownership-save`, `export-csv`, `model-info`
- [ ] T102 Add CSRF to `special` `transfer-save`, admin `overdue` reminder, `export`; make `requests` delete and `logout` POST-only
- [ ] T103 Restrict `do=import` (remove or admin-only POST+CSRF)
- [ ] T104 Validate token before clearing? (decide) and use `hash_equals` for token/passcode; hash passcode at rest; rotate the passcode that appears in `changelog.php` and scrub it
- [ ] T105 Remove build-time secret injection (`sed` into `mailer\inventory_mailer.php`, `SetEnv` in image); use Helm secret env
- [ ] T106 Add full CSP with nonce, Referrer-Policy, Permissions-Policy; `expose_php=Off`; add `USER 1001` to Dockerfile
- [ ] T107 Fix undefined `$single_login_url` in session_not_found branch
- [ ] T108 Re-check `users.enabled` per request; bind session to IP/UA policy
- [ ] T109 Replace concatenated SQL (`PurgeSessionTable`, `app_users_data` email filter, `config_load`, search extra fields) with prepared statements
- [ ] T110 Stop auditing `var_export($vars+$_SESSION)`; redact tokens
- [ ] T111 Stop displaying temporary passwords for new SL users (`linkSingleLoginAccount`)
- [ ] T112 Lock `mail.php retrieve` and mailer endpoint (internal only; CRON worker)
- [ ] T113 Restrict request delete to `IN PROCESS`; validate quantity>0 and future date in `signout-save`

## Phase 3 — Quality
- [ ] T201 Commit DDL/triggers/seed and a migration tool; stop SQL-in-changelog
- [ ] T202 Add unit/integration tests (SL handoff, authorization, status transitions)
- [ ] T203 Fix `sonar-project.properties` (language PHP, correct sources)
- [ ] T204 Fix `include_path` typo in `index.php`; remove `storage.php`, committed `vendor\`, `inventory\index.php`, `.htaccess` webservice rule
- [ ] T205 Replace global sanitizer with output encoding; remove double encoding
- [ ] T206 Per-form CSRF/multi-tab safe token
- [ ] T207 Mailer: record failures, retries, correct From (currently copied from another tool), drop `utf8_encode`
- [ ] T208 Raise Helm memory limit vs `memory_limit`; add `healthz` DB check
- [ ] T209 Fix `signout-save` software_release rule (`numeric` vs varchar)

## Phase 4 — Rewrite readiness
- [ ] T301 Extract authorization layer (role × action matrix)
- [ ] T302 Decouple from SL DB (use SL HTTP validation)
- [ ] T303 Document status state machine and enforce server-side
- [ ] T304 Async mail worker
