# Chamber Booking — Technical Design Document (TDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Chamber TDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-chamber\online-tools-chamber` |
| **Related SDD** | [SDD.md](./SDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Goals & constraints for redesign

**Goals**

- Preserve schedule UX, conflict safety, and tentative approval workflow.
- Make concurrency-safe booking the core domain invariant.
- Separate interactive UI from mail delivery.

**Constraints**

- Migrate booking history.
- Keep SL handoff.
- Maintain configurable daily hour window.

---

## 2. System context

```mermaid
flowchart LR
  User[Lab User / Admin]
  SL[Single Login]
  CH[Chamber App]
  DB[(Chamber Store)]
  SLDB[(SL Sessions)]
  MailJob[Mail Worker]
  SMTP[SMTP]

  User --> SL --> CH
  CH --> DB
  CH --> SLDB
  CH -->|enqueue events| MailJob --> SMTP
```

---

## 3. Logical architecture

| Layer | Responsibility |
|-------|----------------|
| Schedule UI | Grid rendering, date navigation, booking modals |
| Booking API | request, update, cancel, admin tentative batch |
| Conflict engine | Overlap queries under transactional lock |
| Admin system | Bookings list/forms, users/groups, config |
| Notification | Template + async send |

Legacy: `modules/class.index.php` (schedule + booking actions), `modules/class.system.php` (bookings admin), `class.users.php`, `class.login.php`, `application.functions.php`, `mailer/chamber_mailer.php`.

---

## 4. Module/component catalog

| Component | Responsibility | Legacy anchors |
|-----------|----------------|----------------|
| Schedule/Index | getDateSchedule, request/update/cancel, admin tentative | `class.index.php` |
| System bookings | list/filter/form/save | `class.system.php` Bookings* |
| Users/Groups | directory + prefs | `class.users.php` |
| Login | SL handoff | `class.login.php` |
| Report/Export | optional extracts | `class.report.php`, `export/` |
| Mailer | outbound email | `mailer/chamber_mailer.php` |
| Helpers | conflict, schedule HTML, badges, history | `application.functions.php` |

---

## 5. AuthN/AuthZ (Single Login token handoff)

1. Anonymous → SL redirect.
2. Handoff validates one-time `access_token` against SL session + site passcode.
3. Local session established.
4. Authorization:
   - Mutate own bookings if owner
   - Tentative admin actions require booking-admin capability
   - `view_all_bookings` group preference expands list visibility
   - `booking_restriction_1w` enforced in request validation

---

## 6. Domain model

```mermaid
stateDiagram-v2
  [*] --> Tentative: request(requires_approval)
  [*] --> Confirmed: request(auto_approve)
  Tentative --> Confirmed: admin_approve
  Tentative --> Reject: admin_reject
  Tentative --> Tentative: admin_modify
  Confirmed --> CancelPending: cancel_request
  Confirmed --> Cancelled: cancel
  CancelPending --> Cancelled: finalize
```

```mermaid
erDiagram
  USER ||--o{ BOOKING : books
  BOOKING ||--o{ BOOKING_HISTORY : versions
  GROUP ||--o{ USER : contains
```

**Booking** invariant: for a given `(chamber, date)`, no two non-terminal bookings may have overlapping hour intervals (exclude cancel-like / `reject`).

**Chamber** is a **catalog constant** (1–6, label “Bloor East RAN” for 6), not an entity table. **ScheduleSlot** is a derived view (date × hour × chamber).

---

## 7. API / interface contracts (logical)

| Endpoint area | Operations |
|---------------|------------|
| Auth | handoff, logout |
| Schedule | `GET /schedule?from&to` → cells with booking summaries |
| Bookings | `POST /bookings`; `PATCH /bookings/{id}`; `POST /bookings/{id}/cancel` |
| Conflicts | pre-check `POST /bookings/conflicts` |
| Tentative admin | `POST /admin/tentative/batch` {actions[]} |
| System list | filtered GET |
| Config | schedule hours GET/PUT (admin) |
| Users/Groups | admin |
| Health | `/healthz` |

Return **409 Conflict** with conflicting booking DTOs when overlap exists.

---

## 8. UI information architecture

| Screen | Content |
|--------|---------|
| **Schedule home** | Multi-day tables; badges; request modal; tentative admin accordion |
| **System → Bookings** | Filterable list; booking form; history |
| **Users / Groups** | Forms including view_all + 1w restriction |
| **System summary** | Upcoming/past/tentative counts |

---

## 9. Integration design

- **SL**: shared handoff component
- **Mail**: publish domain events (`BookingCreated`, `BookingUpdated`, `BookingCancelled`, `TentativeResolved`); worker sends mail (replace loopback PHP hit)
- **Time**: store dates as civil dates in lab timezone; hours as ordinals or timestamps consistently

---

## 10. Cross-cutting concerns

- Transaction isolation for conflict check + insert
- Idempotency keys on create to prevent double-submit
- Preference JSON schema validation
- i18n
- Accessibility for schedule grid keyboard use (recommended improvement)

---

## 11. Security design

- CSRF on mutations
- Authorize ownership on update/cancel
- Mailer not publicly callable
- Audit admin tentative decisions
- Sanitize comments in HTML badges/tables

---

## 12. Deployment & environments

- Stateless web + DB + mail worker
- Config: chambers list, schedule hours, SL secrets, SMTP
- Session DB TTL ~7200s
- Horizontal scale requires DB-level locking (row/range) for conflicts—not sticky sessions

---

## 13. Migration notes from current PHP

| Legacy | Note |
|--------|------|
| `app_get_conflict_bookings` SQL | Port as single repository method used by all writers; add overlap golden tests (legacy predicate may miss edge cases) |
| Hard-coded chambers 1–6 | Config catalog with Chamber 6 label “Bloor East RAN” |
| Status string badges | Enum + presentation map (`cancel_pending` masked as cancelled optionally) |
| Schedule HTML built server-side | Prefer JSON schedule + client grid; keep server render optional |
| Hour 20 unavailable / 8–20 bounds | Encode in schedule policy |
| `booking_restriction_1w` Flatpickr weekday rules | Server-enforce same caps (do not rely on client alone) |
| `chamber_mailer.php` loopback | Replace with queue worker |
| Group prefs JSON_FAST extracts | Explicit columns or validated JSON schema |
| Booking history table | Migrate 1:1 |

---

## 14. Optional modern stack suggestions (brief)

- Calendar UI (FullCalendar-like) bound to Booking API
- Postgres `EXCLUDE USING gist` range constraints for conflicts (or equivalent)
- Event-driven mailer
- OIDC evolution of SL handoff later
