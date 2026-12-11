# Clarifications: Inventory

## Resolved from code
| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| 1 | How does the tool authenticate? | SSO only; token handoff validated by reading SL `sessions.access_tokens` directly (not HTTP `login_validation`) | `modules\class.login.php` |
| 2 | Token lifetime/consumption | 60 s; cleared before validation (any attempt burns it) | `class.login.php` |
| 3 | Is a local login form present? | No; `Login::Main` redirects to logout | `modules\class.login.php`, `admin\modules\class.login.php` |
| 4 | How is admin access granted? | Needs active public `sessions` row + user in group with `admin_access=1`; separate cookie `INVENTORY_ADMIN` | `admin\modules\class.login.php::ProcessLogin` |
| 5 | Session store | MySQL `php_session_store`, TTL 7200 s; `php.ini` default is files | `index.php`, `class.session_database.php` |
| 6 | Public module authorization | Only “module exists in `modules_public`”; no group check | `class.session_public.php::GetModule` |
| 7 | Admin module authorization | `modules` table lookup; menu filtered by `groups_modules` | `class.session.php::GetModule`, `app_html_get_menu` |
| 8 | CSRF | One session token (`random_bytes`), `hash_equals`; admin saves check it, `overdue`/`import`/GET deletes don’t or use GET | `application.functions.php`, admin modules |
| 9 | Request statuses | `IN PROCESS` → `COMPLETED` | `modules\class.index.php`, `admin\modules\class.requests.php` |
| 10 | Asset statuses | `IN STORAGE`, `SIGNED OUT`, `TRANSFERRED`, `RETURNED TO VENDOR`, `DISPOSED` | `admin\modules\class.assets.php` |
| 11 | Mail delivery | `mails` queue → synchronous curl to `127.0.0.1:8080/inventory/mailer/inventory_mailer.php` → PHPMailer via AWS SES | `application.functions.php::send_db_mails` |
| 12 | Health endpoint | `healthz.php` returns `ok`; Helm probes use it | `healthz.php`, Helm values |
| 13 | Runtime user | Helm `runAsUser: 1001` | `cicd\deployment\helm\*.yaml` |
| 14 | Object storage | `storage.php` (GCS) exists but is not called by any module | `storage.php` |
| 15 | `webservice.php` rewrite target | Not in repo | `.htaccess` |

## Open questions
| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| Q1 | Where is the authoritative DDL (tables, FULLTEXT index, views, trigger `trg_users_disable_account`)? | Rebuild/DR | Export from prod and commit under `db/` |
| Q2 | What triggers overdue reminders — only the manual admin button, or an external cron? | `last_reminder_date` semantic | Manual only (as coded) |
| Q3 | Is `app_execute_jobs()` defined anywhere? | Hidden job behaviour | Treat as no-op |
| Q4 | Is the SL passcode in `changelog.php` still live? | Secret exposure | Rotate; remove from changelog |
| Q5 | Should public special-inventory actions be limited to pool managers (SDD says yes)? | Broken access control | Enforce pool membership |
| Q6 | Should users delete only `IN PROCESS` requests (SDD) ? | Data integrity | Restrict to `IN PROCESS` |
| Q7 | Is `do=import` (legacy `employees`/`assets_copy`) still needed? | Dead/dangerous endpoint | Remove |
| Q8 | How does `special_inventory.manager` relate to `users_references`? | Authorization model | Manager = member with elevated rights |
| Q9 | Where is `U_GROUP_ID` set for the public session (used by menu code)? | Possible undefined index | Set at login |
| Q10 | Is a mailer cron/scheduler intended (comment mentions one)? | Stuck mail rows | Use async job |
| Q11 | Is non-SSO (non-TELUS) SL user creation with a displayed temp password intended? | Credential exposure to admin UI | Replace with reset link |
