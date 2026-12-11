# Implementation Plan: TRPMS (as-built)

**Branch**: `003-trpms` | **Spec**: [spec.md](spec.md) | **Source**: `D:\share-online\online-tools-trpms\online-tools-trpms`

## Technical Context
- **Language**: PHP 8.3 (`php:8.3.36-apache`), procedural pages, jQuery front end (`js\custom_jquery.js`)
- **DB**: MySQL via `mysqli` (legacy `$DB`) and prepared-statement wrapper `database\database.php` (`Database::query/findOne/findAll`)
- **Libraries** (`composer.json`): `phpoffice/phpspreadsheet ^2.4.8`, `google/cloud-storage ^1.42`, `maennchen/zipstream-php ^3.1`; `vendor\` committed
- **Storage**: GCS bucket via `storage.php` (`Storage`)
- **Config**: env (`DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`, `DB_NAME_TRPMS`, `DB_NAME_SL`, `DOMAIN_URL`, `DOMAIN_NAME`, `PROJECT_ID`, `BUCKET_NAME`) plus `configuration` table keys (`single_login_url`, `single_login_passcode`, `cookie_name_public_trpms`, `site_application_version_trpms`)
- **Tests**: none
- **Target**: GKE (Helm dev/pr/st), Cloud Deploy, Skaffold

## Constitution Check

| Principle | Status |
|-----------|--------|
| I SL hub | ⚠️ Handoff works but bypasses S2S `login_validation`; reads/writes SL DB directly |
| II Auth defence | ⚠️ Token/passcode/timeouts OK; no server-side authorization |
| III Prepared SQL | ⚠️ Mostly `Database` prepared; some string-built SQL (`get_all_ver_data`, `get_all_ver_scope_bundle_data`) |
| IV CSRF | ❌ `md5(time())`, single token, `==`, some writes unprotected, referer-only check |
| V Secure headers | ⚠️ CSP with `unsafe-inline/eval`, no nonce; `globalsSanitization.php` unused |
| VI Audit | ❌ No audit table |
| VII Env config | ⚠️ DB ARGs baked via `SetEnv`; passcode in DB |
| VIII Container | ✅/⚠️ 8080, uid 1001, probes, Helm/Skaffold/Cloud Deploy, Sonar; health has no DB check; path differs from SL standard |
| IX Spec/tests | ❌ No tests |

## Architecture

```
Browser ── hash router (custom_jquery.js) ── $.load / $.post
   │
   ▼
index.php shell ──► page fragments (trp_versions, version_details, subject_trp, scope_bundle …)
   │                       │
   │                 update_*.php (POST, text "updateResult_N")
   ▼                       ▼
configuration.php ─► app_functions.php ─► Database (mysqli)
   │                                   ├─ TRPMS schema (trpms_*, users, sessions)
   │                                   ├─ RMS tables (same schema, read)
   │                                   └─ SL schema (sessions, users_references, users)
   └─ storage.php ─► GCS (uploads/temp/*.xlsx)
Single Login ─► singleLogin_check_login.php?access_token=…
```

## Project structure (flat)
- Entry/shell: `index.php`, `configuration.php`, `app_functions.php`, `page_url.php`, `check_session.php`, `healthz.php`
- Auth: `singleLogin_check_login.php`, `php_libraries\class.session_database.php`
- Pages: `trp_versions.php`, `trp_editor.php`, `version_details.php`, `subject_summary.php`, `subject_trp.php`, `subject_trp_view.php`, `scope_bundle.php`, `scope_bundle_view.php`, `admin_tool.php`, `changelog.php`, `help_*.php`
- Writes: `update_version.php`, `update_subject.php`, `update_general_info*.php`, `update_header.php`, `update_testcase.php`, `update_scope_bundle.php`
- Tools: `delta_generator*.php`, `req_mapping_checker.php`, `req_map_check_result*.php`, `ajax_req_list.php`, `export_*_to_excel.php`
- Support: `validator.php`, `globalsSanitization.php` (unused), `database\database.php`, `storage.php`

## Deployment
- `Dockerfile` (apache, mod_rewrite/headers, mysqli+zip, `Alias /TRPMS`, port 8080), `docker-compose.yaml`/`init.sh` for local
- `cicd\deployment\helm\trpms-{dev,pr,st}.yaml`: runAsUser 1001, no privilege escalation, probes `/healthz.php:8080`, autoscaling/PDB (pr)
- `skaffold*.yaml`, `clouddeploy*.yaml`, `.github\workflows` (code-analysis, deploy, rollback)

## Complexity / risk notes
- CSV and JSON columns replace relational tables; revision logic is intricate and non-transactional.
- Giant pages (`subject_trp.php` ≈ 136 KB) mix HTML, SQL and JS.

Companion files: `research.md`, `data-model.md`, `quickstart.md`, `contracts\http-endpoints.md`, `tasks.md`, `analysis.md`, `checklist.md`.
