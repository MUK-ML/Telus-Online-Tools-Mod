# Feature Specification: Issue Tracker (as-built)

**Feature Branch**: `006-issue-tracker`
**Status**: Reverse-engineered ("document-as-is") from `online-tools-issue-tracker` V1.8.4 (`includes\constants.php`)
**Source**: `D:\share-online\online-tools-issue-tracker\online-tools-issue-tracker` (read-only)
**Cross-ref**: `D:\share-online\docs\06-issue-tracker\{SDD,TDD}.md` (secondary; code wins, see `analysis.md` §Docs discrepancies)

> Scope note: `issues`, `login`, `users`, `attachments`, `notifications`, `session`, mailer and deployment were read in depth. `tip`, `export`, `import`, `reports`, `projects`, `groups`, `administration` were read at the action-map level only; rows marked *(map-level)* need a deeper pass (see `clarifications.md` open questions).

## User Scenarios & Testing

### US1 – Sign in through Single Login (P1)
- **Given** a user holding a valid SL session (cookie `PHPSESSID`) and a fresh `access_token` for the Issue Tracker site, **When** the browser lands on `index.php?module=login&do=single_login&access_token=…`, **Then** the app validates the token against the SL `sessions` row, maps the SL user to a local user, creates a local session and redirects to `index.php?module=index&project=…`.
- **Given** the token is older than 60 s, the passcode mismatches, or the token differs, **Then** the user is redirected to `{single_login_url}index.php?module=index&message_code=token_expired|key_error`.
- **Given** the SL session row or the user mapping is missing, **Then** redirect with `session_not_found|not_found`.
- **Given** the mapped local user is disabled, **Then** redirect with `disabled`.
- **Given** a token was presented once (valid or not), **Then** it cannot be reused (blanked immediately).
- **Given** no PHP session exists on any other page, **Then** the user is redirected to `$_SERVER['DOMAIN_URL']`.

### US2 – Browse and filter issues (P1)
- **Given** a signed-in member of project P, **When** opening `module=index`, **Then** the list shows P's non-deleted issues with the group's configured columns, ordering, paging and saved filters.
- **Given** a user not in `projects_users` for a project, **Then** that project's issues are not shown/editable (user_id 1 and project -1 bypass).
- **Given** a mobile browser, **Then** the request is redirected to `/mobile/index.php` (`index&action=mobile_main|mobile_detail`).

### US3 – Create an issue (P1)
- **Given** a user with write access (`issues_groups_fields.access` > 1) to fields, **When** posting `issues&action=save` with a valid CSRF token and `formValKey`, **Then** an issue is inserted with status Open(1), per-project sequential `number`, OEM taken from the project, `date_added`, `user_id`, and notification mails are queued/sent.
- **Given** invalid input (non-numeric ids, `<script>` in text fields, bad reporter name, category not in 1–4), **Then** the form is redisplayed with the validator message.
- **Given** the project has no OEM, **Then** an E_USER_ERROR is raised.

### US4 – Edit an issue with exclusive lock (P1)
- **Given** an issue open for edit, **When** another user opens it within `issues_locking_time` minutes, **Then** it is read-only (Save/Next/PDF hidden).
- **Given** a modify save, **Then** changed fields are written to `issues_history` (via `CreateHistory`), priority is recomputed, status Open/6 clears close/fix/waive fields, non-open statuses default `date_closed`, status 4 marks `deleted`.
- **Given** the user navigates to any non-`issues` module, **Then** all of the user's locks are released (`app_unload`).

### US5 – Soft-delete an issue (P2)
- **Given** the owner or a group_id ≤ 2 user and a valid GET token, **When** `issues&action=delete&issueID=…&reason=…`, **Then** `deleted=1`, `status_id=4`, `delete_comments` are stored. Others get `issues_error_different_user`.

### US6 – Attachments (P2)
- **Given** an uploaded file, **Then** it is virus-scanned via the ClamAV URL and stored in GCS under `uploads/issues-tracker/` (tracked in `attachments_temp` then `attachments`).
- **Given** `attachments&action=download&fileId&token`, **Then** the object is streamed from GCS; fallback: `upload/projects/` or `attachment_backup_url` HTTP mirrors.
- **Given** `attachments&action=delete`, **Then** the GCS object and row are removed and a history row is written.

### US7 – Administer users and Single Login linkage (P2)
- **Given** an admin saves a user (valid token, unique email), **Then** local `users` row is saved and `linkSingleLoginAccount` links/creates the SL user (`@telus.com` only) via `users_references`.
- **Given** modify, **Then** `projects_users` is replaced. **Given** delete, **Then** user 1 and users owning issues are blocked; the SL link is kept.

### US8 – Projects, groups, reference data, system admin (P2) *(map-level)*
- Projects/groups CRUD (`projects`, `groups`), reference tables (bands, carriers, areas, phases, oems), system variables, audit viewer, broadcast, email, kill sessions, version update (`administration`).

### US9 – TIP package, export, import *(map-level)*
- TIP editing/export (`tip`, `export&action=tip|tip_export`), Excel/PDF issue export (`export`), imports of issues/vendors/business data (`import`).

### US10 – Reports (P3) *(map-level)*
- `reports&action=get` for UsersConnected, UsersIssues, UsersConnections, IssuesStatus, IssuesQuality, IssuesQualityDetail with charts (`graphs.php`).

### US11 – Notifications and mail queue (P3)
- Issue save/modify mails owner, OEM user, creator (excluding actor and disabled users). With `mail_method=db`, rows are batched in `mails`; `mailer/issues_mailer.php` ships them via SES SMTP.
- `notifications&action=main` returns and deletes the user's pending in-app notifications.

