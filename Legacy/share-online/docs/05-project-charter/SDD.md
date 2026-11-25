# Spec-Driven Development (SDD) — Project Charter

## Document control

| Field | Value |
|-------|-------|
| **Title** | Project Charter — Spec-Driven Development Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-project-charter\online-tools-project-charter\` |
| **Stack stance** | Language/stack agnostic |

---

## 1. Purpose & business context

**Project Charter (PC)** manages **wireless device / OEM project charters** for TELUS device launches. It centralizes:

- Charter creation and multi-tab editing (Summary, Device Specification, Scope Matrix, Design Package, Accessibility, TRP, Additional Information, Project Assets, optional PC-V)
- Workflow progression through stages (through stage **8**), draft vs submit, notifications (e.g. Submit to TS)
- Data verification and audit
- Schedules and **Work Order (WO)** request/approval
- Attachments (object storage + virus scan), Anritsu log parsers, search, exports (Excel/PDF/CSV/JSON)
- Links to **As-Built**, **TRP** scope/pricing, and **Single Login**

---

## 2. Scope

### In scope

- SL-only interactive login (local password UI effectively disabled)
- Project list with group/user scoped visibility
- Charter CRUD-ish lifecycle: create, edit, clone, import, close, cancel, delete (permissioned)
- Tabbed item model driven by categories/items with tier/platform bitmasks
- Workflow, verification, audit, follow-ups
- Schedule + WO + invoices/PO concepts
- Search (project data, TA/TIP, logs), parsers, exports
- As-Built module surfaces (cross-DB)
- Admin: users, vendors, project access, configuration
- REST webservices gated by API key + session (users, vendors, platforms, project types, Google link, SL helper)

### Out of scope

- RMS requirement authoring / TRP lab result entry (separate apps)
- Replacing corporate IdP (uses SL)

---

## 3. Actors & personas

| Actor | Description |
|-------|-------------|
| **Charter editor** | Users with `access.pc` and project membership or `show_all` |
| **Device Lead / stakeholder** | Named on project; may close/special actions |
| **WO manager** | `access.wo` — approve work orders |
| **Auditor / verifier** | Group flags for audit_data / data verification |
| **Admin** | `admin_access` — users, vendors, config, project ACL |
| **As-Built user** | Group asbuilt.* permissions |
| **System mail worker** | Sends queued mail via SES SMTP |
| **API client** | X-API-KEY + user session |

Permissions are primarily **group JSON preferences** + **per-user preferences** + **project membership**, not a single fixed role enum.

---

## 4. Glossary

| Term | Definition |
|------|------------|
| **Charter / Project** | Core device program record |
| **Tab** | UI section mapped from categories |
| **Item** | Field within a category; values stored as structured JSON description |
| **Workflow stage** | Progress marker; submit advances (doubling pattern) until 8 |
| **Draft** | Unsubmitted save state |
| **PC-V** | Verification-oriented virtual tab when permitted |
| **WO_status** | 0 none, 1 pending approval, 2 approved |
| **Tier / platform bits** | Masks controlling which items appear |
| **Stakeholder** | Labeled person on project (e.g. Device Lead label) |
| **Bulk backfill** | Special status/path for historical data entry |

---

## 5. Functional requirements

| ID | Priority | Requirement |
|----|----------|-------------|
| FR-001 | Must | Authenticate via Single Login access_token handoff; idle timeout returns to SL |
| FR-002 | Must | List projects visible to user (show_all OR owner/stakeholder/users_projects; include related MR siblings per rules) |
| FR-003 | Must | Create project with Summary attributes (vendor, model, tier, platform, brands, stakeholders, etc.) |
| FR-004 | Must | Edit charter tabs according to RO/RW tab permissions and workflow unlock rules |
| FR-005 | Must | Save draft vs submit; submit validates and advances workflow |
| FR-006 | Must | Persist item values and write history of changes |
| FR-007 | Must | Support band/combo editors (LTE/NR, CA/ENDC/SA) and IC approval band data where configured |
| FR-008 | Must | Data verification per item/model with status/history |
| FR-009 | Must | Audit data capture when group permits (RO/RW) |
| FR-010 | Must | Close project only at workflow stage 8 (with close permission or device lead exception paths) → CLOSED + locked |
| FR-011 | Must | Clone / import specs from related closed projects (same vendor/tier/platform constraints) |
| FR-012 | Must | Manage user access to a project |
| FR-013 | Must | Schedule edit/overview; request WO; managers approve WO; track PO/invoices |
| FR-014 | Must | Upload attachments/images to object storage with CSRF, access checks, optional AV scan |
| FR-015 | Must | Parse Anritsu logs (CA/LTE/NR/ENDC/SA analyzers) |
| FR-016 | Must | Search project data, TA letter & TIP, logs |
| FR-017 | Must | Export charter and related band/combo formats |
| FR-018 | Should | As-Built UI integration against As-Built data store |
| FR-019 | Must | Admin manage users (link SL), vendors, project access, configuration |
| FR-020 | Should | REST webservices for master data with API key + session |
| FR-021 | Must | Queue notification emails (workflow notify_ts, WO, etc.) |
| FR-022 | Could | Optional Google login linkage fields if enabled |
| FR-023 | Should | Bulk backfill flow when user permitted |

---

## 6. Non-functional requirements

| ID | Category | Requirement |
|----|----------|-------------|
| NFR-001 | Security | SL token single-use + 60s; CSRF; session fingerprint/IP recovery rules |
| NFR-002 | Security | API key for REST; authorize attachments by project access |
| NFR-003 | Integrity | Virus scan when enabled; fail upload on infection |
| NFR-004 | Audit | Item history + audit tables + mail trail |
| NFR-005 | Performance | Charter editor usable with large item sets; exports reliable |
| NFR-006 | Availability | Shared session store; multi-instance safe |
| NFR-007 | A11y | Forms labeled; keyboard access for primary actions |
| NFR-008 | Privacy | TELUS confidential handling; least privilege on exports |

---

## 7. User journeys / use cases

### UC-001 — SL entry to project list

- **Preconditions:** SL link to PC user; user enabled; `access.pc`.
- **Steps:** Handoff → session → project list.
- **Postconditions:** Authenticated PC session (`login_method=single_login`).

### UC-002 — Create and submit charter through workflow

- **Steps:** New Project → fill Summary → save draft → complete tabs as unlocked → submit at gates (e.g. Scope Matrix / Submit to TS) → reach stage 8.
- **Postconditions:** Workflow=8; optional notifications sent.

### UC-003 — Verify and audit

- **Steps:** Mark data verification; auditors record audit status/comments.
- **Postconditions:** Verification/audit history persisted.

### UC-004 — Schedule and WO approval

- **Steps:** Edit schedule → request WO → manager approves → fields lock for WO≥1 → invoices/PO as applicable.
- **Postconditions:** WO_status=2 when approved.

### UC-005 — Attach assets and parse logs

- **Steps:** Upload PDF/CSV under assets → AV → storage; run log analyzer parsers.
- **Postconditions:** Objects stored; parsed structures available to charter/search.

### UC-006 — Close and optional As-Built

- **Steps:** At stage 8, close → locked CLOSED; optionally create/link As-Built project.
- **Postconditions:** Charter immutable for normal edit; still searchable/exportable per permissions.

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | Workflow submit advances by doubling stage until 8; stage 4 associates with Scope Matrix / Submit to TS |
| BR-002 | Draft saves set draft=1; successful submit clears draft and validates mandatory items |
| BR-003 | Items visible only if enabled and tier/platform bitmasks match project |
| BR-004 | Tab access from group preferences: `[accessBit, RO\|RW]` |
| BR-005 | Without `show_all`, access via stakeholders, users_projects, or owner (+ MR family rules) |
| BR-006 | Close requires workflow 8 + permission (device lead exceptions as currently allowed) → status CLOSED, locked=1, draft=0 |
| BR-007 | Import/clone sources limited to related closed (workflow=8) projects with matching vendor/tier/platform |
| BR-008 | WO fields read-only when WO_status ≥ 1 |
| BR-009 | WO_status: 0 none, 1 pending, 2 approved |
| BR-010 | Attachment categories enforce type/size (e.g. PDF 2MB, CSV 15MB); replace deletes prior same prefix objects |
| BR-011 | Multibrand uses mb_* fields and `::`-joined brand arrays |
| BR-012 | Device Specification drives percentage completion calculations |
| BR-013 | Local interactive login disabled; SL is the path |
| BR-014 | CSRF required on save/close/upload |
| BR-015 | notify_ts and similar flags driven by workflow stage preferences |

---

## 9. Data requirements (logical)

### Project
- id, name, vendorId, modelName, modelNumber, oemCodename, msa, nda, consumer  
- projectTypeId, platformId, apnId, mbApnId, expectedDate, mbExpectedDate  
- tierId, deviceCategoryId, multibrand, deviceType, releaseType, brands…  
- status (OPEN\|CLOSED\|CANCELLED\|BACKFILL), locked, draft, workflow  
- parentId, releaseId, ownerId, percentComplete, systemPreferences, extras, keywords  
- asbuiltProjectId, verification fields, audit summary fields, timestamps, enabled

### Category / CategoryItem
- Tab metadata, order, properties, mandatory, enabled, tier/platform masks, verification flags

### ProjectItem
- projectId, itemId, categoryId, description (structured values JSON), verification status/history, userId, dates

### HistoryProjectItem / ProjectItemAudit
- Old/new values; audit status/comment/user/date

### WorkflowDefinition
- Stages + preferences (notify flags)

### User / Group
- Preferences JSON (access.*, tabs, projects.*, asbuilt.*), adminAccess, stakeholderId, company, role

### ProjectAccess
- users_projects; stakeholders + labels

### Schedule / WO
- Schedule field defs; project_schedule_items (WO_status, comments, prices, po links); labs; TRP scope/price lists; invoices

### MailMessage / Configuration / Session / AttachmentObject
- Queue, config, sessions, GCS object keys

### Cross-store references
- TRP DB (scope/pricing), As-Built projects, Issues Tracker (configured), SL users_references

---

## 10. External integrations

| ID | Integration | Notes |
|----|-------------|-------|
| INT-001 | Single Login | Handoff, logout, optional WS validation helper |
| INT-002 | Object storage | Charter uploads |
| INT-003 | Virus scanner | Optional |
| INT-004 | Email (SES SMTP) | Mail worker |
| INT-005 | TRP data/URLs | Scope & pricing |
| INT-006 | As-Built data store | Module + linkage |
| INT-007 | Google OAuth (optional) | Account link |
| INT-008 | REST clients | Master data APIs |

---

## 11. Permissions / authorization matrix

| Capability | Condition |
|------------|-----------|
| Enter PC area | `users.preferences.access.pc` |
| See all projects | `groups.preferences.projects.show_all` |
| Add/delete/cancel/close | matching `projects.*` flags (+ DL exceptions for close) |
| Tab RO/RW | `groups.preferences.tabs[Tab]` |
| Schedule / WO | `projects.schedule*` / `access.wo` |
| Search / parser / backfill / PC-V | corresponding flags |
| As-Built | `asbuilt.view/add/reports/...` |
| Admin panel | `admin_access` |
| Edit specific project | show_all OR membership/owner rules |

---

## 12. Acceptance criteria mapping to FRs

| FR | Acceptance criteria |
|----|---------------------|
| FR-001 | Expired/replayed token rejected; timeout redirects with message_code |
| FR-005 | Submit without mandatory fields blocked; workflow advances per BR-001 |
| FR-010 | Close before stage 8 rejected; after close, normal edits locked |
| FR-013 | After WO request, fields lock; only approver transitions to approved |
| FR-014 | Infected file not stored; unauthorized user cannot download object |
| FR-002 | User without membership and without show_all cannot open foreign charter |

---

## 13. Assumptions & open questions

### Assumptions

- Category/item metadata remains data-driven (not hard-coded tabs only).
- SL remains sole interactive IdP.
- Object storage and mail worker remain available.

### Open questions

1. Simplify workflow from doubling-bit stages to explicit state machine?
2. Replace JSON blob item storage with typed field schema while migrating history?
3. Which As-Built/Issues features must stay in PC vs move to those apps?
4. Is Google login still required going forward?
