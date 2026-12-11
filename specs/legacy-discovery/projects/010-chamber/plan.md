# Implementation Plan: Chamber — as-built

**Branch**: `010-chamber` | **Spec**: [spec.md](spec.md)

## Technical Context
- **Language/Version**: PHP 8.3 (`php:8.3.36-apache`), no framework, procedural helpers + module classes.
- **Storage**: MySQL via `mysqli`; four handles in `index.php`: `$DB` (raw, Chamber), `$DB_SECURE` (prepared `Database` wrapper), `$DB_SL`/`$DB_SL_SECURE` (Single Login schema); legacy `$DB_old` used only as SQL builder (`sql_build_array_secure`).
- **Dependencies**: PHPMailer (vendored in `mailer/php_libraries`), `google/cloud-storage` (composer, unused), jQuery/Bootstrap 5/flatpickr front end.
- **Targets**: GKE (TELUS Cloud Deploy), port 8080, Apache `Alias /chamber`.
- **Testing**: none in repo. Sonar scan via reusable workflow (config broken).
- **Scale**: small internal tool; 1–2 replicas, 125m–250m CPU.
- **Constraints**: timezone `Canada/Eastern`; sessions in DB; SMTP via SES.

## Constitution Check

| Principle | Status |
|-----------|--------|
| I Single Login hub | ⚠️ SSO-only, but handoff reads/writes SL DB directly instead of `login_validation` |
| II Auth defence in depth | ✅ Token single-use/60 s, passcode, fingerprint (UA only), idle timeout |
| III Prepared SQL | ⚠️ Wrapper used widely; raw concatenation in `app_get_chamber_bookings_by_id`, `linkSingleLoginAccount`, group-name lookup |
| IV CSRF / GET safe | ❌ CSRF present on forms, but `do=logout` is GET and some actions lack authorization |
| V Headers/cookies/escaping | ✅ CSP nonce, HSTS, nosniff, SameSite=Lax, Secure, HttpOnly |
| VI Audit | ✅ `system_set_audit` on main actions |
| VII Config via env/table | ⚠️ SES keys `sed`-injected into mailer at image build; passcode in DB plaintext |
| VIII Container/pipeline | ⚠️ uid 1001, 8080, Helm/Skaffold/Cloud Deploy ✅; health is `healthz.php` not `keepalive.php`; sonar config broken |
| IX Spec/test discipline | ❌ No tests, no DDL |

## Architecture

```
Browser ─► Ingress ─► Apache :8080 (/chamber alias) ─► index.php (front controller)
                                   │                      ├─ Session_Public (DB sessions)
                                   │                      ├─ modules/ Login | Index | System | Users | Report(stub)
                                   │                      ├─ application.functions.php (domain helpers)
                                   │                      └─ templates/bootstrap5.0
   SL redirect ─► ?module=login&do=single_login&access_token=…
       Login ── reads/clears SL.sessions.access_tokens, SL.users_references ──► Single Login DB
       Index/System/Users ── Chamber DB (booking, users, groups, configuration, audit …)
       Mail: pc_mail_insert_db ─► mails table ─► curl 127.0.0.1:8080/chamber/mailer/chamber_mailer.php ─► SES SMTP
```

## Project Structure
```
index.php, healthz.php, changelog.php, storage.php(dead)
application.{config,dbconfig,functions}.php
modules/        class.{login,index,system,users,report}.php
php_libraries/  functions.main.php, class.session*.php, database/{database,core,mysql}.php, class.cache/browser/passwordValidator
templates/bootstrap5.0/  template.{login,index,system*,users*}.php
languages/en/   dictionaries + email/*.html templates
mailer/         chamber_mailer.php, webservice/mail.php, PHPMailer (loopback-only)
cicd/deployment/ helm/chamber-{dev,pr,st}.yaml, skaffold*.yaml, clouddeploy*.yaml
Dockerfile, custom-apache.conf, php.ini, docker-compose.yaml, init.sh
```

## Deployment
Docker build injects `AWS_SES_*` build args into the mailer; env via Apache `SetEnv`: `DB_HOST, DB_USERNAME, DB_PASSWORD, DB_PORT, DB_NAME_CHAMBER, DB_NAME_SL, DOMAIN_URL, DOMAIN_NAME, PROJECT_ID, BUCKET_NAME`. Helm (`applicationName: chamber`, ns `spectrum-online-tools`, replicas 1, HPA 1–2 @80%, pod/container security context uid/gid 1001, no privilege escalation, drop NET_RAW, liveness/readiness `/healthz.php`). `.github/workflows/code-analysis.yaml` calls the shared Sonar scan; other workflows are `example-*`.

## Complexity / Risk Notes
Mixed legacy DB handles; sync mail via loopback curl without timeout; hard-coded chambers; business rules in JS. See `analysis.md`.

Companion files: research.md, data-model.md, quickstart.md, contracts/http-endpoints.md, tasks.md, analysis.md, checklist.md.
