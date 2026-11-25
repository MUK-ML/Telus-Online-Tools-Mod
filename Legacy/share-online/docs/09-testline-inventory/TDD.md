# Testline Inventory — Technical Design Document (TDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Testline Inventory TDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-testline-inventory\online-tools-testline-inventory` |
| **Related SDD** | [SDD.md](./SDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Goals & constraints for redesign

**Goals**

- Keep SIM/BAN as first-class aggregates with strong validation.
- Provide fast filtered search and reliable bulk updates.
- Make expiry alerting a first-class scheduled feature.

**Constraints**

- Migrate all ICCID/BAN records without renumbering BANs.
- Preserve history/comments.
- SL handoff compatibility.

---

## 2. System context

```mermaid
flowchart LR
  User[Lab User]
  SL[Single Login]
  TLI[Testline Inventory App]
  DB[(Testline Store)]
  SLDB[(SL Sessions)]
  Mail[Mail Gateway]

  User --> SL --> TLI
  TLI --> DB
  TLI --> SLDB
  TLI --> Mail
```

---

## 3. Logical architecture

| Layer | Responsibility |
|-------|----------------|
| UI | System summary, SIM assignments, BAN admin, users/groups |
| Application | BanService, SimAssignmentService, BulkOps, Export, Alerts |
| Domain | Ban, SimAssignment aggregates; category/status enums |
| Infrastructure | Persistence, mail, SL validation |

Legacy: `modules/class.system.php` (BAN + SIM + summary), `class.users.php`, `class.login.php`, `class.index.php`, `application.functions.php`.

---

## 4. Module/component catalog

| Component | Responsibility | Legacy |
|-----------|----------------|--------|
| Index/Summary | Counters by BAN/SIM dimensions | `class.system` summary + `class.index` |
| BAN admin | list/form/save | `Ban`, `Ban_Form`, `Ban_Save` |
| SIM assignments | list/form/save/bulk/group/clone/change/export | `SIM_Assignment_*` |
| Expiry range | system change | `SIM_Expiry_Range_Change` |
| Users/Groups | directory + preferences | `class.users.php` |
| Login | SL handoff | `class.login.php` |
| Report (if present) | reporting module stub/extension | `class.report.php` where applicable |

---

## 5. AuthN/AuthZ (Single Login token handoff)

Standard suite handoff:

- Validate token via SL session store + passcode; consume once.
- Local session; group `admin_access` and module permissions gate mutate operations.
- Preferences JSON on user/group: `sim_expiry_alert`, saved filters (`system_sim_assignments_filters`, `system_ban_filters`).

---

## 6. Domain model

```mermaid
erDiagram
  BAN ||--o{ SIM_ASSIGNMENT : groups
  CARRIER ||--o{ BAN : brands
  SIM_TYPE ||--o{ SIM_ASSIGNMENT : types
  USER ||--o{ SIM_ASSIGNMENT : current_holder
  SIM_ASSIGNMENT ||--o{ SIM_HISTORY : audits
  SIM_ASSIGNMENT ||--o{ SIM_COMMENT : notes
  GROUP ||--o{ USER : assigns
```

**SimAssignment** identity: `iccid` (also `msisdn`, `imsi`, VIP/5G/roaming flags, `requestor`, `project`, `expire_date`).  
**Ban** identity: `ban` number (carrier via join; soft FK on SIM save).  
Enums: `SimStatus` {active, cancelled, not_activated, suspended}, `SimCategory`, `BanType`.  
Commands: clone, changeSim (cancel-old + VIP/5G reset), bulkDelete/cancel, groupEdit.

---

## 7. API / interface contracts (logical)

| Resource | Operations |
|----------|------------|
| Auth | handoff, logout |
| Summary | `GET /summary` counters |
| Bans | list/filter; get; create; update; enable/disable |
| SimAssignments | list/filter; get; create; update; bulkPatch; groupEdit; clone; changeIccid; export |
| History/Comments | list; add comment |
| Catalogs | simTypes, carriers |
| Users/Groups | CRUD-ish; preferences |
| Alerts | expiry preview; configure range |
| Health | `/healthz` |

Bulk endpoints should accept id list + patch document; return per-row errors.

---

## 8. UI information architecture

- **Home**: KPI tiles (active/suspended × categories; BAN active/inactive)
- **SIM Assignments**: filter bar, table, row actions, bulk toolbar, export
- **SIM Form**: create/edit + comments/history panels
- **BANs**: list + form
- **Users / Groups**: directory; group form with expiry alert toggle
- **System**: preferences / expiry range

---

## 9. Integration design

- SL handoff library shared with suite
- Mail for expiry digests (group members with alert enabled)
- Export streaming CSV
- Future: optional connector interface `CarrierProvisioningPort` (no-op by default)

---

## 10. Cross-cutting concerns

- Enum validation centralized
- Soft filter preference persistence
- Optimistic concurrency on SIM rows
- Structured audit diffs for history writer
- i18n dictionaries

---

## 11. Security design

- AuthZ on every mutate
- Mask MSISDN in logs if required by privacy policy
- CSRF; parameterized queries
- Export access limited to privileged roles

---

## 12. Deployment & environments

- Web service + DB + optional worker for alerts
- Config: SL URL/passcode, SMTP, expiry default windows
- Session TTL database-backed

---

## 13. Migration notes from current PHP

| Legacy | Note |
|--------|------|
| Tables `sim_assignments`, `info_ban`, `info_sim_type`, history/comments | Direct entity map |
| Category string variants (`POSTPAID` vs labels) | Normalize with mapping table |
| Status set including cancelled / not activated | Preserve cancel clears MSISDN |
| Change-SIM VIP/5G reset | Explicit domain command tests |
| Monolithic `class.system.php` | Split services |
| JSON preferences in groups (`sim_expiry_alert`) | Keep; schema-validate |
| CSV export helper | Keep column contract for auditors |

---

## 14. Optional modern stack suggestions (brief)

- API + Bootstrap/React admin table with server-side filter
- Scheduled job for expiry mails
- OpenAPI + typed enums
- Optional read-only replica for heavy exports
