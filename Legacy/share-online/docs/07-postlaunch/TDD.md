# Post Launch — Technical Design Document (TDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Post Launch TDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-postlaunch\online-tools-postlaunch` |
| **Related SDD** | [SDD.md](./SDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Goals & constraints for redesign

**Goals**

- Preserve vendor-centric post-release issue tracking and dashboard productivity.
- Replace legacy multi-iframe/panel loading with a coherent SPA or modern server UI while keeping IA.
- Normalize device–issue associations away from opaque bit packing where possible (with migration).

**Constraints**

- Single Login handoff compatibility during transition.
- Issue history must remain reconstructable after migration.
- Internal-only deployment.

---

## 2. System context

```mermaid
flowchart LR
  User[User Browser]
  SL[Single Login]
  PL[Post Launch App]
  DB[(Post Launch Store)]
  SLDB[(SL Session Store)]
  Mail[Mail Gateway]

  User --> SL
  SL -->|access_token| PL
  PL --> SLDB
  PL --> DB
  PL --> Mail
  User --> PL
```

---

## 3. Logical architecture

| Layer | Responsibility |
|-------|----------------|
| **Shell** | Authenticated app shell with navigation regions: vendors/projects, issues workspace, admin |
| **API** | Issues, catalogs, users, settings, export |
| **Domain** | Issue aggregate, history policy, device association |
| **Integration** | SL handoff client, mail, spreadsheet exporter |
| **Persistence** | Relational store for issues and catalogs |

Legacy shape: `login.php` / `index.php` shell + `dashboard/` + `pages/*.php` panel endpoints + `includes/functions.php` domain helpers.

---

## 4. Module/component catalog

| Component | Responsibility | Legacy anchors |
|-----------|----------------|----------------|
| **Handoff/Login** | Token consume, local session | `includes/functions.php` single_login paths, `login.php`, `dashboard/modules/class.login.php` |
| **Dashboard shell** | Panel layout orchestration | `index.php`, `scripts/mocha-init.php`, `dashboard/` |
| **Vendors/Projects nav** | Tree + counts | `pages/vendors-view.php`, `pages/projects-list.php` |
| **Issues workspace** | List/filter/view | `pages/issues-view.php` |
| **Issue editor** | Add/modify | `pages/issues-add.php` |
| **Export** | Excel | `pages/task-export-excel.php` |
| **Admin users** | CRUD-ish | `pages/admin-users-*.php` |
| **Admin settings** | Config | `pages/admin-application-settings.php` |
| **Search** | Device/issue search | `pages/search.php`, `pages/filter.php` |
| **Catalogs** | Areas, techs, bands, etc. | helpers in `includes/functions.php` |

---

## 5. AuthN/AuthZ (Single Login token handoff)

1. Unauthenticated access → redirect to configured `single_login_url`.
2. Handoff receives `access_token` (+ shared session cookie), stashes token in session, completes login action.
3. Server validates token against SL `sessions.access_tokens` JSON and site passcode; enforces expiry; consumes token.
4. Loads local user; checks enabled; sets `U_LOGIN_METHOD = single_login`.
5. Periodic session activity update endpoint against SL tools module.
6. Authorization via group membership and module menu flags (including issue delete permission helper).

---

## 6. Domain model

```mermaid
erDiagram
  VENDOR ||--o{ PROJECT : owns
  PROJECT ||--o{ ISSUE_DEVICE : linked
  ISSUE ||--o{ ISSUE_DEVICE : links
  ISSUE ||--o{ ISSUE_HISTORY : has
  ISSUE }o--|| STATUS : state
  ISSUE }o--o| FUNCTIONAL_AREA : area
  USER ||--o{ ISSUE_HISTORY : writes
  GROUP ||--o{ USER : contains
```

**Issue** fields (logical): brief, detail, reportedBy, openedOn, closedOn, rootCauseOn, fixedOn, technology, band, carrier, priority, comments, activities, status, secondaryStatus, relatedTo, brands[], devices[].

**IssueDevice**: prefer explicit join in redesign; migrate from legacy **dual** representation (pipe-separated `devices` **and** bitmask `projects` / brand bits).

**Dual clients:** Main shell (panel IA) and Dashboard (tabbed Open/Monitor/Closed) share Issue APIs; Viewer group historically dashboard-oriented.

**status_2** and **related_to** are first-class fields on Issue, not free text.

---

## 7. API / interface contracts (logical)

| Resource | Operations |
|----------|------------|
| Auth | handoff, logout, session activity |
| Vendors | list with open-issue counts |
| Projects | list by vendor; search |
| Issues | list (vendor, project, status filters); get; create; update; delete |
| Issue history | list by issue |
| Catalogs | areas, technologies, bands, carriers, priorities, statuses, brands |
| Export | `POST /exports/issues` → file |
| Admin users | list/create/delete |
| Settings | get/update |
| Health | `/healthz` |

Panel-style HTML endpoints should become JSON APIs consumed by one shell.

---

## 8. UI information architecture

| Region | Content |
|--------|---------|
| **Left / side** | Vendors + “All” with counts; optional projects folder |
| **Main** | Issues table for current filter; actions Add / Export |
| **Editor** | Modal or route for create/edit with device multi-select |
| **Admin** | Users, settings panels |
| **Global** | User menu, logout to SL |

---

## 9. Integration design

- **SL**: same one-time token pattern as suite peers; centralize handoff library across tools in rewrite.
- **Export**: server-side spreadsheet generation streamed to client.
- **Mail**: optional event hooks (issue assigned/closed)—confirm product need.
- **CSRF**: double-submit or synchronized token for browser clients.

---

## 10. Cross-cutting concerns

- Validation library shared for issue forms
- Consistent date formats (legacy mixes `YYYY-MM-DD` and display formats—normalize)
- i18n language packs under `languages/`
- Disable direct deep-link abuse of internal pages via auth middleware (replace referer checks)

---

## 11. Security design

- Session fixation protections on handoff
- CSRF on POST
- Output encoding
- Strict validation allow-lists for ids and enums
- Admin operations audited
- Least-privilege DB accounts

---

## 12. Deployment & environments

- Containerized web service + DB
- Env: SL URL, site id/passcode secrets, DB credentials
- Session TTL ~7200s class with server store
- Separate non-prod SL site registration

---

## 13. Migration notes from current PHP

| Legacy | Action |
|--------|--------|
| Mocha/panel multi-document UI | Single-page shell |
| `devices` LIKE queries / bits | Join table + backfill script |
| `Disable_Direct_Access` referer checks | Session authz middleware |
| Duplicated catalog getters | Catalog service |
| Excel writer in `includes/excel` | Modern library |
| Dashboard nested under `/dashboard` with own config | Unify config module |

---

## 14. Optional modern stack suggestions (brief)

- SPA (React/Vue) + JSON API
- Shared suite Auth SDK for SL handoff
- PostgreSQL/MySQL with explicit joins
- Background export for large extracts
