# Feature Specification: Single Login (SL) — as-built

**Feature Branch**: `001-single-login`  |  **Status**: As-built (documented from code)  |  **Source**: `online-tools-single-login/online-tools-single-login`

## User Scenarios & Testing

### US1 — Corporate user signs in via OIDC SSO (P1)
A `@telus.com` user clicks "Sign in with SSO" and lands on the dashboard without typing a password.
- **Given** a user whose email exists in SL `users` and is enabled, **When** the IdP returns a valid code, **Then** a session is created, `attempts` and `locked_out_till` are reset, an audit row is written and the user lands on the dashboard (or on the sanitized `redirect_module/do/id`).
- **Given** the email is not in SL but exists and is enabled in some tool DB, **Then** an SL account is auto-created (group 2) and the user signs in.
- **Given** no account exists anywhere, **Then** "Unable to login. Please contact Administrator."
- **Given** the account is disabled, **Then** login is refused.

### US2 — External or allow-listed user signs in locally with MFA (P1)
- **Given** valid username and password, **When** MFA is required, **Then** a 6-digit code (10 min expiry) is emailed and the user must enter it. At most 5 verification attempts. Resend: at most 3 times, 30s apart.
- **Given** an email in `admin_pass_MFA`, **Then** MFA is skipped.
- **Given** a telus.com email, **Then** local login is only allowed if the email is in `admin_allow_regular_login`.

### US3 — Brute-force protection (P1)
- 10 attempts per 300s per (username, IP) → 300s cool-down.
- 5 wrong passwords → account locked 3600s. A 500ms delay applies to every failure. Messages are generic.
- A filled honeypot field `url` aborts the login.
- reCAPTCHA v3 (score ≥ 0.5) when `check_recaptcha=1`. A pass is valid for 30s.

### US4 — Launch a linked tool (P1)
- **Given** a logged-in user with group access (`tools_access`) and a `users_references` link, **When** they click Enter, **Then** SL POSTs (CSRF + same-origin) and generates a 32-hex `access_token`. SL stores `{site_id, access_token, passcode, time_created}` in `sessions.access_tokens`. The browser is redirected to `info_sites.login_url?access_token=…` (HTTPS or same-origin path only, `no-store`, `no-referrer`).
- The tool calls SL `module=tools&do=login_validation` with `site_id`, `passcode`, `session_id`. On a match, SL returns `1` and clears the token (single-use).

### US5 — Account linking (P2)
- On login, SL scans each enabled tool DB by email, checks `enabled`/`account_status` and the site's `preference_match` (user or group preferences JSON path equals one of the listed values), then inserts the link.
- A user can link manually (`check_account`: username plus the tool's stored hash) and unlink (`unlink_account`). Both write audit rows.

### US6 — Admin manages users, groups, tools and sessions (P2)
- Users: list, create, edit (random compliant password only), delete (single or mass), unlock, link or unlink tools, view active sessions.
- Groups: name, description, admin access, tool access, preferences.
- Sites (tools): name, `login_url`, `passcode`, `db_name`, `preference_match`, enabled.
- Config key save.

### US7 — Profile and password (P3)
- Change own password. Policy: min 8 chars, upper, lower, digit and symbol, no personal data of 3+ chars, no 3+ identical chars in a row, not among last 5 (`old_passwords`), no dictionary word (`dictionary`). The live check is `api/test-password.php` (POST+CSRF).
- SSO users cannot change password. Expiry is enforced via `users_pass_expiry`, except for SSO users.

### US8 — Session lifecycle (P2)
- Idle timeout is `session_timeout` config. Sessions live in `php_session_store` (DB, 7200s). Logout is POST+CSRF.
- A disabled user is logged out on the next request. A missing `sessions` row forces logout.
- `keepalive.php` serves LB and K8s probes.

### US9 — Email delivery (P3)
- Emails (MFA codes) are queued in `mails` (`mail_sent` 0/1/2). A localhost-only webservice exposes pending mail. `mailer/single_login_mailer.php` sends via AWS SES SMTP and acks sent or failed.

### Edge cases
- Expired OIDC token: refreshed with the refresh token, else the session is destroyed with message `token_expired`.
- Proxy strips Origin/Referer → CSRF-only fallback.
- Load balancer loses the PHP session → fallback lookup by session_id + IP + fingerprint.
- Site maintenance mode blocks the UI.
- Multipart requests are rejected by Apache (no uploads).

## Requirements

### Functional
| ID | Requirement | Implemented in |
|----|-------------|----------------|
| FR-001 | OIDC auth-code login with `state` protection | `sso/login.php`, `sso/callback.php`, `class.sso.php` |
| FR-002 | Refresh SSO tokens on expiry | `class.authWrapper.php` |
| FR-003 | Local login with honeypot, rate limit, lockout, tarpit | `modules/class.login.php` |
| FR-004 | Optional reCAPTCHA v3 with 30s window | `class.login.php` (`verify_recaptcha`) |
| FR-005 | Email MFA with attempt and resend limits | `class.login.php` |
| FR-006 | Generic login errors | `class.login.php` |
| FR-007 | Auto-create SL user from tool DB (email) | `find_matching_account`, `add_new_user` |
| FR-008 | Auto-link accounts honouring `preference_match` | `find_site_account` |
| FR-009 | Issue one-time access token for tool | `class.index.php` `AccessTool` |
| FR-010 | Validate token and passcode for tools | `class.tools.php` `login_validation` |
| FR-011 | Tool session heartbeat | `class.tools.php` `update_session_activity` |
| FR-012 | Manual link or unlink with audit | `class.tools.php` |
| FR-013 | Admin CRUD for users, groups, sites, config | `class.users.php`, `class.system.php` |
| FR-014 | Admin active-sessions view and unlock | `class.users.php` |
| FR-015 | Password policy and history | `class.passwordValidator.php`, `api/test-password.php` |
| FR-016 | Password hash upgrade MD5 → bcrypt on login | `app_password_*` |
| FR-017 | Audit of security and admin events | `system_set_audit` |
| FR-018 | Mail queue and SES sender | `mailer/` |
| FR-019 | Security headers and CSP nonce | `app_send_security_headers` |

### Non-functional
- NFR-001 Runs behind an LB on 8080, health `keepalive.php`.
- NFR-002 The session store survives pod changes (DB-backed).
- NFR-003 Env-driven config for 11 schemas.
- NFR-004 Idle timeout configurable.
- NFR-005 No file uploads.

### Key entities
`users`, `groups`, `modules`, `modules_public`, `groups_modules`, `sessions`, `php_session_store`, `login_rate_limit`, `users_references`, `info_sites`, `configuration`, `audit`, `mails`, `old_passwords`, `dictionary`, `users_password_recover` (see `data-model.md`).

## Success Criteria
- SC-001 SSO sign-in completes in under 3s excluding IdP time.
- SC-002 No tool can be entered without a valid SL token.
- SC-003 No lockout or MFA bypass without config allow-list.
- SC-004 Every admin change appears in `audit`.

## Assumptions
See `clarifications.md` for the open items.
