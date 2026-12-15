# Tasks — Single Login

> **Technology note (2026-12-14):** .NET rewrite tasks below are historical.
> Active implementation uses Node.js/TypeScript/NestJS.

Format: `[ID] [P?] [Story] description — file`. `[x]` = already implemented (as-built). `[ ]` = gap or improvement.

## Phase 1 — As-built (implementation map)
- [x] T001 [US1] OIDC start with `state` — `sso/login.php`, `php_libraries/class.sso.php`
- [x] T002 [US1] OIDC callback and token exchange — `sso/callback.php`
- [x] T003 [US1] SSO login by email, auto-create account — `class.login.php` `ProcessLoginViaSSO`, `find_matching_account`
- [x] T004 [US1] Token refresh and expiry handling — `class.authWrapper.php`
- [x] T005 [US2,US3] Local login, honeypot, rate limit, lockout, tarpit — `class.login.php`
- [x] T006 [US3] reCAPTCHA v3 with 30s window and `check_recaptcha` switch — `class.login.php`
- [x] T007 [US2] Email MFA, 5 attempts, 3 resends — `class.login.php`, `mails`
- [x] T008 [US4] Tool launch with one-time token — `class.index.php`
- [x] T009 [US4] Token and passcode validation, heartbeat — `class.tools.php`
- [x] T010 [US5] Auto-link and manual link, unlink — `application.functions.php`, `class.tools.php`
- [x] T011 [US6] User admin — `class.users.php`
- [x] T012 [US6] Group, site, config admin — `class.system.php`
- [x] T013 [US7] Account and password policy — `class.account.php`, `class.passwordValidator.php`, `api/test-password.php`
- [x] T014 [US8] DB sessions, timeout, fingerprint, POST logout — `index.php`, `class.session_*.php`
- [x] T015 [US9] Mail queue and SES sender — `mailer/`
- [x] T016 Security headers, CSP nonce — `app_send_security_headers`
- [x] T017 Docker, Apache, Helm, Skaffold, Sonar — repo root, `cicd/`

## Phase 2 — Security gaps (priority order)
- [ ] T101 [P] Verify OIDC ID/access token signature, `iss`, `aud`, `nonce` using `firebase/php-jwt` and JWKS (Q1) — `class.sso.php`, `callback.php`
- [ ] T102 [P] Replace the GET `login_validation`/`update_session_activity` with POST, HMAC or a signed token, and remove the passcode from URLs — `class.tools.php` (needs a coordinated change in all 9 tools)
- [ ] T103 [P] Hash or encrypt `info_sites.passcode` and stop copying it into `sessions.access_tokens`
- [ ] T104 Parameterize SQL in `class.session_public.php` (`GetModule`, `CheckSession`)
- [ ] T105 Stop `check_account`/`find_matching_account` comparing raw hashes across databases; use an auth API (Q6)
- [ ] T106 Remove MD5 acceptance after migration report (Q5) — `app_password_verify`
- [ ] T107 Guard `getAccessToken` for a missing `refresh_token`, always `curl_close`, validate `$tokenParts[1]`
- [ ] T108 Move SES keys out of build-time `sed` into runtime secrets — `Dockerfile`, `single_login_mailer.php`
- [ ] T109 Add rate limiting to `login_validation` and `check_account`

## Phase 3 — Quality and operability
- [ ] T201 Commit `db/schema.sql` and migration scripts (Q3, Q4)
- [ ] T202 PHPUnit characterization tests for rate limit, lockout, MFA, access-token lifecycle, `find_site_account`
- [ ] T203 Contract tests for `tools` endpoints, run against the other tools
- [ ] T204 Remove the duplicated body in `find_site_account` / `find_site_account_by_user_id`
- [ ] T205 Fix Sonar config (it targets JS `./src`, not PHP)
- [ ] T206 Document the mailer cron (Q7) and add a healthcheck for it
- [ ] T207 Trim the 76 KB `php.ini` to deltas only
- [ ] T208 Update `D:\share-online\docs\01-single-login` to match this spec

## Phase 4 — Rewrite readiness (optional)
- [ ] T301 Define an identity API (token mint and validate, user and link lookup) to replace cross-DB reads
- [ ] T302 .NET 10 / ASP.NET Core Identity + OIDC prototype against this spec's acceptance scenarios
