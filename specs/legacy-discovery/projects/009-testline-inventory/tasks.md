# Tasks — Testline Inventory

Format: `[ID] [P?] [Story] description — file`. `[x]` = already implemented (as-built). `[ ]` = gap or improvement.

## Phase 1 — As-built (implementation map)
- [x] T001 [US1] SL handoff, token+passcode check, user mapping — `modules/class.login.php` `ProcessSingleLogin`
- [x] T002 [US1,US9] Session init, audit on login, logout to SL — `class.login.php`, `php_libraries/class.session_public.php`
- [x] T003 [US2] Dashboard and expiry admin actions — `modules/class.index.php`
- [x] T004 [US3] SIM list, search, filters, saved filters, pagination — `class.system.php`, `app_get_sim_assignments`, `app_save_user_preferences`
- [x] T005 [US3] CSV export — `class.system.php` `sim_assignment_export`, `app_export_csv`
- [x] T006 [US4] SIM create/edit with history and comments — `sim_assignment_form(_save)`
- [x] T007 [US5] Bulk action, group edit, clone, change SIM — `class.system.php`
- [x] T008 [US6] BAN admin — `ban*`, `app_bans_data`
- [x] T009 [US7] Users and SL account linking — `class.users.php`
- [x] T010 [US7] Group admin with `sim_expiry_alert` — `user_group*`
- [x] T011 [US8] Expiry range setting — `system_change_sim_expiry_range`
- [x] T012 CSRF helpers — `application.functions.php` `create_csrf_token`, `validate_csrf_token`
- [x] T013 Audit — `php_libraries/functions.main.php` `system_set_audit`
- [x] T014 DB sessions — `php_libraries/class.session_database.php`, `index.php`
- [x] T015 [US10] Mail queue worker and SES sender — `mailer/`
- [x] T016 Docker, Apache, health, Helm, Skaffold, Cloud Deploy, Sonar — `Dockerfile`, `custom-apache.conf`, `healthz.php`, `cicd/`, `.github/workflows/`

## Phase 2 — Security gaps
- [ ] T101 [P] Remove SES key `sed` injection; read SMTP creds from env/secret at runtime (constitution VII) — `Dockerfile`, `mailer/testline_mailer.php`
- [ ] T102 [P] Stop baking DB credentials into Apache `SetEnv`; use pod env only — `Dockerfile`, `custom-apache.conf`
- [ ] T103 Replace direct SL DB access with SL `login_validation` (and a provisioning call) (constitution I) — `class.login.php`, `class.users.php`
- [ ] T104 Do not show the generated temporary password in the UI; let SL deliver it — `class.users.php` `linkSingleLoginAccount`
- [ ] T105 Parameterise the users list search (raw `LIKE` concatenation) — `class.users.php`, `app_users_data`
- [ ] T106 Make logout POST + CSRF — `class.login.php` `Main`, `template.navigation.php`
- [ ] T107 Neutralise CSV formula injection (`=`,`+`,`-`,`@`) and correct the content type to `text/csv` — `app_export_csv`
- [ ] T108 Restrict `testline_mailer.php` to a service/cron identity, not any logged-in user — `mailer/testline_mailer.php`
- [ ] T109 Hash or externalise `single_login_passcode`; rotate it — `configuration`
- [ ] T110 Remove `logs/db.log` from the repo; send logs to stdout; ignore `logs/` — `logs/`, `.gitignore`
- [ ] T111 Drop `sql_mode=''`; fix invalid values instead — `index.php`
- [ ] T112 Add HSTS, Referrer-Policy, Permissions-Policy and a real CSP — `custom-apache.conf`
- [ ] T113 Admin check per action, not only in constructors; restore `U_GROUP_ID` in recovered sessions — `class.system.php`, `class.session_public.php`
- [ ] T114 Scope the DB user: separate accounts per schema, SL read-only — Helm secrets

## Phase 3 — Quality
- [ ] T201 Fix bulk delete message (`'del'` vs `'delete'`) — `sim_assignment_bulk_action_save`
- [ ] T202 Fix undefined `$_http_qry_str`, `$_return`, `$_success` in `Users::Save` — `class.users.php`
- [ ] T203 Fix `getUsername()` call/signature mismatch (`get_username`) — `class.users.php`
- [ ] T204 Parenthesise BAN search `OR`; fix group search `LIKE "% x %"` — `ban`, `user_group`
- [ ] T205 Fix BAN list hidden `do=bans` vs action `ban` — `template.system.bans.php`
- [ ] T206 Check ICCID existence before status/copy bulk actions; confirm before delete — `sim_assignment_bulk_action_save`
- [ ] T207 Remove `split()`/`$textBody` in `pc_mail_send`, or delete dead mail helpers — `application.functions.php`
- [ ] T208 Remove dead code: `deregister_globals`, `http_check_redirect`, `webservice` rewrite, unused `_MODULE_*`, export extensions, placeholder `testline_inventory/index.php`
- [ ] T209 Replace positional query-param juggling in export/filters with a typed filter object — `class.system.php`
- [ ] T210 Split `class.system.php` (SIM, BAN, group, config)
- [ ] T211 Remove dev `docker-compose` bind mount from the deliverable; document `init.sh` as local-only
- [ ] T212 Decide on expiry alerts: implement `app_execute_jobs` or remove the flag (Q4)

## Phase 4 — Rewrite readiness
- [ ] T301 Export DDL, triggers and reference data; add migrations (Q1, Q3, Q7)
- [ ] T302 Add PK/FKs/indexes (`data-model.md` deltas)
- [ ] T303 Characterisation tests for SIM save/clone/change/bulk and handoff
- [ ] T304 Define retention for history/comments/audit; soft-delete SIMs
- [ ] T305 Provide scheduled expiry-alert job and a queue consumer with proper identity
