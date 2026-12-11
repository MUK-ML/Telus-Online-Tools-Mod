# Implementation Plan — RMS (as-built)

## Technical Context
- **Language/runtime**: PHP 8.3 (`php:8.3.36-apache`), extensions gd, zip, mysqli, exif; Apache `mod_rewrite`, `mod_headers`.
- **Dependencies** (Composer): `google/cloud-storage ^1.30`, `phpoffice/phpspreadsheet ^2.2`. Vendored: `fpdf/`. Front end: jQuery 4.0.0 plus `js/custom_jquery.js`.
- **Storage**: MySQL (schema `trpms_rms`, own DB) plus read/write access to the SL DB (`DB_NAME_SL`) using the same credentials; GCS bucket (`BUCKET_NAME`) for images and export artefacts.
- **Sessions**: DB handler on `php_session_store_rms` (`php_libraries/class.session_database.php`).
- **Auth**: Single Login `access_token` handoff (`singleLogin_check_login.php`); no local password.
- **Testing**: none in the repo. Static analysis through `.github/workflows/code-analysis.yaml` (shared TELUS Sonar workflow). `sonar-project.properties` is malformed.
- **Target**: GKE through Cloud Deploy, port 8080, base path `/RMS/`.
- **Config**: env vars via Apache `SetEnv` from Dockerfile `ARG`s (`DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`, `DB_NAME_SL`, `DB_NAME_RMS`, `DOMAIN_URL`, `DOMAIN_NAME`, `PROJECT_ID`, `BUCKET_NAME`, `CLAMAV_FILE_SCANNER_URL`) and the `configuration` table.
- **Scale**: single-digit replicas; long-running exports (up to 1800 s).

## Constitution Check
| # | Principle | Status | Note |
|---|---|---|---|
| I | SL is the hub | ⚠️ | Handoff is correct (one-time token, passcode, `users_references`), but done by reading the SL DB directly instead of `login_validation`. |
| II | Auth defence | ⚠️ | Delegated to SL. No local brute-force surface. Fingerprint is UA-only. |
| III | Prepared SQL | ⚠️ | `Database` wrapper uses prepared statements throughout; legacy unused `mysqli` handles remain; dynamic table names come from config constants. |
| IV | CSRF on state change | ❌ | Weak `md5(time())` token; no token on delete (`update_req.php` 3/4), `deleteObjectFromCloud.php`, logout. |
| V | Headers, cookies, sanitising | ⚠️ | Good headers/cookie flags; sanitising is a blacklist; several unescaped outputs; no script CSP. |
| VI | Audit | ❌ | No audit table. |
| VII | Config via env and DB | ⚠️ | DB credentials baked into image layers; SL passcode in clear in `configuration`. |
| VIII | Container and pipeline | ⚠️ | uid 1001, 8080, `/healthz.php` probes, Helm/Skaffold/Cloud Deploy all present. Sonar config broken. |
| IX | Spec and test discipline | ❌ | No tests; this spec set is the first. |

## Architecture
```
Browser ──> SL (OIDC / local) ── access_token ──> /RMS/singleLogin_check_login.php
                                                   │ reads SL DB: sessions, users_references
                                                   ▼
index.php (shell, menu by user_type)
  └─ js/custom_jquery.js  .load()/.post()  ──>  page scripts (flat, session + referer guarded)
        req_versions / version_details / subject_summary / req_editor
        subject_requirements(_view) ── update_req / update_ext_req / update_diagram
        update_version / update_subject / update_general_info / update_header
        export_spec_to_pdf / export_cm_to_excel / delta_generator(_result)
        admin_tool / check_session / ajaximage / cloudObjectData / deleteObjectFromCloud
  └─ configuration.php (env, table names, headers, config_load) + application.functions.php
  └─ database/database.php (mysqli prepared wrapper, deadlock retry) ──> MySQL rms + SL
  └─ storage.php (GCS) ──> bucket uploads/diagrams/, export temp files; ClamAV via HTTP
```

## Project structure (flat root)
- Entry and shell: `index.php`, `page_url.php`, `.htaccess`, `js/`, `css/`, `images/`.
- Core: `configuration.php`, `application.functions.php`, `database/database.php`, `validator.php`, `globalsSanitization.php`, `php_libraries/`.
- Auth: `singleLogin_check_login.php`, `check_session.php`.
- Pages and writers: see architecture.
- Exports: `export_*.php`, `fpdf/`, `storage.php`.
- Ops: `Dockerfile`, `custom-apache.conf`, `php.ini`, `init.sh`, `docker-compose.yaml`, `healthz.php`, `cicd/`, `.github/`.
- Leftovers: `uploads/diagrams/*-temp.jpeg`, `rms/index.php`.

## Deployment
- Docker build args → Apache `SetEnv`. `php.ini` is copied to `/usr/local/etc/php` and removed from the web root.
- Helm values per environment (`rms-dev|st|pr.yaml`): `runAsUser: 1001`, `/healthz.php` for startup, liveness and readiness, `envFrom` secretRef, `replicas: 1`. Skaffold (`skaffold.yaml`, `skaffold-pr.yaml`) and Cloud Deploy (`clouddeploy*.yaml`) as per the platform template. Example workflows for deploy and rollback are in `.github/workflows/`.
- `docker-compose.yaml` maps host 80 to 8080 for local use. `init.sh` builds from a `.env` (macOS XAMPP paths).

## Complexity / risk notes
- The single large editor page `subject_requirements.php` (~164 KB) and `update_req.php` (~1500 lines) carry most of the logic and have duplicated revisioning code in `update_ext_req.php` and `update_diagram.php`.
- Comma-string membership, no transactions and no DDL make data repair and migration risky.
