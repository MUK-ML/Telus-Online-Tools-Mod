# Feature Specification: Inventory (Lab Device Inventory)

**Feature Branch**: `008-inventory` | **Status**: As-built (documented from code) | **Source**: `D:\share-online\online-tools-inventory\online-tools-inventory` (PHP 8.3 / MySQL; Single Login site id 9 per changelog #205)

Two apps share one codebase: the **public app** (`index.php`, cookie `INVENTORY_PUBLIC`) for end users and the **admin app** (`admin\index.php`, cookie `INVENTORY_ADMIN`) for asset custodians. Both authenticate only through Single Login (SL); there is no local login form.

## User Scenarios & Testing

### US1 – Sign in through Single Login (P1)
- **Given** a user holds a valid SL session (cookie `PHPSESSID`) and arrives with `module=login&do=single_login&access_token=…`, **When** the token is within 60 s, matches the one stored in SL `sessions.access_tokens`, and the passcode matches config `single_login_passcode`, **Then** the SL user is mapped via SL `users_references` to a local `users` row, a PHP session and a `sessions` row (target `F`) are created and the user lands on `module=inventory&do=main`.
- **Given** the token is missing/expired/mismatched, or the user is unknown/disabled, **When** the handoff is processed, **Then** the user is redirected to SL with `message_code` (`session_not_found`, `token_expired`, `not_found`, `disabled`).
- **Given** a handoff attempt (valid or not), **Then** the stored `access_tokens` are cleared first (one attempt only).

### US2 – Request devices (P1)
- **Given** a signed-in user on `module=index`, **When** they pick models (cascading vendor/tech/type/carrier/model/release filters), quantities, an expected-return date and a business case and POST `signout-save` with a valid CSRF token, **Then** one `requests` row per model is stored as `IN PROCESS` with a shared `hash`, recipients in config `requests_recipients` are mailed, and an audit row is written.
- **Given** a mandatory field is missing or malformed, **Then** validation errors are shown and nothing is stored.

### US3 – My inventory and overdue dashboard (P1)
- **Given** a signed-in user, **When** they open `module=inventory`, **Then** they see assets with `status_name='SIGNED OUT'`, `latest_user_id=me`, `deleted=0`.
- **When** they open the home page, **Then** assets past `date_expected_return` are listed as overdue.

### US4 – Manage own requests (P2)
- **Given** a user with requests, **When** they open `module=requests`, **Then** they see their requests (limit 200) and can delete one (`do=delete`, GET + token) or several (`do=batch`, POST + CSRF). Deletion is scoped to `user_id=me` but not to status.

### US5 – Special inventory pools (P2)
- **Given** a user linked to a pool via `users_references (ref_type='INVENTORY')`, **When** they open `module=special`, **Then** they can search the pool’s assets (FULLTEXT/LIKE), export CSV, transfer an asset (`transfer-save`) or change ownership (`ownership-save`, with previous/new owner emails).
- **Given** any authenticated user, **When** they POST these actions for another pool, **Then** the code does **not** reject them (see analysis A1–A3).

### US6 – Admin: asset lifecycle (P1)
- **Given** an admin (group `admin_access=1`) in `admin\modules\class.assets.php`, **When** they create/edit/delete assets, **Then** statuses move through `IN STORAGE → SIGNED OUT → IN STORAGE`, or terminal/other states `TRANSFERRED`, `RETURNED TO VENDOR`, `DISPOSED`; each step writes `assets_history_signout` with a `transaction` label (`Sign Out`, `Return`, `Change Ownership`, `Transfer`, `Return to Vendor`, `Disposal`, `Extend`).
- Batch edit, extend due date, and a one-shot legacy import (`do=import`, reads tables `employees`/`assets_copy`) also exist.

### US7 – Admin: fulfil requests (P1)
- **Given** `IN PROCESS` requests, **When** an admin selects assets and saves, **Then** requests become `COMPLETED` (partial fulfilment inserts a child request via `parent_id`), assets are signed out to the requester, and the requester is emailed.

### US8 – Admin: overdue reminders (P2)
- **Given** overdue assets grouped by employee (`module=overdue`), **When** the admin POSTs `do=reminder_email` with selected asset numbers, **Then** `assets.last_reminder_date=NOW()` is set and a `devices_overdue` email is queued (or sent) if `mail_enabled` and the user has `notifications`.

### US9 – Admin: reference data, users, special pools, exports (P2)
- Models, vendors, special inventory and users are CRUD-managed (CSRF on save/delete/batch). Creating a user can link/create the matching SL user (`linkSingleLoginAccount`). Excel/CSV/XML exports run through `module=export` + `export_extensions\class.export.*.php`.

### US10 – Session lifecycle (P1)
- **Given** an idle session beyond config `session_timeout` minutes, a missing `sessions` row, or a fingerprint (SHA-256 of User-Agent) mismatch, **Then** the user is logged out. `do=logout` destroys the tool session and redirects to SL.
- The admin app reuses the public session: `admin\modules\class.login.php` requires an active public `sessions` row and `groups.admin_access=1`.

## Edge Cases
- SL cookie absent → redirect `session_not_found` (code path references an undefined `$single_login_url`).
- Disabled user: disabling is done by DB trigger `trg_users_disable_account` (not in repo).
- `site_maintenance` config → every request ends in a generic error page.
- Superuser: `user_id` 1 / `group_id` 1 sees all admin modules.
- Quantity ≤ 0, past return dates and over-large quantities are not rejected in `signout-save`.
- Global sanitizer HTML-encodes all input at entry (`globalsSanitization.php`), so stored text can be double-encoded; `app_assets_data` reverses `&quot;`.

## Requirements

### Functional
| ID | Requirement | Implemented in |
|----|-------------|----------------|
| FR-001 | Accept SL handoff, validate token ≤60 s + passcode, burn token | `modules\class.login.php` (`ProcessSingleLogin`/`single_login`) |
| FR-002 | Map SL user to local user via SL `users_references.related_id=site_id` | `modules\class.login.php` |
| FR-003 | DB-backed PHP sessions (`php_session_store`, TTL 7200 s) | `php_libraries\class.session_database.php`, `index.php` |
| FR-004 | Session row, idle timeout, UA fingerprint check | `php_libraries\class.session_public.php`, `class.session.php` |
| FR-005 | Public module routing via `modules_public` | `class.session_public.php::GetModule` |
| FR-006 | Request submission (multi-row, shared hash, email) | `modules\class.index.php` `signout-save` |
| FR-007 | Dashboard of overdue signed-out assets | `modules\class.index.php::Main` |
| FR-008 | My inventory list | `modules\class.inventory.php` |
| FR-009 | List/delete own requests | `modules\class.requests.php` |
| FR-010 | Special pool search/export/transfer/ownership | `modules\class.special.php` |
| FR-011 | Admin gate: public session + `admin_access` | `admin\modules\class.login.php`, `admin\index.php` |
| FR-012 | Admin menu from `modules` + `groups_modules` | `application.functions.php::app_html_get_menu` |
| FR-013 | Asset CRUD/batch/sign-out/return/extend/transfer/vendor/disposal/ownership | `admin\modules\class.assets.php` |
| FR-014 | Request fulfilment + notification | `admin\modules\class.requests.php` |
| FR-015 | Overdue list + reminder email | `admin\modules\class.overdue.php` |
| FR-016 | Models, vendors, special inventory CRUD | `class.models.php`, `class.vendors.php`, `class.special_inventory.php` |
| FR-017 | Users CRUD + SL account link/create | `admin\modules\class.users.php` |
| FR-018 | Export Excel/CSV/XML | `admin\modules\class.export.php`, `export_extensions\*` |
| FR-019 | App version setting | `admin\modules\class.administration.php` |
| FR-020 | Mail queue (`mails`) + synchronous dispatch via SES SMTP | `application.functions.php::send_db_mails`, `mailer\inventory_mailer.php`, `mailer\webservice\mail.php` |
| FR-021 | Audit log (`audit`) | `functions.main.php::system_set_audit` |
| FR-022 | CSRF token on forms | `application.functions.php` (`generate/validate_csrf_token`) |
| FR-023 | Health probe | `healthz.php` |
| FR-024 | Config table + maintenance mode | `functions.main.php::config_load/config_set`, `index.php` |

### Non-functional
| ID | Requirement | Status |
|----|-------------|--------|
| NFR-001 | Container `php:8.3.36-apache`, port 8080, probes on `/inventory/healthz.php` | ✅ |
| NFR-002 | Run as uid 1001 | ⚠️ Helm only; Dockerfile has no `USER` |
| NFR-003 | Secrets via env/secret store | ❌ Dockerfile bakes `SetEnv` + SES keys into image |
| NFR-004 | Security headers | ⚠️ partial (`custom-apache.conf`) |
| NFR-005 | Cookies Secure/HttpOnly/SameSite=Lax | ✅ `php.ini` |
| NFR-006 | Prepared SQL | ⚠️ mixed |
| NFR-007 | Timezone `Canada/Eastern`, gzip output | ✅ |
| NFR-008 | 2–3 replicas (pr), 100m/192Mi limits | ✅ Helm |

### Key entities
`users`, `groups`, `modules`, `groups_modules`, `modules_public`, `sessions`, `php_session_store`, `configuration`, `assets`, `models`, `info_*` lookups, `special_inventory`, `users_references`, `requests`, `assets_history_signout`, `mails`, `audit`. See `data-model.md`.

## Success Criteria
- SC-001 A valid SL handoff produces a working session in one redirect.
- SC-002 A request creates rows and notifies recipients.
- SC-003 Each asset state change leaves a history row and audit entry.
- SC-004 Idle/foreign-UA sessions are rejected.

## Assumptions
- SL and the tool share the same MySQL instance and domain (cookie `PHPSESSID` readable).
- DDL, triggers and seed config live outside the repo (changelog SQL only).
