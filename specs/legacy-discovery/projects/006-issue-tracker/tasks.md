# Tasks: Issue Tracker (as-built + gaps)

## Phase 1 – As-built (documented, implemented)
- [x] T001 Front controller, routing, module registry – `index.php`, `includes\global\class.session.php::GetModule`
- [x] T002 DB-backed sessions – `php_libraries\class.session_database.php`, `index.php`
- [x] T003 SL handoff login – `modules\class.login.php`
- [x] T004 Idle timeout, session recovery, logout propagation to SL – `includes\global\class.session.php`
- [x] T005 Module/action permissions – `includes\functions.php::app_check_permission`
- [x] T006 Project membership scoping – `app_check_project_permission`
- [x] T007 Issue create/edit/save with group-driven fields – `modules\class.issues.php`
- [x] T008 Issue locking and auto-unlock – `app_issues_locking`, `app_unload`
- [x] T009 Issue history – `class.issues.php::CreateHistory`
- [x] T010 Soft delete – `class.issues.php::Delete`
- [x] T011 Issue list, filters, mobile – `modules\class.index.php`, `mobile\index.php`
- [x] T012 Attachments (GCS + ClamAV) – `class.attachments.php`, `php_libraries\class.storage.php`
- [x] T013 User admin + SL linkage – `modules\class.users.php`
- [x] T014 Projects/groups/admin/reference data – `class.projects.php`, `class.groups.php`, `class.administration.php` (map-level)
- [x] T015 TIP, export, import, reports – `class.tip.php`, `class.export.php`, `class.import.php`, `class.reports.php`, `graphs.php` (map-level)
- [x] T016 Email queue + SES shipper – `class.issues.php::SendNotifications`, `mailer\*`
- [x] T017 In-app notifications – `class.notifications.php`
- [x] T018 Audit – `app_audit`
- [x] T019 CSRF tokens (weak) – `create_csrf_token`, `validate_csrf_token`
- [x] T020 Container, helm, Cloud Deploy, health probe – `Dockerfile`, `custom-apache.conf`, `cicd\deployment\*`, `healthz.php`

## Phase 2 – Security gaps
- [ ] T101 Replace direct SL DB access with `login_validation` HTTP call; remove IT writes into SL tables (`class.login.php`, `class.users.php`, `class.session.php`)
- [ ] T102 Use `hash_equals`; do not burn token before passcode/user validation (`class.login.php`)
- [ ] T103 Replace `md5(time())` CSRF with `random_bytes` per-session (or per-form) token and `hash_equals` (`includes\functions.php`)
- [ ] T104 Convert all deletes to POST + CSRF (issues, users, projects, groups, admin tables)
- [ ] T105 Add CSRF to `attachments&action=delete|deleteTempUpload`; confirm exit after failed token in `Download`
- [ ] T106 Authorize attachment access by project membership (IDOR on `fileId`) and restrict `bucketFileName` to the user's temp uploads
- [ ] T107 Path-sanitize `attachments&action=downloadpdf` `file` (`basename`, fixed directory)
- [ ] T108 Re-enable `app_check_permission` in `issues` and `index`; add project check to `indexinfo`
- [ ] T109 Remove hardcoded user_id 1 / project -1 bypasses or move to explicit role
- [ ] T110 Remove `$vars['SID']` session-id override; bind fingerprint beyond User-Agent
- [ ] T111 Move DB, SES and bucket secrets to runtime secrets; stop `sed`-injecting SES keys into source (`Dockerfile`, `mailer\issues_mailer.php`)
- [ ] T112 Restrict `mailer/issues_mailer.php` (localhost/internal only) or run as CronJob
- [ ] T113 Add CSP, HSTS, nosniff, Referrer-Policy; set `expose_php=Off`
- [ ] T114 Stop auditing full `$_SESSION`/request vars (`app_audit`)
- [ ] T115 Replace concatenated SQL (`class.session.php`, `config_load`, `GetData`/`SaveData`, `$DB_old`) with prepared statements
- [ ] T116 Validate redirect target `$_SERVER['DOMAIN_URL']` and `single_login_url`; replace E_USER_ERROR authorization denials with 403 responses
- [ ] T117 Review/limit `issues&action=upload` and legacy `js_apis\filemanager`; enforce scan-fail-closed in `Storage::scanFileForViruses` callers (HTTP status check commented out)

## Phase 3 – Quality
- [ ] T201 Remove dead code: `globalsSanitization.php`, `*_old.php`, backups, `_dbbackup`, unused `generate_secure_password`, password/dictionary code
- [ ] T202 Remove dead `.htaccess` `webservice.php` rewrite
- [ ] T203 Add DDL/migrations from `changelog.php` deltas and the `trg_users_disable_account` trigger
- [ ] T204 Make issue `number` allocation atomic (MAX+1 race)
- [ ] T205 Fix text encoding: store UTF-8 instead of ISO-8859-1 transliteration
- [ ] T206 Fix Content-Range/`$size` bugs in download range code (`class.attachments.php`)
- [ ] T207 Fix mail update path using undefined `$build_update_result` in INSERT branch (`class.issues.php::SendNotifications`)
- [ ] T208 Update vendored libraries (PHPExcel→PhpSpreadsheet, MooTools/jQuery, ChartDirector)
- [ ] T209 Add unit/integration tests; correct Sonar config to PHP sources
- [ ] T210 Add scheduler for the mailer and temp-file cleanup (not per-request)

## Phase 4 – Rewrite readiness
- [ ] T301 Deep-read `tip`, `import`, `export`, `reports`, `projects`, `administration` and update spec
- [ ] T302 Resolve open questions Q1–Q12 in `clarifications.md`
- [ ] T303 Define API contract and role matrix independent of table layout
- [ ] T304 Decide TRP coupling (API vs DB) and Post Launch convergence
