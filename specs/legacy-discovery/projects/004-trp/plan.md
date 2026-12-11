# Implementation Plan (as-built): TRP

**Branch**: `004-trp` | **Spec**: [spec.md](spec.md)

## Technical Context
- **Language/runtime**: PHP 8.3.36 on `php:8.3-apache`; procedural, no framework, no Composer.
- **Frontend**: server-rendered page fragments + jQuery 4.0.0 (`js/custom_jquery.js`), hash routes (`#projectList-…`, `#score_results-0`, `#adminTool-0`), `dialog`/modal shell in `index.php`.
- **Storage**: MySQL (`DB_NAME_TRP`); SL database (`DB_NAME_SL`) accessed directly; sessions in `php_session_store`.
- **DB access**: `Database` mysqli prepared wrapper (`database/database.php`) and raw `mysqli` (`$DB`) in places.
- **Identity**: SL access_token handoff.
- **Testing**: none.
- **Target**: GKE via Helm/Skaffold/Cloud Deploy; port 8080; Apache `Alias /TRP`.
- **Scale**: dev 1–2, pr 2–3 replicas, PDB in pr.

## Constitution Check
| Principle | Status | Notes |
|-----------|--------|-------|
| I SL identity hub | ⚠️ | Token consumed by direct SL DB access instead of HTTP validation; TRP writes SL `users`/`users_references`. |
| II Auth defence in depth | ⚠️ | Atomic single-use token, passcode, 60 s TTL ✅; Referer-only `Disable_Direct_Access`, inconsistent timeouts. |
| III Prepared SQL only | ⚠️ | Mostly prepared; raw `$DB` queries remain; identifiers interpolated in `sql_build_array_secure`; LIKE on comma lists. |
| IV POST+CSRF for writes | ⚠️ | CSRF on project, result, comment, score, admin; missing on logout/heartbeat POST, `saveUserPreference`, admin check 1. |
| V Secure headers/cookies | ⚠️ | Cookie flags ✅; only X-Frame-Options, nosniff, frame-ancestors; no CSP nonce/HSTS/Referrer-Policy; `expose_php=On`. |
| VI Audit | ⚠️ | `db_changes_log` and `score_history`; no `audit` table entries for login/admin. |
| VII Config via env/table | ❌ | Secrets baked into image via ARG+`SetEnv`; static key in `get_trp_array.php`. |
| VIII Container/pipeline | ⚠️ | uid 1001, probes ✅; `latest` tag; example-named workflows; only dev target; Sonar. |
| IX Spec/test discipline | ❌ | No tests, no DDL, no specs before this one. |

## Architecture
```
Browser ──► SL (login) ──access_token──► /TRP/singleLogin_check_login.php
                                              │ reads/locks SL.sessions, SL.users_references (direct DB)
index.php ► js/custom_jquery.js ─.load/.post─► validation_*.php / score_*.php / admin_tool.php / api/*.php
                                              │            │
                                         TRP DB (Database wrapper)   SL DB (heartbeat, linking)
                          admin check 6 ► trpms_* / rms_* ► tcg_subjects, tdg_requirement, test_cases, versions
```

## Project structure (flat)
```
index.php header.php footer… configuration.php app_functions.php
singleLogin_check_login.php check_session.php healthz.php logs.php
validation_projectList|projectForm|updateProject|validationTool|…TCGSubject|…scopeBundle|…resultForm.php
validationTool_TCGSubjectComment.php update_testcase.php show_req.php past_results.php test_result_summary.php
score_capture|saved|history|results|show_ranking|ranking_project_details.php
admin_tool.php get_trp_array.php changelog.php
api/{getValidationProjectList,getUserPreference,saveUserPreference}.php
database/{database,core}.php php_libraries/class.session_database.php globalsSanitization.php
js/ css/ Dockerfile custom-apache.conf .htaccess php.ini cicd/ .github/workflows/
```

## Deployment
- Dockerfile: ARG DB_*/DOMAIN_* → Apache `SetEnv` in `environment.conf`; copies php.ini (full copy, 76 KB) with `auto_prepend_file=globalsSanitization.php`.
- Helm: `cicd/deployment/helm/trp-{dev,st,pr}.yaml`; Cloud SQL proxy sidecar; workload identity `onlinetools-app-ksa`; probes on `/healthz.php:8080`.
- Cloud Deploy `trp` pipeline: dev only; Skaffold dev and pr profiles; GitHub workflows `code-analysis`, `example-clouddeploy(-pr)`, `example-rollback`.

## Complexity / risk notes
Very large page files (validation tool pages >1,900 lines) mixing SQL, authorisation and HTML; duplicated role logic; comma-wrapped list columns; non-transactional version import.

Companion files: `research.md`, `data-model.md`, `quickstart.md`, `contracts/http-endpoints.md`, `tasks.md`, `analysis.md`, `checklist.md`.
