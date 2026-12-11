# Tasks: Chamber — as-built

Format: `[ID] [P?] [Story] Description — file`. `[x]` = implemented in the legacy code; `[ ]` = gap to address.

## Phase 1 — As-built (documented)
- [x] T001 [US1] Front controller, `_RUN` guard, autoload, CSP nonce, 4 DB handles — `index.php`
- [x] T002 [US1] SL token handoff (single-use, 60 s, passcode, users_references) — `modules/class.login.php::ProcessSingleLogin`
- [x] T003 [US9] Logout to SL with logout marker — `class.login.php::Main`, `php_libraries/class.session_public.php`
- [x] T004 [US1] DB-backed PHP sessions, idle timeout, sessions table — `class.session_database.php`, `class.session_public.php`
- [x] T005 [US2] Schedule grid ±7 days, busy/detail visibility — `class.index.php::Main`, `application.functions.php`
- [x] T006 [US2] AJAX day loader — `class.index.php::getDateSchedule`
- [x] T007 [US3] Cart booking request with validation and partial success — `class.index.php::requestBooking`
- [x] T008 [US3] Conflict detection — `application.functions.php::app_get_conflict_bookings`
- [x] T009 [US4] Update booking + status downgrade + history — `class.index.php::updateBooking`
- [x] T010 [US5] Cancel booking — `class.index.php::cancelBooking`
- [x] T011 [US6] Admin tentative actions — `class.index.php::adminUpdateTentativeBooking`
- [x] T012 [US7] Admin bookings list/filter/edit — `modules/class.system.php::Bookings/Booking_Form*`
- [x] T013 [US8] User CRUD + SL link/auto-create (@telus.com) — `modules/class.users.php`
- [x] T014 [US8] Group CRUD (save) — `class.system.php::User_Group*`
- [x] T015 [US9] System summary + version save — `class.system.php::Main/Application_Version_Save`
- [x] T016 CSRF tokens — `application.functions.php::create_csrf_token/validate_csrf_token`
- [x] T017 Email templates + DB outbox + loopback mailer — `application.functions.php::pc_mail_*`, `mailer/`, `languages/en/email/`
- [x] T018 Audit logging — `php_libraries/functions.main.php::system_set_audit`
- [x] T019 Container, Apache hardening, php.ini cookies — `Dockerfile`, `custom-apache.conf`, `php.ini`
- [x] T020 Health probe — `healthz.php`
- [x] T021 Helm/Skaffold/Cloud Deploy — `cicd/deployment/*`

## Phase 2 — Security gaps
- [ ] T101 Enforce admin on `admin_update_tentative_booking` server-side — `class.index.php` (A1)
- [ ] T102 Owner/admin + status checks in `cancel_booking`; keep original comment — `class.index.php` (A2)
- [ ] T103 Parameterize `app_get_chamber_bookings_by_id`; cast ids to int — `application.functions.php` (A3)
- [ ] T104 Fix overlap predicate (`s < E AND e > S`), require end>start, wrap check+insert in transaction/lock — `app_get_conflict_bookings`, `class.index.php` (A4)
- [ ] T105 Remove/redo `UPDATE users SET attempts=0` on SL DB — `class.login.php` (A5)
- [ ] T106 Make logout POST+CSRF — `class.session_public.php` (A6)
- [ ] T107 Server-side enforcement of 1-week restriction and no-past-dates — `class.index.php` (A7)
- [ ] T108 Validate `booked_by` exists/enabled; validate comment & status in `update_booking` — `class.index.php` (A8)
- [ ] T109 Move SES keys to runtime secret; remove `sed` injection — `Dockerfile`, `mailer/chamber_mailer.php` (A9)
- [ ] T110 Add CSRF + POST to `user_group_delete`; fix `DELETE FROM group` — `class.system.php` (A12)
- [ ] T111 Fix LB session fallback (undefined `$fingerprint`) — `class.session_public.php` (A10)
- [ ] T112 Replace cross-DB handoff with SL `login_validation` API (constitution I) — `class.login.php`

## Phase 3 — Quality
- [ ] T201 Implement or remove `Users::Delete` (`_Q_ACT_DEL`) — `class.users.php` (A13)
- [ ] T202 Fix `past_30` table coercion and `usort` bool comparator — `application.functions.php` (A11)
- [ ] T203 Fix tentative email recipient, `tester` key, undefined `$_bcc`, `$DB_SECURE` global — `class.index.php`, `application.functions.php`
- [ ] T204 Curl timeout/error handling in `pc_mail_insert_db` — `application.functions.php`
- [ ] T205 Fix `sonar-project.properties` (merged line, sources path) — `sonar-project.properties`
- [ ] T206 Remove dead code (`report`, `storage.php`, GCS dep, `.bak`, `.psd`) — repo root
- [ ] T207 Add automated tests for conflict logic, status transitions, handoff — new `tests/`
- [ ] T208 Commit DDL/migrations incl. `JSON_FAST` — new `db/`

## Phase 4 — Rewrite readiness
- [ ] T301 Model chambers as a table; slot uniqueness constraint
- [ ] T302 Policy-based authorization and server-side rule engine
- [ ] T303 Outbox + worker for email
- [ ] T304 Resolve Q1–Q12 in `clarifications.md`
