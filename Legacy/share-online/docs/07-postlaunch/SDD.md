# Post Launch — Spec-Driven Development (SDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Post Launch SDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-postlaunch\online-tools-postlaunch` |
| **Related TDD** | [TDD.md](./TDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Purpose & business context

**Post Launch** (PLIT — Post Launch Issues Tracker) tracks technical and operational issues discovered **after commercial release** of wireless devices. It has **two authenticated surfaces** sharing one domain store:

1. **Desktop / main shell** — vendor tree, full issue CRUD, devices admin, users, Excel export  
2. **Dashboard** — lighter Open / Monitor / Closed tabs for browse/add/search (Viewer-friendly)

It organizes work around **vendors** and **devices** (legacy table name `projects`), supports history, filtering, and mail on new issues.

It complements **Issue Tracker** (program/validation-time issues and TIP packaging) by focusing on post-release field/support issues.

---

## 2. Scope

### In scope

- Single Login authentication handoff (SSO-only; no local password login)
- Dual UI: main desktop panels + public dashboard (Open/Monitor/Closed)
- Issue create / modify / view / soft-delete (admin-gated)
- Filtering by status, vendor, project/device, and search (including keyword full-text on dashboard)
- Reference data: vendors, devices, brands, functional areas, technologies, bands, carriers, priorities, statuses
- Primary status **and** secondary investigation status (`status_2`)
- Issue history of field changes
- Excel export of filtered issues (tokenized short-lived download)
- Admin: users list/add/edit (SL account link by email), devices, application version setting
- Email on new issue via mail queue when enabled

### Out of scope

- TIP Excel generation (Issue Tracker)
- Pre-launch project phase workflows
- Lab inventory, SIMs, chamber booking
- Full RMS/TRP requirement execution

---

## 3. Actors & personas

| Actor | Description |
|-------|-------------|
| **Post-launch analyst** | Logs and updates field issues against devices/vendors |
| **Vendor liaison** | Reviews issues filtered by OEM/vendor |
| **Administrator** | Manages users and application settings; may delete issues |
| **Viewer** | Read-only access per group menu permissions |
| **System** | Session activity updates back to Single Login |

---

## 4. Glossary

| Term | Meaning |
|------|---------|
| **Post-launch issue** | Issue recorded after device commercial availability |
| **Vendor** | OEM used as primary navigation dimension |
| **Project / Device** | Device model record under a vendor; linked to issues via a devices bitmap/list |
| **Dashboard** | Multi-column panel UI (projects tree + issues + admin panels) |
| **Primary status** | Open (1), Closed (2), Monitor (3) — drives dashboard tabs |
| **status_2** | Investigation state: replicated/investigating; root cause unknown; unable to replicate; monitor |
| **related_to** | UNDETERMINED \| BOTH \| DEVICE \| NETWORK |
| **Bits** | Power-of-two bitfield on devices/brands; issues store bitmask **and** pipe-separated device IDs |
| **Brief / Detail** | Short title and long description of an issue |

---

## 5. Functional requirements

| ID | Requirement | Priority |
|----|-------------|----------|
| FR-001 | Authenticate via Single Login access-token handoff; no standalone password login for normal use | Must |
| FR-002 | Establish local session; sync session activity with Single Login | Must |
| FR-003 | Present dashboard with Projects/Vendors tree and Issues main panel | Must |
| FR-004 | List issues filtered by vendor, project, and status | Must |
| FR-005 | Create issues with: brief, detail, reported-by, area, date opened, technology, band, carrier, priority, comments, activities, status, status_2, related-to, brands, root-cause/fixed/closed dates, ≥1 device | Must |
| FR-005a | Support dashboard add-issue path (may default priority/activities) as well as full desktop form | Should |
| FR-006 | Associate one or more device projects with an issue | Must |
| FR-007 | Modify existing issues; write field-level history on change | Must |
| FR-008 | Delete issues only when group permission allows | Must |
| FR-009 | Export filtered issues to Excel | Should |
| FR-010 | Administer users (list/add/delete) and application settings | Must |
| FR-011 | Enforce CSRF on state-changing POSTs | Must |
| FR-012 | Provide searchable device/project picker when adding issues | Should |
| FR-013 | Show issue counts per vendor in navigation | Should |

---

## 6. Non-functional requirements

| ID | Requirement |
|----|-------------|
| NFR-001 | Fail closed on invalid/expired/missing handoff tokens |
| NFR-002 | Prevent direct page framing of internal panel endpoints (referer/domain checks or successor authz) |
| NFR-003 | XSS-safe rendering of user-entered brief/detail/comments |
| NFR-004 | Session TTL with server-side store |
| NFR-005 | Auditability via issue history records |
| NFR-006 | Health endpoint for orchestration |
| NFR-007 | Internal TELUS confidentiality |

---

## 7. User journeys / use cases

| ID | Use case | Actor | Summary |
|----|----------|-------|---------|
| UC-001 | Sign in | Any | SL → handoff → dashboard |
| UC-002 | Triage by vendor | Analyst | Click vendor → issues panel loads filtered set |
| UC-003 | Log new post-launch issue | Analyst | Open add form → select devices → save |
| UC-004 | Update status / root cause | Analyst | Edit issue → set dates/status → history written |
| UC-005 | Export for steering meeting | Analyst | Apply filters → Excel download |
| UC-006 | Disable/remove user | Admin | Admin users panel → delete/disable |
| UC-007 | Change app settings | Admin | Settings panel → save configuration |

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | Brief, Reported By, Detail, Area, and Date Opened are required on create/update |
| BR-002 | Reported By must be a person-name shaped string (letters, spaces, hyphen, apostrophe) |
| BR-003 | Script tags / HTML injection in text fields are rejected |
| BR-004 | Primary statuses: 1=Open, 2=Closed, 3=Monitor (dashboard tabs); soft-deleted issues hidden except for admin |
| BR-005 | Device association stores **both** power-of-two bitmask (`projects`) and pipe-separated device IDs (`devices`); new device bits = MAX(bits)×2 |
| BR-006 | Soft-delete/recover issues is admin-only (`group_id === 1` class elevation); hard-delete of users/devices blocked if related issues exist |
| BR-007 | Every meaningful field change creates a history row (old display value → new) |
| BR-008 | Disabled Single Login users cannot enter; local user must be linked via SL `users_references` |
| BR-009 | Panel endpoints are not standalone apps; they require an authenticated parent session |
| BR-010 | Access token TTL ≈ 60s, single-use; passcode must match site config |
| BR-011 | status_2 ∈ {1..4} as investigation labels; related_to ∈ {UNDETERMINED, BOTH, DEVICE, NETWORK} |
| BR-012 | Export excludes deleted; download token short-lived (~300s) and one-time |
| BR-013 | New-issue mail recipients = admin_email + configured new_issue_recipients when mail_enabled |

---

## 9. Data requirements (logical entities)

| Entity | Key attributes | Notes |
|--------|----------------|-------|
| **User** | id, name, email, group, enabled | Local mirror of SL identity |
| **Group** | id, name, permissions/menu | Controls admin & delete |
| **Vendor** | id, name | Navigation root |
| **Project (Device)** | id, name, model, vendor, bits | Device under vendor |
| **Issue** | id, brief, detail, reported_by, area, dates, technology, band, carrier, priority, comments, activities, status, status_2, related_to, brands, devices list | Core aggregate |
| **IssueHistory** | issue, field, old/new, actor, time | Audit |
| **FunctionalArea** | id, name | Area dropdown |
| **Technology / Band / Carrier / Priority / Status / Brand** | catalogs | Reference data |
| **Configuration** | key/value | Includes `single_login_url`, passcode, etc. |
| **Session** | session records | App sessions |
| **Module** | menu modules | Permissioned navigation |

---

## 10. External integrations

| ID | Integration | Notes |
|----|-------------|-------|
| INT-001 | **Single Login** | Access token handoff; session activity ping; logout return codes (`session_not_found`, `token_expired`, `disabled`, `not_found`) |
| INT-002 | Email/SMTP | Optional notifications via mailer |
| INT-003 | Excel export library | Spreadsheet download |

---

## 11. Permissions matrix

| Capability | Viewer | Analyst | Admin |
|------------|--------|---------|-------|
| View dashboard & issues | ✓ | ✓ | ✓ |
| Create/edit issues | ✗ | ✓ | ✓ |
| Delete issues | ✗ | if permitted | ✓ |
| Export Excel | if permitted | ✓ | ✓ |
| Manage users/settings | ✗ | ✗ | ✓ |

Menu entries are driven by group→modules mapping.

---

## 12. Acceptance criteria

1. Valid SL handoff creates a session and loads the dashboard panels.
2. Selecting a vendor refreshes the issues panel with that vendor’s issues and correct counts.
3. Creating an issue with required fields persists and appears in the list; history empty initially.
4. Editing status writes a history entry with old/new values.
5. User without delete permission cannot delete; admin can.
6. Excel export contains the filtered result set.
7. Invalid CSRF token rejects save with a clear error.
8. Expired access token redirects to Single Login with `token_expired`.

---

## 13. Assumptions & open questions

**Assumptions**

- Post Launch remains a separate product surface from Issue Tracker in the near term.
- Vendor-centric navigation remains the primary IA.

**Open questions**

- Unify data model with Issue Tracker issues?
- Retire bitfield device association in favor of explicit join table only?
- Which statuses are “open” for count badges in current production?
- Is multi-status (`status` + `status_2`) still required?
