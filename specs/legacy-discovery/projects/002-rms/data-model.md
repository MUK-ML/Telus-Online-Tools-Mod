# Data Model — RMS (inferred; no DDL in repo)

Schema name `trpms_rms` (changelog ALTERs). Table names are constants in `configuration.php`. Columns below are those seen in queries.

## RMS tables
| Table | Key columns | Notes |
|---|---|---|
| `rms_versions` | `ver_id`, `display_name` (unique by check), `inscope_subject` (`,1,2,`), `details`, `status` (0 Open / 1 Closed), `created_by`, `modified_by`, `last_modified` | Subject membership as a string. |
| `rms_subjects` | `subject_id`, `display_name`, `description`, `introduction`, `scope`, `modified_by`, `last_modified` | |
| `rms_requirement_header` | `header_id`, `parent_id`, `subject_id`, `header_name`, `header_index`, audit columns | Tree; siblings ordered by `header_index`. |
| `rms_requirements` | `req_id` (PK), `subject_id`, `subject_ref_id`, `req_version`, `version` (`,1,2,`), `header_id` (-1 = reference), `format_id` (1–4), `bullet_parent_id`, `bullet_index`, `requirement_description`, `req_level` (1–4), `brands` (`::1::2::`), `device_category` (`::1::2::`), `external_requirement` (`::id::`), `diagram` (`::id::`), `internal_comment`, `exclude_from_cm`, `exclude_from_spec`, `created_by`, `modified_by`, `last_modified` | Identity = (`subject_id`, `subject_ref_id`), revision = `req_version`. |
| `rms_external_requirements` | `ext_id`, `subject_id`, `subject_ref_id`, `requirement_description`, `source`, `technical_comments`, `req_level`, `owner`, `req_version`/`version` (same revision model) | Id shown as `<Subject>-Ex-<ref>`. |
| `rms_diagram` | `diagram_id`, `subject_id`, `subject_ref_id`, `display_name`, `description`, `file_name`, revision columns | Id shown as `<Subject>-VA-<ref>`. File in GCS `uploads/diagrams/`. |
| `rms_req_level`, `rms_issue_level`, `rms_multibrand`, `rms_requirement_format` | lookups | Usage of the last three unconfirmed (Q8). |
| `brands`, `device_category` | `brand_id`, `device_category_id` (+ names) | Lookups read by summary and exports (Q3). |
| `users` | `user_id`, `fname`, `lname`, `display_name`, `email` (unique, #67), `user_type`, `account_status`, `external_lab`, `page_transition` | `username` and `password` dropped (#33, #68). |
| `user_type` | `user_type_id`, `display_name`, `tester_type` | |
| `sessions` | `phpsessid`, `session_id`, `user_id`, `last_activity`, `last_activity_int`, `module`, `target`, `fingerprint` | Binds the SL session id and the RMS session id. |
| `php_session_store_rms` | `session_id`, `session_data`, `last_activity`, `updated_at` | Auto-created by `Session_Database`. |
| `configuration` | `configname`, `configvalue` | Keys: `single_login_url`, `single_login_passcode`, `cookie_name_public_rms`, `site_application_version_rms`, `filescanner_status`, `filescanner_alt_url`. |

## Cross-schema (SL DB, `DB_NAME_SL`)
- `sessions` (read `access_tokens`, `user_id` by `session_id`; write `access_tokens=''`, `last_activity`, `last_activity_int`, `module='rms'`).
- `users` (lookup by email) and `users_references` (`user_id`, `related_id`=site id, `link_id`, `ref_type='SITE'`; read at login, insert/update by `admin_tool.php`).

## Relations and state
- `rms_requirements.subject_id` → `rms_subjects`; `header_id` → `rms_requirement_header`; `bullet_parent_id` → `rms_requirements.req_id`.
- Membership: version ↔ subject via `inscope_subject`; version ↔ requirement via `version`; requirement ↔ visual aid/external via `diagram`/`external_requirement`. None has an FK.
- Version state: Open (0) ⇄ Closed (1), both directions allowed server-side.
- Requirement revision state: in place while only open versions reference it; split into a new `req_version` when a closed version references it.

## Known gaps
- No DDL, indexes or FKs in the repo (Q2). Comma-lists block indexing and integrity checks.
- Legacy TRPMS table-name constants remain (Q3).
- `users.account_status` default for new users is undocumented.
