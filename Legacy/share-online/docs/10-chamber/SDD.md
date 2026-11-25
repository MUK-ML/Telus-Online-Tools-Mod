# Chamber Booking — Spec-Driven Development (SDD)

| Field | Value |
|-------|-------|
| **Title** | TELUS Online Tools — Chamber (RF Chamber Booking) SDD |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-chamber\online-tools-chamber` |
| **Related TDD** | [TDD.md](./TDD.md) |
| **Suite map** | [../00-suite-overview.md](../00-suite-overview.md) |

---

## 1. Purpose & business context

**Chamber** is the lab scheduling tool for **RF test chambers**. Engineers request time slots on specific chambers; the system shows a multi-day **schedule grid**, detects **conflicts**, supports **tentative** bookings that admins **approve / modify / reject**, and tracks **cancellation** flows (including cancel-pending). Email notifications keep requesters and booking admins informed.

It answers: *Who has which chamber, when, and what is the approval state?*

---

## 2. Scope

### In scope

- Single Login authentication
- Schedule calendar (day range around today; load additional dates)
- Request / update / cancel bookings
- Conflict detection per chamber and overlapping time
- Tentative booking queue with admin actions: ignore, approve, modify, reject
- Booking history and comments (user + admin)
- System bookings list with filters (status, booked-by, date range)
- Group preferences: `view_all_bookings`, `booking_restriction_1w`
- Configurable schedule start/end hours
- User/group administration
- Email notifications via chamber mailer
- Optional export

### Out of scope

- Device asset inventory and SIM lines
- Automated chamber hardware control
- Issue tracking

---

## 3. Actors & personas

| Actor | Description |
|-------|-------------|
| **Engineer / Requester** | Books chamber time; edits/cancels own upcoming bookings |
| **Booking administrator** | Approves tentative bookings; may view all bookings; receives admin email |
| **Group manager** | Sets group booking preferences/restrictions |
| **System mailer** | Sends booking notification emails |

---

## 4. Glossary

| Term | Meaning |
|------|---------|
| **Chamber** | Fixed catalog: chambers **1–5** plus **6 (Bloor East RAN)** — not a DB-managed table |
| **Booking** | Reservation: date, start/end hour, chamber, booked_by, optional tester/phone, status, comments |
| **Tentative** | Non-admin create (or material user edit) awaiting approval |
| **Confirmed** | Admin-created or admin-approved booking |
| **cancel_pending** | Legacy/filterable status; badge may mask as cancelled |
| **Cancelled / Reject** | Terminal negative states (user cancel → `cancelled`; admin reject → `reject`) |
| **Conflict** | Same chamber/date with overlapping hour interval; cancel-like and `reject` ignored |
| **Schedule grid** | Derived hour × chamber matrix (not persisted slot rows); hour **20** always unavailable |
| **1-week restriction** | Group pref `booking_restriction_1w` — weekday-based advance booking cap for non-admins |

---

## 5. Functional requirements

| ID | Requirement | Priority |
|----|-------------|----------|
| FR-001 | Authenticate via Single Login handoff | Must |
| FR-002 | Display schedule tables for a date window with chamber rows and hour columns | Must |
| FR-003 | Request a booking (date, chamber, start, end, comment) | Must |
| FR-004 | Detect conflicts and block or warn per policy | Must |
| FR-005 | Create: admin → `confirmed`; non-admin → `tentative` (+ admin email unless suppressed) | Must |
| FR-006 | Update own upcoming booking with re-conflict check; material user changes (date/chamber/extended window) → back to `tentative` | Must |
| FR-007 | Cancel booking → `cancelled` (require cancel comment); email admins if non-admin | Must |
| FR-007a | Support multi-row booking cart submit with per-row conflict evaluation (partial success allowed) | Should |
| FR-008 | Admin review tentative bookings: approve, modify fields, reject, or ignore | Must |
| FR-009 | Show booking history of prior values | Should |
| FR-010 | System bookings list with filters and booking form | Must |
| FR-011 | Honor `view_all_bookings` vs own-only visibility | Must |
| FR-012 | Honor `booking_restriction_1w` when enabled for a group | Should |
| FR-013 | Email stakeholders on create/update/cancel/admin decisions | Must |
| FR-014 | Manage users/groups and admin email recipients for booking_admin | Must |
| FR-015 | Configure schedule_start_time / schedule_end_time | Must |
| FR-016 | Lazy-load / fetch schedule HTML for selected dates (AJAX-style) | Should |

---

## 6. Non-functional requirements

| ID | Requirement |
|----|-------------|
| NFR-001 | Conflict checks must be atomic under concurrent booking attempts |
| NFR-002 | Mailer endpoint restricted to local/loopback or authenticated job runner |
| NFR-003 | CSRF on booking mutations |
| NFR-004 | Eastern timezone for schedule dates |
| NFR-005 | Health endpoint |
| NFR-006 | Internal-only access |

---

## 7. User journeys / use cases

| ID | Use case | Summary |
|----|----------|---------|
| UC-001 | Book chamber tomorrow 10–12 | Engineer selects cell(s) → submit → tentative/confirmed |
| UC-002 | Conflict blocked | Overlap with existing confirmed → error with conflict table |
| UC-003 | Admin approves tentative | Admin sets approve → status confirmed → email |
| UC-004 | Admin modifies then approves | Change chamber/time → save |
| UC-005 | Engineer cancels | Cancel upcoming → status cancelled/cancel_pending → email |
| UC-006 | View week schedule | Scroll date range; inspect badges |
| UC-007 | Restricted user tries +2 weeks | Rejected when 1w restriction on |

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | Allowed statuses: `tentative`, `confirmed`, `cancelled`, `cancel_pending`, `reject` |
| BR-002 | Conflict detection ignores bookings whose status is cancel-like or `reject` |
| BR-003 | Overlap on same chamber/date when intervals intersect (legacy predicate; preserve or deliberately improve with parity tests) |
| BR-004 | Discrete hour slots; start ∈ [8,20], end ∈ [9,20]; duration = end − start; grid hour 20 never bookable |
| BR-005 | Schedule privacy: without `view_all_bookings`, non-owners see “Busy” instead of details |
| BR-006 | `booking_restriction_1w` applies weekday-based maxDate for non-admins; admins unrestricted |
| BR-007 | Tentative admin actions: ignore, approve → confirmed, reject → reject, modify → confirmed if no conflict |
| BR-008 | Past cells unavailable for new booking; only owner or admin may update/cancel |
| BR-009 | Booking history stores JSON old/new snapshots; admin comments on tentative decisions |
| BR-010 | `users.admin_email=1` synced into `configuration.booking_admin` recipient list |
| BR-011 | Admin capability = `users.admin_access` OR `groups.admin_access` |
| BR-012 | Chambers are code/catalog constants 1–6 — changing inventory is a product/config change, not CRUD |
| BR-013 | Access token ~60s, one-time; SL users_references link required |

---

## 9. Data requirements (logical entities)

| Entity | Key attributes |
|--------|----------------|
| **Chamber** | identifier/name (may be enum/config list) |
| **Booking** | id, bookingDate, startTime, endTime, chamber, bookedBy, status, bookingComment, adminComment |
| **BookingHistory** | bookingId, prior snapshot fields, actor, time |
| **User** | id, names, email, group, admin_email flag, preferences |
| **Group** | preferences: view_all_bookings, booking_restriction_1w, admin_access |
| **Configuration** | schedule_start_time, schedule_end_time, mail settings, SL settings |
| **Session / Audit / Mail queue** | platform |

---

## 10. External integrations

| ID | Integration | Notes |
|----|-------------|-------|
| INT-001 | **Single Login** | Handoff required |
| INT-002 | Email / chamber_mailer job | Notifications; legacy loopback invoke pattern |
| INT-003 | Export | Optional booking export |

---

## 11. Permissions matrix

| Capability | Requester | Booking admin | Super admin |
|------------|-----------|---------------|-------------|
| View schedule | ✓ | ✓ | ✓ |
| Create booking | ✓ | ✓ | ✓ |
| Edit/cancel own upcoming | ✓ | ✓ | ✓ |
| View all bookings | if pref | ✓ | ✓ |
| Approve tentative | ✗ | ✓ | ✓ |
| Configure schedule hours / users | ✗ | limited | ✓ |

---

## 12. Acceptance criteria

1. Authenticated user sees schedule grid for configured hours and chambers.
2. Creating a non-overlapping booking succeeds and appears on grid with correct status badge.
3. Overlapping request returns conflict details and does not persist.
4. Admin approve transitions tentative → confirmed and notifies requester.
5. Cancel removes availability block for conflict purposes.
6. User with 1w restriction cannot book beyond window.
7. User without view_all cannot list others’ bookings in system list.
8. Mailer job sends on booking events without exposing endpoint publicly.

---

## 13. Assumptions & open questions

**Assumptions**

- Chambers are a finite configured set (not free-text proliferation).
- Hour granularity (not arbitrary minutes) remains acceptable unless product upgrades.

**Open questions**

- Minute-level booking needed?
- Multi-chamber batch booking in one request?
- Auto-confirm for trusted groups vs always tentative?
- Recurring bookings?
- Integration with Outlook/Google calendar?
