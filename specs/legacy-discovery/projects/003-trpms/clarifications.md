# Clarifications — 003-trpms

## Resolved from code

| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| 1 | How does it authenticate? | SL redirect with `access_token`; token and passcode read from SL DB (not an S2S call) | `singleLogin_check_login.php` |
| 2 | Is there a local password/login? | No; column removed (changelog #171) | `changelog.php` |
| 3 | Token lifetime | Single-use (cleared after read), ≤ 60 s | `singleLogin_check_login.php` |
| 4 | Idle timeout | 3600 s hard-coded | `configuration.php` (`$inactive`) |
| 5 | Session storage | MySQL `php_session_store_trpms`, TTL 7200 s | `class.session_database.php` |
| 6 | Fingerprint | sha256(User-Agent) only | `app_functions.php` `CreateSessionTable` |
| 7 | Roles | `user_type` 1 Admin, 2 Device Lead, 3 TELUS Lab, 4 Mobile Live, 5 Device Evolution, 6 Tech Mahindra, 7 OEM, 8 WTDC | `admin_tool.php` messages |
| 8 | Server-side role checks? | None; `check_allow_user_type()` defined but never called. Menu gating only in UI | grep, `index.php` |
| 9 | CSRF mechanism | single `md5(time())` token per session, `==` compare, regenerated per page load | `app_functions.php` ~1477–1500 |
| 10 | Which writes skip CSRF? | `update_testcase.php` types 3 (read) and **4 (write: batch header move)**; `update_header.php` type 3 (read). `update_subject.php`, `update_general_info*.php`, `update_scope_bundle.php` check at top of file. `delta_generator*.php`, `req_mapping_checker.php` and `help_*.php` also lack the referer check | code |
| 11 | Revision rule | Rows in Closed versions are immutable; edits fork `Version+1` | `update_testcase.php` |
| 12 | Phase codes | 1 VR, 2 OEM-V1, 3 TELUS-V1, 4 OEM-V2+, 5 TELUS-V2+ (regression), 6 TELUS MR V1 | `update_testcase.php` comments |
| 13 | Export storage | GCS bucket `BUCKET_NAME`, path must match `uploads/temp/*.xlsx` | `export_trp_to_excel.php`, `storage.php` |
| 14 | Audit table? | None; only `created_by/modified_by/last_modified` columns (`db_changes_log` usage unconfirmed) | code |
| 15 | Is `globalsSanitization.php` active? | No — never included | grep |
| 16 | Deployment | php:8.3.36-apache, 8080, uid 1001, Helm dev/pr/st, probes on `/healthz.php` | `Dockerfile`, helm |
| 17 | Doc vs code | SDD.md says "access_token handoff"; code also depends on direct SL DB access and shared PHPSESSID | `D:\share-online\docs\03-trpms\SDD.md` |

## Open questions

| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| Q1 | Does `$_COOKIE['PHPSESSID']` equal the SL session id in production (shared cookie domain), while tool cookie uses `cookie_name_public_trpms`? | Handoff depends on it | Document as a deployment requirement |
| Q2 | Who maintains `user_type` and `users` rows (TRPMS only, or shared with other tools)? | Role source of truth in rewrite | SL owns identity, TRPMS owns roles |
| Q3 | Real DDL, indexes and FKs for `trpms_*` tables? | None inferred; LIKE on CSV is slow | Obtain `SHOW CREATE TABLE` |
| Q4 | Are `projects`, `lab_assignment`, `tcg_*`, `test_results` etc. still used? | Dead schema | Treat as legacy |
| Q5 | Should Closed versions block header/subject edits? | Only test cases are protected | Confirm with product |
| Q6 | Intended role matrix for version/test-case/scope-bundle writes? | Comments say "Device Lead" but code gates 1 and 5 | Confirm and enforce server-side |
| Q7 | Is `db_changes_log` used for audit? | Constitution VI | Replace with `audit` |
| Q8 | Who deletes leftover GCS `uploads/temp` objects? | Export cleanup | Lifecycle rule |
| Q9 | Is the `/TRPMS` path prefix mandatory? | Hard-coded in `http_site_url()` and Apache alias | Make configurable |
| Q10 | Passcode in `configuration` table — is it rotated, shared with SL? | Secret storage | Move to secret manager |
