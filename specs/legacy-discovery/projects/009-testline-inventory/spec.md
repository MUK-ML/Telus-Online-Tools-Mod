# Feature Specification: Testline Inventory — as-built

**Feature Branch**: `009-testline-inventory`  |  **Status**: As-built (documented from code)  |  **Source**: `online-tools-testline-inventory/online-tools-testline-inventory`

Testline Inventory tracks lab test SIM cards ("test lines"): ICCID/MSISDN/IMSI, the BAN (Billing Account Number) they belong to, carrier, category, type, status, current user, expiry, history and comments. It has no login form of its own; users arrive from Single Login (SL, spec 001).

## User Scenarios & Testing

### US1 — Arrive from Single Login (P1)
- **Given** a user launched the tool from SL, **When** the browser lands on `index.php?module=login&do=single_login&access_token=…` with the `PHPSESSID` cookie, **Then** the tool reads the SL `sessions` row directly, validates the token and passcode, maps the user through `users_references`, creates a local session and lands on `module=index&do=main`.
- **Given** no `PHPSESSID` cookie or no token, **Then** redirect to SL with `message_code=session_not_found`.
- **Given** the token is older than 60 s, **Then** `token_expired`. **Given** no local user is linked, **Then** `not_found`. **Given** the local user is disabled, **Then** `disabled`.
- The token is erased in SL (`access_tokens=''`) before it is validated, so it is single-use.

### US2 — See my test lines and expiry (P1)
- **Given** a signed-in user, **When** the dashboard opens, **Then** the user's `active` SIMs (`current_sim_user = me`) are listed.
- **Given** an admin, **Then** pending actions show: users in a `sim_expiry_alert` group with no or `dummy@email.only` email; active SIMs of alert users without `expire_date`; SIMs expiring within `sim_expiry_range` days (per user, closest date); SIMs already expired.

### US3 — Search, filter, sort and export the SIM list (P1, admin)
- **Given** an admin on `system/sim_assignments`, **When** they search (ICCID, MSISDN, IMSI, BAN, requestor, VIP, project; wildcard allowed) or filter (status, category, carrier, current user), **Then** a paginated, sortable list is shown and the filters persist in `users.preferences` (`system_sim_assignments_filters`).
- **When** they export, **Then** a CSV of 22 columns is downloaded with the same filter values (GET `extra_url`).

### US4 — Create and edit a SIM assignment (P1, admin)
- **Given** one or more comma-separated ICCIDs and valid fields, **When** saved, **Then** a row is inserted per new ICCID with `created_by`/`date_created`.
- **Given** an existing ICCID with changed fields, **Then** a `sim_assignment_history` row (old/new JSON, `added_by`) is written and the row is updated; otherwise "No changes found".
- An optional admin comment is stored in `sim_assignment_comments` (`comment_type='admin'`).
- Dates are `mm/dd/yyyy`; digits-only for ICCID/MSISDN/IMSI/BAN; `<script` rejected in free text.

### US5 — Bulk, group edit, clone, change SIM (P2, admin)
- **Bulk** (`bulk-action-type`): `del` (deletes the SIM plus its history and comments), a status (`active`, `suspended`, `cancelled`, `not activated`; `cancelled` clears the MSISDN) or `copy_sim_assignment` (master ICCID → listed ICCIDs).
- **Edit group**: for the selected ICCIDs only non-empty fields overwrite; history is written.
- **Clone**: master `id` + `ICCID-MSISDN-IMSI` triples; existing ICCIDs are reported as failed.
- **Change SIM**: new ICCID/IMSI becomes `active` (VIP and 5G cleared); the old SIM becomes `cancelled` with history; an existing new ICCID is refused.

### US6 — Maintain BANs and carriers view (P2, admin)
- **Given** an admin, **When** they add or edit a BAN (digits; carrier 1/2/3; user label; type Business/Consumer/Prepaid; enabled), **Then** it is saved to `info_ban` and audited. The list filters by type and searches by user/BAN.

### US7 — Maintain users and groups (P2, admin)
- **Users**: list/search/filter by group; create or edit (name, email, group, enabled, admin, admin_email). A save also links to SL: it finds or creates the SL user, sets `users_references`, and **displays a generated temporary password** for non-telus.com new accounts.
- **Groups**: name, description, `admin_access`, `sim_expiry_alert`.
- **Admin e-mail recipients**: users with `admin_email=1` are mirrored into `configuration.email_admin`.

### US8 — Change expiry window (P3, admin)
- **When** an admin submits an integer 1–365 with a valid CSRF token, **Then** `configuration.sim_expiry_range` is updated and audited.

### US9 — Leave the tool (P2)
- **When** the user opens `module=login` (default action), **Then** the SL `sessions` row is marked `<site>-logout`, the local session is destroyed and the browser goes to SL with `message_code=logout`.

