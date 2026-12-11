# Feature Specification: Requirements Management System (RMS) — as-built

**Feature Branch**: `002-rms`  |  **Status**: As-built (documented from code)  |  **Source**: `online-tools-rms/online-tools-rms` (flat PHP 8.3 layout, served under `/RMS/`)

RMS lets TELUS device-certification staff author versioned technical requirements per *Subject* (a feature area such as a device capability), and export them as a Specification (PDF), a Compliance Matrix "CM" (Excel) and a version-to-version Delta. Users sign in only through Single Login (SL, see `001-single-login`).

## User Scenarios & Testing

### US1 — Enter RMS from Single Login (P1)
- **Given** a user launched RMS from SL, **When** the browser lands on `singleLogin_check_login.php?access_token=…` with a `PHPSESSID` cookie, **Then** the tool reads the SL `sessions` row for that session id, clears the token, checks that it is under 60 s old, that the token and passcode match (`hash_equals`), and that `users_references` links the SL user to this site. It then loads the RMS `users` row, checks `account_status`, creates the RMS session and redirects to `/`.
- **Given** the cookie or `access_token` is missing, **Then** redirect to SL `message_code=session_not_found`.
- **Given** an expired or wrong token, a missing link or a disabled account, **Then** redirect to SL with `token_expired`, `not_found` or `disabled`.

### US2 — Session life-cycle (P1)
- **Given** a signed-in user, **When** any page loads, **Then** `CheckSession()` verifies idle time (3600 s), the RMS `sessions` row (`session_id` and `phpsessid`) and the user fingerprint (sha256 of User-Agent). It refreshes `last_activity` locally and in SL (`module='rms'`).
- **Given** a failed check, **Then** the session is destroyed and the user is sent to SL with `message_code=key_error`.
- **Given** the user clicks Logout (`check_session.php`, POST `log=3`), **Then** the session is destroyed and the client is told to go to the SL logout URL.

### US3 — Browse versions and subjects (P1)
- **Given** a user, **When** opening *Requirement Versions*, **Then** versions are listed (Open vs Closed) with their in-scope subjects (`req_versions.php`). *Details* shows the version form and *View Requirements* shows the per-subject summary with counts of requirements, visual aids and references (`subject_summary.php`).
- **Given** types 1, 3 or 5, **Then** the *Requirement Editor* menu (subject list with counts) is shown (`req_editor.php`). Type 1 only sees the *Admin Tool*. (UI-only gating, see FR-021.)

### US4 — Create or edit a version (P1)
- **Given** a user of type 1 or 5 (button visibility), **When** creating a version with a name (`[A-Za-z0-9 .]`), in-scope subjects and an optional version to clone, **Then** a unique-name `rms_versions` row is inserted as Open (status 0). For every requirement of the cloned version within the chosen subjects, the latest `req_version` of each `subject_ref_id` is linked to the new version.
- **Given** an existing version, **When** edited, **Then** in-scope subjects, details and status (Open/Closed) are updated. Closing freezes the requirement revisions linked to it (see US6).

### US5 — Manage subjects, sections and general info (P1)
- Add subject (acronym ≤ 50, full name ≤ 500) — `update_subject.php`. Edit introduction, scope and description — `update_general_info.php`.
- Add or edit a *section header* (tree, `parent_id`, `header_index`; siblings are re-indexed) — `update_header.php`. `updateType=3` returns the position options.

### US6 — Author requirements with revisioning (P1)
- **Given** a subject, **When** adding a requirement (format 1 Requirement, 2 Unordered bullet, 3 Ordered bullet, 4 Reference), **Then** a row is inserted with the next `subject_ref_id` for the subject, `req_version=1`, level 1–4 (Mandatory, Highly Desirable, Optional, Informative), brand scope (`::1::…::5::`), device-category scope (`::1::…::3::`), exclude-from-CM and exclude-from-Spec flags, and the comma-list `version` (`,1,2,`). Sibling `bullet_index` values are shifted.
- **Given** an edit that changes only version membership, **Then** only `version` is updated (closed versions are preserved).
- **Given** an edit of content and the row is linked to a closed version, **Then** a new row with `req_version+1` is inserted for the open versions. The old row keeps only the closed versions, and child bullets are re-parented to the new row.
- **Given** an edit on a row linked only to open versions, **Then** the row is updated in place.
- **Given** a bullet is added or edited, **Then** parent versions are widened (`checkParentVer`). If a parent changes, child versions are narrowed (`checkChildVer`). Closed versions are always kept.
- **Given** the user deletes a requirement from a version, **Then** only that version id is removed from the `version` list (soft removal). The row persists.
- **Given** a mass header change (`updateType=4`), **Then** each selected requirement is moved to another header, cloning to a new revision when it belongs to a closed version.

