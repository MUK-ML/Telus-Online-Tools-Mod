# Implementation Plan: Single Login — as-built architecture

## Technical Context
- **Language**: PHP 8.3 (`php:8.3.36-apache`), no framework (custom MVC-ish).
- **Storage**: MySQL via mysqli. `Database` wrapper (prepared statements) plus legacy `$DB_old` and `$DB`. Session store `php_session_store`.
- **Dependencies**: `firebase/php-jwt`, PHPMailer, Bootstrap 5, jQuery.
- **Targets**: Linux container, port 8080, behind LB, K8s (Helm, Skaffold, Cloud Deploy).
- **Testing**: none. **Scale**: internal users, tens to hundreds.
- **Constraints**: reads the other 10 tool schemas (`targetdb_config`).

## Constitution Check
| Principle | Status |
|---|---|
| I Hub | ✅ |
| II Auth defence | ✅ (JWT signature ❌) |
| III Prepared SQL | ⚠️ legacy concat in `class.session_public.php` |
| IV CSRF | ✅ (`login_validation` is a GET with a secret) |
| V Headers | ✅ |
| VI Audit | ✅ |
| VII Config | ⚠️ SES key `sed` at build |
| IX Tests | ❌ none |

## Architecture
```
Browser ─► Apache(8080) ─► index.php (front controller)
  bootstrap: DB session → config_load → security headers → maintenance → jobs
  Session_Public → module (modules_public / modules) → class.<module>.php → templates/bootstrap
Modules: login, index(dashboard), tools(S2S), users, system, account, logout
Libs: class.sso / authWrapper (OIDC), session_public / session_database, passwordValidator, Database
Side: mailer/ (webservice localhost-only + SES sender), api/test-password.php, keepalive.php
```
Login flows: OIDC (`sso/login.php` → IdP → `sso/callback.php` → `do=sso_login`) or local (`ProcessLogin` → MFA → session).
Tool launch: `AccessTool` → token in `sessions.access_tokens` → redirect → tool calls `tools/login_validation`.

## Project structure (source)
```
index.php  application.{config,dbconfig,functions}.php  keepalive.php
modules/class.{login,index,tools,users,system,account}.php
php_libraries/{class.sso,class.authWrapper,class.session_*,class.passwordValidator,database/*,PHPMailer}
sso/{login,callback}.php  api/test-password.php  mailer/  templates/bootstrap/
Dockerfile  custom-apache.conf  php.ini  cicd/deployment/helm/*.yaml  skaffold.yaml  .github/workflows
```

## Deployment
Docker build ARGs → Apache `SetEnv`. Helm per env (replicas, 1001 uid, probes `/single_login/keepalive.php`). Alias `/single_login`. Custom root CA at `/etc/config/root-ca.pem` is mounted by an init container.

## Complexity / risk notes
Cross-DB reads from SL to every tool is the largest coupling and blocks independent rewrites.

Companion files: `research.md`, `data-model.md`, `contracts/http-endpoints.md`, `quickstart.md`.