### US10 — Mail queue (P3, partly dormant)
- `mailer/testline_mailer.php` drains `mails` (`mail_sent=0`) through `mailer/webservice/mail.php` (localhost only) and sends via SES SMTP, acking `sent`/`failed`. Nothing in this code base enqueues mail (see Q8).

### Edge cases
- Admin gate fails → `E_USER_ERROR` page (no redirect).
- Delete bulk action shows the wrong success message (`'del'` vs `'delete'`).
- Cancelling a SIM clears its MSISDN, so the number is lost from the row (kept only in history).
- Existing session lost server-side → `CheckSession` rebuilds it from the SL `sessions` row if session id, IP and User-Agent fingerprint match and the idle time is within `session_timeout`.
- Maintenance mode (`site_maintenance`) is read at boot.

## Requirements

### Functional
| ID | Requirement | Implemented in |
|----|-------------|----------------|
| FR-001 | Single Login handoff: token and passcode check, 60 s, single use | `modules/class.login.php` `ProcessSingleLogin` |
| FR-002 | Map SL user to local user through `users_references` (`link_id`) | `class.login.php` |
| FR-003 | DB-backed PHP sessions, idle timeout, fingerprint recovery | `index.php`, `php_libraries/class.session_database.php`, `class.session_public.php` |
| FR-004 | Logout and redirect to SL, mark SL session | `class.login.php` `Main` |
| FR-005 | Dashboard: my SIMs and admin expiry actions | `modules/class.index.php` |
| FR-006 | Admin gate on `system` and `users` modules | `class.system.php`, `class.users.php` constructors |
| FR-007 | SIM list with search, filters, sort, pagination, saved filters | `class.system.php` `sim_assignments`, `app_save_user_preferences` |
| FR-008 | SIM create/edit, multi-ICCID, history, comments | `class.system.php` `sim_assignment_form(_save)` |
| FR-009 | Bulk delete/status/copy | `class.system.php` `sim_assignment_bulk_action_save` |
| FR-010 | Group edit | `class.system.php` `sim_assignment_edit_group(_form_save)` |
| FR-011 | Clone SIM | `class.system.php` `sim_assignment_clone` |
| FR-012 | Change SIM | `class.system.php` `sim_assignment_change_sim` |
| FR-013 | CSV export (22 columns) | `class.system.php` `sim_assignment_export`, `app_export_csv` |
| FR-014 | BAN CRUD (no delete) | `class.system.php` `ban`, `ban_form`, `ban_save`; `app_bans_data` |
| FR-015 | User CRUD (no delete), SL account link/create | `class.users.php` `Save`, `linkSingleLoginAccount`, `getUsername` |
| FR-016 | Group CRUD (no delete) | `class.system.php` `user_group*`; `app_user_group_deletable` unused for delete |
| FR-017 | Expiry window setting | `class.system.php` `system_change_sim_expiry_range` |
| FR-018 | Admin e-mail recipient list | `app_update_admin_email_user_ids`, `app_get_admin_email_users` |
| FR-019 | CSRF on state-changing forms | `create_csrf_token`, `validate_csrf_token` (`application.functions.php`) |
| FR-020 | Audit of changes and login | `system_set_audit` (`php_libraries/functions.main.php`) |
| FR-021 | Mail queue drain through SES | `mailer/testline_mailer.php`, `mailer/webservice/mail.php` |
| FR-022 | Health endpoint | `healthz.php` |

### Non-functional
| ID | Requirement | Evidence |
|----|-------------|----------|
| NFR-001 | PHP 8.3 / Apache, port 8080, uid 1001 | `Dockerfile`, Helm `runAsUser: 1001` |
| NFR-002 | Config from env (6 vars) plus `configuration` table | `application.dbconfig.php`, `config_load` |
| NFR-003 | Session cookie secure/httponly/SameSite=Lax, strict mode | `php.ini` |
| NFR-004 | Security headers via Apache (X-Frame-Options, nosniff, CSP `frame-ancestors`) | `custom-apache.conf` |
| NFR-005 | Timezone `Canada/Eastern`; English only | `index.php`, `languages/en` |
| NFR-006 | Probes on `/healthz` | Helm values |
| NFR-007 | Sonar static analysis | `.github/workflows/code-analysis.yaml` |

## Key Entities
`users`, `groups`, `configuration`, `sessions`, `php_session_store`, `audit`, `mails`, `info_ban`, `info_carrier`, `info_sim_type`, `sim_assignments`, `sim_assignment_history`, `sim_assignment_comments`; SL: `sessions`, `users`, `users_references`, `info_sites`. See `data-model.md`.

## Success Criteria
- A user from SL reaches the dashboard in one redirect.
- Every SIM change leaves a history row and an audit row.
- Non-admins cannot reach `system` or `users`.

## Assumptions
- SL and this tool share one MySQL server and one DB user; the tool reads and writes the SL schema.
- Carrier ids 1/2/3 exist in `info_carrier` (names unknown).
- The docs at `docs/09-testline-inventory/SDD.md` describe intent; where they differ, code wins (see `analysis.md`).
