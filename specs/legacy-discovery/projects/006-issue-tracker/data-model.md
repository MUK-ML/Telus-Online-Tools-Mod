# Data Model: Issue Tracker (as-built, inferred)

No DDL exists in the repo; tables are inferred from queries. Columns listed are those observed; others exist (`issues` is wide, field set driven by `issues_available_fields`). Prefix `TBL_PREFIX` is empty.

## Issue Tracker schema

| Table / view | Key columns (observed) | Notes |
|---|---|---|
| `issues` | issue_id, project_id, number, user_id, oem_id, status_id, resolution_id, priority, technical_impact, technical_probability, technical_total_impact, telus_bussiness_impact, category_id, brief, technical_description, *_actions, date_added, date_modified, date_closed, deleted, deleted_date, delete_comments, status_internal, readonly, readonly_date, locked_by, last_modification_by, mb_brands | `number` = MAX+1 per project (race-prone) |
| `view_issues2`, `view_issues_history` | joined views | read in `GetIssue` |
| `issues_history` | issue_id, changed_field, old_value, date_changed, user_id | |
| `projects` | project_id, name, oem_id, user_id (owner) … | |
| `projects_users`, `projects_groups` | project_id, user_id / group_id | project ACL |
| `users` | user_id, group_id, firstname, lastname, email, enabled, last_activity, preferences (JSON) | no password |
| `groups` | group_id, modules (bitmask), categories (`;` list), change_technical_impact | group 1 = super admin |
| `modules` | module_id, name, access | |
| `sessions` | session_id, user_id, ip_address, fingerprint, last_activity_int … | IT session recovery |
| `php_session_store` | id, session_data, timestamps | PHP session handler |
| `configuration` | name/value | keys: session_timeout, date_gmt, cookie_name, site_maintenance, files_delete_temp, issues_locking_time, single_login_url/passcode/site_id, mail_enabled, mail_method, mail_from, site_application_name, attachment_backup_url |
| `audit` | user_id, module, date_added, action, description, ip_address, browser | |
| `mails` | mail_id, mail_from, mail_to, mail_subject, mail_body, mail_date, mail_sent, mail_sent_date, mail_send_at, module | queue |
| `notifications` | notification_id, user_id, notification, severity, date_expiry | |
| `attachments`, `attachments_temp` | attachment_id, related_id, filename, real_filename, file_ext, filesize; file_hash | |
| `users_filters`, `users_profiles`, `system_profiles` | saved filters / profiles | |
| `issues_available_fields`, `issues_groups_fields`, `issues_index_fields`, `issues_index_groups_fields` | field_id, http_field_name, field_html_type, is_required, display_on, read_only_on_edit, access | drives forms and list |
| Lookups | phases(+categories), bands, carriers, oems, technologies, functional_areas(+categories), impact_categories, technical_probability, technical_impact, telus_impact, telus_status, likelihood, bounced, info_brands, device_types, projects_software_versions, mb_relation, export_tip_document(_main), reports(+categories) | |
| Legacy | old_passwords, dictionary | probably dead |

## Single Login schema (shared, cross-DB)
| Table | Used for |
|---|---|
| `sessions` | read `access_tokens`, `user_id`; **written** (blank token, logout activity) |
| `users` | read by email; **inserted** for new `@telus.com` users |
| `users_references` | `ref_type='SITE'`, user_id, related_id = site id, link_id; **inserted** |
| `info_sites` | site name for logout labels |

## TRP schema
Accessed via `$DB_trp`; exact tables unknown (open question Q2).

## State rules
- Status ids with code meaning: 1 Open, 3 Waived, 4 Deleted, 6 Open-like.
- Issue lock: `readonly` + `readonly_date` + `locked_by`, expires after `issues_locking_time` min.
- `priority = f(technical_impact, telus_bussiness_impact)`; `technical_total_impact = f(impact, probability)`.
