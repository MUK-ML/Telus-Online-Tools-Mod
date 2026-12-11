# Implementation Plan: Post Launch — as-built architecture

## Technical Context
- **Language**: PHP 8.3 (`php:8.3.36-apache`), no framework; procedural `includes/functions.php` (~2.3k lines) plus a second MVC-ish dashboard (`dashboard/`, `modules/class.*.php`, `templates/telus`).
- **Storage**: MySQL via mysqli. `Database` wrapper (prepared statements), legacy `dbclass` (`sql_build_array_secure`). Four connections per request: tool DB (`$dbId`, `$DB_SECURE`) and SL DB (`$dbId_sl`, `$DB_SL_SECURE`). `sql_mode=''` set on secure connections.
- **Dependencies**: vendored PEAR `Spreadsheet_Excel_Writer` (3 copies), PHPMailer, jQuery/native panels JS. No Composer.
- **Targets**: Linux container, Apache on 8080, `Alias /postlaunch`, GKE via Helm/Skaffold/Cloud Deploy, Cloud SQL proxy sidecar.
- **Testing**: none. **Scale**: internal, tens of users, issues in the thousands.
- **Constraints**: depends on the SL schema (`sessions`, `users_references`, `info_sites`, `users`) and on the shared `PHPSESSID` cookie.

## Constitution Check
| Principle | Status |
|---|---|
| I Hub (SL is the only auth) | ✅ no local login; ⚠️ direct SL DB reads/writes |
| II Auth defence | ⚠️ token+passcode `hash_equals`, 60 s, single-use ✅; fingerprint UA-only; dead `getLogin()`; `$testing` flag |
| III Prepared SQL | ⚠️ `Database::query` used almost everywhere; legacy builder; int-cast concatenation in export |
| IV CSRF | ✅ POST + token; ⚠️ token regenerated per shell load; SL logout GET |
| V Headers | ⚠️ XFO/nosniff/referrer/permissions/frame-ancestors; no CSP script policy, no HSTS |
| VI Audit | ⚠️ `issues_history` subset, old value only; no audit of admin/user actions |
| VII Config/secrets | ❌ DB password baked via `SetEnv`; SES keys `sed`-injected into mailer |
| VIII Deployment | ✅ Docker/Helm/probes ⚠️ min replicas 2 with pod-local exports |
| IX Tests | ❌ none |

## Architecture
```
Browser ─► Apache(8080 /postlaunch)
  index.php (shell) ─ session PostLaunch ─ getSession() ─► login.php?do=single_login ◄─ SL redirect ?access_token
       │                                                         │ reads SL DB: sessions.access_tokens, users_references
       ├─ pages/*.php  (fragments + JSON; Disable_Direct_Access → initInternalPage → CSRF)
       ├─ download.php (one-time token)            ├─ healthz.php
  dashboard/index.php ─ session POSTLAUNCH_DASHBOARD_PUBLIC ─ Session_Public ─ modules: login | index | add
  mailer/postlaunch_mailer.php ──(127.0.0.1)──► mailer/webservice/mail.php ──► `mails` table ──► SES SMTP
DB: tool schema (issues, projects, …) + SL schema (cross-DB)
```

## Project Structure
```
index.php, login.php, download.php, healthz.php, .htaccess, custom-apache.conf
includes/        functions.php, class.session.php, session.*.php, db.php, constants.php, database/, excel/, functions_error_handler.php
pages/           issues-*, projects-*, admin-users-*, admin-application-settings, search, filter, vendors-view, task-export-excel
dashboard/       index.php, application.*.php, modules/class.{index,add,login}.php, templates/telus/
php_libraries/   shared libs used by dashboard and mailer (duplicates includes/)
mailer/          postlaunch_mailer.php, webservice/mail.php, PHPMailer
languages/en/definitions.php, scripts/native-*.js, changelog.php
cicd/deployment/ helm (dev|st|pr), skaffold*.yaml, clouddeploy*.yaml;  .github/workflows (sonar, examples)
```

## Deployment
- **Image**: `php:8.3.36-apache`, mysqli, build ARGs written to `conf-enabled/environment.conf` (`SetEnv`), SES placeholders replaced by `sed`. Env names: `DB_HOST DB_USERNAME DB_PASSWORD DB_PORT DB_NAME_POSTLAUNCH DB_NAME_SL`, SES args, `DOMAIN_NAME`.
- **Helm** (`postlaunch-{dev,st,pr}.yaml`): replicas 1, HPA 2–3, PDB 1, 100m/256Mi limits, run as uid 1001, secret `postlaunch-db` via `envFrom`, startup/liveness/readiness `GET /postlaunch/healthz.php:8080`, Cloud SQL proxy sidecar (private IP).
- **Pipelines**: Skaffold + Cloud Deploy (`clouddeploy*.yaml`), `.github/workflows` (sonar `code-analysis.yaml`, example deploy/rollback).
- **Local**: `docker-compose.yaml` maps 80→8080 and mounts the source.
