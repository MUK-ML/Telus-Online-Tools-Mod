# Analysis — TRPMS

## Coverage
All root PHP pages, `app_functions.php`, `configuration.php`, session library, Dockerfile, Apache config, Helm/CI files and `changelog.php` were reviewed. `subject_trp*.php`, `scope_bundle*.php` and `export_*` were reviewed via structure, guards and key functions rather than line by line.

## Findings

| Sev | ID | Finding | Ref |
|-----|----|---------|-----|
| High | A1 | No server-side authorization: any authenticated user can POST `admin_tool.php` `check=4/5` (change `user_type`/`account_status`, create users → self-escalation) and every `update_*.php`. `check_allow_user_type()` is never called | `admin_tool.php`, `update_*.php`, `app_functions.php` |
| High | A2 | CSRF token is `md5(time())`, one per session, compared with `==`, regenerated each page load; `update_testcase.php` type 4 is unprotected | `app_functions.php` `create_csrf_token`/`validate_csrf_token` |
| High | A3 | Tool reads/writes SL DB directly (`sessions`, `users_references`, `users`) with its own DB credentials; relies on shared `PHPSESSID` | `singleLogin_check_login.php`, `app_functions.php` |
| High | A4 | `globalsSanitization.php` is never included despite changelog #247 | grep |
| Med | A5 | CSP allows `unsafe-inline unsafe-eval`, no nonce; no Referrer/Permissions-Policy | `configuration.php` |
| Med | A6 | SL passcode stored in plain text in `configuration`; DB credentials baked into image through `ARG`/`SetEnv` | `Dockerfile`, `singleLogin_check_login.php` |
| Med | A7 | Export download (`check=999/998`) validates only `uploads/temp/*.xlsx`; any user can fetch or delete (post-download) any user's export | `export_trp_to_excel.php`, `storage.php` |
| Med | A8 | No `audit` table; only created/modified columns; `db_changes_log` usage unknown | — |
| Med | A9 | `Disable_Direct_Access` is a Referer-only check; absent on `delta_generator*`, `req_mapping_checker`, `help_*` | `app_functions.php` |
| Med | A10 | String-built SQL in `get_all_ver_data`, `get_all_ver_scope_bundle_data` | `app_functions.php` |
| Med | A11 | Multi-step reorder/revision/clone writes not transactional; `die()` can leave partial data; N+1 queries | `update_testcase.php`, `update_version.php` |
| Med | A12 | `admin_tool.php` check=4 runs UPDATE twice | `admin_tool.php` |
| Low | A13 | Scope-bundle writes assume an Open version (`MAX(ver_id)` NULL otherwise) | `update_scope_bundle.php` |
| Low | A14 | `healthz.php` returns `ok` without DB check; not on SL-standard keepalive path | `healthz.php` |
| Low | A15 | Hard-coded `/TRPMS` prefix, https/443 in `http_site_url()`; stale `.htaccess` `webservice.php`; stub `TRPMS\index.php` | `page_url.php`, `.htaccess` |
| Low | A16 | `Validator` `noScriptCheck` blocks only literal `<script>`; `cloneVer` labels unescaped | `validator.php`, `version_details.php` |
| Low | A17 | Dead routes and stale comments; role comments mismatch code (type 2 vs 5) | `custom_jquery.js`, `index.php` |
| Low | A18 | `vendor\` committed; no tests | repo |
| Info | A19 | SDD.md omits direct SL DB coupling and lack of role enforcement | `docs\03-trpms\SDD.md` |
| Info | A20 | Changelog: first release 2013, SL 2017, CSRF Feb 2025, security pass 2026 (#227, #236–#247) | `changelog.php` |

## Constitution conformance

| Principle | Status | Note |
|-----------|--------|------|
| I SL hub | ⚠️ | Works but bypasses S2S (A3) |
| II Auth defence | ⚠️ | Token/passcode/timeouts good; no authorization (A1) |
| III Prepared SQL | ⚠️ | Mostly; A10 |
| IV CSRF | ❌ | A2, A9 |
| V Secure headers | ⚠️ | A4, A5; cookie flags OK |
| VI Audit | ❌ | A8 |
| VII Env config | ⚠️ | A6 |
| VIII Container | ⚠️ | uid 1001, 8080, probes OK; A14 |
| IX Spec/tests | ❌ | A18 |

## Ambiguities carried forward
Q1 (PHPSESSID vs tool cookie), Q3 (DDL), Q6 (role matrix), Q7 (audit), Q8 (export cleanup).

## Verdict
Functionally rich and documentable as-is, but not safe to expose beyond trusted users until A1–A4 are fixed. Priority: T101, T102, T103, T105, T107.
