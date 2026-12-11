# Clarifications — Testline Inventory

## Resolved from code
| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| 1 | How does the tool authenticate? | Only via SL handoff; no login form | `class.login.php` |
| 2 | Does it call SL `login_validation`? | No. It reads SL `sessions.access_tokens` directly with `DB_NAME_SL` | `ProcessSingleLogin`, `index.php` `$DB_SL_SECURE` |
| 3 | Token lifetime | 60 s, erased before validation | `ProcessSingleLogin` |
| 4 | Who is admin? | `users.admin_access=1` OR `groups.admin_access=1` | `class.system.php`, `class.users.php` constructors |
| 5 | Is `index` admin-only? | No, any signed-in user | `class.index.php` |
| 6 | Session store | DB table `php_session_store`, TTL 7200 s, cookie `TESTLINE_INVENTORY_APPDEV_PUBLIC` | `index.php` |
| 7 | Idle timeout | `configuration.session_timeout` (minutes) | `class.session_public.php` |
| 8 | SIM status values | active, suspended, cancelled, not activated (`storage` dropped per changelog #4,5) | `class.system.php`, `changelog.php` |
| 9 | SIM categories | POSTPAID, Jasper, Lab, Prepaid_MVNOs | `class.system.php` |
| 10 | BAN types | Business, Consumer, Prepaid | `ban_save` |
| 11 | Can SIMs/users/groups/BANs be deleted? | SIMs yes (bulk `del`); users, groups, BANs no | `sim_assignment_bulk_action_save` |
| 12 | Is history kept on delete? | No, history and comments are deleted with the SIM | same |
| 13 | Does the tool write to SL? | Yes: `users`, `users_references`, `sessions` | `linkSingleLoginAccount`, `Login::Main` |
| 14 | Temporary password handling | Random 12 chars, bcrypt in SL, shown in UI for non-telus.com | `linkSingleLoginAccount` |
| 15 | Are expiry e-mails sent? | `app_execute_jobs` is called only if defined and is not defined anywhere; `pc_mail_insert_db` has no callers | `index.php:222`, grep |
| 16 | Is `webservice.php` served? | No; the `.htaccess` rule is dead; only `mailer/webservice/mail.php` exists | `.htaccess` |
| 17 | Is there an API / keepalive? | No `api/`, no keepalive | tree |
| 18 | Tests? | None | tree |
| 19 | Tool name in the suite | Docs `09-testline-inventory`; PHP module list has 4 modules (`index`, `login`, `system`, `users`) | `modules/` |

## Open questions
| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| Q1 | Names for carrier ids 1/2/3 and seed data of `info_carrier`, `info_sim_type` | Needed for rewrite and seeds | Export reference data from prod |
| Q2 | Who runs `mailer/testline_mailer.php` and how often (it needs a session cookie)? | Possibly never runs | Replace with a service-account cron or worker |
| Q3 | What does DB trigger `trg_users_disable_account` do and where is it defined? | Hidden behaviour | Version the trigger in migrations |
| Q4 | Is `app_execute_jobs` meant to send expiry alerts? Which template? | Feature may be missing | Implement an explicit daily job |
| Q5 | Default `sim_expiry_range` and `session_timeout` | Behaviour | 30 days / 30 min |
| Q6 | Does an `info_sites` row for this tool exist in every environment, and who sets `single_login_site_id` and `single_login_passcode`? | Login depends on it | Document as deployment prerequisite |
| Q7 | Is ICCID a PRIMARY KEY or merely unique? Are there FKs? | Integrity | Add PK and FKs |
| Q8 | Retention of audit and history | Compliance | Keep 1 year min |
| Q9 | Is the shared DB user scoped per schema? | Blast radius | One user per schema, read-only on SL |
| Q10 | Is `http_parse_incoming` escaping sufficient for the raw `LIKE` in users list search? | Possible SQLi | Prepared statement regardless |
| Q11 | May the temporary password be shown in the UI or should SL e-mail it? | Secret exposure | Remove from UI |
| Q12 | Who owns pre-existing data in `logs/db.log` (committed)? | Data in repo | Remove from repo |
| Q13 | Is the `from` address `online_project_charter@telus.com` intended? | Copy/paste from another tool | Use a Testline address |
