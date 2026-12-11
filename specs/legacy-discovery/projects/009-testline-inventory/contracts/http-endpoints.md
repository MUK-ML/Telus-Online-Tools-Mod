# Contracts — HTTP endpoints (Testline Inventory)

Base: `https://<host>/testline_inventory/index.php?module=<m>&do=<action>` (front controller). Alias `/testline_inventory` → document root. All responses are HTML except export (CSV) and health. Non-`login` modules require a valid session; `system` and `users` also require admin.

| Module / do | Method | Auth | CSRF | Purpose |
|-------------|--------|------|------|---------|
| `/healthz`, `/testline_inventory/healthz` | GET | none | – | Returns `ok` 200 |
| `login` / `single_login` (`access_token`) | GET | `PHPSESSID` cookie (SL) | token itself | SL handoff |
| `login` / (default) | GET | session | ❌ none | Logout and redirect to SL (`message_code=logout`) |
| `index` / `main` | GET | session | – | Dashboard |
| `system` / `main` | GET | admin | – | Counts, admin e-mail list, expiry window form |
| `system` / `system_change_sim_expiry_range` | POST | admin | ✅ | Set `sim_expiry_range` (1–365) |
| `system` / `user_group`, `user_group_form` | GET | admin | – | Group list, form |
| `system` / `user_group_save` | POST | admin | ✅ | Create/update group |
| `system` / `ban`, `ban_form` | GET | admin | – | BAN list, form |
| `system` / `ban_save` | POST | admin | ✅ | Create/update BAN |
| `system` / `sim_assignments` | GET/POST | admin | – (token issued) | List, search, filter |
| `system` / `sim_assignment_form` | GET | admin | – | View/edit SIM (history, comments) |
| `system` / `sim_assignment_form_save` | POST | admin | ✅ | Create (multi-ICCID) / update |
| `system` / `sim_assignment_edit_group`, `sim_assignment_edit_group_form_save` | POST | admin | ✅ (save) | Edit many |
| `system` / `sim_assignment_bulk_action_save` | POST | admin | ✅ | del / status / copy |
| `system` / `sim_assignment_clone` | POST | admin | ✅ | Clone from master |
| `system` / `sim_assignment_change_sim` | POST | admin | ✅ | Swap SIM |
| `system` / `sim_assignment_export` (`extra_url` JSON) | GET | admin | – (read) | CSV download `…-YYYY.MM.DD.HHMM.csv` |
| `users` / `main`, `form` | GET/POST | admin | – | List/search, form |
| `users` / `save` | POST | admin | ✅ | Create/update user, link SL, show temp password |
| `users` / `get_username` | GET | admin | – | Suggest username (signature bug, see analysis) |
| `mailer/testline_mailer.php` | GET | session cookie with `U_USER_ID` | – | Drain mail queue |
| `mailer/webservice/mail.php?type=retrieve|sent|failed&ids=` | GET | 127.0.0.1/::1 only | – | Mail queue API for the mailer |

## Message codes (to SL)
`session_not_found`, `not_found`, `disabled`, `token_expired`, `key_error`, `logout`.

## Handoff notes
- SL passes `access_token` (32-hex) in the query; the tool must send `PHPSESSID` (SL's session) — same host/cookie domain is required.
- SL `sessions.access_tokens` JSON: `site_id`, `passcode`, `access_token`, `time_created`; valid 60 s.
- Passcode compared with `configuration.single_login_passcode` using `hash_equals`.
- Dead rule: `.htaccess` `webservice/<a>/<b>` → `webservice.php` (file missing).
- Headers: `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, CSP `frame-ancestors 'self'`.
