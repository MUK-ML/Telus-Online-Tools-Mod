# Data Model (inferred from queries; no DDL in repo)

## Tool DB (`DB_NAME_POSTLAUNCH`)
| Table | Key columns | Purpose |
|---|---|---|
| `users` | user_id PK, group_id, username?, firstname, lastname, email, enabled, last_activity | Local accounts (created by admin; linked to SL by email) |
| `groups` | group_id PK, name, access? | Groups; group 1 = admin in code |
| `modules` | module_id, parent_id, menu_alias, href, css_class, function_name, show_order, access | Menu tree |
| `sessions` | session_id, phpsessid, user_id, last_activity, last_activity_int, module, ip_address, fingerprint | Local login rows |
| `php_session_store` | id, data, timestamp | PHP sessions (TTL 7200 s) |
| `configuration` | configname, configvalue | Keys: `site_application_name/version/desc`, `single_login_url`, `single_login_passcode`, `single_login_site_id`, `session_timeout`, `date_format_session`, `cookie_name`, `files_delete_temp`, `site_path`, `site_maintenance`, `mail_enabled`, `mail_from`, `admin_email`, `admin_name`, `new_issue_recipients` (`;`-list), `users_mail_allow_duplicates`, `template`, `site_copyright` |
| `issues` | issue_id PK, brief, detail, comments, activities, created_on, discovered_date, date_closed, date_root_cause, date_fixed, reported_by, user_id, area_id, technology_id, band_id, carrier_id, priority, status_id, status_2, related_to (UNDETERMINED/BOTH/DEVICE/NETWORK), devices (`id|id|…`), info_text (JSON `devices`,`vendors`,`devices_long`), keywords, brands (bitmask), projects (legacy bitmask), deleted | Issues |
| `issues_history` | issue_id, changed_field, old_value, date_changed, user_id | Old values of 14 fields |
| `projects` | project_id PK, vendor_id, name, model, bits, is_enabled, (image, custom_order seen in dashboard) | Devices |
| `vendors` | vendor_id, vendor_name | Manufacturers |
| `functional_areas` | area_id, name | Catalog |
| `technologies` / `bands` / `carriers` | *_id, name, default, *_order | Catalogs |
| `priorities` | priority_id, priority_name, default | Catalog |
| `status` | status_id, status_name, default | Catalog (Open/Closed/Monitor per SDD) |
| `info_brands` | brand_id, display_name, bits, enabled, custom_order | Brand flags (bitmask) |
| `mails` | mail_id, mail_from, mail_to, mail_subject, mail_body, mail_date, mail_sent, mail_sent_date | Mail queue |
| `upload_folders` | – | Legacy, read at include time |

`status_2` is not a table: 1 Replicated-being investigated, 2 Replicated-root cause not identified, 3 Unable to replicate, 4 Monitor (hard-coded in PHP and JS; 0 = unset, hidden from dashboard).

## Shared SL DB (`DB_NAME_SL`) — accessed cross-DB
| Table | Access | Use |
|---|---|---|
| `sessions` | R/W | read `access_tokens` JSON `{site_id, access_token, passcode, time_created}` and `user_id`; clear tokens; update `module`, `last_activity(_int)` on logout |
| `users_references` | R/W | `link_id` where `user_id`=SL user and `related_id`=site_id (`ref_type='SITE'`); insert/update in `linkSingleLoginAccount` |
| `info_sites` | R | site name for logout module label |
| `users` | R | email/username lookup |

## Relations
`issues.user_id → users`; `issues.area_id/technology_id/band_id/carrier_id/status_id/priority → catalogs` (no FK enforcement evidence); `projects.vendor_id → vendors`; `issues.devices` ↔ `projects.project_id` (pipe list, many-to-many without join table); `issues.brands` ↔ `info_brands.bits`; `issues_history.issue_id → issues`.

## State and rules
- Issue: `deleted` 0/1 (admin toggle). Status via `status_id` + `status_2`. Dashboard visibility: `deleted=0 AND status_2 NOT IN (0,4)`.
- Device bit: `MAX(bits)*2` on insert (0 on an empty table → all zero).
- Users: `enabled` toggle; hard-delete only when no issues authored.
- Required indexes (Q6): FULLTEXT `issues(detail,comments)` and `issues(keywords)`.
