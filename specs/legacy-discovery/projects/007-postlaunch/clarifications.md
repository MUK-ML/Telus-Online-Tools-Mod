# Clarifications (/speckit-clarify) — Post Launch

## Resolved from code
| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| 1 | How does PLIT authenticate? | SL only. Token handoff, but PLIT reads the SL DB directly (`sessions.access_tokens`) instead of calling `tools&do=login_validation`. | `ProcessSingleLogin`, `class.login.php` |
| 2 | Token TTL? | 60 s (`time_created + 60 > time()`); token cleared before validation (single-use). | `functions.php` |
| 3 | Local password login? | None. `getLogin()` (username-only, group 1) is defined but never called (grep: 1 hit = definition). | `functions.php:682` |
| 4 | Roles? | Only `group_id === 1` is checked in code (`isAdmin`, delete). No Viewer/Analyst distinction on writes. | `isAdmin`, `getIssueDeletePermission` |
| 5 | Session store? | DB table `php_session_store` (TTL 7200 s), files fallback. Two PHP session names: `PostLaunch` (shell), `POSTLAUNCH_DASHBOARD_PUBLIC` (dashboard). | `session.bootstrap.php`, `dashboard/index.php` |
| 6 | Export download TTL? | 300 s, one-time token. | `task-export-excel.php` |
| 7 | New-issue email? | Sent only from the dashboard `add` module (queue row + local curl), NOT from the shell `issues-add.php`. | `class.add.php` |
| 8 | Who sends mail? | `postlaunch_mailer.php` pulls via `webservice/mail.php` (127.0.0.1 only), SES SMTP; From fixed to a TELUS no-reply address. | `mailer/` |
| 9 | History scope? | Old value only, 14 fields (not status_2, related_to, brands, dates root-cause/fixed, devices). | `IssueCreateHistory` |
| 10 | Delete semantics? | Issues: soft delete only. Devices/users: hard delete if no related issues. | `issues-delete.php`, `projects-delete.php`, `admin-users-delete.php` |
| 11 | Health probe path? | `/postlaunch/healthz.php` (matches Helm). | `healthz.php`, Helm |
| 12 | Secrets in Helm? | DB creds from secret `postlaunch-db` via `envFrom`; but the Dockerfile also bakes env into Apache config. | Helm, `Dockerfile` |

## Open questions (need an owner answer)
| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| Q1 | Why read/write the SL DB directly rather than call SL `login_validation`? Is the DB user shared/privileged? | Violates hub boundary; PLIT can alter SL sessions and links. | Switch to SL API; give PLIT a read-only/limited DB account. |
| Q2 | Does SL `update_session_activity` (GET, used on logout) require the passcode? | PLIT calls it without one. | Confirm with SL spec 001. |
| Q3 | Is the `PHPSESSID` cookie intentionally the SL session id (shared cookie domain/path)? | Implicit coupling; breaks if domains differ. | Document and replace with an explicit handoff field. |
| Q4 | What do `modules.access` bits and `groups` mean (e.g. `access & 2` = no submitter)? Which groups exist beyond 1? | Non-admin menu is empty (`$access` undefined). | Export `groups`/`modules` seed data. |
| Q5 | Is the SDD role matrix (Viewer read-only, Analyst create/edit) required? | Not enforced server-side. | Enforce by group on all write endpoints. |
| Q6 | Is there DDL/migration? FULLTEXT indexes on `issues(detail,comments)` and `issues(keywords)`? | Search fails without them. | Add `db/schema.sql`. |
| Q7 | Who triggers the mailer besides the post-insert curl (cron)? | A failed trigger leaves mails unsent. | CronJob every few minutes. |
| Q8 | Is `status_2` (4 values hard-coded) and `status` (DB catalog) both required? | Duplicate semantics, hard-coded in 3 places. | Move `status_2` to a catalog table. |
| Q9 | Column type of `issues.projects`, `issues.brands`, `projects.bits`? | Bitmask overflow after ~31/63 devices. | Replace with a join table `issue_devices`. |
| Q10 | Is the legacy `issues.projects` bitmask (sum of project ids) still used anywhere that matters (delete guard, `getProjects`, export)? | Semantically wrong; guard may allow deleting devices that have issues. | Drop in favour of `devices` list / join table. |
| Q11 | Is `upload_folders` / `getUploadFolders()` and `systemExecuteJobs()` (temp cleanup) still needed? | Run on every request. | Remove or move to cron. |
| Q12 | Should the exports be shared storage across replicas? | Token is in the session (DB) but the file is on the pod's /tmp. | Stream directly from DB; no temp file. |
| Q13 | SDD says device ≥1 required; shell form does not enforce, dashboard does. Which is right? | Data quality. | Enforce on both. |
