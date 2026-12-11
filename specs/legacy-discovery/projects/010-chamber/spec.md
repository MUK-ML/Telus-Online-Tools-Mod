# Feature Specification: Chamber (RF Chamber Booking) — as-built

**Feature Branch**: `010-chamber` | **Status**: As-built (documented from code) | **Source**: `D:\share-online\online-tools-chamber\online-tools-chamber` (PHP 8.3 / Apache / MySQL, no framework)

Chamber lets TELUS users book one of six RF test chambers by the hour. Non-admin bookings are *tentative* until an admin approves; admin bookings are *confirmed* immediately. Authentication is exclusively through Single Login (feature 001). The code is the source of truth; where `D:\share-online\docs\10-chamber\SDD.md` disagrees, see `analysis.md`.

## User Scenarios & Testing

### US1 — Sign in through Single Login (P1)
**Given** a user holds a valid SL session and arrives with `?module=login&do=single_login&access_token=…`
**When** the `PHPSESSID` cookie matches an SL `sessions` row whose `access_tokens` JSON holds a matching token (<60 s old) and the passcode equals Chamber's `configuration.single_login_passcode`, and `users_references` maps the SL user to an enabled Chamber user
**Then** the token is cleared (single use), the session is regenerated, `U_*` session keys are set, an audit row is written and the user lands on `index.php?module=index&do=main`.
**Given** token missing/expired/mismatch, user not found or disabled **Then** the browser is redirected back to SL with a `message_code` (`session_not_found`, `token_expired`, `not_found`, `disabled`).

### US2 — View the schedule grid (P1)
**Given** a signed-in user **When** opening the main page **Then** a grid for ±7 days around today is rendered per chamber (1–6), hours from `schedule_start_time` to `schedule_end_time`; past slots and hour 20 are "not available". Users whose group has `view_all_bookings=1` (and owners) see booking details; others see "Busy".
**Given** the date picker changes **Then** `do=getDateSchedule` (AJAX POST, `date_string` MM/DD/YYYY) returns JSON schedule HTML for dates not already loaded; 403 when unauthenticated.

### US3 — Request one or more bookings (P1)
**Given** a user fills the cart (chamber 1–6, date, start 8–20, end 9–20, booked-by user, tester name, 10-digit phone, comment)
**When** posting `do=request_booking` with a valid CSRF token **Then** each cart item is validated, conflict-checked and inserted; admins' bookings are `confirmed`, all others `tentative`; conflicts are reported in a table while other items still succeed (partial success); an audit row is written and notification mail is queued (admins "to", requester "cc") if `mail_enabled`.

### US4 — Edit own booking (P2)
**Given** the owner (or an admin) **When** posting `do=update_booking` **Then** the booking is re-validated and conflict-checked (excluding itself); admin edits → `confirmed`; non-admin material change (date change, window outside original, chamber change) → `tentative`, otherwise status kept; `booking_history` stores old/new JSON; admins are emailed for non-admin edits.

### US5 — Cancel a booking (P2)
**When** posting `do=cancel_booking` **Then** status becomes `cancelled`, the cancel comment overwrites `booking_comment`, history + audit rows are written and (non-admin) email template `cancel_booking` is sent. (Server does not check ownership — see analysis A2.)

### US6 — Admin reviews tentative bookings (P1)
**Given** the admin tab lists tentative bookings (last 30 days onward) **When** posting `do=admin_update_tentative_booking` with `admin_action-tentative-<id>` ∈ `ignore|approve|modify|reject` **Then** approve→`confirmed`, reject→`reject`, modify changes chamber/start/end (date unchanged) and confirms if conflict-free, ignore is a no-op; admin comment goes to `booking_comment`; history, audit and email `admin_update_tentative_bookings` follow.

### US7 — Admin manages bookings (P2)
**Given** an admin **When** opening `module=system&do=bookings` **Then** bookings are listed with filters (status, booked-by, date range, persisted per user in `preferences.system_bookings_filters`), sortable, paginated; `booking_form` / `booking_form_save[_and_email]` edit any field including status (all 5 statuses) with conflict check, history and optional email to booker (to) + booking admins (cc).

### US8 — Admin manages users and groups (P2)
**Given** an admin **When** using `module=users` (list/search/filter by group, `form`, `save`) **Then** Chamber users are created/updated (name regex, email unique, enabled, group, admin, admin_email) and the account is linked/created in SL (`users_references`, `ref_type='SITE'`; auto-create only for `@telus.com`). `module=system&do=user_group*` manages groups with `admin_access`, `view_all_bookings`, `booking_restriction_1w`. `admin_email=1` users are mirrored into `configuration.booking_admin`.

### US9 — System summary, version, logout, maintenance (P3)
System page shows counts (groups, users active/inactive, bookings upcoming/past/tentative), booking-admin recipients and the app version (editable via `application_version_save`, CSRF, `^[A-Za-z0-9][A-Za-z0-9._+-]{0,63}$`). `do=logout` posts SL logout marker and redirects to SL. `site_maintenance` config short-circuits the app. `healthz.php` returns `ok`.

