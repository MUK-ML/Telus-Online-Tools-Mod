# Clarifications — TRP

## Resolved from code
| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| R1 | Does TRP have its own login/password? | No. Identity only via SL handoff; users must exist in TRP `users` and be linked in SL `users_references`. | `singleLogin_check_login.php` |
| R2 | How is the SL token validated? | Direct read of the **SL database** (`DB_NAME_SL`) with `SELECT … FOR UPDATE` on `sessions`; checks token, passcode (`config_load('single_login_passcode')`), age ≤ 60 s; clears `access_tokens`. It does **not** call SL's HTTP `login_validation`. | `singleLogin_check_login.php` |
| R3 | Does TRP write to SL data? | Yes: `sessions` (activity, token clear), `users` and `users_references` (auto-link/creation for `telus.com`). | `app_functions.php::linkSingleLoginAccount`, `Update_SingleLogin_Last_Activity` |
| R4 | Roles? | `users.user_type`: 1 Admin, 2 Device Lead, 3 TELUS Lab, 4 mobileLive, 5 Device Evolution, 6 Tech Mahindra, 7 OEM; `user_type.tester_type` (e.g. `,2,4,` = external lab). | `app_functions.php`, `header.php`, `api/getValidationProjectList.php` |
| R5 | Who can create projects? | Admin (1) and Device Lead (2) (button hidden otherwise). | `validation_projectList.php` |
| R6 | Who can edit a result/comment? | Project prime, or a tester whose `user_type` appears in the area/bundle `lab_assignment`; `tester_type=','` is view-only. | `validation_validationTool_resultForm.php`, `validationTool_TCGSubjectComment.php` |
| R7 | Where are secrets/config? | Env vars (Docker ARG → Apache `SetEnv`) plus `configuration` table (`single_login_passcode`, `session_timeout`, `site_application_version`, `cookie_name_public`, `single_login_site_id`). | `Dockerfile`, `configuration.php` |
| R8 | Session store? | MySQL `php_session_store` (auto-created) with TTL 7200 s; TRP `sessions` table for LB-loss recovery. | `class.session_database.php` |
| R9 | Is there a test suite? | No. | repo |
| R10 | Deploy targets? | Helm dev/st/pr values; Cloud Deploy pipeline targets dev only (st/pr commented out). | `cicd/` |
| R11 | Is `webservice.php` present? | No; the `.htaccess` rewrite to it is dead. | `.htaccess` |
| R12 | Does the SDD's "cross-tool JSON API" exist? | Yes: `get_trp_array.php`, protected only by a static `key` query parameter and a Referer check. | `get_trp_array.php` |

## Open questions
| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| Q1 | Is the direct SL DB access intentional (shared DB server/credentials) or legacy? | Couples TRP to SL schema; breaks least-privilege (Constitution I). | Replace by SL `login_validation` HTTP call. |
| Q2 | Authoritative DDL for TRP tables (and TRPMS/RMS tables in the same schema)? | None in repo. | Export from prod and commit baseline. |
| Q3 | Are `trpms_*`/`rms_*` tables in the TRP schema replicas or the same schema as TRPMS/RMS? | Import (check 6) reads them. | Same server, read-only grant. |
| Q4 | What are `login.php`, `preferences.php` referenced by JS but not in repo? | Possible dead code or missing files. | Remove references. |
| Q5 | Who consumes `get_trp_array.php` and with which key? | Static key is a shared secret in source. | Replace with service token; rotate. |
| Q6 | Correct `session_timeout` (changelog says 120 min) vs `$inactive` 3600 s vs store TTL 7200 s vs `gc_maxlifetime` 3600? | Inconsistent effective timeout. | Single configured value. |
| Q7 | SL `site_id` for TRP per environment (changelog: 4)? | Determines `users_references` link. | Read from config only. |
| Q8 | How is SCORE data exported now that the export feature was removed (#344)? | Possible lost capability. | Confirm with product. |
| Q9 | Who rotates `single_login_passcode` and the DB credentials baked into images? | Secret hygiene. | Move to Secret Manager / K8s secrets. |
| Q10 | Are there scheduled jobs or uploads (`uploads/diagrams`, `ext_attachment`) at runtime? | Paths defined but unused here. | Remove if unused. |
| Q11 | Is `user_type` seed data identical across environments? | Role logic is numeric. | Document seed. |
| Q12 | Does fingerprint matching remain required? Changelog #318 says removed, code still matches it in `CheckSession` fallback. | Behaviour vs docs. | Align doc or code. |
