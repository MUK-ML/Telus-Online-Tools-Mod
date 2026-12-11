# Analysis — Testline Inventory

**Coverage**: all 4 modules, `application.*.php`, session/security libraries, mailer, Docker/Apache, Helm/CI and changelog were read; templates sampled (CSRF fields). Not verified: DB schema, SL-side `info_sites` row, runtime config values.

## Findings
| Sev | ID | Finding | Ref |
|-----|----|---------|-----|
| High | F1 | Tool reads SL `sessions` and writes SL `users`/`users_references`/`sessions` directly with a shared DB user; bypasses `login_validation` | `class.login.php`, `class.users.php` |
| High | F2 | Temporary password of new SL accounts is rendered in the UI | `linkSingleLoginAccount` |
| High | F3 | SES credentials `sed`-injected into the image; DB creds in Apache `SetEnv` | `Dockerfile` |
| High | F4 | Users list search concatenates raw SQL (`$_search_query`); mitigated only by input encoding | `class.users.php`, `app_users_data` |
| High | F5 | Any logged-in user can trigger `testline_mailer.php` (cookie + `U_USER_ID` only) | `mailer/testline_mailer.php` |
| Med | F6 | Logout is GET and is the default action of `module=login` | `class.login.php` |
| Med | F7 | CSV export has no formula-injection protection, wrong content type, GET with JSON param | `app_export_csv` |
| Med | F8 | `sql_mode=''` hides truncation/invalid dates | `index.php` |
| Med | F9 | `single_login_passcode` stored plain text in `configuration` | `class.login.php` |
| Med | F10 | Recovered sessions miss `U_GROUP_ID`; fingerprint is only User-Agent | `class.session_public.php` |
| Med | F11 | Deleting a SIM erases its history and comments; no confirmation server-side | `sim_assignment_bulk_action_save` |
| Med | F12 | Expiry alert e-mail feature has no producer; `pc_mail_send` would fatal on PHP 8 (`split`) | `index.php:222`, `application.functions.php` |
| Med | F13 | No tests, no DDL, no migrations | repo |
| Low | F14 | `'del'` vs `'delete'` wrong success message | `sim_assignment_bulk_action_save` |
| Low | F15 | Undefined variables in `Users::Save`; `getUsername` arity mismatch | `class.users.php` |
| Low | F16 | Unparenthesised OR in BAN search; group search `LIKE "% x %"`; BAN form hidden `bans` | `class.system.php`, templates |
| Low | F17 | Committed `logs/db.log`; dead `.htaccess` rule; placeholder `testline_inventory/index.php`; mailer From is `online_project_charter@telus.com` | repo |
| Low | F18 | Docs drift: SDD claims ICCID uniqueness, CSV/Excel export, clone cap 10 server-side; code shows none of these | `docs/09-testline-inventory/SDD.md` |
| Info | F19 | Good: token single-use + 60 s, `hash_equals`, DB sessions, strict cookies, CSRF on all saves, allow-listed sort and enum fields, audit rows | multiple |

## Constitution conformance
I ⚠️ · II ⚠️ · III ⚠️ · IV ⚠️ · V ⚠️ · VI ✅ · VII ❌ · VIII ⚠️ · IX ❌

## Ambiguities
Q1–Q13 in `clarifications.md`; notably the mailer scheduling (Q2), alert job (Q4) and hidden trigger (Q3).

## Verdict
Functionally coherent and small; safe to document as-is. Before a rewrite or hardening: remove build-time/env secrets, stop writing the SL schema, parameterise the users search, and add DDL plus characterisation tests.
