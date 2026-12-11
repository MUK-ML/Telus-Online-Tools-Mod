# HTTP Contracts — Single Login (base `/single_login/`)

Routing: `index.php?module=<m>&do=<a>` (query or POST).

| Module / do | Method | Auth | CSRF | Purpose |
|---|---|---|---|---|
| `sso/login.php` | GET | none | OAuth `state` | Start OIDC (code flow, scope `openid email profile`) |
| `sso/callback.php` | GET | none | `state` | Exchange code, store tokens, redirect `login&do=sso_login` |
| `login` (default) | GET/POST | public | yes | Local login; honeypot `url` |
| `login&do=verify_recaptcha` | POST | public | yes | reCAPTCHA v3 check |
| `login` MFA verify / resend | POST | pre-auth | yes | Code entry; resend (max 3, 30s) |
| `index` | GET | session | – | Dashboard |
| `index&do=access_tool` | POST | session | yes + Origin | Issue token and redirect to tool |
| `tools&do=login_validation` | GET | passcode | none | Tool validates token (`site_id`, `passcode`, `session_id`) → `1` / `0` |
| `tools&do=update_session_activity` | GET | passcode | none | Heartbeat |
| `tools&do=check_account` | POST | session | yes | Link tool account |
| `tools&do=unlink_account` | POST | session | yes | Unlink |
| `users` (`form`, `save`, `unlock`, `link_*`, `unlink_*`, `get_username`, `check_username`, `user_sessions`, mass/single delete) | GET/POST | admin | yes on write | User admin |
| `system` (`sites*`, `users_groups*`, `config_save`) | GET/POST | admin | yes on write | Tools, groups, config |
| `account` (`save`) | GET/POST | session | yes | Own profile and password |
| `logout` | POST | session | yes | End session |
| `api/test-password.php` | POST | session | yes | Password policy JSON |
| `keepalive.php` | GET | none | – | Probe |
| `mailer/webservice/mail.php?type=retrieve\|sent\|failed` | GET | 127.0.0.1 only | – | Mail queue |

**Message codes** on dashboard: `key_error`, `disabled`, `not_found`, `timeout`, `token_expired`, `session_not_found`, `logout`.

**Token handoff** (as-built): `Location: {login_url}?access_token=<32hex>`; tool → SL: `GET tools&do=login_validation&site_id=&passcode=&session_id=` → `1`.
