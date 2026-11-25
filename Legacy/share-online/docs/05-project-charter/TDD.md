# Technical Design Document (TDD) — Project Charter

## Document control

| Field | Value |
|-------|-------|
| **Title** | Project Charter — Technical Design Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-project-charter\online-tools-project-charter\` |
| **Companion SDD** | `docs/05-project-charter/SDD.md` |

---

## 1. Goals & constraints for redesign

### Goals

- Preserve charter lifecycle, workflow, verification/audit, WO, attachments, search/export, and SL handoff
- Keep data-driven tabs/items so business can evolve fields without code-only changes
- Clarify boundaries with TRP, As-Built, and SL
- Improve security (API auth, attachment access) without breaking operators

### Constraints

- Large existing `projects` / `projects_items` histories — migration-sensitive
- Group/user preference JSON shapes are effectively an ACL DSL embedded in data
- Attachment object key prefixes encode `projectId-itemId`
- Mail and AV are operational dependencies

---

## 2. System context diagram

```mermaid
flowchart LR
  SL[Single Login]
  User[PC User]
  PC[Project Charter App]
  PCDB[(PC Data Store)]
  Store[(Object Storage)]
  AV[Virus Scanner]
  Mail[Mail Worker / SES]
  TRPDB[(TRP Store)]
  AB[(As-Built Store)]
  API[API Clients]

  SL -->|access_token| User --> PC
  PC --> PCDB
  PC --> Store
  PC --> AV
  PC --> Mail
  PC --> TRPDB
  PC --> AB
  API -->|API key + session| PC
```

---

## 3. Logical architecture

| Layer | Responsibility |
|-------|----------------|
| **Web UI** | Project list, charter editor, schedule/WO, search, parsers, As-Built, admin |
| **Application services** | Project, CharterItems, Workflow, Verification, Audit, Schedule/WO, Export, Parser, Access, Auth, Mail |
| **Domain** | Preference ACL evaluator, bitmask visibility, workflow transitions, WO state machine |
| **Integration** | SL, storage, AV, SES, TRP, As-Built |
| **API facade** | Versioned REST for master data |
| **Workers** | Mail sender; optional async export |

Public vs admin entrypoints remain separated (different session namespaces conceptually).

---

## 4. Module / component catalog

| Component | Responsibility |
|-----------|----------------|
| AuthHandoffModule | SL consume; session bootstrap; logout |
| ProjectListService | Filter + visibility |
| ProjectCreateService | New charter + stakeholders + initial items |
| CharterEditorService | Load tabs/items; save draft/submit; clone/import/close/access |
| ItemSchemaService | Categories/items filtered by tier/platform |
| WorkflowService | Compute next stage; notify flags |
| VerificationService | Item/model verification |
| AuditService | Audit RW/RO |
| ScheduleWoService | Schedule fields; request/approve WO; invoices |
| AttachmentService | Upload/replace/download/delete with AV |
| ParserService | Anritsu analyzers |
| SearchService | Project data / TA-TIP / logs |
| ExportService | Excel/PDF/CSV/JSON exporters |
| AsBuiltFacade | Cross-store UI/commands |
| AdminServices | Users, vendors, project ACL, config |
| PreferenceAcl | Evaluate group/user JSON preferences |
| MailQueue | Enqueue + worker send |

---

## 5. AuthN / AuthZ design

### AuthN (SL consumer)

1. `module=login&do=single_login&access_token=…` with SL session cookie.  
2. Read SL `sessions.access_tokens` JSON; **clear immediately**.  
3. Validate token, passcode, `time_created+60`.  
4. `users_references` → PC `users.user_id`; require enabled.  
5. Set session: userId, groupId, fullName, `login_method=single_login`, SL session/site ids.  
6. Idle timeout → SL logout with `message_code=timeout`.  

Interactive local password login remains out of product path.

### AuthZ

```text
canOpenPc = user.preferences.access.pc
canOpenProject(p) =
  group.projects.show_all
  OR user in stakeholders(p) OR users_projects(p) OR owner(p)
  OR accessible via parent/release family rules
