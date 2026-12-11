# Feature Specification: Project Charter (PC) — As-Is

**Feature Branch**: `005-project-charter`
**Status**: Reverse-engineered (document-as-is) from `online-tools-project-charter`
**Source of truth**: code. Secondary: `docs/05-project-charter/SDD.md`, `TDD.md` (discrepancies in `analysis.md`).

## User Scenarios

### US1 — Enter PC through Single Login (P1)
A user already authenticated at Single Login (SL) opens PC from the SL tools menu.
- **Given** SL created a one-time `access_token` for PC in SL `sessions.access_tokens`, **When** the browser hits `modules\class.login.php` action `single_login` within 60 s, **Then** PC validates token + passcode, maps the SL user to a PC `users` row via `users_references`, creates a PC session and redirects to `index.php?module=index&do=main`.
- **Given** the token is older than 60 s, wrong, already used, or the PC user is disabled, **When** the handoff runs, **Then** the user is redirected back to SL with `message_code` (`session_not_found`, `not_found`, `token_expired`, `disabled`).
- **Given** local login is requested, **When** `module=login`, **Then** PC redirects to SL (`Login::Main` → `SingleLogin_Logout`); no local password form exists.

### US2 — Browse and search projects (P1)
- **Given** a logged-in user with `preferences.access.pc`, **When** opening `index/main`, **Then** a paginated list of projects is shown, limited to those the user may see (`projects.show_all`, or stakeholder / user-project / owner, expanded to all MR siblings of the parent).
- **Given** filters (vendor, OPEN-only, keyword) are set, **Then** they are applied and the filter state is saved in user preferences (`projects_filters`).
- **Given** the user lacks consumer/M2M access, **Then** such projects are hidden.

### US3 — Create a project (P1)
- **Given** group permission `projects.add`, **When** submitting `project/save` with a valid CSRF token, **Then** a `projects` row (status OPEN, workflow 8, draft flag by `draft-mode`), stakeholders (`projects_stakeholders`) and an audit entry are created.
- **Given** draft mode, **Then** mandatory-field validation is skipped.
- **Given** a related project exists (same vendor/platform/tier), **When** `project/get_data`, **Then** data can be imported/cloned.

### US4 — Edit and advance a charter (P1)
- **Given** access to the project (`app_user_project_access`), **When** `charter/save` or `save-continue`, **Then** values are validated (tier-dependent mandatory set), item values saved to `projects_items`, diffs to `history_projects_items`, workflow advanced (`app_workflow_get_next`: ×2 on `submit`) and audit written.
- **Given** workflow ≥ 4 and completion `pct_total` < config `project_pct_submit`, **When** submitting from stage ≥ 4, **Then** submission is rejected.
- **Given** the Summary tab is read-only for the user's group, **Then** only `date_modified`, `workflow` and permitted fields (details, model name) are updated.

### US5 — Close / cancel / delete (P2)
- **Given** CSRF ok, **When** `charter/close`, **Then** status CLOSED, locked=1, draft=0, history row "Project Status", audit, and As-Built latest-release link update (`asbuilt_projects`).
- **Given** `projects.delete`/`cancel` permission, **When** `index/delete`, `mass-delete` or `cancel`, **Then** project rows are deleted (items, stakeholders, project) or set CANCELLED+locked.

### US5b — Clone / import / data verification / backfill (P2)
`charter/clone`, `import`+`save_import` (Excel device specs), `data_verification`, `pcv-bulk-verification`, `pcv-batch-verification`, `audit_data`, `bulk_backfill`+`apply_backfill`, `follow_up` (notify OEM), `access`+`access_save` (grant project access).

### US6 — Schedule / work orders (P2)
`schedule` module: save dates, PO update, request/approve/cancel WO, custom WOs, invoices, price-list clone, WO reports.

### US7 — Parser uploads (P3)
`parser` module parses Anritsu / Excel band, CA, EN-DC, SA-combo files into project items (ClamAV scan via `parser::scanFile`).

### US8 — As-Built, search, export, REST (P3)
`asbuilt` reports/projects, `search` (project data, TA tip, logs), `export` (xlsx/pdf/csv via `reports\class.export.*`), webservices `users|vendors|platforms|projecttypes|linkgoogle|singlelogin`.

### Edge Cases
- Session fallback recovery from PC `sessions` table by session id + IP + UA fingerprint.
- `SID` query var overrides session id (upload add-on).
- Idle timeout: `session_timeout` (min); on timeout forced to SL logout.
- `max_input_vars` truncation guarded in `Charter::Save`.
- Unknown webservice module fatals (null lookup); `WS_GoogleID` class file missing; `ws_projects` disabled by `exit`.

## Functional Requirements

