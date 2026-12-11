# Clarifications: Chamber — as-built

## Resolved from code

| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| R1 | How does Chamber authenticate? | Only via Single Login. No local password/username. SL token is read **directly from the SL database** (`sessions.access_tokens` by `PHPSESSID`), not via the `login_validation` HTTP endpoint used in 001. | `modules/class.login.php::ProcessSingleLogin` |
| R2 | Token lifetime / reuse? | 60 s (`time_created + 60 > time()`); cleared (`access_tokens=''`) on first read. | `class.login.php` |
| R3 | Which passcode? | `configuration.single_login_passcode` in Chamber DB must equal the passcode inside the SL token JSON. | `class.login.php` |
| R4 | How is SL user mapped to Chamber user? | SL `users_references(user_id, related_id=site_id)` → `link_id` = Chamber `users.user_id`. | `class.login.php`, `class.users.php::updateSingleLoginUserReference` |
| R5 | Who is admin? | `users.admin_access=1` OR `groups.admin_access=1`. | `class.system.php`/`class.users.php` constructors; `class.index.php` |
| R6 | Booking statuses | `tentative, confirmed, cancelled, cancel_pending, reject`. UI cancel sets `cancelled`; `cancel_pending` is only settable in the admin form and is displayed as "Cancelled". | `class.index.php::cancelBooking`, `class.system.php::Booking_Form_Save` |
| R7 | Number of chambers | Fixed 1–6 in code (6 = "Bloor East RAN"), no table. | `class.index.php`, `class.system.php` |
| R8 | Health endpoint | `healthz.php` (returns `ok`), probes `/healthz.php`. Not `keepalive.php`. | `healthz.php`, Helm values |
| R9 | Session storage | DB table `php_session_store` (TTL 7200 s) via `Session_Database`; cookie `Secure/HttpOnly/SameSite=Lax`. | `class.session_database.php`, `php.ini` |
| R10 | 1-week restriction & past-date block | Browser-only (flatpickr min/max); server does not enforce. | `templates/bootstrap5.0/template.index.php` ~L555–600 |
| R11 | Mail path | Insert into `mails` then loopback `curl` to `http://127.0.0.1:8080/chamber/mailer/chamber_mailer.php`; mailer dir is local-only by `.htaccess` + REMOTE_ADDR check. Direct PHPMailer when `mail_method` ≠ db. | `application.functions.php::pc_mail_insert_db`, `mailer/` |
| R12 | Export feature in secondary SDD? | No export code found. | grep of source |
| R13 | Atomic conflict checks (secondary SDD NFR)? | No — plain SELECT then INSERT, no transaction/lock. | `class.index.php`, `app_get_conflict_bookings` |
| R14 | `storage.php`/GCS | Unused helper; no module requires it. | grep |
| R15 | Schema DDL | Not in repo; inferred from queries (`data-model.md`). | — |

## Open questions

| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| Q1 | Where is the authoritative DDL (and `JSON_FAST` function, `trg_users_disable_account` trigger mentioned in the Login docblock)? | Needed for rewrite/migration | Dump from prod schema |
| Q2 | Are `groups_modules`/`modules` permissions enforced anywhere beyond `modules_public` lookup? | Authorization model | Treat admin flag as sole gate |
| Q3 | Should server enforce 1-week restriction and no-past-dates for non-admins? | Business rule bypassable | Yes, enforce server-side |
| Q4 | Should cancel/edit be limited to owner/admin and to non-past, non-cancelled bookings? | IDOR (A2) | Yes |
| Q5 | Should `admin_update_tentative_booking` require admin server-side? | A1 | Yes |
| Q6 | Is the SL `attempts` reset in `ProcessSingleLogin` against the SL DB intended? | Might reset another user's counter | Remove or key by SL user id |
| Q7 | Is `info_sites` id 15 Chamber in every environment? | `single_login_site_id` config | Keep in config |
| Q8 | Does `PHPSESSID` need a shared cookie domain with SL? | Handoff relies on shared cookie | Confirm ingress host layout |
| Q9 | Is `session_timeout` in minutes everywhere (vs 7200 s DB TTL)? | Timeout semantics | Minutes |
| Q10 | Is the empty `report` module planned? | Dead code | Remove |
| Q11 | What is the data retention for `booking_history`, `audit`, `mails`? | Growth | Define policy |
| Q12 | Is non-TELUS user support intended (changelog #103 removed SL account creation)? | Admin UX | TELUS only |
