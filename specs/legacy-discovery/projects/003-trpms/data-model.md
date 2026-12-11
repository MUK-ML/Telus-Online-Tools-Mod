# Data Model — TRPMS (inferred from queries; no DDL in repo)

## TRPMS tables

| Table | Key columns | Purpose |
|-------|-------------|---------|
| `users` | `user_id`, `fname`, `lname`, `display_name`, `email`, `user_type`, `account_status` | Local user directory (linked to SL) |
| `user_type` | `user_type_id`, `display_name`, `tester_type` | Role lookup |
| `configuration` | `configname`, `configvalue` | Keys: `single_login_url`, `single_login_passcode`, `cookie_name_public_trpms`, `site_application_version_trpms` |
| `sessions` | `phpsessid`, `session_id`, `user_id`, `last_activity`, `last_activity_int`, `module`, `target`, `fingerprint` | Active session registry |
| `php_session_store_trpms` | `session_id`, `session_data`, `last_activity`, `updated_at` | PHP session handler store (auto-created) |
| `trpms_versions` | `ver_id`, `rms_ver_id`, `display_name`, `inscope_subject` (",1,2,"), `details`, `status` (0 Open/1 Closed), audit cols | TRP versions |
| `trpms_subjects` | `tcg_subject_id`, `display_name`, `Description`, audit cols | Test areas |
| `trpms_test_case_header` | `header_id`, `parent_id`, `subject_id`, `header_name`, `header_index`, audit cols | Nested section headers |
| `trpms_test_cases` | `test_case_id`, `tcg_subject`, `subject_ref_id`, `Version`, `version_control`, `header_id`, `order_index`, `test_case_name`, `test_description`, `preconditions`, `test_procedure`, `expected_results`, `comment`, `time_required`, `ue_program`, `sim_program`, `inscope_phases`, `core`, `v1`, `tier`, `inscope_brands`, `multibrand_option`, `inscope_device_category`, `tdg_requirement`, `test_environment`, `requires_logging`, `related_tc_trp_id`, `related_tc_ref_id`, audit cols | Test cases and revisions |
| `trpms_scope_bundle` | `scope_bundle_id`, `display_name`, `Description`, audit cols | Bundle definition |
| `trpms_scope_bundle_versions` | `scope_bundle_id`, `ver_id`, `test_cases` (JSON `{subject:"ref,ref"}`), `modified_by`, `last_modified` | Bundle content per version |
| `test_environments` | `environment_id`, `environment_name`, `enable`, `custom_order` | Environment lookup |
| `brands`, `realization_tier`, `device_category`, `phases` | status flags, ids | Scope lookups |
| `trpms_multibrand`, `db_changes_log` | — | Declared; usage unconfirmed |

## Cross-tool (same schema; read-only here)
`rms_versions`, `rms_requirements`, `rms_requirement_header`, `rms_subjects`, `rms_multibrand`, `rms_req_level`, `rms_issue_level`, `rms_external_requirements`, `rms_diagram`, `rms_requirement_format`.

## Cross-schema (SL, `DB_NAME_SL`)
`sessions` (read `access_tokens`, `user_id`; clear token; write `module='trpms'` activity), `users_references` (`user_id`, `related_id`, `link_id`; written on link), `users` (read by e-mail).

## Declared legacy names (usage unconfirmed)
`projects`, `lab_assignment`, `vendors`, `tcg_subjects`, `test_cases`, `versions`, `version_control`, `test_results`, `tdg_requirement`, `tcg_group`, `tblmappingtcgtotdg`, `tbltcg_test_cases`.

## Relations
- Version ↔ TestCase: many-to-many via CSV `version_control`.
- Version ↔ Subject: CSV `inscope_subject`.
- TestCase → Header → Subject; headers nest via `parent_id`.
- TestCase ↔ RMS requirements: CSV `tdg_requirement`.
- TestCase identity: (`tcg_subject`, `subject_ref_id`) stable across revisions; `Version` increments.
- ScopeBundle × Version → JSON test-case selection.

## State
- Version: Open(0) ↔ Closed(1).
- Test case: edited in place while only in Open versions; forked when in a Closed one.
- Phases 1–6; device categories 1 Standalone, 2 Module, 3 Integration; brands 1 TELUS, 2 Koodo; RTST counts tier ≥ 2.

## Known DDL deltas (from `changelog.php`)
`time_required` SMALLINT UNSIGNED DEFAULT 5; `v1` TINYINT(1); `test_environment` VARCHAR(120); `requires_logging` TINYINT(1); `related_tc_trp_id`/`related_tc_ref_id` INT(10); `test_environments` table; phase 6 (MR V1).

## Open data questions
Types, indexes and FKs unknown (Q3); `test_environment` validated numeric but bound as string.