| ID | Requirement | Implemented in |
|----|-------------|----------------|
| FR-001 | Authenticate only via SL access-token handoff (single-use, 60 s, passcode) | `modules\class.login.php` `ProcessSingleLogin` |
| FR-002 | Map SL user to PC user via `users_references` and require `enabled` | `class.login.php` |
| FR-003 | Create PC session row (phpsessid, fingerprint, ip) and DB-backed PHP session | `class.login.php::CreateSessionTable`, `php_libraries\class.session_database.php` |
| FR-004 | Idle timeout and session recovery | `class.session_public.php`, `app_check_timeout` |
| FR-005 | Logout destroys PC session and redirects to SL | `class.login.php::SingleLogin_Logout` |
| FR-006 | Route by `module`/`do` through `modules_public` | `index.php`, `Session_Public::GetModule` |
| FR-007 | Entry gate `preferences.access.pc` | constructors of `class.index/project/charter.php` |
| FR-008 | Group-JSON permissions (show_all, add, delete, cancel, tiers, tabs RO/RW) | `app_users_preferences`, `app_tabs_user_permission`, `app_global_user_permissions` |
| FR-009 | Project visibility by stakeholder/owner/user-project/MR siblings | `get_all_accessible_projects_for_user`, `app_user_project_access` |
| FR-010 | Project list with filters, search, pagination | `modules\class.index.php` |
| FR-011 | Create project / draft | `modules\class.project.php::Save` |
| FR-012 | Edit charter items by tab, tier/platform/category bitmask item filtering | `class.charter.php::Main/Save` |
| FR-013 | Workflow stage progression and completion threshold | `app_workflow_get_next`, `app_workflow_data`, `Charter::Save` |
| FR-014 | Change history | `history_projects_items` inserts in `class.charter.php` |
| FR-015 | Close project | `Charter::CloseProject` |
| FR-016 | Cancel / delete projects | `class.index.php::Cancel/Delete` |
| FR-017 | Clone project / MR | `Charter::CloneProject` |
| FR-018 | Excel device-spec import | `Charter::ImportDeviceSpecs/Import` |
| FR-019 | Data verification (PCV) and audit data | `Charter::DataVerification/PCV*/AuditData`, `projects_items_audit` |
| FR-020 | Bulk backfill (needs `access.bulk_backfill`) | `Charter::BulkBackfill/ApplyBulkBackfill` |
| FR-021 | Grant per-project access | `Charter::UserAccess/UserAccessSave` |
| FR-022 | Schedule / WO / PO / invoice management | `modules\class.schedule.php` |
| FR-023 | File parsers with virus scan | `modules\class.parser.php` |
| FR-024 | Attachments in GCS | `ajaxattachment.php`, `cloudObjectData.php`, `deleteObjectFromCloud.php` |
| FR-025 | Exports | `modules\class.export.php`, `reports\class.export.*.php` |
| FR-026 | As-Built module | `modules\class.asbuilt.php` |
| FR-027 | Search | `modules\class.search.php` |
| FR-028 | REST webservices (API key + session) | `webservice.php`, `php_libraries\class.restutils.php`, `webservices\class.ws_*.php` |
| FR-029 | Email notifications (DB queue or direct SES) | `pc_mail_insert_db`, `pc_mail_send`, `mailer\*` |
| FR-030 | Audit log | `system_set_audit` |
| FR-031 | CSRF token on state-changing forms | `create_csrf_token`, `validate_csrf_token` |
| FR-032 | Health check | `healthz.php` |
| FR-033 | Separate admin app (users, projects, vendors) | `admin\` (not analysed in depth — open question) |

## Non-Functional Requirements
- NFR-001 PHP 8.3 / Apache on 8080 under `/pc`; non-root pod (uid 1001).
- NFR-002 Session store in MySQL (`php_session_store`), TTL 7200 s default.
- NFR-003 HPA 1–2 replicas; 750m CPU / 2Gi limits (dev).
- NFR-004 Timezone `Canada/Eastern`.
- NFR-005 Security headers: X-Frame-Options SAMEORIGIN, nosniff, CSP `frame-ancestors 'self'` (no HSTS/nonce CSP).
- NFR-006 Prepared statements via `Database` wrapper (partial — see analysis).

## Key Entities
Project (+ releases/MR by `parent_id`), Project Item, Category/Item definition, Stakeholder, User, Group, Tier, Workflow, Vendor, Schedule/WO, Session, Audit, Mail. See `data-model.md`.

## Success Criteria
- SL user reaches project list within one redirect; invalid tokens are always rejected.
- Users see only permitted projects/tabs.

## Assumptions
- DDL, `JSON_FAST` function and seed data live outside the repo (open questions).
