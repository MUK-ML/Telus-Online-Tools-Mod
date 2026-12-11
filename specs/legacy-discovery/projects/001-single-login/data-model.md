# Data Model (inferred from queries; no DDL in repo)

| Table | Key columns | Purpose |
|---|---|---|
| `users` | user_id PK, group_id, username, email, firstname, lastname, phone, secretword VARCHAR(255), enabled, attempts, locked_out_till, last_password_change, mfa_code, mfa_expiry, recaptcha_expiry, preferences JSON, admin_access, role, last_activity | SL accounts |
| `groups` | group_id PK, name, description, admin_access, preferences JSON (incl. `tools_access`) | Permission groups |
| `modules`, `modules_public`, `groups_modules` | module name, flags | Module routing and permissions |
| `sessions` | session_id, user_id, username, last_activity, last_activity_int, module, ip_address, target, fingerprint, access_tokens (JSON/text) | Login sessions and tool tokens; pre-auth MFA rows use `module='loginMFA'` |
| `php_session_store` | id, data, timestamp | PHP session storage, TTL 7200s |
| `login_rate_limit` | key hash (sha256 username\|ip, `mfa_<hash>`), attempts, window start, blocked until | Throttling |
| `users_references` | user_id, ref_type='SITE', related_id=site_id, link_id=tool user_id | Account links |
| `info_sites` | site_id, name, login_url, passcode, db_name, preference_match JSON, enabled | Tool registry |
| `info_vendors`, `languages` | – | Support data |
| `configuration` | configname, configvalue, configdescription, configtype | Toggles: `check_recaptcha`, `session_timeout`, `admin_pass_MFA`, `admin_allow_regular_login`, `site_maintenance`, `users_pass_expiry` |
| `audit`, `audit_history` | who, action, payload, time | Audit trail |
| `mails` | mail_id, mail_from/to/cc/bcc, subject, body, mail_date, mail_sent (0 pending / 1 sent / 2 failed), mail_sent_date | Email queue |
| `old_passwords` | user_id, password, created_at | Last 5 hashes |
| `dictionary` | word | Banned substrings |
| `users_password_recover` | new_password VARCHAR(255) … | Legacy recovery |
| `attachments`, `attachments_temp` | – | Present, unused (no uploads) |

**Relations**: `users.group_id → groups`; `users_references.user_id → users`, `related_id → info_sites`; `sessions.user_id → users`.
**State**: user lock = `attempts ≥ 5` ⇒ `locked_out_till = now+3600`; MFA = code and expiry on `users`; tool token = `sessions.access_tokens`.
**Known DDL deltas** (changelog): `users.recaptcha_expiry TIMESTAMP NULL`; `secretword`, `new_password` widened to 255; `configuration.check_recaptcha` row.
**Cross-schema**: reads `users`, `groups` in 10 tool DBs: PC, TRP, CHAMBER, INVENTORY, RMS, POSTLAUNCH, TRPMS, IT, TESTLINE_INVENTORY, ASBUILT.
