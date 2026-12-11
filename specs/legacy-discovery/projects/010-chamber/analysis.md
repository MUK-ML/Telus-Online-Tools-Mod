# Analysis: Chamber — as-built

## Coverage
All modules (`login`, `index`, `system`, `users`, `report`), session/DB libraries, mailer, Docker/Helm/CI and key templates reviewed. Not fully read: `functions.main.php` internals, `globalsSanitization.php`, most templates/language files.

## Findings

| Sev | ID | Finding | Ref |
|-----|----|---------|-----|
| High | A1 | `admin_update_tentative_booking` checks only CSRF; any signed-in user can approve/reject/modify (admin tab is hidden only in the template) | `class.index.php::adminUpdateTentativeBooking`, `template.index.php` L285 |
| High | A2 | `cancel_booking` has no owner/admin or status check (IDOR) and overwrites original comment | `class.index.php::cancelBooking` |
| High | A3 | SQL built by concatenation: `'booking_id='.$_id` on raw `$DB` with POST ids; also email/name concatenation in `linkSingleLoginAccount`, group name lookup. Mitigation by global sanitiser unverified | `application.functions.php::app_get_chamber_bookings_by_id`, `class.users.php`, `class.system.php` |
| High | A4 | Conflict predicate `(s<=S AND e>S) OR (s<E AND e>=E)` misses new interval enclosing an existing one; no end>start check; check-then-insert non-atomic (contradicts secondary SDD) | `app_get_conflict_bookings`, `requestBooking` |
| Med | A5 | `UPDATE users SET attempts=0 WHERE user_id=?` runs on the **SL** DB with the Chamber user id | `class.login.php` |
| Med | A6 | Logout reachable by GET | `class.session_public.php::Logout` |
| Med | A7 | 1-week restriction and past-date block enforced only in JS | `template.index.php` ~L555–600 |
| Med | A8 | `booked_by` unchecked; `update_booking` skips comment validation, status checks, start<end | `class.index.php::updateBooking` |
| Med | A9 | SES credentials `sed`-injected into `mailer/chamber_mailer.php` at build (secrets baked in image); passcode stored plaintext in SL token JSON and `configuration` | `Dockerfile`, `mailer/chamber_mailer.php` |
| Med | A10 | LB session fallback uses undefined `$fingerprint`; fingerprint is UA hash only | `class.session_public.php` |
| Low | A11 | `past_30` coerced to `upcoming` (Edit/Cancel shown on past rows); `usort` bool comparator; wrong key `tester`; email "to" from form-level id | `application.functions.php`, `class.index.php` |
| Low | A12 | `User_Group_Delete`: `DELETE FROM group` (wrong table), GET, no CSRF, `$_audit` undefined | `class.system.php` |
| Low | A13 | `users&do=del` dispatches to undefined `Delete()` (fatal) | `class.users.php` |
| Low | A14 | Synchronous loopback curl without timeout; `$_bcc` undefined; `app_user_deletable` uses undefined `$DB_SECURE` | `application.functions.php` |
| Low | A15 | `Users::Form` reads `$data_users['preferences']` for new users; `linkSingleLoginAccount` uses undefined `$_newpass` branch (dead) | `class.users.php` |
| Info | A16 | Dead code: `report` module, `storage.php`, GCS dependency, `.bak`/`.psd` files; `sonar-project.properties` malformed; no tests; no DDL | repo |
| Info | A17 | Secondary SDD discrepancies: atomic NFR, export, cancel-pending flow, server-side restriction, `login_validation` | `research.md` |
| Info | A18 | Cookie/session flags good (`Secure`, `HttpOnly`, `Lax`, strict mode); `display_errors=Off`; Helm runs uid 1001 | `php.ini`, Helm |

## Constitution conformance
I ⚠️ · II ✅ · III ⚠️ · IV ❌ · V ✅ · VI ✅ · VII ⚠️ · VIII ⚠️ · IX ❌

## Ambiguities carried forward
Q1–Q12 in `clarifications.md` (DDL, `groups_modules` enforcement, sanitiser coverage for A3, shared cookie domain).

## Verdict
Functionally coherent and documented; **not safe to rewrite 1:1** — fix A1–A4 semantics before porting. Booking-integrity and authorization defects are the priority.
