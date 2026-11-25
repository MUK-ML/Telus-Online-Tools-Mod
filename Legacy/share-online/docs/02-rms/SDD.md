# Spec-Driven Development (SDD) — RMS (Requirements Management System)

## Document control

| Field | Value |
|-------|-------|
| **Title** | RMS — Spec-Driven Development Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-rms\online-tools-rms\` |
| **Audience** | Product, engineering, rewrite teams |
| **Stack stance** | Language/stack agnostic |

---

## 1. Purpose & business context

**RMS** is the **requirements authoring** system for TELUS Wireless Device Realization (TS Devices & Applications). Authors create and version **terminal specifications**: subjects (topic areas), hierarchical technical requirements, external requirements, and visual aids. RMS produces **Compliance Matrix (CM)** Excel packages and **Spec** PDFs, and supports **delta** comparison between versions.

RMS is **not** a test-execution tool. Downstream:

| System | Role |
|--------|------|
| **RMS** | Author requirements / specs (this system) |
| **TRPMS** | Author test packages mapped to RMS requirement ids |
| **TRP** | Execute imported test packages against devices; record results |

---

## 2. Scope

### In scope

- Single Login handoff authentication
- Spec versions (Open/Closed), subject catalog, hierarchical requirements
- External requirements and visual aids (diagrams)
- Brand and device-category scoping of requirements
- CM Excel and Spec PDF generation (including multi-brand/category packages)
- Delta generator (New / Modified / Retired)
- Admin user management (local users linked to Single Login)
- Object storage for diagrams and export artifacts; optional virus scan on upload

### Out of scope

- Lab test execution, SCORE, validation projects (TRP)
- Authoring of test cases / scope bundles (TRPMS)
- Project Charter lifecycle

---

## 3. Actors & personas

| Actor | Description |
|-------|-------------|
| **Administrator** | User type 1 — users admin, full authoring |
| **Device Evolution** | User type 5 — version create/edit, authoring |
| **TELUS Lab** | User type 3 — Requirement Editor access |
| **Device Lead / other labs** | Types 2, 4, 6 — primarily consumers/viewers depending on UI gates |
| **Single Login** | Identity issuer |
| **OEM / lab consumers** | Receive CM/Spec outputs (offline) |

---

## 4. Glossary

| Term | Definition |
|------|------------|
| **Subject** | Spec topic area (acronym + full name, intro, scope) |
| **Version** | Named snapshot of in-scope subjects; Open (draft) or Closed (launch) |
| **Requirement** | Hierarchical content node (requirement, bullet, reference) under a header |
| **Req level** | SHALL / SHOULD / MAY / Informative |
| **subject_ref_id** | Stable identity of a requirement within a subject across row revisions |
| **req_version** | Revision counter when content forks due to closed-version immutability |
| **version membership** | List of version ids a requirement row belongs to |
| **CM** | Compliance Matrix Excel export |
| **Spec** | Specification PDF export |
| **Delta** | Diff of requirements between two versions |

---

## 5. Functional requirements

| ID | Priority | Requirement |
|----|----------|-------------|
| FR-001 | Must | Authenticate exclusively via Single Login `access_token` handoff |
| FR-002 | Must | Maintain local user profile linked to SL (`link_id`) with account status |
| FR-003 | Must | List spec versions grouped Open vs Closed |
| FR-004 | Must | Create version with name, details, in-scope subjects; optional clone-from version |
| FR-005 | Must | Edit version details/status; restrict subject membership edits when Closed |
| FR-006 | Must | Manage subject catalog (create, general info: intro/scope/acronym/name) |
| FR-007 | Must | Manage section headers (tree under subject) |
| FR-008 | Must | CRUD technical requirements with format, level, brands, device categories, ordering |
| FR-009 | Must | Support hierarchical bullets (parent/child) with ordering rules |
| FR-010 | Must | Link external requirements and diagrams to technical requirements |
| FR-011 | Must | CRUD external requirements (source, description, level, comments, owner) |
| FR-012 | Must | Upload/manage visual aids (image types, size limits); store in object storage |
| FR-013 | Must | Enforce closed-version immutability via row revisioning (see BR) |
| FR-014 | Must | View requirements for a version+subject (read-oriented) |
| FR-015 | Must | Export CM Excel for brand/category; package zip by category folders |
| FR-016 | Must | Export Spec PDF (Draft if Open, Launch if Closed) with TOC/intro/scope/conventions |
| FR-017 | Must | Generate package CM/Spec across brands/categories from version summary |
| FR-018 | Must | Delta compare two versions (optional subject filter): New/Modified/Retired |
| FR-019 | Must | Admin: create/edit users by email (must exist in SL); set app version config |
| FR-020 | Must | Session keepalive, idle timeout, logout back to SL with message codes |
| FR-021 | Should | Exclude individual requirements from CM and/or Spec via flags |
| FR-022 | Should | Virus-scan uploads when scanner enabled |

---

## 6. Non-functional requirements

| ID | Category | Requirement |
|----|----------|-------------|
| NFR-001 | Security | CSRF on mutating requests; session fingerprint; secure cookies |
| NFR-002 | Security | Consume SL token once; 60s TTL; passcode check |
| NFR-003 | Security | Authorize diagram/export object access only for authenticated sessions |
| NFR-004 | Performance | Exports may be async or streamed; large specs must complete reliably |
| NFR-005 | Audit | Track created_by / modified_by / last_modified on entities |
| NFR-006 | Availability | Health endpoint; multi-instance with shared session store |
| NFR-007 | A11y | Keyboard-operable navigation for primary authoring flows |
| NFR-008 | Integrity | Virus scanning for user uploads when configured |

---

## 7. User journeys / use cases

### UC-001 — Enter from Single Login

- **Preconditions:** SL user linked to RMS site; RMS user enabled.
- **Steps:** SL issues token → RMS handoff endpoint validates/clears → local session → shell UI.
- **Postconditions:** Authenticated RMS session; SL activity module=`rms`.

### UC-002 — Create and close a spec version

- **Preconditions:** User type allowed (Admin or Device Evolution).
- **Steps:** Add Version → select subjects → optional clone → author content → set status Closed.
- **Postconditions:** Closed version immutable for membership; exports labeled Launch.

### UC-003 — Author requirements in a subject

- **Preconditions:** Editor role (Admin/Lab/Device Evolution).
- **Steps:** Requirement Editor or version view → open subject → manage headers/reqs/ext/VA/general info → save.
- **Postconditions:** Content versioned per BR-003–BR-006.

### UC-004 — Generate CM / Spec package

- **Preconditions:** Version has in-scope subjects with content.
- **Steps:** Version summary → generate package → download zip from object storage.
- **Postconditions:** Artifacts available; CM sheet protection for vendor fill-out as applicable.

### UC-005 — Delta between versions

- **Steps:** Select old/new version (+ subject) → view New/Modified/Retired (references skipped).
- **Postconditions:** Report displayed; no data mutation.

### UC-006 — Admin add user

- **Steps:** Admin enters email present in SL → creates local user + SL reference link.
- **Postconditions:** User can launch RMS from SL.

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | Version status: Open=0 (Draft exports), Closed=1 (Launch exports) |
| BR-002 | Closed version subject membership checkboxes are not editable |
| BR-003 | If requirement participates in any Closed version and content changes: create new row with `req_version+1`; keep closed memberships on old row; assign Open versions to new row |
| BR-004 | Clone version: new Open version; append new ver id onto latest requirement rows for in-scope subjects |
| BR-005 | Parent/child bullets: sync open-version membership; never strip closed memberships |
| BR-006 | Formats: Requirement, Unordered bullet, Ordered bullet, Reference (`header_id=-1` for references) |
| BR-007 | Req levels: Mandatory SHALL, Highly Desirable SHOULD, Optional MAY, Informative |
| BR-008 | Brands (e.g. TELUS, Koodo, Clearnet, PC Mobile, Public Mobile) and categories (Standalone, Module, Integration) scope inclusion |
| BR-009 | CM/Spec omit items with exclude flags or non-matching brand/category; headers must be active |
| BR-010 | Package generation prefers TELUS brand when multi-brand packaging |
| BR-011 | Delta ignores reference format nodes |
| BR-012 | Diagram uploads: JPEG/PNG/GIF, max size (e.g. 2MB), max width resize (e.g. 600) |
| BR-013 | No pessimistic edit locks; concurrency is last-write-wins plus revision rules |
| BR-014 | UI capability gates by user_type (Editor: 1,3,5; Admin tool: 1; Version add/edit: 1,5) |

---

## 9. Data requirements (logical)

### SpecVersion
- id, displayName, inScopeSubjectIds[], details, status (Open\|Closed), createdBy, modifiedBy, lastModified

### Subject
- id, displayName (acronym), description (full name), introduction, scope, audit fields

### RequirementHeader
- id, parentId, subjectId, name, index, audit

### Requirement
- id, subjectRefId, subjectId, headerId, description, reqLevelId, formatId  
- brandIds[], deviceCategoryIds[]  
- externalRequirementIds[], diagramIds[]  
- excludeFromCm, excludeFromSpec  
- bulletParentId, bulletIndex  
- revisionNumber (req_version), versionMembershipIds[]  
- internalComment, audit

### ExternalRequirement
- id, subjectRefId, subjectId, source, description, reqLevelId, technicalComments, owner, versionMembershipIds[], audit

### Diagram
- id, subjectRefId, subjectId, displayName, description, objectKey/fileName, versionMembershipIds[], audit

### Lookups
- ReqLevel, RequirementFormat, Brand, DeviceCategory, (legacy IssueLevel if retained)

### User / UserType / Session / Configuration
- Local auth mirror entities; session store; config keys (`single_login_url`, `single_login_passcode`, cookie name, filescanner, app version)

---

## 10. External integrations

| ID | Integration | Notes |
|----|-------------|-------|
| INT-001 | Single Login | Token handoff, activity sync, user linking |
| INT-002 | Object storage | Diagrams + export artifacts |
| INT-003 | Virus scanner | Optional HTTP file scan |
| INT-004 | TRPMS / TRP | Logical consumers of requirement ids; no live execution API required inside RMS |

---

## 11. Permissions / authorization matrix

| Capability | Admin (1) | Device Evolution (5) | TELUS Lab (3) | Others |
|------------|-----------|----------------------|---------------|--------|
| View versions / requirements | ✓ | ✓ | ✓ | ✓ (typical) |
| Requirement Editor | ✓ | ✓ | ✓ | — |
| Add/Edit version | ✓ | ✓ | — | — |
| Admin users / app version | ✓ | — | — | — |
| Upload diagrams / export | ✓ (session) | ✓ | ✓ | if authenticated |

Fine-grained per-requirement ACL: none (role + session only).

---

## 12. Acceptance criteria mapping to FRs

| FR | Acceptance criteria |
|----|---------------------|
| FR-001 | Replayed token after consume fails; expired (>60s) fails |
| FR-004–005 | Closing version freezes membership UI; exports say Launch |
| FR-013 | Edit content tied to closed version creates new revision row; historical closed content unchanged |
| FR-015–017 | CM/Spec files downloadable; package zip partitioned by category |
| FR-018 | Delta counts match New/Modified/Retired definitions |
| FR-019 | User without SL email cannot be created |

---

## 13. Assumptions & open questions

### Assumptions

- Requirement ids remain stable identifiers consumed by TRPMS mappings.
- Object storage and scanner endpoints available per environment.
- Shared logical model with TRPMS/TRP for `rms_*` entities may be co-located or replicated.

### Open questions

1. Will rewrite keep co-located DB with TRPMS/TRP or expose a Requirements API?
2. Is OEM user type permanently retired?
3. Should export generation become an asynchronous job with progress UI?
4. Any need for formal approval workflow beyond Open/Closed?
