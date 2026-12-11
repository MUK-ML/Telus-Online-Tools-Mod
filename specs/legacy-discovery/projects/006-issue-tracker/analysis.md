# Analysis: Issue Tracker (as-built)

## Coverage
Read in depth: `index.php`, `includes\*`, `class.session.php`, `class.login.php`, `class.users.php`, `class.issues.php` (save/delete/history/notifications), `class.attachments.php`, `class.storage.php`, `class.notifications.php`, mailer, Dockerfile, Apache conf, helm, php.ini session settings. Map-level only: `tip`, `export`, `import`, `reports`, `projects`, `groups`, `administration`, `index` body, `mobile`. Not read: `changelog.php` DDL, lang/templates.

## Findings

| Sev | ID | Finding | Ref |
|---|---|---|---|
| High | A1 | Attachment download/delete/temp-delete authorize by module only; `fileId` not tied to a project the user belongs to (IDOR); `deleteTempUpload` deletes arbitrary object name under bucket prefix | `class.attachments.php` |
| High | A2 | `downloadpdf` concatenates user-supplied `file` into `export/pdf/` (path traversal; encoding does not strip `../`) | `class.attachments.php::DownloadPdf` |
| High | A3 | Module permission check disabled in `issues` and absent in `index`; hardcoded user 1 / project -1 bypass; `indexinfo` returns issue JSON without project check | `class.issues.php:42`, `app_check_project_permission` |
| High | A4 | CSRF token is `md5(time())`, single shared value, compared with `==`; deletes via GET; attachment delete/temp delete unprotected | `functions.php`, modules |
| High | A5 | IT reads and writes the SL database directly (tokens, users, `users_references`, session logout) and holds SL DB creds | `class.login.php`, `class.users.php`, `class.session.php` |
| High | A6 | SES keys substituted into source at build; DB creds as build args/`SetEnv` persisted in image layers | `Dockerfile`, `mailer\issues_mailer.php` |
| Medium | A7 | Token burned before validation (DoS for a user with known session id); non-constant-time compare | `class.login.php` |
| Medium | A8 | `mailer/issues_mailer.php` publicly reachable and unauthenticated (post-save cURL targets public host); no scheduler defined | `mailer\*`, `class.issues.php` |
| Medium | A9 | Session-id override via `SID`; fingerprint = User-Agent only; XFF-derived IP | `index.php`, `class.session.php` |
| Medium | A10 | Concatenated SQL in session class, `config_load`, legacy data helpers | `class.session.php`, `global\functions.php`, `class.data.php` |
| Medium | A11 | Audit stores full session + request vars incl. CSRF token and SL session id | `functions.php::app_audit` |
| Medium | A12 | No app security headers; `expose_php=On`; only Apache sets frame protections | `custom-apache.conf`, `php.ini` |
| Medium | A13 | Authorization failures use `trigger_error(E_USER_ERROR)` (500-style page) | modules |
| Medium | A14 | Download route may continue after failed CSRF if `html_send_header` does not exit | `class.attachments.php::Download` |
| Low | A15 | `issue number = MAX+1` race; ISO-8859-1 transliteration loses data | `class.issues.php` |
| Low | A16 | Dead code: `globalsSanitization.php`, `generate_secure_password`, password validator, `.htaccess` `webservice.php` rewrite | various |
| Low | A17 | SendNotifications uses `$build_update_result` in the INSERT branch (undefined var, harmless but wrong); range-download math bugs (`$size`) | `class.issues.php`, `class.attachments.php` |
| Low | A18 | Vendored legacy libs (PHPExcel, FPDF, ChartDirector binaries, old JS); Composer already has PhpSpreadsheet | repo tree |
| Low | A19 | No tests; Sonar config for JS in a PHP repo; no DDL in repo | `sonar-project.properties` |
| Info | A20 | `Dockerfile` `rm -rf php.ini init.sh …` cwd mismatch leaves files in webroot copy (verify) | `Dockerfile` |

## Docs discrepancies (`docs\06-issue-tracker`)
- SDD NFR-004 (CSRF on all state changes) and FR-003 (bitmask authz) overstated: see A3/A4.
- SDD INT-001 matches the direct-DB handoff but does not call out cross-DB writes (A5).
- SDD BR-009 acknowledges legacy bypass; code also has project -1 bypass.
- SDD says file upload "securely with access control": access control missing (A1).
- SDD calls reports/mobile in scope; this pass did not verify their details.

## Constitution conformance
I ⚠️ · II ⚠️ · III ⚠️ · IV ❌ · V ❌ · VI ⚠️ · VII ❌ · VIII ⚠️ · IX ❌ (details in `plan.md`).

## Ambiguities
Mail scheduler, TRP usage, trigger DDL, `Upload()` safety, undeclared modules (`jobs`) – see `clarifications.md`.

## Verdict
The system is documentable and functionally coherent, but needs Phase 2 security tasks (T101–T117) before reuse; the highest-risk items are A1–A6.
