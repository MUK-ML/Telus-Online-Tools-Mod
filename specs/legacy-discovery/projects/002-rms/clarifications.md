# Clarifications — RMS

## Resolved from code
| # | Question | Answer | Evidence |
|---|---|---|---|
| 1 | Does RMS call SL `tools&do=login_validation`? | No. It reads the SL DB directly (`sessions.access_tokens`, `users_references`) using the same DB credentials and `DB_NAME_SL`. | `singleLogin_check_login.php` |
| 2 | Is the token single-use? | Yes. `access_tokens` is cleared before validation. TTL is 60 s. Comparison uses `hash_equals`. | `singleLogin_check_login.php` |
| 3 | Where do sessions live? | DB table `php_session_store_rms` (auto-created, TTL 7200 s). A separate RMS `sessions` row binds RMS and SL session ids. | `php_libraries/class.session_database.php`, `application.functions.php` |
| 4 | Idle timeout? | 3600 s (`$inactive`). | `application.functions.php` |
| 5 | Fingerprint? | sha256 of User-Agent only. | `application.functions.php`, changelog #91/#92 |
| 6 | Is there a front controller or module classes? | No. Flat page scripts are loaded into `#internal-wrapper` by jQuery from `js/custom_jquery.js` (hash routing). | `index.php`, `js/custom_jquery.js` |
| 7 | Is role authorization enforced server-side? | No. `check_allow_user_type()` exists but is never called. Roles only hide buttons. | `application.functions.php`, `index.php`, `req_versions.php` |
| 8 | Which actions have CSRF? | Add/edit in `update_req.php` (types 1,2), `update_ext_req.php`, `update_diagram.php`, `update_version.php`, `update_subject.php`, `update_general_info.php`, `update_header.php`, `admin_tool.php`, `ajaximage.php`. Not: `update_req.php` types 3/4, `deleteObjectFromCloud.php`, `check_session.php` logout. | respective files |
| 9 | CSRF token quality? | `md5(time())`, one token per session, compared with `hash_equals`. Regenerated only by `admin_tool.php`. | `application.functions.php` |
| 10 | What does "delete requirement" do? | Removes the version id from the `version` list. The row is never deleted. | `update_req.php` type 3 |
| 11 | How does closing work? | Closed versions' rows are not edited in place. Edits create `req_version+1`. The closed lock is enforced for requirements, but a version can be reopened by POST. | `update_req.php`, `update_version.php` |
| 12 | Are external requirement attachments supported? | No (removed, changelog #77). | `update_ext_req.php`, `changelog.php` |
| 13 | Is there audit logging? | No. Only `created_by`, `modified_by`, `last_modified`. | all `update_*.php` |
| 14 | Image storage | GCS bucket from `BUCKET_NAME` env, folder `uploads/diagrams/`. | `storage.php`, `ajaximage.php` |
| 15 | Probe path | `/healthz.php` for startup, liveness and readiness. | Helm values `cicd/deployment/helm/rms-*.yaml`, `healthz.php` |
| 16 | Pod user and port | uid 1001, Apache on 8080, `Alias /RMS`. | Helm values, `custom-apache.conf`, `Dockerfile` |
| 17 | Is DB DDL in the repo? | No. Schema is inferred from queries and changelog ALTERs (schema `trpms_rms`). | `changelog.php` |

## Discrepancies with `docs/02-rms/SDD.md`
| # | SDD says | Code does |
|---|---|---|
| D1 | Token validated against SL (generic). | Direct SL DB read (see #1). |
| D2 | "Authorization by role + session". | Roles are UI-only (see #7). |
| D3 | CSRF on all mutating requests. | Gaps in #8. |
| D4 | Admin creates users who must exist in SL. | The local user is created first. The SL link is best-effort and the admin sees a notice. |
| D5 | External requirement attachments (FR-011). | Removed. |
| D6 | Fingerprint "session fingerprint". | UA-only. |
| D7 | Object access limited to authenticated sessions. | View is prefix-limited; delete and export-download accept any object name. |
| D8 | Docs describe a `modules/` style app (suite template). | RMS is a flat page set. |

## Open questions
| # | Question | Why it matters | Suggested default |
|---|---|---|---|
| Q1 | Value of `cookie_name_public_rms`? The code hard-codes `PHPSESSID` in `singleLogin_check_login.php`. | Session cookie naming and collisions with SL on the same domain. | Make the cookie name a single config constant. |
| Q2 | DDL, indexes and FK of the RMS schema, and the default of `users.account_status`. | `admin_tool.php` check 5 does not set it. | Export DDL into `data-model.md` and migrations. |
| Q3 | Table names of `brand_table` and `category_table` and whether the legacy TRPMS tables are still needed. | `configuration.php` defines many unused names. | Drop unused names after confirming. |
| Q4 | Which bucket is used in prod? `configuration.php` hard-codes a public PoC URL for `$diagram_path`. | Data exposure if used. | Remove hard-coded URL. |
| Q5 | Who owns the ClamAV service and `filescanner_alt_url`? | Upload safety. | Treat scanner as mandatory in prod. |
| Q6 | Should RMS use SL `login_validation` instead of reading the SL DB? | Principle I coupling and shared DB credentials. | Yes (T108). |
| Q7 | Are user types 4 and 6 used by any rule? Only `admin_tool.php` (1–8 regex) and the menu know them. | Matrix for authorization. | Define a role matrix in `spec.md`. |
| Q8 | Are `rms_issue_level`, `rms_multibrand` and `rms_requirement_format` used? | Dead tables. | Confirm and remove. |
| Q9 | Is `webservice.php` (rewrite target) planned? | Dead rewrite. | Remove the rule. |
| Q10 | Should closing a version be irreversible? | Immutability of exports. | Yes; server-enforce. |
| Q11 | Is the app version string in `configuration` the only version marker? | Release traceability. | Add build version in image label. |
| Q12 | Are the exports in GCS temp objects cleaned if never downloaded? | Storage growth and cross-user reads. | Add lifecycle rule and per-user prefix. |
