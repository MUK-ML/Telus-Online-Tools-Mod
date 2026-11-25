# Issue Tracker — Technical Design Document (TDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Issue Tracker TDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-issue-tracker\online-tools-issue-tracker` |
| **Related SDD** | [SDD.md](./SDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Goals & constraints for redesign

**Goals**

- Preserve business capabilities in the SDD (issues, projects, TIP, reports, mobile, admin).
- Decouple presentation from a server-rendered PHP monolith.
- Keep AuthN dependent on Single Login (or successor) handoff semantics.
- Make field layouts and permissions configuration-driven.

**Constraints**

- Must remain internal-only; no anonymous issue filing.
- TIP Excel remains a contractual/process artifact until product retires it.
- Migration must map existing issue IDs and project memberships without loss.
- Stack choice is open; this TDD stays logical.

---

## 2. System context

```mermaid
flowchart LR
  User[User Browser / Mobile]
  SL[Single Login]
  IT[Issue Tracker App]
  Mail[Mail Gateway]
  Store[File / Object Storage]
  DB[(Issue Tracker Data Store)]
  SLDB[(Single Login Session Store)]

  User --> SL
  SL -->|access_token + session cookie| IT
  IT -->|validate/consume token| SLDB
  IT --> DB
  IT --> Store
  IT --> Mail
  User --> IT
```

---

## 3. Logical architecture

| Layer | Responsibility |
|-------|----------------|
| **Edge** | TLS termination, routing `/issue-tracker` (or successor path), health probes |
| **Web / API** | Session gate, CSRF, AuthZ middleware, REST/GraphQL or BFF for SPA |
| **Application services** | Issues, Projects, TIP, Reports, Import/Export, Notifications, Admin |
| **Domain** | Issue aggregate, locking policy, field schema engine, TIP composer |
| **Infrastructure** | Persistence, blob storage, mail, job queue for heavy exports |
| **Clients** | Desktop web UI; Mobile web (responsive or dedicated routes) |

Legacy PHP mapping (informative): front controller `index.php` → `modules/class.*.php` (issues, projects, tip, reports, users, groups, administration, import, export, notifications, attachments, login) + `mobile/`.

---

## 4. Module/component catalog

| Component | Responsibility | Legacy anchors |
|-----------|----------------|----------------|
| **Login/Handoff** | Token validation, local session bootstrap | `modules/class.login.php` |
| **Issues** | CRUD, lock, history, filters, prev/next | `modules/class.issues.php` |
| **Projects** | Project CRUD, members, phases, TIP meta | `modules/class.projects.php` |
| **TIP** | Excel package composition | `modules/class.tip.php` |
| **Reports** | Callback-driven report runners + charts | `modules/class.reports.php`, `graphs/` |
| **Users / Groups** | Directory & ACL bits | `class.users.php`, `class.groups.php` |
| **Administration** | Reference data, config, sessions, audit, TIP admin | `class.administration.php` |
| **Import / Export** | Spreadsheet IO | `class.import.php`, `class.export.php` |
| **Attachments** | Upload/download | `class.attachments.php` |
| **Notifications** | Mail composition | `class.notifications.php`, `mailer/` |
| **Mobile** | Mobile templates/modules | `mobile/` |
| **Jobs** | Background tasks | `jobs/` |

---

## 5. AuthN/AuthZ (Single Login token handoff)

### AuthN sequence

1. User opens tool URL without session → redirect to Single Login with site id context.
2. After SL authentication, browser hits tool with `do=single_login` (or equivalent) and `access_token`.
3. Tool reads shared session id cookie; loads SL session row; parses `access_tokens` JSON (`site_id`, `passcode`, expiry).
4. Compares configured site passcode; verifies token match and freshness (~1 minute class TTL).
5. Clears/consumes token in SL session store (one-time).
6. Resolves local user (by SL user id / email mapping); checks enabled; creates local session (`U_LOGIN_METHOD = single_login`).
7. Subsequent requests authorize via local session + group/project checks.

### AuthZ

- **Module ACL**: group bitmask ∩ module access flags.
- **Project ACL**: membership in `projects_users` (and/or group-project maps).
- **Field ACL**: which fields appear by group field layout + user profile (Standard vs TIP).
- **Admin**: elevated group (historically group id 1 style) bypasses some masks—rewrite should use explicit roles.

---

## 6. Domain model

```mermaid
erDiagram
  USER ||--o{ PROJECT_MEMBERSHIP : has
  PROJECT ||--o{ PROJECT_MEMBERSHIP : includes
  PROJECT ||--o{ ISSUE : contains
  PROJECT ||--o{ PHASE : defines
  GROUP ||--o{ USER : assigns
  GROUP ||--o{ FIELD_LAYOUT : configures
  ISSUE ||--o{ ISSUE_HISTORY : audits
  ISSUE ||--o{ ATTACHMENT : has
  ISSUE }o--|| STATUS : uses
  ISSUE }o--o| USER : locked_by
  PROJECT ||--o| TIP_METADATA : has
  REPORT_DEF ||--o{ REPORT_RUN : executes
```

**Issue aggregate** includes scalar fields, multi-value brand/technology associations, lock state, and soft-delete/closed markers.

**Field schema engine** treats field definitions as metadata (type: text, select, textarea, date, checkbox, read-only) grouped into tabs/categories.

---

## 7. API / interface contracts (logical)

> Resource-oriented; transport/format open.

| Area | Operations |
|------|------------|
| **Auth** | `POST /auth/handoff` {access_token} → session; `POST /auth/logout` |
| **Issues** | `GET /issues?project&filters`; `POST /issues`; `GET/PATCH /issues/{id}`; `POST /issues/{id}/lock|unlock`; `GET /issues/{id}/history` |
| **Projects** | CRUD; `PUT /projects/{id}/members`; phases CRUD |
| **TIP** | `POST /projects/{id}/tip/generate` → job or file URL; TIP config GET/PUT |
| **Reports** | `GET /reports`; `POST /reports/{key}/run` {params} → table/chart payload |
| **Admin** | users, groups, modules, reference catalogs, configuration, audit search |
| **Attachments** | upload/download with authz |
| **Import/Export** | upload job; export download |
| **Mobile** | same APIs with mobile-optimized field subsets |
| **Health** | `GET /healthz` |

Error model: 401 unauthenticated, 403 forbidden, 409 lock conflict, 422 validation.

---

## 8. UI information architecture

| Area | Screens |
|------|---------|
| **Home / Index** | Project selector, issue list, filters, column customization, legend |
| **Issue form** | Multi-tab dynamic form; prev/next; lock banner |
| **Projects** | List, form, members, phases, TIP meta |
| **TIP** | Generation wizard; admin TIP lists |
| **Reports** | Report picker; results tables/graphs |
| **Import/Export** | Wizards |
| **Admin** | Users, groups, modules, reference tables, config, sessions, audit |
| **Mobile** | Compact list → detail → edit |
| **Login** | No local login page in steady state (redirect to SL) |

---

## 9. Integration design

- **Single Login**: server-side validation against SL session store; never trust client-only token claims without store check.
- **Mail**: queue notification events; templates for issue create/update and admin alerts.
- **Storage**: abstract blob interface for attachments and generated TIP files.
- **Charts**: server-generated or client-rendered from report payloads (legacy Chart Director optional to replace).
- **Cross-DB TRP**: isolate behind an optional Anti-Corruption Layer; default off unless product confirms.

---

## 10. Cross-cutting concerns

- Structured logging with user/project/issue correlation ids
- Feature flags for TIP profile and report callbacks
- i18n dictionary pattern (EN primary)
- Pagination and saved filters per user preferences JSON
- Background jobs for import and large TIP generation
- Idempotent handoff consumption

---

## 11. Security design

- TLS everywhere; secure session cookies (`HttpOnly`, `Secure`, `SameSite`)
- CSRF tokens on cookie-authenticated mutating calls
- Parameterized persistence; strict allow-lists for dynamic sort columns
- Attachment malware scanning (recommended addition)
- Privilege separation between app DB credentials and SL DB read credentials
- No secrets in client bundles; passcodes server-side only
- Rate-limit handoff and export endpoints

---

## 12. Deployment & environments

| Concern | Guidance |
|---------|----------|
| Environments | Dev / Non-prod / Prod with distinct SL site registrations and passcodes |
| Config | Env for secrets & DB; DB-backed for business configuration keys |
| Health | Liveness `/healthz`; readiness includes DB connectivity |
| Sessions | Server-side store with TTL (legacy ~7200s class) |
| Jobs | Worker process for mail/export |
| Containers | Stateless app instances behind load balancer; sticky sessions not required if session store shared |

---

## 13. Migration notes from current PHP

| Legacy | Migration note |
|--------|----------------|
| `modules/class.*.php` front-controller | Split into API services + SPA/mobile clients |
| Bitmask `groups.modules` | Export capability matrix; map to RBAC roles/permissions |
| Dynamic HTML field builders | Persist field schema as JSON/metadata API |
| `class.tip.php` PhpSpreadsheet | Reimplement TIP composer against golden sample workbooks; golden-file tests |
| Issue locking columns | Preserve semantics; consider lease tokens in API |
| Triple DB (app + SL + TRP) | Keep SL until OIDC; isolate TRP behind ACL/port |
| `mobile/` parallel templates | Consolidate to responsive UI or dedicated mobile routes on same API |
| Soft status filters hardcoded ID lists | Externalize status categories (open/waived/fixed/deleted) |
| Priority matrices in PHP functions | Domain pure functions + golden tests |
| Chart Director / FPDF / PHPExcel | Replace with modern chart/PDF/Excel libraries |
| GCS + ClamAV on upload | Preserve scan-before-store contract |

Data migration: export users, groups, projects, memberships, issues, history, attachments, field layouts, TIP export docs, configuration.

---

## 14. Optional modern stack suggestions (brief)

- **API**: JVM/Kotlin, .NET, Node, or Python service with OpenAPI
- **UI**: React/Vue/Svelte SPA + responsive mobile
- **Jobs**: queue worker (SQS/Rabbit/Redis)
- **Files**: S3-compatible object storage
- **Auth**: keep SL handoff initially; evolve to OIDC with audience per tool
- **Search**: optional OpenSearch for issue full-text later

These are suggestions only; the logical design above does not require them.