### US7 — External requirements and visual aids (P2)
- External requirements (`rms_external_requirements`: description, source, technical comments, level, owner) get ids `<Subject>-Ex-<n>`; visual aids (`rms_diagram`) get `<Subject>-VA-<n>`. Both follow the same closed-version revisioning, and requirements link to them by `::id::` lists. Read-only popups: `show_ext.php`, `show_diagram.php`.
- Visual aid images (jpg, png, gif; ≤ 2 MB; MIME, `getimagesize` and extension must agree; resized to 600 px) are uploaded to GCS as `uploads/diagrams/<subject>-temp-<uniqid>.<ext>` (`ajaximage.php`), optionally virus-scanned by ClamAV, and renamed on save (`update_diagram.php`). They are served by `cloudObjectData.php` (session + prefix check).

### US8 — Generate Spec package, CM package and Delta (P1)
- **Given** a version, **When** *Generate Spec Package* runs (`export_spec_to_pdf.php`), **Then** one PDF per subject (with TOC, FPDF) is produced into the bucket, per Brand/Device-category filters. A second POST (`check=998`) zips the files, and `check=999` downloads a single file. Objects are deleted after download.
- *Generate CM Package* does the same with Excel through PhpSpreadsheet (`export_cm_to_excel.php`). It has dropdown validation and diagrams on extra tabs.
- *Delta Generator* (`delta_generator.php`, `delta_generator_result.php`) compares two versions and shows added, changed and removed requirements in a pop-up.

### US9 — Administer RMS users (P2)
- **Given** a type-1 user opening *Admin Tool*, **When** searching by name or email (`check=2`), editing type/status (`check=3/4`), creating a user (`check=5`) or changing the displayed application version (`check=6`), **Then** the change is saved in RMS `users` or `configuration`. User create/update also links the SL account (`users_references`, `ref_type='SITE'`) by email.

### Edge cases
- `index.php` without a session redirects to `DOMAIN_URL` but does not stop rendering.
- The `version` and `inscope_subject` columns are comma-delimited strings. A `LIKE '%,N,%'` match is used everywhere, and malformed values silently drop membership.
- A version clone or a revision split is multi-statement without a transaction. A failure path calls `db_fail` (dies) and leaves partial data.
- `deleteObjectFromCloud.php` and the export download accept raw object names.
- Reopening a Closed version is possible through a crafted POST (`update_version.php` has no server-side check).
- Dead code: JS refers to `login.php`, `results_stats.php`, `preferences.php`, `webservice.php`; `.htaccess` rewrites `webservice/*` to a missing file.

## Requirements

