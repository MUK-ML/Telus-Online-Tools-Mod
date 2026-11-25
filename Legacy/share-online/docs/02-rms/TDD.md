# Technical Design Document (TDD) — RMS

## Document control

| Field | Value |
|-------|-------|
| **Title** | RMS — Technical Design Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-rms\online-tools-rms\` |
| **Companion SDD** | `docs/02-rms/SDD.md` |

---

## 1. Goals & constraints for redesign

### Goals

- Preserve authoring semantics for subjects, hierarchical requirements, version Open/Closed, and revision-on-edit when closed history exists
- Preserve CM/Spec/Delta outputs consumed by labs and OEMs
- Keep Single Login handoff compatibility during migration
- Clarify RMS as **authoring-only** (no TRP execution leftover surface)

### Constraints

- Downstream TRPMS stores RMS requirement ids in mappings — id stability matters
- Export filenames/folder conventions (Module/Integration/Standalone) may be depended on operationally
- SL consumer protocol: 60s TTL, single-use, passcode, `users_references`

---

## 2. System context diagram

```mermaid
flowchart LR
  SL[Single Login]
  User[Author Browser]
  RMS[RMS Application]
  DB[(RMS Data Store)]
  Store[(Object Storage)]
  AV[Virus Scanner]
  TRPMS[TRPMS Authoring]
  TRP[TRP Execution]

  SL -->|access_token| User
  User --> RMS
  RMS --> DB
  RMS --> Store
  RMS --> AV
  TRPMS -.->|reads requirement ids| DB
  TRP -.->|shows requirements| DB
