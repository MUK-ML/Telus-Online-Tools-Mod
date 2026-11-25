# Technical Design Document (TDD) — TRP Online Tool

## Document control

| Field | Value |
|-------|-------|
| **Title** | TRP Online Tool — Technical Design Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-trp\online-tools-trp\` |
| **Companion SDD** | `docs/04-trp/SDD.md` |

---

## 1. Goals & constraints for redesign

### Goals

- Preserve execution semantics: project setup, scope filtering, result materialization, carry-forward, SCORE
- Treat TRPMS as upstream package source; RMS as requirement source
- Keep SL handoff compatibility
- Improve boundaries via explicit import/package APIs over time

### Constraints

- Existing projects/results are long-lived operational data — migration must preserve ids and histories
- Lab assignment string encoding and `sb.{id}` tokens are embedded in stored project data
- Sibling tools may call keyed scope API

---

## 2. System context diagram

```mermaid
flowchart LR
  SL[Single Login]
  Tester[Lab / DL Browser]
  TRP[TRP Application]
  Exec[(Execution Store)]
  TRPMS[TRPMS Packages]
  RMS[RMS Requirements]
  Sibling[Sibling Tools]

  SL -->|access_token| Tester --> TRP
  TRP --> Exec
  TRP -->|import / read bundles| TRPMS
  TRP -->|show req| RMS
  Sibling -->|scope JSON| TRP
```

---

## 3. Logical architecture

| Layer | Components |
|-------|------------|
| UI shell | Project list, validation tool, SCORE, admin |
| Application | Projects, ScopeResolver, ResultMaterializer, ResultEntry, Score, Import, Admin, Auth |
| Domain | In-scope rules, carry-forward, assignment gates, ranking formulas |
| Integration | SL, TRPMS Package port, RMS read port, sibling API |
| Infrastructure | DB, session store, config |

---

## 4. Module / component catalog

| Component | Responsibility |
|-----------|----------------|
| AuthHandoff | SL consume (cookie or token search + lock); local session |
| ProjectService | CRUD, filters, visibility, change log |
| VersionBindingService | project/phase → TRP version |
| LabAssignmentService | Parse/validate assignment tokens; scope override |
| ScopeResolver | Decide in-scope test cases (version, phase, brand, category, tier, multibrand, bundle JSON) |
| ResultMaterializer | Create missing results; apply carry-forward rules |
| ResultCommand | Update result with validation + concurrency |
| CommentService | Area comments |
| ScoreService | Capture values, history, ranking queries |
| PackageImporter | TRPMS → execution catalog sync |
| RequirementQuery | RMS popup |
| SiblingScopeApi | Keyed scope/count responses |
| AdminUserService | Users + SL link |

---

## 5. AuthN / AuthZ design

### Handoff

1. Require `access_token`; resolve SL session by session cookie **or** token content search.  
2. Lock row; parse launch JSON; validate token, passcode, 60s TTL.  
3. Clear `access_tokens`; commit.  
4. Map via `users_references` → local user; require active.  
5. Session includes `user_type`, `tester_type`, `ext_lab`, SL ids.  

### AuthZ

- Navigation: SCORE for types 1–6; Admin for type 1.  
- Project visibility: OEM vendor map; external tester lab_assignment; external DL rules.  
- Mutation of results: prime **OR** assignment match.  
- Admin import/users: type 1 server-side.  

---

## 6. Domain model

```mermaid
erDiagram
  PROJECT ||--o{ VERSION_BINDING : has
  PROJECT ||--o{ LAB_ASSIGNMENT : has
  PROJECT ||--o{ TEST_RESULT : has
  PROJECT ||--o{ SCORE_VALUE : has
  TEST_CASE ||--o{ TEST_RESULT : measured_by
  TEST_CASE }o--o{ RMS_REQUIREMENT : traces
  TRPMS_VERSION ||--o{ TEST_CASE : imported_as
  SCOPE_BUNDLE ||--o{ PROJECT : referenced
  USER ||--o{ PROJECT : primes
```

---

## 7. API / interface contracts (logical)

| Contract | Purpose |
|----------|---------|
| Auth handoff / ping / logout | Session |
| `GET /projects` + preferences | List/filter |
| `POST/PATCH /projects` | Create/update (+ bindings, assignments, log) |
| `GET /projects/{id}/validation-board` | Areas/bundles + progress |
| `POST /projects/{id}/areas/{id}/open` | Materialize results |
| `GET/PUT /results/{id}` | Result form |
| `PUT /areas/{id}/comments` | Comments |
| `GET /results/past` / `summary` | Analytics |
| `GET /requirements/{id}` | RMS view |
| `POST /score/values` / `GET /score/rankings` | SCORE |
| `POST /admin/import-package/{trpmsVerId}` | Import |
| `Admin users CRUD` | IAM |
| `GET /internal/trp-scope` | Sibling scope API (replace shared key with service auth) |

**Import command (logical steps to preserve):**

1. Reject if version already imported.  
2. Sync test areas from TRPMS subjects.  
3. Sync requirement mirror from RMS ids referenced by TRPMS cases.  
4. Upsert execution test cases from TRPMS cases where version membership contains ver.  
5. Insert local versions row (name, rms link, subjects).

---

## 8. UI information architecture

```text
Project List → Add / Edit / View Project
Validation Tool → Test Area execution | Scope Bundle execution → Result panel
SCORE Project → Capture / Rankings / Details
Admin Tool → Users | Import TRP version | App version
Popouts: Past results, Requirement, Logs, Comments
```

---

## 9. Integration design

| Integration | Design |
|-------------|--------|
| SL | Standard consumer; activity module `trp`/`TRP` as implemented |
| TRPMS | PackageImporter + ScopeResolver bundle reads |
| RMS | Read model for requirement text/levels |
| Sibling tools | Authenticated internal API replacing static key long-term |
| Email | Not core to execution flows |

---

## 10. Cross-cutting

| Concern | Approach |
|---------|----------|
| Sessions | Shared store; idle timeout; fingerprint |
| Audit | Change log + SCORE history + result modified_by |
| Config | SL passcode, site id, cookie name, session timeout, app version |
| Concurrency | `date_modified` compare-and-swap on results |
| File upload | Not central (unlike RMS diagrams / PC attachments) |

---

## 11. Security design

- SL single-use token; passcode; TTL  
- CSRF on POSTs  
- Server-side role checks (never UI-only for admin/import)  
- Restrict sibling API  
- Validate MIN/IMEI formats; sanitize comments  

---

## 12. Deployment & environments

Web tier, execution DB, secrets (DB, SL, API keys), ingress, healthz. Optional workers if import/exports grow heavy.

---

## 13. Migration notes from current PHP implementation

**Preserve:**

- Scope filtering and carry-forward (including VR exception)  
- Lab assignment token formats already stored  
- Result type semantics 1–5  
- SCORE item/ranking behaviors for implemented rankings  
- Import upsert identity behavior  
- Visibility rules OEM/external  
- SL handoff variants (cookie or token search)  

**Improve:**

- Replace hash-SPA PHP fragments with clear API+UI while keeping routes/bookmarks if needed  
- Package API anti-corruption layer  
- Stronger auth for `get_trp_array` equivalent  

**Migrate:** projects, results, score_*, version_control, lab_assignment, users, logs, preferences, imported catalog tables.

---

## 14. Suggested modern target stack options (optional)

API service + SPA; relational DB; read models for rankings; contract tests against TRPMS package fixtures.