### Functional
| ID | Requirement | Implemented in |
|---|---|---|
| FR-001 | Sign-in only via SL `access_token` handoff, one-time, 60 s TTL, token + passcode `hash_equals` | `singleLogin_check_login.php` |
| FR-002 | RMS user must exist locally, be active and be linked in SL `users_references` | `singleLogin_check_login.php` |
| FR-003 | DB-backed session, 3600 s idle, session row, fingerprint, heartbeat | `application.functions.php` (`Start_Session`, `CheckSession`, `CreateSessionTable`), `php_libraries/class.session_database.php`, `check_session.php` |
| FR-004 | Logout via POST that returns SL logout URL | `check_session.php` |
| FR-005 | Version list, details, create (with clone) and update (Open/Closed) | `req_versions.php`, `version_details.php`, `update_version.php` |
| FR-006 | Subject list/create, general info (intro, scope) | `req_editor.php`, `update_subject.php`, `update_general_info.php` |
| FR-007 | Hierarchical section headers with sibling re-indexing | `update_header.php`, `get_req_index.php`, `get_bullet_index.php` |
| FR-008 | Requirement add/edit/remove-from-version with 4 formats, level, brand, device-category, CM/Spec exclusion | `update_req.php`, `subject_requirements.php` |
| FR-009 | Revisioning: closed versions are immutable; edits create `req_version+1` | `update_req.php` |
| FR-010 | Parent/child version consistency for bullets | `update_req.php` (`checkParentVer`, `checkChildVer`) |
| FR-011 | External requirements (no attachments since changelog #77) | `update_ext_req.php`, `show_ext.php` |
| FR-012 | Visual aids with image upload, resize, optional ClamAV | `update_diagram.php`, `ajaximage.php`, `storage.php`, `show_diagram.php` |
| FR-013 | Authenticated image streaming restricted to `uploads/diagrams/` | `cloudObjectData.php` |
| FR-014 | Read-only subject view | `subject_requirements_view.php` |
| FR-015 | Spec PDF export (per subject, filters, TOC) | `export_spec_to_pdf.php`, `fpdf/` |
| FR-016 | CM Excel export | `export_cm_to_excel.php` (PhpSpreadsheet) |
| FR-017 | Package zip download, single download, objects deleted after download | `storage.php` (`downloadFolderAsZip`, `getExcelPdfObjectData`) |
| FR-018 | Delta between two versions | `delta_generator.php`, `delta_generator_result.php` |
| FR-019 | User admin with SL account linking | `admin_tool.php`, `linkSingleLoginAccount` in `application.functions.php` |
| FR-020 | Config table: SL URL, passcode, cookie name, app version, scanner switch | `configuration.php` (`config_load`), `admin_tool.php` `check=6` |
| FR-021 | Role-based menu visibility (types 1/3/5 editor, 1 admin; 1/5 add-version) — client side only | `index.php`, `req_versions.php`, `version_details.php` |
| FR-022 | CSRF token on add/edit endpoints | `application.functions.php` (`create_csrf_token`, `validate_csrf_token`) |
| FR-023 | Probe endpoint | `healthz.php` |
| FR-024 | Security headers (HSTS, XFO, nosniff, Referrer-Policy, Permissions-Policy, CSP `frame-ancestors`) | `configuration.php`, `custom-apache.conf` |
| FR-025 | Global input sanitiser (regex blacklist) and `Validator` | `globalsSanitization.php` (php.ini `auto_prepend_file`), `validator.php` |
| FR-026 | In-app change log (as a page) | `changelog.php` |

### Non-functional
- **NFR-001 Security**: server-side authorization, CSRF on all state changes, prepared SQL, no leaked errors (`display_errors=Off`, generic DB errors). *Partly met — see analysis.*
- **NFR-002 Session**: idle 3600 s; DB session store TTL 7200 s; SameSite=Lax, Secure, HttpOnly, strict mode.
- **NFR-003 Performance**: long exports (`max_execution_time=1800`, `memory_limit=1024M`, keep-alive streaming); 20 MB upload limit.
- **NFR-004 Availability**: `healthz.php` startup/liveness/readiness probes; stateless pods (sessions in DB, files in GCS).
- **NFR-005 Time zone**: America/Toronto.
- **NFR-006 Deployment**: container on `php:8.3.36-apache`, port 8080, uid 1001, Helm + Skaffold + Cloud Deploy.
- **NFR-007 Auditability**: only `created_by/modified_by/last_modified` columns; no audit log.

### Key entities
- **Version** (`rms_versions`): name, in-scope subjects, details, status Open/Closed.
- **Subject** (`rms_subjects`): acronym, description, introduction, scope.
- **Header** (`rms_requirement_header`): tree node of a subject.
- **Requirement** (`rms_requirements`): `subject_ref_id` (stable identity) × `req_version` (revision) with `version` membership list.
- **External requirement** (`rms_external_requirements`), **Visual aid** (`rms_diagram`).
- **User** (`users`, `user_type`), **Session** (`sessions`, `php_session_store_rms`), **Configuration**, plus SL `sessions`/`users`/`users_references` read cross-DB.

## Success Criteria
- **SC-001**: a user launched from SL reaches RMS with no password prompt, and a replayed or expired token is refused.
- **SC-002**: closing a version never changes the content previously exported for it.
- **SC-003**: Spec/CM exports for an Open version reflect the latest saved requirements, filtered by brand and device-category.
- **SC-004**: no RMS endpoint changes data unless the caller has the right role *(not met today, see analysis A1)*.

## Assumptions
- Brands (1 TELUS, 2 Koodo, 3 Clearnet, 4 PC Mobile, 5 Public Mobile) and device categories (1 Standalone, 2 Module, 3 Integration) are lookup rows, validated by regex in `update_req.php`.
- User types: 1 Admin, 2 Device Lead, 3 TELUS Lab, 4 mobileLive, 5 Device Evolution, 6 Tech Mahindra (7 OEM removed, changelog #71). Only the comment in `application.functions.php` defines these.
