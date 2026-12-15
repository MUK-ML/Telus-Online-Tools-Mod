# Tasks — Post Launch

> **Technology note (2026-12-14):** .NET rewrite tasks below are historical.
> Active implementation uses Node.js/TypeScript/NestJS.

Format: `[ID] [P?] [Story] description — file`. `[x]` = already implemented (as-built). `[ ]` = gap or improvement.

## Phase 1 — As-built (implementation map)
- [x] T001 [US1] SL handoff via SL DB, single-use token, passcode, 60 s — `includes/functions.php` `ProcessSingleLogin`, `login.php`
- [x] T002 [US1] Redirect-only `login.php` (no local login) — `login.php`
- [x] T003 [US1,US8] Dashboard handoff — `dashboard/modules/class.login.php`, `php_libraries/class.session_public.php`
- [x] T004 [US1] DB-backed PHP sessions, cookie hardening, files fallback — `includes/session.bootstrap.php`, `session.config.php`
- [x] T005 [US1] Session rows, idle timeout, purge, fingerprint fallback — `includes/class.session.php`
- [x] T006 [US1] POST+CSRF logout, SL notification — `login.php`, `SingleLogin_Logout`
- [x] T007 Shell, menu builder — `index.php`, `getMenu`, `buildMenu`
- [x] T008 [US2] Issue create/modify with validation — `pages/issues-add.php`
- [x] T009 [US2] Issue history — `IssueCreateHistory`
- [x] T010 [US3] Vendor tree, list, filters, search — `pages/vendors-view.php`, `issues-view.php`, `filter.php`, `search.php`, `fullTextSearch`
- [x] T011 [US4] Excel export + one-time download — `pages/task-export-excel.php`, `download.php`, `includes/excel/`
- [x] T012 [US5] Soft delete/restore — `pages/issues-delete.php`
- [x] T013 [US6] Device admin — `pages/projects-add.php`, `projects-list.php`, `projects-delete.php`
- [x] T014 [US7] User admin and SL link — `pages/admin-users-*.php`, `linkSingleLoginAccount`
- [x] T015 [US10] Version setting — `pages/admin-application-settings.php`
- [x] T016 [US8] Dashboard list and tabs — `dashboard/modules/class.index.php`, `templates/telus/template.index.php`
- [x] T017 [US8] Dashboard submit issue — `dashboard/modules/class.add.php`, `template.issue.add.php`
- [x] T018 [US9] Mail queue and SES sender — `mailer/postlaunch_mailer.php`, `mailer/webservice/mail.php`
- [x] T019 CSRF, same-origin, headers — `create_csrf_token`, `Disable_Direct_Access`, `custom-apache.conf`
- [x] T020 Docker, Helm, Skaffold, Cloud Deploy, probe — `Dockerfile`, `cicd/`, `healthz.php`

## Phase 2 — Security gaps
- [ ] T101 [P] Enforce roles server-side on issue create/modify and all writes (Q4, Q5) — `pages/issues-add.php`, `class.add.php`
- [ ] T102 [P] Replace SL DB reads/writes with SL API or a signed token; use a limited DB account (Q1) — `ProcessSingleLogin`, `linkSingleLoginAccount`, `SingleLogin_Logout`
- [ ] T103 [P] Remove baked secrets: stop `SetEnv` of DB password and `sed` of SES keys; use env/secret at runtime — `Dockerfile`, `mailer/postlaunch_mailer.php`
- [ ] T104 Delete `getLogin()` and the `$testing` bypass — `includes/functions.php:682`, `class.session.php`, `class.session_public.php`
- [ ] T105 Bind session fingerprint to IP/UA properly; re-check `users.enabled` in the DB fallback; fix `$vars['IP_ADDRESS']` — `class.session.php`
- [ ] T106 Escape `reported_by`/`site_id` outputs; urlencode redirect parameters — `pages/issues-add.php`, `ProcessSingleLogin`
- [ ] T107 Reject requests lacking both Origin and Referer on state-changing POSTs — `Disable_Direct_Access`
- [ ] T108 Per-session CSRF token that is not regenerated on every shell load (multi-tab) — `index.php`, `create_csrf_token`
- [ ] T109 Add CSP (nonce), HSTS — `custom-apache.conf`
- [ ] T110 Stop `die()`ing DB errors to the client; generic error page — `database.php`, `db.php`
- [ ] T111 Remove `sql_mode=''`; enable strict mode — `database.php`
- [ ] T112 Add audit trail for admin actions (users, devices, delete, config) — new `audit` table

## Phase 3 — Quality / bugs
- [ ] T201 Fix `getMenu` for non-admin (`$access` undefined) (Q4) — `functions.php`
- [ ] T202 Replace dual device storage with `issue_devices` join table; remove `issues.projects`, fix delete guard and `getProjects` (Q9, Q10) — `functions.php`, `projects-delete.php`, `issues-add.php`
- [ ] T203 History: store old+new for all fields and actor on create; include `status_2`, `related_to`, brands, dates, devices (A3) — `IssueCreateHistory`
- [ ] T204 Server-side existence checks of catalog ids; remove client-side hard-coded ranges (A7) — `issues-add.php`
- [ ] T205 Enforce ≥1 device in shell form (Q13) — `issues-add.php`
- [ ] T206 Move `status_2` to a catalog (Q8)
- [ ] T207 Cache `config_load`; fix `config_set` `$$dbId_old`; fix `http_parse_incoming` array POST — `functions.php`
- [ ] T208 Pagination for issue list and export; stream export, no pod-local temp file (Q12) — `issues-view.php`, `task-export-excel.php`
- [ ] T209 Admin-users validation bug: Last Name required check tests `$valueFirstName`; duplicate Group block — `admin-users-add.php`
- [ ] T210 `class.add.php` constructor reads `$Session` without `global` — submitter check never fires — `class.add.php`
- [ ] T211 Replace `utf8_encode` (deprecated) — `functions.php`, `postlaunch_mailer.php`
- [ ] T212 Replace `srand/rand` in `string_random_word`
- [ ] T213 Remove `systemExecuteJobs()`/`getUploadFolders()` from every request (Q11)
- [ ] T214 Remove dead files: `.htaccess` rewrite to `webservice.php`, placeholder `postlaunch/index.php`, `Thumbs.db`, duplicate Excel/`php_libraries` copies
- [ ] T215 Fix `sonar-project.properties` (merged lines, JS config) and add PHP analysis
- [ ] T216 Fix Dockerfile `rm -rf` of non-existent working-dir files
- [ ] T217 Mailer: scheduled CronJob, retry/failed state (Q7), timeout on the post-insert curl — `Helm`, `class.add.php`
- [ ] T218 Mail on issue create from the shell as well (A8) — `issues-add.php`

## Phase 4 — Tests and rewrite readiness
- [ ] T301 PHPUnit: handoff (valid/expired/reused/disabled/no link), CSRF, role matrix
- [ ] T302 Integration tests for issue lifecycle and export
- [ ] T303 Export `db/schema.sql` and FULLTEXT indexes (Q6)
- [ ] T304 Reconcile `docs/07-postlaunch/SDD.md` with this spec
- [ ] T305 .NET rewrite plan: OIDC handoff, `issue_devices`, role policies, audit, outbox mail
