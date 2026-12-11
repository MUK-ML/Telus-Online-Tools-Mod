# Feature Specification: Post Launch Issues Tracker (PLIT) — as-built

**Feature Branch**: `007-postlaunch`  |  **Status**: As-built (documented from code)  |  **Source**: `online-tools-postlaunch/online-tools-postlaunch`

Two UIs share one codebase and one database: the **desktop shell** (`/postlaunch/index.php` + `pages/*`, panel-based, group-driven menu) and the **public dashboard** (`/postlaunch/dashboard/`, read view and issue submission). Both authenticate only through Single Login (SL).

## User Scenarios & Testing

### US1 — User enters PLIT from Single Login (P1)
- **Given** a user logged in to SL with a `users_references` link (`ref_type='SITE'`) to this tool and an enabled local `users` row, **When** SL redirects to `login.php?access_token=…`, **Then** the token is parked in the PHP session, the browser is redirected to a clean URL, the SL `sessions.access_tokens` is cleared (single-use), token + passcode are compared with `hash_equals`, age must be < 60 s, a local session and a `sessions` row are created, and the user lands on `index.php?module=index&do=main`.
- **Given** no `PHPSESSID` cookie, **Then** redirect to SL with `message_code=session_not_found`.
- **Given** wrong token/passcode/expired token, **Then** `token_expired`; local user missing → `not_found`; `enabled=0` → `disabled`; no link → `not_found&site_id=`.
- **Given** any request to `login.php` that is not `do=single_login` or a POST+CSRF logout, **Then** redirect to SL with `key_error`. There is no local password login.

### US2 — Analyst/admin records an issue (P1)
- **Given** a valid session, **When** the user submits the Add form (`pages/issues-add.php`, POST + CSRF + same-origin), **Then** server-side validation runs (required: brief, reported, detail, area, date, technology, band, carrier, priority, status, status_2, related_to; optional brands, closed/root-cause/fixed dates), the issue is stored with its affected devices (pipe list in `issues.devices`), denormalised `info_text` JSON (vendors, device names), search `keywords`, and the JSON `{status,message}` is returned.
- **Given** an existing issue, **When** modified, **Then** the changed tracked fields are written to `issues_history` (old value only) and the row is updated.
- **Note**: no role check exists on create/modify — any authenticated user can write (see A2).

### US3 — Browse, filter, search issues (P1)
- **Given** a session, **When** the user opens the vendors tree (`vendors-view.php`), **Then** per-vendor/device counts are shown; selecting a vendor, device or status shows `issues-view.php` (no pagination, newest first).
- **Given** a term (≤100 chars, no `<script`), **When** searching, **Then** `MATCH(detail,comments) AGAINST(? IN BOOLEAN MODE)` is applied; non-admins never see soft-deleted issues.

### US4 — Export to Excel (P2)
- **Given** the current filter (project/vendor/status/search), **When** export is requested (`pages/task-export-excel.php`), **Then** an `.xls` (BIFF8) is written to `sys_get_temp_dir()/postlaunch_exports` (dir mode 0700), a 64-hex one-time token valid 300 s is stored in the session, and `download.php?file=&token=` streams then deletes the file (session required, filename `^[A-Za-z0-9._-]+\.xls$`, realpath containment).

### US5 — Admin soft-deletes / restores an issue (P2)
- **Given** group_id = 1, **When** POST `issues-delete.php?action=remove`, **Then** `deleted` is toggled. Hard delete of issues does not exist.

### US6 — Admin maintains devices (projects) (P2)
- **Given** an admin, **When** adding a device (vendor, name, model), **Then** a row is inserted with `bits = MAX(bits)*2` and `is_enabled=1`. Modify updates name/model/vendor. Enable toggles `is_enabled`. Remove is refused while issues relate (legacy `projects` bitmask join), else `DELETE`.

### US7 — Admin maintains users (P2)
- **Given** an admin, **When** adding/modifying a user (first/last name, email, group, enabled), **Then** the row is written (email uniqueness unless `users_mail_allow_duplicates`) and `linkSingleLoginAccount()` looks the email up in SL `users` and creates/updates the `users_references` link; if no SL user exists the admin is told to contact the SL administrator.
- Enable toggle; remove refused when the user authored issues.

### US8 — Anyone with access views the dashboard and submits issues (P2)
- **Given** an SL-authenticated user (own session name `POSTLAUNCH_DASHBOARD_PUBLIC`), **When** opening `/postlaunch/dashboard/`, **Then** non-deleted issues with `status_2` not in (0,4) are listed in Open/Monitor/Closed tabs with an optional keyword search (`MATCH(keywords)`).
- **When** submitting a new issue (`module=add&do=save`), **Then** it is validated (affected devices required here), inserted, and — if `mail_enabled` — a `mails` row is queued and the local mailer is triggered.

### US9 — Notification email (P3)
- A queued `mails` row (`mail_sent=0`) is fetched by `mailer/postlaunch_mailer.php` (127.0.0.1 only) via `mailer/webservice/mail.php?type=retrieve`, sent through SES SMTP (PHPMailer), then acknowledged with `type=sent&ids=`.

