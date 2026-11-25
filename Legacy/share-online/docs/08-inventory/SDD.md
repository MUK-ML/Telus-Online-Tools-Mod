# Inventory — Spec-Driven Development (SDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Inventory (Device Assets) SDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-inventory\online-tools-inventory` |
| **Related TDD** | [TDD.md](./TDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Purpose & business context

**Inventory** manages the lifecycle of **physical wireless device assets** used by TELUS lab and validation teams. It is split into two application surfaces:

1. **Public (requester) app** — authenticated users request devices, view their signed-out assets, track request status, and work with **special inventory** pools they are entitled to.
2. **Admin console** — inventory managers maintain vendors, models, assets; process requests (sign-out); handle returns, extensions, transfers, ownership changes, disposal, overdue chasing, and exports.

The system answers: *What devices do we have, who has them, when are they due back, and what is their condition/status?*

---

## 2. Scope

### In scope

- Dual UI: public + admin
- Single Login for both surfaces
- Asset master data (vendor, model, tech, type, carrier, software release, special inventory)
- Asset statuses and lifecycle actions
- User requests for quantities of models
- Admin fulfillment (sign-out against storage)
- Overdue detection and reminder emails
- Special inventory pools with manager/user references
- CSV/Excel export
- User administration (admin)

### Out of scope

- SIM/BAN test-line inventory (see Testline Inventory)
- RF chamber booking
- Purchasing/PO financial systems
- Issue defect tracking

---

## 3. Actors & personas

| Actor | Surface | Description |
|-------|---------|-------------|
| **Requester** | Public | Requests devices; views own inventory & requests |
| **Special-inventory member** | Public | Sees/manages assets in an assigned special pool |
| **Inventory administrator** | Admin | Full asset lifecycle operations |
| **Overdue follower** | Admin | Reviews overdue lists; triggers reminder mails |
| **System mailer** | — | Sends overdue/return notification emails |

---

## 4. Glossary

| Term | Meaning |
|------|---------|
| **Asset** | A serialized physical unit (asset number) of a model |
| **Model** | Device model catalog entry (number, codename, commercial name, vendor) |
| **Vendor** | OEM/manufacturer |
| **Sign-out** | Assign asset from storage to a user with expected return date & business case |
| **Return** | Return asset to storage (or other terminal handling) |
| **Transfer** | Move custody between users/contexts |
| **Special inventory** | Named pool of assets with a manager and entitled users |
| **Request** | User ask for N units of a model; status IN PROCESS → COMPLETED |
| **Overdue** | Signed-out asset past `date_expected_return` |
| **Business case** | Justification string captured at sign-out / request |

---

## 5. Functional requirements

### Shared / platform

| ID | Requirement | Priority |
|----|-------------|----------|
| FR-001 | Authenticate public app via Single Login handoff (SSO-only; no local password) | Must |
| FR-002 | Admin console entry depends on a valid **public** SSO session plus `admin_access` (user and/or group); admin is not a separate SL handoff | Must |
| FR-003 | Authorize admin modules by group→module membership; elevate known superuser ids/groups | Must |

### Public app

| ID | Requirement | Priority |
|----|-------------|----------|
| FR-010 | Home shows user’s overdue signed-out assets (due date ≤ today) | Must |
| FR-011 | View “My Inventory” — assets currently SIGNED OUT to the user | Must |
| FR-012 | Create device requests by model/filters (qty, expected return, business case, SW release); requests do **not** assign concrete assets | Must |
| FR-013 | Track own requests; see IN PROCESS vs COMPLETED; delete own pending; notify configured request recipients on submit | Must |
| FR-014 | Browse/interact with Special Inventory pools the user is referenced to | Must |
| FR-015 | From special inventory, perform allowed custody actions consistent with rules (e.g., constraints when SIGNED OUT/TRANSFERRED) | Should |

### Admin app

| ID | Requirement | Priority |
|----|-------------|----------|
| FR-020 | CRUD/search assets with advanced filters (vendor, model, tech, type, carrier, release, status, special inventory, etc.) | Must |
| FR-021 | Create/edit models and vendors | Must |
| FR-022 | Sign out assets that are IN STORAGE to a user with due date & business case | Must |
| FR-023 | Return assets; extend due dates; transfer; change ownership; dispose; return to vendor | Must |
| FR-024 | Process IN PROCESS requests by allocating concrete asset numbers → SIGNED OUT + history; COMPLETED; partial fulfill may spawn child request for remainder | Must |
| FR-025 | Manage special inventory definitions and memberships | Must |
| FR-026 | Overdue dashboard and email lists (overdue / returns) | Must |
| FR-027 | Import assets; export asset CSV | Should |
| FR-028 | Administer users | Must |
| FR-029 | Maintain reference data: tech, device types, carriers, releases, statuses | Should |

---

## 6. Non-functional requirements

| ID | Requirement |
|----|-------------|
| NFR-001 | Asset number uniqueness enforced |
| NFR-002 | Status transitions validated (e.g., sign-out only from IN STORAGE) |
| NFR-003 | Audit/history of sign-outs retained (`assets_history_signout` class of data) |
| NFR-004 | Email templates for overdue and returns |
| NFR-005 | CSRF and input validation on forms |
| NFR-006 | Health checks; Canada/Eastern default timezone |
| NFR-007 | Admin and public may be separately deployable routes sharing one domain model |

---

## 7. User journeys / use cases

| ID | Journey | Actor |
|----|---------|-------|
| UC-001 | Request two units of a model for a trial; monitor IN PROCESS | Requester |
| UC-002 | Admin fulfills request by signing out specific asset numbers | Admin |
| UC-003 | User returns device; admin records return → IN STORAGE | Both |
| UC-004 | Extend loan because testing slipped | Admin |
| UC-005 | Transfer asset to another tester | Admin |
| UC-006 | Mark defective / dispose / return to vendor | Admin |
| UC-007 | Weekly overdue email sweep | Admin / System |
| UC-008 | Special inventory manager reviews pool devices | Special member |

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | Allowed asset statuses include at least: IN STORAGE, SIGNED OUT, TRANSFERRED, DEFECTIVE, DISPOSED, MISSING, RETURNED TO VENDOR |
| BR-002 | Sign-out permitted only when status is IN STORAGE |
| BR-003 | New assets default to IN STORAGE if unspecified |
| BR-004 | Request starts as IN PROCESS; admin fulfillment signs out assets and marks COMPLETED; partial qty may create child request (`parent_id`) still IN PROCESS |
| BR-005 | Overdue = SIGNED OUT AND (`date_expected_return` IS NULL OR &lt; today) |
| BR-006 | Public “My Inventory” shows only non-deleted assets SIGNED OUT to current user |
| BR-007 | Special inventory visibility/management is **reference-based** (`users_references` with inventory ref type), not group-based |
| BR-008 | Ownership change requires asset already SIGNED OUT; transfer sets TRANSFERRED; return clears assignee → IN STORAGE |
| BR-009 | Business case captured on sign-out/request and available for overdue context; reminders set `last_reminder_date` |
| BR-010 | Soft-delete flag hides assets from normal search without physical purge |
| BR-011 | No physical “location” entity — custody is `latest_user_id` (+ special inventory pool) |
| BR-012 | Public never invents asset masters; only admin (or special-mgr transfer/ownership) mutates assets |
| BR-013 | Access token ~60s, one-time; dual session cookies for public vs admin targets |

---

## 9. Data requirements (logical entities)

| Entity | Key attributes |
|--------|----------------|
| **Vendor** | id, name |
| **Model** | id, modelNumber, codename, commercialName, vendor, totals |
| **Asset** | id, assetNumber, model, status, dates (received, lastGivenOut, expectedReturn), user, businessCase, comments, specialInventory, softwareRelease, deleted |
| **AssetSignoutHistory** | asset, user, businessCase, timestamps |
| **Request** | id, user, model, quantity, dates, businessCase, comments, softwareRelease, status, parent linkage |
| **SpecialInventory** | id, name, manager |
| **UserReference** | user ↔ related entity (special inventory) |
| **Tech / DeviceType / Carrier / Release / Status** | catalogs |
| **User / Group / Module** | authz |
| **Attachment** | optional files |
| **Configuration / Mail / Audit / Session** | platform |

---

## 10. External integrations

| ID | Integration | Notes |
|----|-------------|-------|
| INT-001 | **Single Login** | Handoff for public & admin |
| INT-002 | Email | Overdue and returns notifications |
| INT-003 | Object storage helper | Optional attachments (`storage.php` pattern) |

---

## 11. Permissions matrix

| Capability | Requester | Special member | Admin |
|------------|-----------|----------------|-------|
| View own signed-out assets | ✓ | ✓ | ✓ |
| Create requests | ✓ | ✓ | ✓ |
| View special pool (if referenced) | ✗/✓ | ✓ | ✓ |
| Sign-out / return / transfer / dispose | ✗ | limited | ✓ |
| Manage vendors/models/users | ✗ | ✗ | ✓ |
| Overdue email tools | ✗ | ✗ | ✓ |
| Export all assets | ✗ | ✗ | ✓ |

---

## 12. Acceptance criteria

1. Requester completes SL handoff into public app and sees home overdue widget.
2. Request created → appears IN PROCESS in admin queue.
3. Admin signs out an IN STORAGE asset to fulfill request → asset SIGNED OUT; request COMPLETED.
4. Attempt to sign out a non-storage asset is rejected with clear status message.
5. Past-due asset appears on overdue list; email template renders recipient and asset list.
6. Special inventory user sees only entitled pools.
7. Export CSV contains filtered admin asset columns (asset #, vendor, model, status, …).
8. Admin-only routes reject non-admin groups.

---

## 13. Assumptions & open questions

**Assumptions**

- Public and admin share one logical inventory domain and database.
- Asset numbers remain the business key scanned in the lab.

**Open questions**

- Should requesters ever self-return without admin?
- Barcode/QR scanning in rewrite?
- Integration with Testline Inventory (bind SIM to asset)?
- Retention for disposed asset records?
