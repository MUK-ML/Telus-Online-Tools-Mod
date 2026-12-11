# HTTP Endpoints: Chamber — as-built

**Base path**: `/chamber/` (Apache `Alias`). **Routing**: `index.php?module=<m>&do=<action>` (GET or POST). Unauthenticated requests to protected modules redirect to Single Login (AJAX returns 403). "Admin" = user or group `admin_access=1`.

| Module / do | Method | Auth | CSRF | Purpose |
|-------------|--------|------|------|---------|
| `login` (default) | GET | none | no | Redirect to SL (and post logout marker if SL session) |
| `login&do=single_login&access_token=` | GET | SL cookie + token | n/a | Token handoff → `index&do=main` |
| `login&do=logout` / any `do=logout` | GET/POST | session | **no** | Logout → SL |
| `index&do=main` | GET | user | issues token | Schedule + my bookings (+ admin tab) |
| `index&do=getDateSchedule` | POST | user | no | JSON schedule for `date_string` (MM/DD/YYYY), `loaded_dates[]` |
| `index&do=request_booking` | POST | user | yes | Create bookings from `booking_ids` JSON cart |
| `index&do=update_booking` | POST | owner/admin | yes | Edit booking |
| `index&do=cancel_booking` | POST | user (**no owner check**) | yes | Cancel booking |
| `index&do=admin_update_tentative_booking` | POST | user (**no admin check**) | yes | approve/reject/modify/ignore tentative |
| `system&do=main` | GET | admin | issues token | Summary counts, version |
| `system&do=application_version_save` | POST | admin | yes | Set `site_application_version` |
| `system&do=bookings` | GET | admin | no (read) | Filter/list bookings |
| `system&do=booking_form` | GET | admin | issues token | Edit form (`id`) |
| `system&do=booking_form_save` / `_and_email` | POST | admin | yes | Save booking (+email) |
| `system&do=user_group`, `user_group_form` | GET | admin | issues token | Group list/form |
| `system&do=user_group_save` | POST | admin | yes | Create/update group |
| `system&do=user_group_delete` | GET (`id`) | admin | **no** | Delete group (query broken, A12) |
| `users` (main), `users&do=form` | GET | admin | issues token | User list/form |
| `users&do=save` | POST | admin | yes | Create/update user + SL link |
| `users&do=del` | GET | admin | no | Delete action constant `_Q_ACT_DEL` (**Delete() not defined in class** — A13) |
| `report` | GET | user | no | Placeholder; redirects to index main |
| `healthz.php` | GET | none | — | Returns `ok` |
| `mailer/chamber_mailer.php`, `mailer/webservice/mail.php` | GET | loopback only (403 otherwise) | — | Send queued mail |

## Request fields (cart item `id_<n>-…`)
`chamber` 1–6, `booking_date` MM/DD/YYYY (request) or Y-m-d (update), `start_time` 8–20, `end_time` 9–20, `booked_by` digits, `tester_name` `^[a-zA-Z]+([ '-][a-zA-Z]+)*$`, `phone_number` 10 digits, `booking_comment` no `<>`/control chars.

## Message / error codes
SL redirect `message_code`: `session_not_found`, `token_expired`, `not_found`, `disabled`, `logout`. App messages via `Session->AssignMessage` (flash). CSRF failure: "Page token expired. Please try again."

## Token handoff
SL sets `sessions.access_tokens` (JSON) → redirect with `access_token` → Chamber reads the row for `PHPSESSID`, clears it, checks token/passcode/age ≤60 s, resolves user via `users_references`, regenerates session id.
