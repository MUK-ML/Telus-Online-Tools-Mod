# Implementation Plan: Inventory (as-built)

## Technical Context
- **Language/runtime**: PHP 8.3 (`php:8.3.36-apache`), procedural + class-per-module, no framework, Composer only for `google/cloud-storage` (unused).
- **Storage**: MySQL (schema `DB_NAME_IN`) + read access to SL schema (`DB_NAME_SL`). Five handles in `index.php`: `$DB_old`, `$DB`, `$DB_SECURE`, `$DB_SL`, `$DB_SL_SECURE`.
- **Auth**: Single Login handoff; sessions in `php_session_store`.
- **Email**: queue table `mails` → PHPMailer → AWS SES SMTP.
- **Testing**: none. **Target**: GKE behind path `/inventory`, port 8080.

## Constitution Check
| Principle | Status | Note |
|-----------|--------|------|
| I SL identity hub | ✅ | SSO only; reads SL DB directly (tighter coupling than HTTP validation) |
| II Auth defence in depth | ⚠️ | 60 s token, UA fingerprint ✅; `==` compares, plaintext passcode, no IP binding, no per-request `enabled` re-check |
| III Prepared SQL | ⚠️ | `Database` wrapper used widely; concatenation remains (`PurgeSessionTable`, `app_users_data(...'email="'.$email.'"')`, search extra fields, `config_load` escape-string) |
| IV POST + CSRF | ❌ | GET logout, GET request delete, no CSRF on special `transfer-save`, overdue reminder, `import` |
| V Headers/cookies | ⚠️ | Cookies ✅; only `frame-ancestors 'self'`, no CSP nonce/Referrer-Policy/Permissions-Policy; `expose_php=On` |
| VI Audit | ⚠️ | `system_set_audit` stores `var_export($vars+$_SESSION)` (may include tokens/passwords) |
| VII Config from env | ❌ | Dockerfile `sed`-injects SES keys, writes DB secrets to `SetEnv` in image |
| VIII Container standard | ⚠️ | Port 8080, Helm uid 1001, Skaffold/Cloud Deploy ✅; no `USER`, Sonar config wrong (`sonar.language=js`) |
| IX Spec/test discipline | ❌ | No tests, no DDL |

## Architecture
```
Browser ─► SL (login) ─► /inventory/index.php?module=login&do=single_login&access_token=…
                               │ reads SL.sessions.access_tokens, SL.users_references
                               ▼
 Public app (INVENTORY_PUBLIC)  index.php → modules/class.{login,index,inventory,requests,special}.php
 Admin app  (INVENTORY_ADMIN)   admin/index.php → admin/modules/class.{assets,requests,overdue,models,vendors,users,special_inventory,export,administration}.php
                               │
                MySQL: tool schema (+ php_session_store)   SL schema (read; admin user-link writes)
                               │
         mails ─► curl 127.0.0.1:8080 mailer/inventory_mailer.php ─► SES SMTP
```
Flow: front controller → `config_load('all')` → maintenance check → `Session_Public`/`Session` → module class by name → `template_load`.

## Project Structure
```
index.php, application.{config,dbconfig,functions}.php, globalsSanitization.php
modules/            public module classes
admin/              admin front controller, modules/, modules/export_extensions/, templates/telus, languages
php_libraries/      functions.main, session*, validator, passwordValidator, database/*, cache
mailer/             inventory_mailer.php, webservice/mail.php
templates/telus, languages, errors, logs
Dockerfile, custom-apache.conf, php.ini, healthz.php, storage.php, changelog.php
cicd/deployment/    skaffold*.yaml, clouddeploy*.yaml, helm/inventory-{dev,st,pr}.yaml
.github/workflows/  code-analysis.yaml + example-clouddeploy/-pr/-rollback
```

## Deployment
Docker build (build-ARG secrets) → Artifact Registry → Cloud Deploy/Skaffold → Helm (`inventory-pr`: autoscaling 2–3, PDB 1, CPU 100m/mem 192Mi limit, Cloud SQL proxy sidecar, `envFrom` secret `inventory-db`). Probes `/inventory/healthz.php`. Apache alias `/inventory`.

## Risks
Broken access control on public special-inventory actions; build-time secrets; no tests/DDL; synchronous self-HTTP mailer; low memory limit (192Mi vs php `memory_limit` 256M/512M exports).

Companions: `spec.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts\http-endpoints.md`, `tasks.md`, `analysis.md`, `checklist.md`.
