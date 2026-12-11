# Analysis — TRP (as-built)

## Coverage
14 user stories, 23 FRs, 7 NFRs mapped to source. All 10 artifacts present. Unread in full depth: layout/CSS and the longest validation pages (authorisation matrix sampled via grep); treat per-page role matrices as to-be-verified.

## Findings
| Sev | ID | Finding | Ref |
|-----|----|---------|-----|
| High | A1 | SL token consumed by direct SL DB access (shared credentials; coupling; token located via `LIKE` on JSON); differs from SL's documented HTTP validation and from SDD. | `singleLogin_check_login.php` |
| High | A2 | TRP writes SL `users`, `users_references`, `sessions` (cross-DB writes). | `app_functions.php` |
| High | A3 | DB credentials and SL settings baked into image layers via ARG→`SetEnv`. | `Dockerfile`, `skaffold*.yaml` |
| High | A4 | CSRF gaps: logout/heartbeat, `saveUserPreference`, admin check 1 (which also takes `user_id` from POST); `Disable_Direct_Access` relies on spoofable Referer. | `check_session.php`, `api/saveUserPreference.php`, `admin_tool.php` |
| High | A5 | `get_trp_array.php` guarded only by a hard-coded static key in source (value not reproduced here) + Referer. | `get_trp_array.php` |
| Med | A6 | Inconsistent timeouts: 3600 s, `session_timeout` (120 min), 7200 s store, `gc_maxlifetime` 3600. | `configuration.php`, `app_functions.php` |
| Med | A7 | Fingerprint removal (#318) contradicts `CheckSession` fallback; SDD still lists fingerprint. | `app_functions.php`, `changelog.php` |
| Med | A8 | Version import and project create/update not transactional; `die()` leaves partial data. | `admin_tool.php`, `validation_updateProject.php` |
| Med | A9 | Authorisation encoded in numeric `user_type`, comma lists and `LIKE` patterns; duplicated across large pages; OEM/lab filtering partly done in PHP after SQL. | `api/getValidationProjectList.php`, `validation_validationTool*.php` |
| Med | A10 | Security headers limited to XFO/nosniff/frame-ancestors; no CSP nonce, HSTS, Referrer-Policy; `expose_php=On`. | `custom-apache.conf`, `php.ini` |
| Med | A11 | Opening an area materialises results (write on read path). | `validation_validationTool_TCGSubject.php` |
| Low | A12 | Dead `.htaccess` rule to missing `webservice.php`; JS references missing `login.php`/`preferences.php`; `uploads` paths unused; `file_uploads=On`. | `.htaccess`, `js/custom_jquery.js` |
| Low | A13 | `rand()` for fallback usernames; `sanitize_input` strips quotes (data mangling, #327). | `app_functions.php`, `database/core.php` |
| Low | A14 | No tests, no DDL; changelog DDL cites wrong schema `wtdc_project_charter`. | repo, `changelog.php` |
| Low | A15 | Pipeline: dev target only, `example-*` workflow names, image tag `latest`. | `cicd/`, `.github/workflows/` |
| Info | A16 | Positives: single-use atomic token, `hash_equals` CSRF with rotation, prepared statements in most code, admin check server-side (#347), generic DB errors (#350), optimistic concurrency on results. | various |

## Constitution conformance
I ⚠️ (A1, A2) · II ⚠️ (A4, A6) · III ⚠️ (A9; raw `$DB`) · IV ⚠️ (A4, A11) · V ⚠️ (A10) · VI ⚠️ (no `audit` table use) · VII ❌ (A3, A5) · VIII ⚠️ (A15) · IX ❌ (A14).

## Ambiguities carried forward
Q1–Q12 in `clarifications.md`, especially Q1 (direct SL DB), Q3 (TRPMS/RMS table ownership), Q5 (sibling API consumers), Q6 (timeouts).

## Verdict
Functionally complete and documented. Not constitution-conformant on VII and IX; highest priority: T101–T105.
