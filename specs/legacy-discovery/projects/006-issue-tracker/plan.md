# Implementation Plan: Issue Tracker (as-built)

**Spec**: [spec.md](spec.md) | **Status**: documents existing system V1.8.4

## Technical Context
- **Language/runtime**: PHP 8.3.36 (Apache, `php:8.3.36-apache`), custom 2009-era MVC-ish framework, mysqli.
- **Data**: MySQL, three schemas on one host: Issue Tracker (`DB_NAME_ISSUE_TRACKER`), Single Login (`DB_NAME_SL`), TRP (`DB_NAME_TRP`). No DDL in repo.
- **Libraries**: Composer: `google/cloud-storage`, `phpoffice/phpspreadsheet`. Vendored: PHPMailer, PHPExcel/Excel reader+BIFF writer, FPDF, ChartDirector, pChart, getid3, MooTools/jQuery.
- **Storage**: GCS bucket (attachments, generated Excel/PDF), local `upload/`, `export/` temp dirs.
- **Integrations**: Single Login (direct DB), ClamAV REST, AWS SES SMTP, TRP DB.
- **Testing**: none.
- **Deployment**: Docker → GKE via skaffold/Cloud Deploy, helm values dev/pr/st, probes `/healthz.php:8080`.

## Constitution Check (v1.0.0)

| Principle | Status | Notes |
|-----------|--------|-------|
| I Single Login Is the Identity Hub | ⚠️ | No local passwords (good), but validates by reading/writing SL DB directly instead of `login_validation`. |
| II Defence in Depth for Authentication | ⚠️ | Single-use 60 s token + passcode + disabled check; but non-constant-time compare, token burn on failure, `SID` session-id override, UA-only fingerprint. Authorization gaps: module check disabled in `issues`, user 1 / project -1 bypass, attachment IDOR. |
| III Safe Data Access | ⚠️ | Prepared statements in newer code; concatenated SQL in `class.session.php`, `config_load`, legacy `GetData`/`SaveData`. |
| IV CSRF on State Changes | ❌ | `md5(time())` single token, `==`, GET deletes; attachment delete and temp-delete lack token. |
| V Secure by Default HTTP | ❌ | No app headers; only Apache X-Frame-Options + CSP frame-ancestors; `expose_php=On`. Cookie flags OK in php.ini. |
| VI Auditability | ⚠️ | Audit exists but dumps session/request vars (incl. CSRF token, SL session id). |
| VII Configuration via Environment and DB | ❌ | Config table + env used, but DB creds as build ARG/`SetEnv`; SES keys `sed`-injected into source in image. |
| VIII Container and Pipeline Standard | ⚠️ | Dockerfile/helm/Cloud Deploy/probes present, non-root; secrets in layers; `php.ini` copy retained; unpinned scanning. |
| IX Spec and Test Discipline | ❌ | No tests; Sonar config targets JS; this spec is the first. |

## Architecture
```
Browser → Apache (/issues alias, 8080) → index.php (front controller)
  → http_parse_incoming → Session_Database → Session::CheckSession
  → modules\class.<module>.php (dispatch on action) → templates\original (HTML)
DBs: $DB(IT) $DB_SL(Single Login) $DB_trp(TRP)
GCS ← Storage ← attachments/export ;  ClamAV ← Storage::scanFileForViruses
issues save → mails table → cURL mailer/issues_mailer.php → 127.0.0.1:8080 mailer/webservice/mail.php → SES SMTP
```
Login: SL → `module=login&do=single_login&access_token` → `Login::SingleLogin` (reads SL `sessions`) → local session.

## Project Structure
```
index.php  healthz.php  graphs.php  changelog.php  globalsSanitization.php (dead)
includes/ constants.php dbconfig.php functions.php global/{class.session,class.data,functions}.php
modules/  class.{index,issues,tip,projects,groups,users,administration,export,import,reports,attachments,notifications,login}.php
php_libraries/ class.storage.php class.validator.php class.session_database.php PHPMailer …
mailer/ issues_mailer.php webservice/mail.php
mobile/ templates/original lang/ graphs/ help/ js_apis/
cicd/deployment/{clouddeploy*,skaffold*}.yaml helm/issue-tracker-{dev,pr,st}.yaml  .github/workflows
Dockerfile custom-apache.conf .htaccess docker-compose.yaml init.sh php.ini
```

## Deployment
Image from `Dockerfile`; Apache `Alias /issues`, `RedirectMatch ^/$ /issues/`; build args become `SetEnv`; helm runs as uid 1001; probes hit `/healthz.php`. Workflows: `code-analysis` (Sonar, JS config), Cloud Deploy dev/PR/rollback.

## Complexity / Risks
Cross-DB coupling (3 schemas), legacy libs, no tests, secrets in image, undocumented DDL, unknown mail scheduler.
