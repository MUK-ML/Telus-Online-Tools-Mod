# Implementation Plan (As-Built): Project Charter

## Technical Context
- **Language/runtime**: PHP 8.3 (Apache, `php:8.3.36-apache`), procedural + class-per-module, no framework.
- **Dependencies** (`composer.json`): `google/cloud-storage ^1.30`, `phpoffice/phpspreadsheet 2.4.8`; bundled fpdf, PHP_XLSXWriter, chartdirector, old PHPMailer.
- **Storage**: MySQL (5 configured schemas: PC, SL, TRP, IT, As-Built; only PC and SL connected in `index.php`), GCS for attachments.
- **DB access**: three layers — legacy `$DB_old`, raw mysqli `$DB`, prepared wrapper `$DB_SECURE` (plus `$DB_SL`, `$DB_SL_SECURE`).
- **Auth**: SL access-token handoff.
- **Testing**: none. **Platform**: GKE via Cloud Deploy/Helm.

## Constitution Check

| Principle | Status | Note |
|-----------|--------|------|
| I SL as hub, server-to-server validation | ⚠️ | Reads SL DB directly (needs SL DB credentials) |
| II Defence in depth login | N/A | No local login; fingerprint = UA only |
| III Prepared SQL | ⚠️ | Concatenation in `Session_Public`, `ws_singlelogin`, `ws_linkgoogle`, quick search |
| IV CSRF / state-changing POST | ⚠️ | `md5(time())`; GET logout; missing on several charter actions |
| V Security headers | ⚠️ | 3 headers only |
| VI Audit | ✅/⚠️ | `system_set_audit` widely used |
| VII Config via env/secrets | ⚠️ | ARGs baked in image; SES keys `sed`-injected |
| VIII Container/CI | ⚠️ | Only dev target; Sonar config is JS |
| IX Tests | ❌ | None |

## Architecture
```
Browser -> Apache(/pc) -> index.php
   -> config + DB connect (PC, SL) -> DB session (php_session_store)
   -> app_check_timeout / Session_Public -> modules_public lookup
   -> modules\class.<module>.php  -> application.functions.php (data layer)
        |-> PC MySQL     |-> SL MySQL (tokens, users_references)  |-> GCS  |-> ClamAV URL  |-> mails table -> SES
webservice/<module>/<id> -> webservice.php -> RestUtils::checkAuth -> webservices\class.ws_*.php
```

## Project Structure
```
index.php, webservice.php, healthz.php, application.{config,dbconfig,functions}.php
modules/ class.{login,index,account,project,charter,schedule,search,parser,asbuilt,export}.php
php_libraries/ session, db, validator, restutils, storage, mail helpers
webservices/ class.ws_*.php      reports/ class.export.*.php
mailer/ pc_mailer.php, jobs, webservice   admin/ (separate admin app)
templates/{bootstrap,bootstrap5.0,telus}  languages/en  help/  changelog.php
Dockerfile custom-apache.conf .htaccess cicd/ .github/workflows
```

## Deployment
- Build args -> Apache `SetEnv` (`environment.conf`); port 8080, `Alias /pc`, root redirects to `/pc/`.
- Helm dev: 1 replica, HPA 1–2 (80%), 750m/2Gi, non-root, Cloud SQL proxy sidecar, secret via `envFrom`, workload identity.
- Probes `/pc/healthz.php`.
- Sonar workflow on master (config mismatched).

## Complexity Notes
Very large modules (charter ≈193 KB, parser ≈208 KB, schedule ≈193 KB), mixed DB layers, logic in templates (`template.charters.php` ≈413 KB).