```

---

## 3. Logical architecture

| Layer | Components |
|-------|------------|
| **UI shell** | Authenticated SPA-style shell; hash or client routes load authoring views |
| **Application services** | Versions, Subjects, Requirements, ExternalReqs, Diagrams, Export, Delta, Admin, AuthHandoff |
| **Domain** | Revision policy, membership lists, brand/category filters |
| **Infrastructure** | DB, object storage, AV, session store, config |

Remove unused legacy “TRP execution” table coupling from the active architecture.

---

## 4. Module / component catalog

| Component | Responsibility |
|-----------|----------------|
| **AuthHandoffController** | Consume SL token; create local session |
| **SessionGuard** | Idle timeout, fingerprint, keepalive, logout→SL |
| **VersionService** | CRUD versions, clone membership, status transitions |
| **SubjectService** | Catalog + general info |
| **HeaderService** | Tree headers ordering |
| **RequirementService** | CRUD + revision policy + bullet ordering |
| **ExternalRequirementService** | CRUD + linkage |
| **DiagramService** | Metadata + storage object lifecycle |
| **ExportCmService** | Excel CM (+ package zip) |
| **ExportSpecService** | PDF Spec (+ package zip) |
| **DeltaService** | Compare two versions |
| **AdminUserService** | Local users + SL link |
| **ObjectStorageGateway** | Upload/download/delete/signed access |
| **VirusScanGateway** | Scan before persist |

---

## 5. AuthN / AuthZ design

### Handoff (consumer)

1. Require `access_token` (+ shared SL session id as configured).  
2. Read SL session launch JSON; **clear immediately**.  
3. Validate token equality, passcode, `time_created+60`.  
4. Resolve `users_references` → local user; require active status.  
5. Establish local session; record `login_method=single_login`, SL session/site ids.  
6. Heartbeat SL activity with module `rms`.

### AuthZ

- Gate features by `user_type` (see SDD matrix).  
- All mutations require authenticated session + CSRF.  
- Object downloads require session.

No local password login in current product — redesign should keep SL-only unless explicitly expanded.

---

## 6. Domain model

```mermaid
erDiagram
  SPEC_VERSION ||--o{ SUBJECT : includes
  SUBJECT ||--o{ HEADER : has
  HEADER ||--o{ HEADER : parent
  HEADER ||--o{ REQUIREMENT : contains
  SUBJECT ||--o{ REQUIREMENT : owns
  SUBJECT ||--o{ EXTERNAL_REQ : owns
  SUBJECT ||--o{ DIAGRAM : owns
  REQUIREMENT }o--o{ EXTERNAL_REQ : links
  REQUIREMENT }o--o{ DIAGRAM : links
  REQUIREMENT }o--o{ SPEC_VERSION : membership
  USER ||--o{ SPEC_VERSION : audits
```

**Revision invariant:** For a stable `(subjectId, subjectRefId)` chain, at most one row holds a given Open version membership after an edit; Closed memberships remain on the historical row that applied at close time.

---

## 7. API / interface contracts (logical)

| Contract | Purpose |
|----------|---------|
| `POST /auth/sl-handoff?access_token` | Establish session |
| `GET /versions` | List Open/Closed |
| `POST /versions` | Create (clone optional) |
| `PATCH /versions/{id}` | Update details/status/subjects |
| `GET /subjects` | Catalog |
| `POST /subjects` / `PATCH /subjects/{id}` | Create/update general info |
| `CRUD /subjects/{id}/headers` | Header tree |
| `CRUD /subjects/{id}/requirements` | Technical requirements |
| `CRUD /subjects/{id}/external-requirements` | External |
| `CRUD /subjects/{id}/diagrams` + `POST upload` | Visual aids |
| `GET /versions/{id}/subjects/{sid}/view` | Read model |
| `POST /exports/cm` / `POST /exports/spec` | Generate artifacts |
| `POST /exports/packages` | Multi brand/category zip |
| `POST /delta` | Compare versions |
| `Admin user CRUD` | Users |
| `GET /session/ping` / `POST /logout` | Keepalive / SL return |

Commands must implement revision policy server-side (never trust client alone).

---

## 8. UI information architecture

```text
Shell (header, user, version footer)
├─ Requirement Overview (versions)
│   ├─ Version Details / Edit
│   └─ Version Summary → View Requirements / Generate package
├─ Requirement Editor (subject catalog)
│   └─ Subject Authoring tabs: Technical | External | Visual Aids | General Info
├─ Delta Generator
└─ Admin Tool (users, app version)
```

---

## 9. Integration design

| Integration | Design |
|-------------|--------|
| **SSO/SL** | Standard Online Tools consumer protocol |
| **Object storage** | Keys under diagrams/ and exports/; app mediates download |
| **Virus scan** | Synchronous gate on upload; fail closed on infection; configurable enable |
| **Cross-app data** | Prefer publishing a read API for requirements; until then shared store is acceptable if documented |

---

## 10. Cross-cutting

| Concern | Approach |
|---------|----------|
| Sessions | Shared session store for multi-instance; idle ~60m; absolute TTL configurable |
| Audit | created/modified by on entities |
| Config | `single_login_*`, cookie name, filescanner, app version |
| Mail | Not required for core RMS flows today |
| Upload | Type/size validation → AV → storage → DB metadata |

---

## 11. Security design

- SL token single-use + TTL + passcode  
- CSRF + secure headers  
- Session fingerprint  
- Authorize storage object access  
- Least privilege by user_type  
- No secrets in client bundles  

---

## 12. Deployment & environments

Conceptual: web app tier, relational DB, object storage bucket, virus scanner service, secrets (DB, SL passcode, bucket credentials), ingress TLS. Health probe for orchestration.

---

## 13. Migration notes from current PHP implementation

**Preserve:**

- Open/Closed semantics and Draft vs Launch labeling  
- Revision-on-edit when closed memberships exist  
- Clone-from-version membership append behavior  
- Brand/category filtering and exclude flags  
- CM/Spec content structure at a business level  
- Delta categories; skip references  
- SL handoff + message_code logout/timeout  
- User types and UI capability gates  

**Drop / avoid carrying forward:**

- Dead TRP execution table constants in RMS runtime  
- Local uploads directory as source of truth (storage is cloud)  
- OEM remnants if schema already dropped  

**Migrate data:** `rms_*` entities, users, configuration, diagram objects.

---

## 14. Suggested modern target stack options (optional)

- Web: any component framework + API backend  
- PDF/Excel: dedicated document libraries or report service  
- Storage: S3-compatible / GCS  
- Jobs: background workers for large package exports  

Normative behavior is in SDD + §§5–7, not the stack choice.