canEditTab(tab) = tabs[tab] allows RW and workflow/visibility allow
canApproveWo = user.preferences.access.wo (and manager rules)
admin = user.admin_access
```

REST: `X-API-KEY` must match config; also require authenticated session subject.

---

## 6. Domain model

```mermaid
erDiagram
  GROUP ||--o{ USER : has
  USER ||--o{ PROJECT : owns
  PROJECT ||--o{ PROJECT_ITEM : contains
  CATEGORY ||--o{ CATEGORY_ITEM : defines
  CATEGORY_ITEM ||--o{ PROJECT_ITEM : instantiates
  PROJECT ||--o{ HISTORY : tracks
  PROJECT ||--o{ AUDIT : audits
  PROJECT ||--o{ SCHEDULE_ITEM : schedules
  PROJECT ||--o{ STAKEHOLDER : names
  PROJECT ||--o{ ATTACHMENT : files
  WORKFLOW ||--o{ PROJECT : stage
```

**Item value model:** Logical field values live in structured document per ProjectItem; redesign may normalize but must preserve history semantics.

---

## 7. API / interface contracts (logical)

| Contract | Purpose |
|----------|---------|
| `Auth.SingleLoginHandoff` | Session create |
| `Auth.LogoutToSl` | End session |
| `Projects.List/Create/Get` | Portfolio |
| `Charter.SaveDraft / Submit` | Persist + workflow |
| `Charter.Close / Clone / Import / Access` | Lifecycle |
| `Charter.Verify / Audit` | Quality |
| `Schedule.Update / RequestWo / ApproveWo` | WO |
| `Attachments.Upload/Get/Delete` | Files |
| `Parsers.Run*` | Log analysis |
| `Search.*` | Queries |
| `Exports.*` | Documents |
| `Admin.*` | Users/vendors/config/ACL |
| `WS.*` | Master data REST |

Events (optional redesign): `CharterSubmitted`, `WorkflowAdvanced`, `WoRequested`, `WoApproved`, `CharterClosed` → mail/notifications.

---

## 8. UI information architecture

```text
Project Charter
├─ Project List
├─ New Project
├─ Charter Editor (tabs + actions: save, submit, clone, import, access, verify, audit, close)
├─ Schedule Edit / Overview
├─ WO Management
├─ Search (Project Data | TA/TIP | Logs)
├─ Log Analyzer
├─ As-Built Database
├─ Account
└─ Admin Panel (Users, Vendors, Project access, Config)
```

---

## 9. Integration design

| Integration | Design |
|-------------|--------|
| **SL** | Standard handoff; optional tools login_validation for WS |
| **Object storage** | Keys `uploads/charters/{projectId}-{itemId}-{name}`; app-mediated access |
| **AV** | Sync scan; config toggle + alt URL |
| **Email** | Insert queue row; worker pulls and sends via SES SMTP |
| **TRP** | Read scope/price; deep links via configured external URLs |
| **As-Built** | Separate store; link `asbuilt_project_id` |
| **Google** | Optional account link |

---

## 10. Cross-cutting

| Concern | Approach |
|---------|----------|
| Sessions | Named app session; DB-backed store; TTL; fingerprint |
| Audit | history_projects_items + projects_items_audit |
| Config | Key/value including SL, scanner, mail, WO, Google, API key |
| Mail queue | status queued/sent/failed |
| Upload | CSRF + access + type/size + AV + storage |
| ACL | Preference JSON evaluator centralized |

---

## 11. Security design

- SL single-use tokens; passcode; TTL  
- CSRF on mutating form/API browser calls  
- Attachment authorization always re-checked server-side  
- API key not sufficient alone without session (current behavior) — consider service accounts in rewrite  
- Secrets in secret manager (DB, SES, bucket, API keys, SL passcode)  
- Security headers; admin/public session isolation  

---

## 12. Deployment & environments

```mermaid
flowchart TB
  Ingress[Ingress TLS]
  Web[PC Web / API]
  Worker[Mail Worker]
  DB[(PC DB)]
  Ext[(TRP / As-Built / SL DBs or APIs)]
  Bucket[Object Storage]
  Secrets[Secret Manager]

  Ingress --> Web
  Web --> DB
  Web --> Ext
  Web --> Bucket
  Worker --> DB
  Web --> Secrets
```

Conceptual envs: local Docker, non-prod, prod. Health checks for web; worker separate process.

---

## 13. Migration notes from current PHP implementation

**Preserve behaviorally:**

- SL handoff and timeout/logout codes  
- Preference-based ACL semantics  
- Workflow advance-to-8 and close locking  
- Item JSON value + history behavior (or emulated)  
- WO state machine and field locking  
- Attachment prefix replace semantics  
- Export types used by business  
- Parser outputs feeding charter/search  

**Migrate carefully:**

- `groups.preferences` / `users.preferences` documents  
- All projects/items/history/audit/schedule/mail/config  
- GCS objects and key mapping  
- Cross-DB ids (asbuilt_project_id, TRP references)  

**Improve:**

- Explicit workflow state machine  
- Stronger API authentication  
- Reduce god-functions domain layer into modules  
- Formal events for notifications  

---

## 14. Suggested modern target stack options (optional)

- Modular monolith or services for Charter, Schedule/WO, Files, Search  
- SPA + API  
- Relational DB + object storage + queue worker  
- Contract tests for preference ACL and workflow transitions  

Stack is optional; SDD rules and §§5–7 contracts are normative for rewrite parity.
