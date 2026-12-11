# Implementation Plan: Testline Inventory (as-built)

**Spec**: `spec.md`  |  **Status**: As-built

## Technical Context
- **Language**: PHP 8.3 (`php:8.3-apache`), no framework, no Composer; custom front controller `index.php`.
- **Storage**: MySQL via `mysqli` (4 handles: tool DB raw + secure wrapper, SL DB raw + secure wrapper; legacy `mysql` query builder `$DB_old`).
- **UI**: server-rendered PHP templates `templates/bootstrap5.0/template.*.php`, Bootstrap 5.
- **Config**: env `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`, `DB_NAME_TESTLINE_INVENTORY`, `DB_NAME_SL`; app settings in `configuration`.
- **Sessions**: DB handler (`php_session_store`), cookie `TESTLINE_INVENTORY_APPDEV_PUBLIC`.
- **Mail**: PHPMailer vendored in `mailer/`, AWS SES SMTP.
- **Testing**: none.
- **Target**: GKE via Helm/Skaffold/Cloud Deploy, port 8080, alias `/testline_inventory`.

## Constitution Check
| # | Principle | Status | Note |
|---|-----------|--------|------|
| I | SL is identity hub | ⚠️ | Handoff is used, but the tool reads and writes the SL DB directly instead of `login_validation`; creates SL accounts |
| II | Auth defence in depth | ⚠️ | Delegated to SL; token single-use and 60 s ok; no rate limit locally (n/a); fingerprint is User-Agent only |
| III | Prepared SQL only | ⚠️ | Mostly prepared; users search concatenates; `app_users_data` uses raw `$DB->query`; `sql_mode=''` |
| IV | CSRF on state change; GET never mutates | ⚠️ | Save actions validate the token; logout (GET `module=login`) mutates SL and local session; token is a single per-session value |
| V | Secure headers and cookies | ⚠️ | Cookie flags ok in `php.ini`; headers in Apache; no HSTS/Referrer-Policy; no CSP script restrictions |
| VI | Auditability | ✅ | `system_set_audit` on most changes; audit stores `var_export` of session and vars |
| VII | Env config, no secrets in source | ❌ | SES keys `sed`-injected at build; DB creds baked into Apache `SetEnv`; passcode in DB plain text |
| VIII | Container/pipeline standard | ⚠️ | Image, port, uid, probes, Helm, Sonar present; dev bind-mount compose; `php.ini` 76 KB |
| IX | Spec and test discipline | ❌ | No tests, no DDL/migrations |

## Architecture
```
Browser ──> SL (identity) ──302 access_token──> Testline index.php
                                                  │
              ┌───────────── modules/class.login (single_login)
              │  reads SL.sessions (direct SQL), SL.users_references
              ▼
       Session_Public ── php_session_store (tool DB)
              │
   ┌──────────┼───────────┬─────────────┐
 Index      System       Users        Login(logout→SL)
 (dashboard) (SIM/BAN/   (users, SL
             group/cfg)   account link → writes SL.users)
              │
   tool DB: sim_assignments, history, comments, info_*, users, groups, configuration, audit, mails
mailer/testline_mailer.php ──127.0.0.1──> mailer/webservice/mail.php ──> SES SMTP
```

## Project Structure
```
index.php                  front controller, DB handles, session, module dispatch
application.config.php     constants (_MODULE_*, table names)
application.dbconfig.php   env → $dbconfig
application.functions.php  app_* data access, CSRF, CSV, mail helpers
modules/class.{index,login,system,users}.php
php_libraries/             functions.main/templates/error, class.session_*, passwordValidator, database/*, excel & fpdf (vendored)
templates/bootstrap5.0/    template.*.php + assets
languages/en/              dictionaries
mailer/                    testline_mailer.php, webservice/mail.php, PHPMailer
healthz.php, Dockerfile, custom-apache.conf, .htaccess, php.ini
cicd/deployment/           helm (dev, st, pr), skaffold*, clouddeploy*
.github/workflows/         code-analysis, example-clouddeploy*, example-rollback
changelog.php              change log (v1.0.0, 2022)
```
Not present: `api/`, `sso/`, `keepalive.php`, `webservice.php`, tests.

## Deployment
- Docker: `php:8.3-apache`, enables `mysqli`, rewrite, headers; Apache listens 8080; `/healthz` → `healthz.php` ("ok").
- Helm values per env (`testline-inventory-{dev,st,pr}.yaml`): `runAsUser 1001`, no privilege escalation, startup/liveness/readiness on `/healthz:8080`, env from a `secretRef`.
- Skaffold and Cloud Deploy files for dev and PR; example workflows for deploy and rollback; Sonar scan via `telus/ep-cicd-generator` reusable workflow.
- Build args `AWS_SES_ACCESS_KEY`/`AWS_SES_SECRET_KEY` are written into `mailer/testline_mailer.php` at build.

## Complexity Notes
- Legacy "phpBB-style" libraries (`sql_build_array_secure`, `string_clean_value`) and double-sanitisation workarounds in `class.system.php` (positional indexes into query params).
- `class.system.php` is about 3,000 lines holding SIM, BAN, group and config logic.