### US12 – Logout / timeout (P2)
- **Given** idle > `session_timeout` minutes or explicit logout, **Then** local session is destroyed, the SL `sessions` row is updated (module `<site>-logout|timeout`) and the browser is sent to SL with `message_code`.

## Edge cases
- Token consumed even if validation later fails (blanked before checks).
- PHP session lost: `CheckSession` rebuilds from IT `sessions` row keyed by session id + IP + User-Agent hash.
- `$vars['SID']` overrides the session id (legacy upload hack).
- Maintenance mode (`site_maintenance`) raises E_USER_ERROR for everyone.
- Text fields are transliterated to ISO-8859-1 before save (data loss for non-Latin text).
- Mailer script fetches `mail.php` from `127.0.0.1:8080` only; non-localhost callers get 403.

## Requirements

### Functional Requirements

| ID | Requirement | Implemented in |
|----|-------------|----------------|
| FR-001 | Authenticate only via SL handoff (no local password) | `modules\class.login.php::SingleLogin` |
| FR-002 | Single-use 60 s token, passcode check, SL→IT user mapping, disabled check | `class.login.php` |
| FR-003 | Local session in DB store `php_session_store` + `sessions` table, idle timeout, fingerprint | `index.php`, `includes\global\class.session.php`, `php_libraries\class.session_database.php` |
| FR-004 | Front controller routing `module`/`action`, module registry in `modules` table | `index.php`, `class.session.php::GetModule` |
| FR-005 | Module/action authorization via `modules.access` + `groups.modules` | `includes\functions.php::app_check_permission` |
| FR-006 | Project scoping via `projects_users` | `app_check_project_permission` |
| FR-007 | Issue create/edit with group-driven field config | `modules\class.issues.php` (`AddIssue`, `Save`) |
| FR-008 | Validation (numeric, no_script, regex) | `class.issues.php`, `php_libraries\class.validator.php` |
| FR-009 | Per-project sequential issue numbers | `class.issues.php::NextProjectNumber` |
| FR-010 | Exclusive issue locking with expiry, auto-unlock | `app_issues_locking`, `app_unload` |
| FR-011 | Issue change history | `class.issues.php::CreateHistory`, `view_issues_history` |
| FR-012 | Soft delete with reason | `class.issues.php::Delete` |
| FR-013 | Priority/technical impact computation | `app_calculate_tec_impact`, `app_calculate_telus_priority` |
| FR-014 | Issue list, filters, saved filters, mobile list/detail | `modules\class.index.php`, `mobile\index.php` |
| FR-015 | Attachments on GCS with ClamAV scan | `class.attachments.php`, `php_libraries\class.storage.php`, `class.issues.php::Upload` |
| FR-016 | User admin + SL account link/create | `modules\class.users.php` |
| FR-017 | Projects, groups, reference-data admin | `class.projects.php`, `class.groups.php`, `class.administration.php` |
| FR-018 | TIP editing and export | `class.tip.php`, `class.export.php` |
| FR-019 | Excel/PDF export, Excel import | `class.export.php`, `class.import.php` |
| FR-020 | Reports and charts | `class.reports.php`, `graphs.php`, `graphs\reports\*` |
| FR-021 | Email notifications (queue + SES SMTP shipper) | `class.issues.php::SendNotifications`, `mailer\issues_mailer.php`, `mailer\webservice\mail.php` |
| FR-022 | In-app notifications | `class.notifications.php` |
| FR-023 | Audit log of requests | `includes\functions.php::app_audit`, table `audit` |
| FR-024 | CSRF token on mutating actions | `create_csrf_token`, `validate_csrf_token` |
| FR-025 | Logout/timeout propagated to SL | `class.session.php::Logout` |
| FR-026 | Temp file cleanup job on each request | `app_execute_jobs` |
| FR-027 | Health endpoint | `healthz.php` |
| FR-028 | Maintenance mode | `index.php`, config `site_maintenance` |

### Non-Functional Requirements (as built)
- **NFR-001** PHP 8.3.36 on Apache, listening on 8080, behind `/issues` alias (`Dockerfile`, `custom-apache.conf`).
- **NFR-002** Sessions: DB-backed, TTL 7200 s; cookie name `ISSUES_PUBLIC`; `php.ini` has `session.cookie_secure=1`, `httponly=1`, `samesite=Lax`, `use_strict_mode=1`.
- **NFR-003** Idle timeout from config `session_timeout` (minutes); lock expiry `issues_locking_time` (minutes).
- **NFR-004** Gzip, no-cache output (`html_send_to_browser`).
- **NFR-005** Kubernetes probes use `/healthz.php:8080`; non-root user 1001 in helm.
- **NFR-006** No automated tests; Sonar config is JS-oriented (`sonar.language=js`, `./src`) and does not match this PHP tree.

## Key Entities
`issues`, `view_issues2`, `view_issues_history`, `issues_history`, `projects`, `projects_users`, `projects_groups`, `groups`, `users`, `modules`, `sessions`, `php_session_store`, `configuration`, `audit`, `mails`, `notifications`, `attachments`, `attachments_temp`, field-config tables, lookup tables, SL `users`/`sessions`/`users_references`/`info_sites` (see `data-model.md`).

## Success Criteria
- **SC-001** Valid handoff yields a session in one redirect; replayed token fails.
- **SC-002** A user cannot read/modify issues of projects they are not a member of.
- **SC-003** Two users cannot save the same issue concurrently within the lock window.
- **SC-004** Every mutating request is CSRF-validated and audited.
- **SC-005** Queued mails reach SES and are marked `mail_sent=1`.

## Assumptions
See `clarifications.md`.