### US10 — Admin sets the displayed application version (P3)
- Admin POST `pages/admin-application-settings.php?action=save` with `version` matching `^[A-Za-z0-9][A-Za-z0-9._-]{0,31}$` updates `configuration.site_application_version`.

## Functional Requirements
| ID | Requirement | Source |
|----|-------------|--------|
| FR-001 | Authenticate exclusively via SL token handoff; no local login | `login.php`, `includes/functions.php` `ProcessSingleLogin` |
| FR-002 | Dashboard performs the same handoff in its own session | `dashboard/modules/class.login.php`, `php_libraries/class.session_public.php` |
| FR-003 | Idle timeout `session_timeout` minutes; `sessions` row must match `phpsessid`; DB fallback by session+IP+UA fingerprint | `includes/class.session.php` |
| FR-004 | Logout only by POST+CSRF; update SL `sessions.module`, destroy local session, redirect to SL | `login.php`, `SingleLogin_Logout` |
| FR-005 | Menu from `modules`; admin (group 1) sees all plus synthetic "Version" item | `getMenu`, `buildMenu`, `index.php` |
| FR-006 | Create/modify issue with server validation, devices pipe list, `info_text`, `keywords`, brands bitmask | `pages/issues-add.php` |
| FR-007 | Change history of selected fields (old value, date, user) | `IssueCreateHistory` (`functions.php`), `issues_history` |
| FR-008 | Soft delete/restore (admin only) | `pages/issues-delete.php` |
| FR-009 | List by vendor/device/status; non-admin excludes deleted | `pages/issues-view.php`, `vendors-view.php`, `filter.php` |
| FR-010 | Full-text search on detail/comments (shell) and keywords (dashboard) | `pages/search.php`, `fullTextSearch`, `dashboard/modules/class.index.php` |
| FR-011 | Excel export with one-time download token | `pages/task-export-excel.php`, `download.php`, `includes/excel/` |
| FR-012 | Device CRUD, enable toggle, guarded delete (admin) | `pages/projects-*.php` |
| FR-013 | User admin + SL account linking (admin) | `pages/admin-users-*.php`, `linkSingleLoginAccount` |
| FR-014 | Admin-editable app version | `pages/admin-application-settings.php` |
| FR-015 | Dashboard tabs open/monitor/closed with search | `dashboard/modules/class.index.php`, `templates/telus/template.index.php` |
| FR-016 | Dashboard issue submission | `dashboard/modules/class.add.php` |
| FR-017 | Mail queue + SES sender, local-only endpoints | `mailer/*`, `class.add.php` |
| FR-018 | Health probe | `healthz.php` |
| FR-019 | CSRF token on POSTs, same-origin check, security headers, no-store on handoff | `Disable_Direct_Access`, `create/validate_csrf_token`, `custom-apache.conf` |
| FR-020 | Maintenance mode via `site_maintenance` (dashboard) | `dashboard/index.php` |

## Non-Functional Requirements
- **Security**: prepared statements via `Database::query` (legacy `sql_build_array_secure` for INSERT/UPDATE builders); cookies Secure/HttpOnly/SameSite=Lax, strict mode; `X-Frame-Options SAMEORIGIN`, nosniff, `Referrer-Policy no-referrer`, CSP `frame-ancestors 'self'` only.
- **Availability**: Helm probes `/postlaunch/healthz.php`; HPA 2–3 replicas, PDB minAvailable 1; sessions in DB so replicas are stateless (exports in local temp dir are not — see A9).
- **Performance**: `config_load()` queries the DB per call; issue list and export unpaginated; 128M / 300 s limit on export.
- **Observability**: file logs under `logs/`, `error_log`; no metrics.
- **Compatibility**: PHP 8.3; vendored PEAR Excel writer (BIFF).

## Key Entities
`users`, `groups`, `modules`, `sessions`, `php_session_store`, `configuration`, `issues`, `issues_history`, `projects` (devices), `vendors`, catalogs (`functional_areas`, `technologies`, `bands`, `carriers`, `priorities`, `status`, `info_brands`), `mails`; SL: `sessions`, `users_references`, `info_sites`, `users`. See `data-model.md`.

## Edge Cases
- Missing `PHPSESSID` / token / expired > 60 s / reused token (cleared before validation) → SL message codes.
- `access_token` is moved from the URL into the session by a redirect (avoids logging the token on later requests).
- Session lost on another replica → DB fallback in `CheckSession`.
- Both `Origin` and `Referer` absent → same-origin check allows the request (see A12).
- Device pipe list `5|7`: `getProjects()` count misses the last id (see A6).
- Bitmask device column overflows after the int width is exhausted (Q9).
- Non-admin menu is empty because `getMenu` uses an undefined `$access` (see A5).
- Mailer trigger failure is silent; mail stays `mail_sent=0` until the next trigger.

## Success Criteria
SL user lands in PLIT in one redirect; an issue can be created, edited, found, exported and (admin) soft-deleted; new-issue mail queued when enabled; health probe returns 200.