### Edge cases
- Cart item conflicts → partial success; conflict table in message.
- Tentative and confirmed bookings block slots; `cancelled`, `cancel_pending` (`status LIKE '%cancel%'`) and `reject` do not (`app_get_conflict_bookings`). The overlap predicate misses a new interval that fully encloses an existing one (A4).
- Non-admin 1-week restriction and "no past dates" are enforced **only in the browser** (flatpickr min/max in `template.index.php`), not server-side.
- `booked_by` may be any user id (booking on behalf of others); existence/enabled not verified.
- Idle timeout `session_timeout` minutes; a session row missing from `sessions` forces logout.
- Mail dispatch goes through a loopback-only HTTP call to `mailer/chamber_mailer.php`.

## Requirements

### Functional requirements

| ID | Requirement | Implemented in |
|----|-------------|----------------|
| FR-001 | Front controller routes `?module=&do=`; `_RUN` guard; autoload `class.<name>.php` | `index.php` |
| FR-002 | SSO handoff: validate token/passcode/60 s, single use, map via `users_references` | `modules/class.login.php::ProcessSingleLogin` |
| FR-003 | Logout redirects to SL with logout marker | `class.login.php::Main`, `class.session_public.php::Logout` |
| FR-004 | DB-backed sessions (`php_session_store`, TTL 7200 s), idle timeout, `sessions` row per login | `class.session_database.php`, `class.session_public.php` |
| FR-005 | Schedule grid and per-day AJAX | `class.index.php::Main/getDateSchedule`, `application.functions.php::app_get_schedule_*` |
| FR-006 | Request bookings (cart, validation, status by role, partial success) | `class.index.php::requestBooking` |
| FR-007 | Conflict detection | `application.functions.php::app_get_conflict_bookings` |
| FR-008 | Update booking with status rules and history | `class.index.php::updateBooking` |
| FR-009 | Cancel booking | `class.index.php::cancelBooking` |
| FR-010 | Admin tentative workflow | `class.index.php::adminUpdateTentativeBooking` |
| FR-011 | Booking admin console (filters, edit) | `modules/class.system.php::Bookings/Booking_Form/Booking_Form_Save` |
| FR-012 | User admin + SL linking | `modules/class.users.php` |
| FR-013 | Group admin (admin_access, view_all_bookings, booking_restriction_1w) | `class.system.php::User_Group*` |
| FR-014 | Booking history snapshots | table `booking_history`, written in index/system modules |
| FR-015 | Email notifications (5 templates) | `application.functions.php::pc_mail_insert_db/pc_mail_send`, `languages/en/email/*`, `mailer/chamber_mailer.php` |
| FR-016 | CSRF tokens (`bin2hex(random_bytes(32))`, `hash_equals`) | `application.functions.php::create/validate_csrf_token` |
| FR-017 | Audit logging | `functions.main.php::system_set_audit` (table `audit`) |
| FR-018 | Runtime config from `configuration` table | `functions.main.php::config_load` |
| FR-019 | Security headers + per-request CSP nonce | `index.php`, `custom-apache.conf` |
| FR-020 | Health probe | `healthz.php` |
| FR-021 | App version setting | `class.system.php::Application_Version_Save` |
| FR-022 | Admin gating of `system` and `users` modules | constructor checks in `class.system.php`, `class.users.php` |

### Non-functional requirements
- **NFR-001 Security**: prepared statements via `Database` wrapper for most queries (gaps: see analysis A3); CSRF on POST forms; cookie `Secure; HttpOnly; SameSite=Lax`; HSTS; CSP nonce.
- **NFR-002 Availability**: 1–2 replicas (Helm `st`), liveness/readiness `/healthz.php`, sessions in DB so pods are stateless.
- **NFR-003 Auditability**: audit rows for login, booking create/update/cancel, user/group changes.
- **NFR-004 Deployment**: `php:8.3.36-apache`, port 8080, uid 1001, Helm + Skaffold + Cloud Deploy.
- **NFR-005 Concurrency**: *not met* — conflict check and insert are not transactional (analysis A4).
- **NFR-006 Timezone**: `Canada/Eastern`; schedule hours are integers 8–20.

### Key entities
`booking`, `booking_history`, `users`, `groups`, `configuration`, `mails`, `sessions`, `php_session_store`, `audit`, plus SL-owned `sessions`, `users`, `users_references`, `info_sites`. See `data-model.md`.

## Success Criteria
- **SC-001** A valid SL handoff lands on the schedule in one redirect; replay of the same token fails.
- **SC-002** Overlapping bookings on the same chamber/date are never both stored (currently *fails* for enclosing intervals — A4).
- **SC-003** Non-admin requests are `tentative` and only admins can confirm (currently *fails* server-side — A1).
- **SC-004** Every state-changing action writes an audit row and, where specified, a history row.

## Assumptions
See `clarifications.md` (open questions Q1–Q12).
