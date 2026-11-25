# Issue Tracker — Spec-Driven Development (SDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Issue Tracker SDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-issue-tracker\online-tools-issue-tracker` |
| **Related TDD** | [TDD.md](./TDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Purpose & business context

Issue Tracker is the primary system for capturing, assigning, analyzing, and reporting **technical issues** raised during wireless device program validation (pre-launch / in-lab). It supports:

- Project-scoped issue lists with rich, configurable field layouts
- OEM/vendor and multi-brand device context
- **TIP** (Technical Issues Package) Excel generation for program communications
- Analytical **reports** (status, quality by functional area, user activity)
- A **mobile** client surface for field/lab use
- Import/export, attachments, notifications, and administration of reference data (phases, OEMs, bands, carriers, areas, impact categories)

It is distinct from **Post Launch**, which tracks issues after commercial release with a different UI/workflow.

---

## 2. Scope

### In scope

- Authenticated issue CRUD with optimistic locking
- Projects, project membership, phases, groups, users, modules permissions
- Dynamic issue field definitions and group/profile-driven form tabs
- TIP workbook generation and TIP administration
- Reports and graphing
- Mobile issue browsing/editing subset
- Import (issues, vendors, business data) and export
- Audit history for issue field changes
- Email notifications (admin and issue events)
- Single Login integration

### Out of scope

- Corporate identity provider implementation (owned by Single Login / enterprise IdP)
- Post-launch issue product (see 07-postlaunch)
- Lab asset checkout (Inventory), SIM assignment (Testline), chamber booking (Chamber)
- RMS/TRP/TRPMS authoring and score capture

---

## 3. Actors & personas

| Actor | Description |
|-------|-------------|
| **Validator / Tester** | Creates and updates issues against assigned projects; filters personal views |
| **Project Lead** | Owns project configuration, membership, TIP content for a device program |
| **TIP Author** | Generates TIP Excel packages from issue data and TIP metadata |
| **Administrator** | Manages users, groups, modules, reference tables, system config, sessions, audit |
| **Reporter (read-only / limited)** | Views issues per group permissions without edit rights |
| **Mobile User** | Uses the mobile UI for triage while on lab floor |
| **System (mailer / jobs)** | Sends notifications; background maintenance |

---

## 4. Glossary

| Term | Meaning |
|------|---------|
| **Issue** | A tracked technical defect or observation against one or more projects/devices |
| **Project** | A device/program container; users must be members to see/edit its issues |
| **Phase** | Lifecycle stage when the issue was found (ordered custom phases) |
| **TIP** | Technical Issues Package — structured Excel communication of outstanding issues |
| **Profile** | User preference set for field visibility; includes Standard vs TIP profiles |
| **Status (internal)** | Flag marking a status change as internal-only (not for external TIP audiences) |
| **OEM / Brand** | Device manufacturer and multi-brand tags associated with projects/issues |
| **Functional area** | Taxonomy used in quality reports |
| **Locking** | Time-bounded exclusive edit lock on an issue |
| **Access token** | One-time handoff credential from Single Login |

---

## 5. Functional requirements

| ID | Requirement | Priority |
|----|-------------|----------|
| FR-001 | Authenticate exclusively via Single Login token handoff; reject direct credential login at the app | Must |
| FR-002 | Maintain local user profiles linked to Single Login identity; honor enabled/disabled state | Must |
| FR-003 | Authorize module/actions by group bitmask; authorize project data by project membership | Must |
| FR-004 | Create, view, edit, soft-delete/close issues with configurable multi-tab field forms | Must |
| FR-005 | Support issue attributes including project, status, phases, OEM/brands, technologies, impact categories, likelihood, TELUS impact, technical probability/impact, categories, free-text descriptions, dates | Must |
| FR-006 | Apply optimistic locking: lock on edit open; unlock on save/cancel/timeout; block concurrent editors | Must |
| FR-007 | Persist issue change history for audited fields | Must |
| FR-008 | Filter/search issue index with saved user filters and customizable column layouts | Must |
| FR-009 | Manage projects: create/edit, phases, member users/groups, TIP-related project metadata | Must |
| FR-010 | Generate TIP Excel packages (cover, technical info, outstanding issues list) per project/profile | Must |
| FR-011 | Administer TIP templates/settings and export TIP issue lists | Must |
| FR-012 | Provide analytical reports (e.g., users connected, issues by status, quality by functional area) with optional charts | Should |
| FR-013 | Provide mobile UI for browsing/editing issues within permission model | Should |
| FR-014 | Import issues and reference data from spreadsheets; export issues/TIP | Should |
| FR-015 | Attach files to issues; store securely with access control | Should |
| FR-016 | Send email notifications for admin events and issue events | Should |
| FR-017 | Administer reference data: OEMs, bands, carriers, areas, phases, impact categories, statuses | Must |
| FR-018 | Administer users, groups, module permissions, sessions, configuration, audit log | Must |
| FR-019 | Support Standard and TIP field profiles for issue forms/exports | Must |
| FR-020 | Navigate previous/next issue within current filter context | Could |

---

## 6. Non-functional requirements

| ID | Requirement |
|----|-------------|
| NFR-001 | All pages and APIs require authenticated session except health checks |
| NFR-002 | Access tokens must be single-use and short-lived |
| NFR-003 | Input validation and output encoding to prevent XSS/injection |
| NFR-004 | CSRF protection on state-changing operations |
| NFR-005 | Session storage must support server-side invalidation (shared session store) |
| NFR-006 | Issue lock timeout configurable; abandoned locks auto-expire |
| NFR-007 | Audit trail retained per organizational retention policy |
| NFR-008 | TIP/export generation must complete for large project datasets within acceptable interactive or async SLA |
| NFR-009 | Mobile UI usable on common lab tablets/phones |
| NFR-010 | Timezone default Canada/Eastern for displayed business dates |
| NFR-011 | Health endpoint for container orchestration |
| NFR-012 | Confidentiality: TELUS internal; no public anonymous access |

---

## 7. User journeys / use cases

| ID | Use case | Primary actor | Summary |
|----|----------|---------------|---------|
| UC-001 | Sign in via Single Login | Any user | Select Issue Tracker site → token handoff → local session |
| UC-002 | Browse project issues | Tester | Select project → filtered index → open issue |
| UC-003 | Create issue | Tester | Choose project → complete required tabs → save → notify watchers |
| UC-004 | Edit issue | Tester/Lead | Open edit → acquire lock → change fields → save history → release lock |
| UC-005 | Configure project | Lead/Admin | Set phases, members, brands, TIP metadata |
| UC-006 | Generate TIP | TIP Author | Select project/options → generate Excel → download/store |
| UC-007 | Run quality report | Lead | Choose report → view functional-area quality matrix |
| UC-008 | Use mobile triage | Mobile User | Sign in → list → view/update status/comments |
| UC-009 | Import issues | Admin | Upload spreadsheet → validate → commit |
| UC-010 | Administer permissions | Admin | Edit group modules; assign users to groups/projects |

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | Users without project membership cannot view or edit that project's issues (except elevated admin groups explicitly allowed) |
| BR-002 | Default issue index excludes soft-deleted and closed statuses unless filter/export requests them |
| BR-003 | Only one editor holds an active lock; lock expires after configured `issues_locking_time` minutes |
| BR-004 | Closed/read-only issues cannot be locked for edit; category mismatch can force read-only |
| BR-005 | Status changes may be marked **internal**; internal statuses are excluded from external TIP audiences |
| BR-006 | Issue form fields and tabs are driven by group field configuration (`access` 1=read, 2=read/write) and Standard vs TIP profiles |
| BR-007 | Brands on an issue are constrained by project brand set union selected brands |
| BR-008 | TIP generation (TIP Version 7.0-class workbook) pulls curated issues + cover metadata (system/element/features/stock checklists) |
| BR-009 | Module actions are denied if group bitmask does not include the module/action; `group_id=1` / `user_id=1` are elevated bypasses in legacy |
| BR-010 | Disabled users cannot establish a session even with a valid handoff token |
| BR-011 | Soft-deleted issues (`status` deleted path / `deleted` flag) remain for audit but are hidden from default views |
| BR-012 | Technical impact and TELUS priority are computed from impact×probability / impact×business-impact matrices (ordinal 1–4) |
| BR-013 | Open-like statuses clear close/fix/waive fields when reopened; waived requires `waived_by`; closed path auto-fills `date_closed` when empty |
| BR-014 | New issues default open; sequential issue `number` is assigned per project |
| BR-015 | Access token handoff is one-time and expires within ~60 seconds |

---

## 9. Data requirements (logical entities)

| Entity | Key attributes | Relationships |
|--------|----------------|---------------|
| **User** | id, name, email, group, enabled, preferences, profile fields | belongs to Group; member of Projects |
| **Group** | id, name, module bitmask, preferences | has many Users; maps to Modules |
| **Module** | id, name, access flags | permission catalog |
| **Project** | id, name, brands, TIP metadata, phases | has Issues; has ProjectUsers/Groups |
| **ProjectMembership** | user/project (and/or group) | ACL for project data |
| **Phase** | id, name, order | referenced by Issue found-phase |
| **Issue** | id, project, status, fields…, locked_by, lock_time, deleted | has History, Attachments |
| **IssueHistory** | issue, field, old/new, actor, timestamp | audit |
| **IssueFieldDefinition** | field id, type, category/tab, order | drives forms |
| **GroupFieldLayout** | group ↔ fields | which fields appear |
| **IndexFieldLayout** | fields for list/Excel order | per group |
| **Status / TelusStatus** | id, name, order | reference |
| **OEM, Band, Carrier, Area, Technology, ImpactCategory** | reference catalogs | linked to issues |
| **Attachment** | issue, file metadata | storage pointer |
| **TIPDocument / TIPConfig** | project TIP texts, technical info selections | generation inputs |
| **ReportDefinition** | name, callback key | reporting |
| **Notification** | type (admin/issue), recipients, payload | outbound mail |
| **Session** | local app session | user |
| **Configuration** | key/value | runtime settings |
| **Audit** | admin actions | compliance |

*(Physical table names in the legacy PHP app are informative only; redesign may normalize differently.)*

---

## 10. External integrations

| ID | Integration | Direction | Notes |
|----|-------------|-----------|-------|
| INT-001 | **Single Login** | Inbound handoff | Shared session cookie + `access_token`; validate against SL session store + site passcode; consume token (~60s TTL) |
| INT-002 | Email / AWS SES (via mail queue) | Outbound | Issue and admin/TIP notifications |
| INT-003 | Object storage (GCS) | Bidirectional | Attachments under issues-tracker upload path |
| INT-004 | ClamAV scanner | Outbound | Malware scan before attachment accept |
| INT-005 | TRP project registry DB | Read | Populate/link `trp_project_id` on projects; optional `trp_projects_url` |
| INT-006 | SharePoint (config URL) | Link-out | TIP external share location |

---

## 11. Permissions matrix

| Capability | Tester | Project Lead | TIP Author | Admin | Read-only |
|------------|--------|--------------|-----------|-------|-----------|
| View assigned project issues | ✓ | ✓ | ✓ | ✓ | ✓ |
| Create/edit issues | ✓ | ✓ | ✓ | ✓ | ✗ |
| Manage project membership/phases | ✗ | ✓ | limited | ✓ | ✗ |
| Generate TIP | if permitted | ✓ | ✓ | ✓ | ✗ |
| Run reports | if permitted | ✓ | if permitted | ✓ | if permitted |
| Import/export admin | ✗ | limited | limited | ✓ | ✗ |
| User/group/module admin | ✗ | ✗ | ✗ | ✓ | ✗ |
| Reference data admin | ✗ | ✗ | ✗ | ✓ | ✗ |
| Mobile access | ✓ | ✓ | ✓ | ✓ | ✓ |

Exact module bits are data-driven in `groups` / `modules`; rewrite must preserve capability-based mapping.

---

## 12. Acceptance criteria

1. Unauthenticated users are redirected to Single Login; forged/expired tokens fail closed.
2. A user can create an issue on an assigned project and see it in the index with correct columns.
3. Concurrent edit attempts respect locking with clear user messaging.
4. TIP Excel generates with cover metadata and outstanding issues for a sample project.
5. Quality report returns counts grouped by functional area for a date/project filter.
6. Admin can disable a user and that user cannot enter the app on next handoff.
7. Mobile user can open and update an issue within permissions.
8. CSRF-protected mutations reject missing/invalid tokens.
9. Health check returns success without authentication.

---

## 13. Assumptions & open questions

**Assumptions**

- Single Login remains the sole IdP front door (or an equivalent that preserves handoff semantics).
- Project membership remains the primary data ACL boundary.
- TIP format (Version 7.0-class layout) remains a business deliverable unless product decides otherwise.

**Open questions**

- Should Issue Tracker and Post Launch converge onto one issue platform with mode flags?
- Confirm live `telus_status` name↔ID map (code encodes open/waived/deleted/open-like IDs; names are DB-driven)
- Retain TRP DB linkage vs replace with API?
- Async vs sync for large TIP/export jobs in the rewrite?
- Retention period for attachments and history?
- Elevate field-level ACL into explicit permissions API (legacy issue module permission check partially commented)?
