# Legacy Database Overview

## Confirmed table-name evidence

This is a source-derived **table-name candidate inventory**, not a physical schema
or ownership map. No live database was queried.

| Source area | Confirmed names / query evidence | Evidence |
|---|---|---|
| Common account/session configuration | `audit`, `audit_history`, `attachments`, `attachments_temp`, `configuration`, `groups`, `groups_modules`, `languages`, `mails`, `modules`, `modules_public`, `sessions`, `users`, `users_password_recover`, `users_references`, `info_vendors` | Overlapping `DB_TBL_*` names and empty `TBL_PREFIX` declarations appear in Single Login, Inventory, Project Charter, Testline Inventory, and Chamber `application.config.php`; not every app declares every name. Post Launch dashboard declares a subset. This does **not** prove these applications connect to the same database/schema. |
| RMS | `rms_versions`, `rms_requirements`, `rms_requirement_header`, `rms_req_level`, `rms_issue_level`, `rms_multibrand`, `rms_subjects`, `rms_external_requirements`, `rms_diagram`, `rms_requirement_format` | Names are assigned in `configuration.php`; `req_editor.php`, `delta_generator_result.php`, and exports use these variables in queries. |
| TRPMS | `trpms_versions`, `trpms_subjects`, `trpms_test_cases`, `trpms_multibrand`, `trpms_test_case_header`, `trpms_scope_bundle`, `trpms_scope_bundle_versions`, `test_environments` | Variables are in `configuration.php`; `scope_bundle.php` and `app_functions.php` query them. |
| TRP | `projects`, `brands`, `device_category`, `lab_assignment`, `phases`, `users`, `vendors`, `tcg_subjects`, `test_cases`, `test_case_update`, `versions`, `version_control`, `test_results`, `tdg_requirement`, `tcg_group`, `tcg_subject_test_comment`, `mb_relation`, and SCORE tables | Names are assigned in `configuration.php`; `score_capture.php` reads test items, captured project results, phases, users, and SCORE categories. |
| Issue Tracker | `issues`, `issues_history`, `projects`, `projects_users`, `groups`, `users`, `issues_groups_fields`, `issues_available_fields`, issue lookup tables, `mails`, and `view_issues2` / `view_issues_history` | `modules/class.issues.php`, `includes/functions.php`, and `global/class.session.php` contain the queries and writes. The views are source references; their definitions were not found in a verified schema export. |
| Chamber | `booking`, `booking_history`, `users`, `groups`, `configuration` | `modules/class.index.php` writes booking/history records and checks conflicts through `application.functions.php`. |
| TRP preference APIs | `project_list_preference` | `api/getUserPreference.php` reads the latest user preference; `api/saveUserPreference.php` inserts or updates it. |

The exact source paths and per-application behavior are recorded in the
[project analyses](./projects/).

## Important runtime schema behavior

RMS, TRPMS, and TRP session helpers contain `CREATE TABLE IF NOT EXISTS` for a
session table and call the helper from their Single Login consumer/session paths.
This is a confirmed legacy runtime behavior, not authorization to create or alter
anything during discovery or Foundation work. The exact deployed table name,
environmental impact, and compatibility requirements require owner review.

## Schema and data limitations

No live database connection was made. No production credentials or row data were
read or reported. The repository has an Issue Tracker SQL update/backup file, but no
verified complete schema export for the suite. Therefore physical table ownership,
complete columns, keys/foreign keys, view definitions, stored procedures, triggers,
transaction boundaries, and cross-application read/write ownership remain
**unknown or incomplete**.

Matching table-name constants across application configurations are evidence of
shared naming conventions only. They do not prove one database instance, common
schema version, or a safe future service boundary. Likewise, this inventory does
not resolve dynamic queries, all CRUD operations, or data constraints.

## Required follow-up before architecture approval

1. Complete a read-only table/column/query matrix for all ten applications, with
   source file, function, operation, and confidence for each entry.
2. Obtain an approved, sanitized schema-only export or authoritative data
   dictionary; do not export row data or secrets.
3. Identify actual database endpoints/schema names, table ownership, cross-tool
   writes, transactions, triggers, views, and stored-procedure usage.
4. Review the legacy runtime session-table DDL and confirm provisioning/access for
   local and deployed applications.
5. Do not add a MySQL container, migration framework, or schema changes without
   explicit approval; define backward-compatible rollout and recovery first.
