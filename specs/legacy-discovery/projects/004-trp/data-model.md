# Data Model — TRP (inferred from queries; no DDL in repo)

## TRP schema (`DB_NAME_TRP`)
| Table | Key columns | Purpose |
|-------|-------------|---------|
| `users` | `user_id`, `fname`, `lname`, `display_name`, `email`, `user_type`, `external_lab`, `account_status`, `page_transition` | TRP user (no password) |
| `user_type` | `user_type_id`, `display_name`, `tester_type` | Role; `tester_type` comma list (`,2,4,` = external) |
| `vendors` | `vendor_id`, `display_name`, `vendor_user_id` (`,12,13,`) | OEM vendors and their users |
| `projects` | `project_id`, `project_name`, `model_name`, `model_number`, `vendor_id`, `brand_id`, `realization_tier_id`, `device_category_id`, `project_prime_id`, `phase_id`, `project_folder`, `inscope_subject`, `details`, `status`, `is_enabled`, `date_modified` | Validation project |
| `phases` | `phase_id`, `display_name`, `phase_order` | Lifecycle phases |
| `brands`, `device_category`, `realization_tier` | id, `display_name` | Lookups |
| `versions` | `version_id`, `display_name`, `use_header` | Imported TRP versions |
| `version_control` | `project_id`, `phase_id`, `version_id`, `sw`, `hw` | Project/phase → version |
| `lab_assignment` | `project_id`, `phase_id`, `lab_assignment`, `scope_override`, `last_modified` | Assignment string |
| `mb_relation` | `project_id`, `primary_project_id`, `mb_active` | Multi-brand relation |
| `tcg_subjects`, `tcg_group` | id, `display_name` | Test areas / groups |
| `tdg_requirement` | `req_id`, `display_name`, `version` | RMS requirement mirror |
| `test_cases` | `test_case_id`, `subject_ref_id`, `test_case_name`, `test_procedure`, `expected_results`, `tcg_subject`, `tcg_group`, `Version`, `version_control`, `inscope_phases`, `inscope_brands`, `inscope_device_category`, `tier`, `ue_program`, `sim_program`, `multibrand_option`, `tdg_requirement`, `active`, `related_tc_*` | Execution catalog (imported) |
| `test_case_update` | per-test-case metadata overrides | `update_testcase.php` |
| `test_results` | `result_id`, `project_id`, `phase_id`, `test_case_id`, `tcg_subject`, `result_type_id`, `sw_ver`, `hw_ver`, `MIN`, `IMEI`, `tester_id`, `comment`, `date_modified`, `modified_by` | Execution rows |
| `test_result_type` | id, `display_name` | Result outcomes |
| `tcg_subject_test_comment` | project, phase, subject, comment, user | Area comments |
| `project_inscope_subject` | project ↔ subject | Scope list |
| `score_project_items` | project/item, `captured_data DECIMAL(12,2)` | SCORE values |
| `score_history`, `score_ranking`, `score_sub_category`, `score_testcase_item` (`order INT(4)`) | | SCORE audit/ranking/catalog |
| `db_changes_log` | `project_id`, `date`, `details` TEXT | Project audit |
| `configuration` | `configname`, `configvalue`, `configdescription`, `configtype` | Runtime config |
| `sessions` | `session_id`, `phpsessid`, `user_id`, `last_activity`, `last_activity_int`, `module`, `ip_address`, `target`, `fingerprint` | App sessions / LB recovery |
| `php_session_store` | `session_id`, `session_data`, `last_activity`, `updated_at` | PHP session handler (auto-created) |
| `project_list_preference` | `user_id`, `preference` (JSON), `timestamp` | UI filter preference |
| `trpms_versions`, `trpms_subjects`, `trpms_test_cases`, `trpms_scope_bundle_versions`, `rms_*` | | Read-only upstream data for import and bundle scope |

## Relations
Project → vendor, brand, tier, category, prime user, phase; project 1—N `version_control`, `lab_assignment`, `test_results`, `db_changes_log`; `mb_relation` links secondary brand projects to a primary; `test_results` → `test_cases` → `tcg_subjects`/`tdg_requirement`.

## State
- Project: `phase_id` (ordered by `phase_order`), `status`, `is_enabled` (cancelled = 0).
- Session: PHP store (7200 s TTL) + `sessions` row; idle check 3600 s / `session_timeout` min.
- `configuration.site_application_version`.

## Encodings (anti-patterns to preserve until rewrite)
- Comma-wrapped lists: `vendors.vendor_user_id`, `user_type.tester_type`, `test_cases.inscope_*`/`version_control`, `projects.inscope_subject`.
- Lab assignment string: `{subjectId}-{userTypeId},` and `sb.{bundleId}-{userTypeId},`.

## Known DDL deltas (changelog)
`users.external_lab INT(2)`; `lab_assignment.scope_override VARCHAR(200)`; `score_project_items.captured_data DECIMAL(12,2)`; `score_testcase_item.order INT(4)`; `configuration` created; `sessions.ip_address`; `sessions` drops `username` → `user_id` (#282; changelog DDL names schema `wtdc_project_charter` – copy/paste error); `db_changes_log.details` → TEXT; `test_results.date_modified` nullable.

## Cross-schema (SL DB)
Reads/locks `sessions` (`access_tokens`, `passcode`, `time_created`); reads/writes `users_references` (`ref_type='SITE'`, `user_id`, `related_id`, `link_id`); inserts into `users` (telus.com auto-provisioning); updates `sessions.last_activity*`, `module='trp'`.
