# Technical Design Document (TDD) — TRPMS

## Document control

| Field | Value |
|-------|-------|
| **Title** | TRPMS — Technical Design Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-trpms\online-tools-trpms\` |
| **Companion SDD** | `docs/03-trpms/SDD.md` |

---

## 1. Goals & constraints for redesign

### Goals

- Keep TRPMS as the **system of record for test package authoring**
- Preserve revision/membership rules so TRP import remains deterministic
- Preserve RMS requirement traceability and scope-bundle contracts used by TRP projects
- Compatible SL handoff

### Constraints

- TRP today imports by reading `trpms_*` and writing `test_cases` / `tcg_subjects` / `tdg_requirement` / `versions`
- Scope bundles referenced as `sb.{scopeBundleId}` inside project `inscope_subject`
- Test case ids are preserved across import upserts — stability is behavioral

---

## 2. System context diagram

```mermaid
flowchart LR
  SL[Single Login]
  Author[Author]
  TRPMS[TRPMS App]
  RMS[(RMS Requirements)]
  Cat[(TRPMS Catalog Store)]
  Store[(Object Storage)]
  TRP[TRP Execution App]

  SL --> Author --> TRPMS
  TRPMS --> Cat
  TRPMS --> RMS
  TRPMS --> Store
  TRP -->|Import version| Cat
  TRP -->|Read scope bundles| Cat
```

---

## 3. Logical architecture

| Layer | Role |
|-------|------|
| UI shell | Hash/SPA shell for overview, editor, admin |
| Application | Versions, Subjects, Headers, TestCases, ScopeBundles, MappingChecker, Delta, Export, Admin, Auth |
| Domain | Revision policy, membership lists, scope encoding |
| Integration | RMS read model, SL, object storage |
| Publication | Explicit **PackagePublication** interface for TRP (table read today; API tomorrow) |

---

## 4. Module / component catalog

| Component | Responsibilities |
|-----------|------------------|
| AuthHandoff | SL consume + local session |
| VersionService | Create/clone/close; RMS link |
| TestAreaService | Subject CRUD |
| HeaderService | Tree ordering |
| TestCaseService | Authoring + revision policy + RMS links |
| ScopeBundleService | Bundle + per-version JSON membership |
| RmsRequirementQuery | Picker lists / latest specs |
| MappingChecker | Compare mappings vs RMS for version |
| DeltaService | Version diffs |
| ExportExcelService | TRP / bundle workbooks → storage |
| AdminUserService | Users + SL link |
| PackageReadModel | Stable read API for TRP import & bundle resolution |

---

## 5. AuthN / AuthZ design

Same Online Tools consumer pattern as RMS:

- `access_token` + SL session lookup → clear payload → passcode + 60s TTL → `users_references.link_id` → local user  
- Heartbeat module name `trpms`  
- Logout/timeout → SL `message_code`  
- Feature gates by `user_type`; CSRF on mutations  

---

## 6. Domain model

```mermaid
erDiagram
  TRP_VERSION }o--|| RMS_SPEC_VERSION : links
  TRP_VERSION ||--o{ TEST_AREA : in_scope
  TEST_AREA ||--o{ HEADER : has
  HEADER ||--o{ TEST_CASE : contains
  TEST_CASE }o--o{ TRP_VERSION : membership
  TEST_CASE }o--o{ RMS_REQUIREMENT : maps
  SCOPE_BUNDLE ||--o{ SCOPE_BUNDLE_VERSION : has
  SCOPE_BUNDLE_VERSION }o--|| TRP_VERSION : for
  SCOPE_BUNDLE_VERSION ||--o{ TEST_CASE : selects
```

**Publication snapshot (logical):** For `ver_id=V`, published test cases = rows where `V ∈ versionMembership` at latest appropriate revision; subjects = in-scope set; bundles = ScopeBundleVersion for `V`.

---

## 7. API / interface contracts

### Authoring API (TRPMS UI/backend)

| Contract | Purpose |
|----------|---------|
| Auth handoff / session ping / logout | Security |
| Versions CRUD + clone | Catalog versions |
| Test areas / headers / test cases CRUD | Authoring |
| Scope bundles CRUD + membership replace | Bundles |
| `POST /tools/mapping-check` | Quality |
| `POST /tools/delta` | Diff |
| `POST /exports/trp` / `exports/scope-bundle` | Excel |
| Admin users | IAM local |

### Package API for TRP (logical; may start as DB views)

| Contract | Purpose |
|----------|---------|
| `GET /packages/versions` | List importable versions |
| `GET /packages/versions/{id}` | Manifest: subjects, rmsSpecId, status |
| `GET /packages/versions/{id}/test-cases` | Full TC payload for import |
| `GET /scope-bundles/{id}/versions/{verId}` | Membership JSON |
| `GET /packages/versions/{id}/rms-links` | Requirement projection for `tdg_requirement` sync |

---

## 8. UI information architecture

```text
TRP Overview (versions, delta entry, add version)
 ├─ Version Details
 └─ Version Summary → View TRP (by subject)
TRP Editor
 ├─ Test Areas → Subject authoring / view
 └─ Scope Bundles → edit / view
Tools: Delta, Req Mapping Checker, Excel export
Admin Tool
```

---

## 9. Integration design

| Integration | Design |
|-------------|--------|
| **RMS** | Read-only requirement catalog; do not mutate RMS from TRPMS |
| **TRP** | Import job + ongoing bundle reads; prefer Package API in rewrite |
| **SL** | Standard handoff |
| **Storage** | Temporary export objects with mediated download |
| **Email** | Not part of core authoring |

---

## 10. Cross-cutting

- Sessions: DB-backed store; idle timeout  
- Audit fields on entities  
- Config: SL url/passcode, cookie name, app version  
- CSRF + referer/host checks on mutating POSTs  
- Encoding helpers for comma-wrapped id lists (or replace with child tables in redesign while preserving external package contract)

---

## 11. Security design

- SL consume rules; no local password auth required  
- Role gates; admin endpoints server-enforced  
- Exports and admin limited to authenticated users  
- Secrets via environment  

---

## 12. Deployment & environments

Web app + DB (+ optional read replicas) + object storage + secrets + ingress. Co-location with RMS data store is a deployment choice, not a domain requirement—document the chosen integration mode per environment.

---

## 13. Migration notes from current PHP implementation

**Preserve behaviorally:**

- Open/Closed + clone membership/scope-bundle copy  
- Test case revision fork rules  
- Field-level scope encodings until Package API versions a breaking change  
- Scope bundle JSON shape subject → CSV of `subject_ref_id`  
- RMS picker/mapping checker outcomes  
- SL handoff  

**Coordinate with TRP:**

- Import must keep accepting published manifests  
- Dual-run: TRP reads old tables while new Package API is shadowed  

**Clean up:**

- Avoid writing execution tables (`test_results`, etc.) from TRPMS  
- Clarify shared vs separate DB in ops docs  

---

## 14. Suggested modern target stack options (optional)

API backend + SPA; relational catalog; document export worker; contract tests between TRPMS Package API and TRP importer.
