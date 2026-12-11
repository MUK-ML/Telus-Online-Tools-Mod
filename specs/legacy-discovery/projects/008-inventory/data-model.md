# Data Model: Inventory (inferred from queries; no DDL in repo)

Tool schema (`DB_NAME_IN`, table names via `application.config.php` constants):

| Table | Key columns | Purpose |
|-------|-------------|---------|
| `users` | user_id, group_id, firstname, lastname, email, enabled, admin_access, last_activity, last_real_activity, preferences (JSON), total_devices, notifications | Tool users (mapped to SL) |
| `groups` | group_id, name, editable, color, admin_access | Roles; admin app gate |
| `modules` / `groups_modules` | module_id, name, class, menu_alias, show_on_menu, show_order, parent_id, enabled / module_id, group_id, access | Admin modules + permissions |
| `modules_public` | module_id, name, class | Public module routing |
| `sessions` | session_id, phpsessid, user_id, last_activity(_int), module, ip_address, target (`F`/`B`), fingerprint | Tool session registry |
| `php_session_store` | session_id, session_data, last_activity, updated_at | PHP session handler |
| `configuration` | configname, configvalue, configdescription, configtype | Runtime config |
| `assets` | asset_id, asset_number, model_id, status_name, date_last_given_out, date_expected_return, latest_business_case, comments, software_release (varchar 100), unlocked, special_inventory_id, latest_user_id, deleted, keywords (FULLTEXT), date_added, last_reminder_date, date_last_updated | Devices |
| `models` | model_id, model_number, codename, commercial_name, vendor_id, type_id, tech_id, carrier_id, release_id, date_added | Device models |
| `info_vendors`, `info_devices_types`, `info_technology_type`, `info_carriers`, `info_releases` | id + name | Lookups |
| `special_inventory` | special_inventory_id, special_inventory_name (varchar 50), manager | Special pools |
| `users_references` | user_id, ref_type (`INVENTORY`), related_id | User ↔ pool link |
| `requests` | request_id, user_id, model_id, quantity, date_request, date_expected_return, business_case, comments, software_release, hash, request_status, parent_id | Device requests |
| `assets_history_signout` | asset_id, user_id, date_given_out, date_expected_return, business_case, comments, status_name, transaction, date_added | Custody history (`assets_history` is a view per changelog #74) |
| `mails` | mail_from, mail_to, mail_subject, mail_body, mail_date, mail_sent (0/1/2), sent_date | Mail queue |
| `audit`, `audit_history` | user_id, session_id, action, ip_address, browser, keywords, module, description, date_added | Audit |
| `attachments`, `attachments_temp`, `languages`, `users_password_recover` | — | Legacy/unused |
| `employees`, `assets_copy` | — | Legacy import sources (`do=import`) |

## Relations
assets→models→(vendor,type,tech,carrier,release); assets→special_inventory; assets.latest_user_id→users; requests→users/models; users_references(INVENTORY).related_id→special_inventory.

## State
- Asset: `IN STORAGE ⇄ SIGNED OUT`; `TRANSFERRED`, `RETURNED TO VENDOR`, `DISPOSED`.
- Request: `IN PROCESS → COMPLETED`.
- Mail: 0 pending, 1 sent, 2 issue (empty recipient).

## Cross-schema (SL)
Reads: `sessions(session_id, access_tokens JSON, user_id)`, `users_references(link_id, user_id, related_id)`, `users` (by email). Writes (admin user link): `users`, `users_references`. Tool site id = config `single_login_site_id`.

## Known DDL deltas (from changelog)
`assets.software_release` int→varchar(100); `requests.software_release`; `assets.last_reminder_date`; `special_inventory_name` varchar(50); trigger `trg_users_disable_account`.
