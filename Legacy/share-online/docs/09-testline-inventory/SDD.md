# Testline Inventory — Spec-Driven Development (SDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Testline Inventory SDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-testline-inventory\online-tools-testline-inventory` |
| **Related TDD** | [TDD.md](./TDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Purpose & business context

**Testline Inventory** manages **lab test lines**: SIMs (identified primarily by ICCID), their **MSISDN**, linked **BAN** (billing account number), carrier, SIM type/category, assignment to a current lab user, status (active/suspended), comments, history, and expiry alerting.

It answers: *Which test SIMs/BANs exist, who is using them, are they active, and when do they expire?*

This is distinct from **device asset Inventory** (handsets/hardware).

---

## 2. Scope

### In scope

- Single Login authentication
- BAN catalog maintenance (type, carrier, user, enabled)
- SIM assignment registry (ICCID, MSISDN, BAN, type, category, status, current user, dates, comments)
- Filters, bulk actions, clone, change-SIM, group edit
- Export of SIM assignments
- History and comments
- SIM expiry alert preference / range change
- User & group administration with preference flags (e.g., `sim_expiry_alert`)
- System summary dashboards (counts by status×category)

### Out of scope

- Device asset checkout (Inventory)
- Live provisioning against carrier BSS (unless later INT added)
- Chamber booking
- Issue tracking

---

## 3. Actors & personas

| Actor | Description |
|-------|-------------|
| **Lab engineer** | Looks up SIMs; updates assignment/comments for lines they use |
| **Testline administrator** | Maintains BANs and SIM inventory; bulk updates; exports |
| **Group manager** | Configures group preferences including expiry alerts |
| **System** | Optional expiry notification mail |

---

## 4. Glossary

| Term | Meaning |
|------|---------|
| **SIM assignment** | Record of a lab SIM line (ICCID-centric) and its metadata |
| **ICCID** | SIM card identifier (primary key for assignments) |
| **MSISDN** | Phone number associated with the SIM |
| **BAN** | Billing Account Number grouping lines |
| **SIM category** | POSTPAID, Jasper, Lab, Prepaid_MVNOs (legacy enumerations) |
| **SIM type** | Catalogued type name (from `info_sim_type`) |
| **SIM status** | `active`, `cancelled`, `not activated`, `suspended` (`storage` removed from UI) |
| **IMSI** | SIM IMSI identifier tracked alongside ICCID/MSISDN |
| **Current SIM user** | Lab person currently responsible for the line (0 = N/A) |
| **Requestor** | Free-text person who requested the line (may differ from app user) |
| **BAN type** | Business / Consumer / Prepaid |
| **Change SIM** | New ICCID+IMSI active row; old → cancelled; VIP & 5G reset to 0; MSISDN carried |

---

## 5. Functional requirements

| ID | Requirement | Priority |
|----|-------------|----------|
| FR-001 | Authenticate via Single Login token handoff | Must |
| FR-002 | System home shows counts: BANs active/inactive; SIM assignments by status and category | Must |
| FR-003 | List/filter/search SIM assignments (status, user, category, carrier, etc.) | Must |
| FR-004 | Create/edit SIM assignment with validation | Must |
| FR-005 | Bulk action save on selected SIM assignments | Must |
| FR-006 | Group-edit selected assignments | Should |
| FR-007 | Clone an assignment; change SIM (ICCID swap workflow) | Should |
| FR-008 | Export SIM assignments (CSV/Excel) | Must |
| FR-009 | View assignment history and comments; add comments | Must |
| FR-010 | Maintain BAN list (filter by type); create/edit BAN (carrier, type, user, enabled) | Must |
| FR-011 | Maintain users and groups; group preference `sim_expiry_alert` | Must |
| FR-012 | Adjust SIM expiry alert date range (admin system action) | Should |
| FR-013 | Persist user filter preferences for BAN and SIM pages | Should |
| FR-014 | Carrier catalog lookup for BAN/SIM displays | Must |

---

## 6. Non-functional requirements

| ID | Requirement |
|----|-------------|
| NFR-001 | ICCID uniqueness for active inventory records |
| NFR-002 | Audit history for assignment changes |
| NFR-003 | CSRF + strict allow-lists for category/status/BAN type enums |
| NFR-004 | Exports handle thousands of SIM rows |
| NFR-005 | Health endpoint; Eastern timezone default |
| NFR-006 | Confidential lab data — internal only |

---

## 7. User journeys / use cases

| ID | Use case | Summary |
|----|----------|---------|
| UC-001 | Onboard new BAN | Admin creates BAN with carrier & type |
| UC-002 | Register SIM | Admin adds ICCID/MSISDN/BAN/category/type; assign user |
| UC-003 | Suspend / cancel / not-activated | Set lifecycle status; cancel clears MSISDN |
| UC-004 | Reassign to another engineer | Change current user; comment |
| UC-005 | Bulk suspend category subset | Filter Jasper → bulk action |
| UC-006 | Export for finance/lab audit | Export filtered set |
| UC-007 | Expiry watch | Group with sim_expiry_alert reviews upcoming expiries |

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | SIM status ∈ {`active`, `cancelled`, `not activated`, `suspended`} |
| BR-002 | SIM category ∈ {`POSTPAID`, `Jasper`, `Lab`, `Prepaid_MVNOs`} |
| BR-003 | BAN type ∈ {`Business`, `Consumer`, `Prepaid`} |
| BR-004 | Dashboards split counts by status×category; BAN active/inactive by `enabled` |
| BR-005 | Disabled BANs remain visible for history but flagged inactive |
| BR-006 | Change-SIM: new ICCID must not exist; new row active; old cancelled; VIP=0 and 5G=0 on new; history retained |
| BR-007 | Cancel path clears MSISDN; delete removes assignment + history + comments |
| BR-008 | Clone copies master fields to up to N new ICCID/MSISDN/IMSI combos (legacy UI cap 10) |
| BR-009 | Group preference `sim_expiry_alert` gates expiry admin alerts; range 1–365 days (`sim_expiry_range`) |
| BR-010 | Admin Panel requires `users.admin_access=1` **OR** `groups.admin_access=1` |
| BR-011 | Non-admins: Home / My Inventory / Sign Out only |
| BR-012 | ICCID/MSISDN/IMSI/BAN digits-only; create may accept comma-separated ICCIDs sharing attributes |
| BR-013 | Access token ~60s, one-time; SL `users_references` maps local user |

---

## 9. Data requirements (logical entities)

| Entity | Key attributes |
|--------|----------------|
| **Ban** | banNumber (id), carrier, type, user label, enabled |
| **SimAssignment** | iccid, msisdn, ban, simType, simCategory, simStatus, currentUser, dates (incl. expiry), comments summary, audit fields |
| **SimType** | id, name |
| **Carrier** | id, name |
| **SimAssignmentHistory** | iccid, snapshot/changes, actor, time |
| **SimAssignmentComment** | iccid, text, actor, time |
| **User / Group** | standard + preferences JSON (`sim_expiry_alert`, filters) |
| **Configuration** | system settings including expiry ranges |
| **Session / Audit / Mail** | platform |

---

## 10. External integrations

| ID | Integration | Notes |
|----|-------------|-------|
| INT-001 | **Single Login** | Required handoff |
| INT-002 | Email | Expiry / admin notices |
| INT-003 | Carrier systems | **Not** in current app — future open question |

---

## 11. Permissions matrix

| Capability | Lab engineer | Testline admin | Super admin |
|------------|--------------|----------------|-------------|
| View SIM/BAN lists | ✓ | ✓ | ✓ |
| Edit own assignment comments | ✓ | ✓ | ✓ |
| Create/edit any SIM/BAN | ✗ | ✓ | ✓ |
| Bulk / export | limited | ✓ | ✓ |
| Users/groups | ✗ | ✓ | ✓ |
| Expiry alert config | ✗ | ✓ | ✓ |

---

## 12. Acceptance criteria

1. SL handoff lands on system summary with non-zero counters matching fixtures.
2. Create BAN (Business) + SIM assignment (active/POSTPAID) succeeds and appears in filters.
3. Suspend SIM → moves from active to suspended counts.
4. Bulk edit updates multiple selected rows transactionally.
5. Export downloads filtered rows including ICCID, MSISDN, BAN, status, category, user.
6. History shows prior current-user after reassignment.
7. Invalid category value rejected.
8. Non-admin cannot open user admin module.

---

## 13. Assumptions & open questions

**Assumptions**

- ICCID remains the natural primary key.
- Categories/statuses above remain business-meaningful.

**Open questions**

- Real-time integration to Jasper/MVNO portals?
- Linkage from SIM assignment → device asset in Inventory?
- Mandatory expiry dates for all categories?
- Soft-delete vs purge for decommissioned ICCIDs?
