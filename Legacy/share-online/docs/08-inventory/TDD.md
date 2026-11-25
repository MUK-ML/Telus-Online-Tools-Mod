# Inventory — Technical Design Document (TDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Inventory TDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-inventory\online-tools-inventory` |
| **Related SDD** | [SDD.md](./SDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Goals & constraints for redesign

**Goals**

- Unify public + admin on one domain API with two UX skins (or role-adaptive UI).
- Encode status transition state machine explicitly.
- Improve overdue/notification reliability via scheduled jobs.

**Constraints**

- Preserve asset numbers and historical sign-out records.
- SL handoff for both entry points.
- Special inventory entitlement model must migrate intact.

---

## 2. System context

```mermaid
flowchart TB
  SL[Single Login]
  Pub[Public Inventory UI]
  Adm[Admin Inventory UI]
  API[Inventory Application Service]
  DB[(Inventory Store)]
  Mail[Mail Gateway]
  SLDB[(SL Sessions)]

  SL -->|handoff| Pub
  SL -->|handoff| Adm
  Pub --> API
  Adm --> API
  API --> DB
  API --> Mail
  API --> SLDB
```

---

## 3. Logical architecture

| Layer | Notes |
|-------|-------|
| **Public BFF/UI** | Requests, my inventory, special inventory, home alerts |
| **Admin BFF/UI** | Assets, models, vendors, requests queue, overdue, users |
| **Domain services** | AssetLifecycle, RequestFulfillment, SpecialInventory, Catalog, Overdue |
| **Jobs** | Overdue digest mailer |
| **Platform** | Auth handoff, users/groups, config, audit |

Legacy layout: root modules (`modules/class.inventory|requests|special|login|index.php`) + `admin/modules/*` + shared `application.functions.php`.

---

## 4. Module/component catalog

| Component | Public | Admin | Legacy |
|-----------|--------|-------|--------|
| Login/Handoff | ✓ | ✓ | `class.login.php` (both trees) |
| Home / Index | overdue widget | dashboard-ish index | `class.index.php` |
| My Inventory | ✓ | — | `class.inventory.php` |
| Requests | create/list | process/fulfill | `class.requests.php` |
| Special Inventory | member UX | CRUD pools | `class.special.php` / `class.special_inventory.php` |
| Assets | — | full lifecycle | `admin/.../class.assets.php` |
| Models / Vendors | — | ✓ | `class.models.php`, `class.vendors.php` |
| Overdue | — | ✓ | `class.overdue.php` |
| Export | — | ✓ | `class.export.php` + extensions |
| Users | — | ✓ | `class.users.php` |
| Administration | — | version/settings | `class.administration.php` |

---

## 5. AuthN/AuthZ (Single Login token handoff)

1. **Public:** Redirect to SL when anonymous; validate `access_token` against SL session + site passcode (~60s); consume once; map via SL `users_references`; enforce `enabled`.
2. **Admin:** Does **not** re-run SL handoff. Requires live **public** session cookie/row, then `groups.admin_access` (and user enabled); creates separate admin session target.
3. Authorize admin modules via `groups_modules`; show Admin Panel link when `users.admin_access=1`.
4. Special inventory: entitlement via `users_references` (inventory ref type → special inventory id).

---

## 6. Domain model

```mermaid
stateDiagram-v2
  [*] --> InStorage: create
  InStorage --> SignedOut: sign_out / fulfill_request
  SignedOut --> InStorage: return
  SignedOut --> Transferred: transfer
  Transferred --> SignedOut: accept_transfer
  InStorage --> ReturnedToVendor: return_to_vendor
  InStorage --> Defective: mark_defective
  SignedOut --> Defective: mark_defective
  Defective --> Disposed: dispose
  InStorage --> Missing: mark_missing
  SignedOut --> Missing: mark_missing
```

```mermaid
erDiagram
  VENDOR ||--o{ MODEL : supplies
  MODEL ||--o{ ASSET : instantiates
  USER ||--o{ ASSET : holds
  USER ||--o{ REQUEST : places
  MODEL ||--o{ REQUEST : requests
  SPECIAL_INVENTORY ||--o{ ASSET : groups
  USER ||--o{ USER_REFERENCE : entitled
  SPECIAL_INVENTORY ||--o{ USER_REFERENCE : grants
  ASSET ||--o{ SIGNOUT_HISTORY : records
```

---

## 7. API / interface contracts (logical)

| Area | Examples |
|------|----------|
| Auth | handoff, logout |
| Me | `GET /me/assets`, `GET /me/overdue`, `GET /me/requests` |
| Requests | create; admin list IN PROCESS; fulfill `{requestId, assetIds[]}` |
| Assets | search; get; create; transition commands: `sign-out`, `return`, `extend`, `transfer`, `dispose`, `vendor-return`, `ownership` |
| Catalogs | vendors, models, tech, types, carriers, releases, statuses |
| Special | list entitled; admin CRUD; membership |
| Overdue | list; `POST /overdue/notify` |
| Export | assets CSV |
| Users | admin CRUD |
| Health | `/healthz` |

Command-style transitions beat free-form status PATCH to enforce BR rules.

---

## 8. UI information architecture

### Public

- Home (overdue alert)
- My Inventory
- Requests (list + new)
- Special Inventory
- Account / logout

### Admin

- Assets (search, add, row actions: sign-out, edit, …)
- Models, Vendors
- Requests queue
- Overdue
- Special Inventory admin
- Users
- Export
- Administration/version

---

## 9. Integration design

- SL handoff shared library
- Mail templates: assets overdue list; returns list
- Optional object storage for attachments
- Idempotent fulfill: do not double-sign-out assets

---

## 10. Cross-cutting concerns

- Optimistic concurrency on asset row version
- Search/filter persistence in user preferences
- CSV export streaming
- Dictionary/i18n (`languages/`)
- Soft delete consistency in all queries (`deleted=0`)

---

## 11. Security design

- Separate admin authorization gate
- CSRF; validation allow-lists for status enums
- Prevent horizontal privilege escalation on “my assets” queries (force user_id = session)
- Audit admin lifecycle commands

---

## 12. Deployment & environments

- One service with route prefixes `/inventory` and `/inventory/admin` (or two apps, one API)
- DB-backed sessions TTL ~7200s
- Scheduled job for overdue digests
- Env secrets for SL passcode and SMTP

---

## 13. Migration notes from current PHP

| Legacy | Note |
|--------|------|
| Dual code trees `modules/` vs `admin/modules/` | Merge domain; keep UX separation |
| Status as free string | Enumerate + migrate unknown values |
| `app_assets_data` mega-join | Read models / projections |
| Request fulfillment embedded SQL | Domain service + transaction |
| Email HTML templates in admin templates | Notification service |
| `users_references` for special inventory | Keep semantics; document related_type |

---

## 14. Optional modern stack suggestions (brief)

- Modular monolith API + React admin/public portals
- State machine library for asset transitions
- Cron/queue worker for mail
- Barcode scanning PWA enhancement later
