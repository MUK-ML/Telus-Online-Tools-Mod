# Data Model — Project Charter (inferred from queries; no DDL in repo)

## PC schema (`DB_NAME_PC`)

| Table | Key columns (observed) | Purpose |
|-------|------------------------|---------|
| `users` | user_id, fullname, email, enabled, preferences, group_id, last_activity | PC users |
| `groups` | group_id, preferences (JSON) | Permissions |
| `users_references` | user_id, ref_type (`INVENTORY`,`VENDOR`), related_id, link_id | Vendor restriction / links |
| `sessions` | phpsessid, user_id, fingerprint, ip_address, target, last_activity | PC session tracking |
| `php_session_store` | session_id, session_data, last_activity, updated_at | PHP session handler |
| `configuration` | configname, configvalue | Keys: session_timeout, single_login_url/passcode/site_id, ws_api_key, site_maintenance, project_pct_submit, mail_* |
| `modules_public` | name, class | Module routing |
| `projects` | project_id, parent_id, release_id, project_name, vendor_id, submitter_id, owner_id, model_name/number, oem_codename, msa, nda, consumer, project_type_id, platform_id, tier_id, device_category_id, apn_id, mb_apn_id, expected_date, mb_expected_date, multibrand, brand, brand_supported, ddr_id, workflow, status (OPEN/CLOSED/CANCELLED/BACKFILL), locked, draft, closed, percentage_completion (JSON), system_preferences (JSON), extras, keywords, slug, processing_type, model_data_verification_* | Charter header |
| `projects_items` | project_id, item_id, values, data_verification_status/user_id/date/history, tab | Item values |
| `projects_items_audit` | per-item audit verification | Audit data |
| `history_projects_items` | project_id, item_id, item_name, old_value, new_value, date_added, user_id | Change history |
| `projects_stakeholders` | project_id, label_id, user_id, name, email | Stakeholders |
| `projects_stakeholders_labels` | label_id, label_order | Stakeholder roles |
| `users_projects` | user_id, project_id | Explicit access grants |
| `categories` | category_id, category_name, tab, tab_order, category_order, properties | Item groups/tabs |
| `items` | item_id, item_name, tiers, platforms, device_categories (bitmasks), mandatory, mr_only, enabled, data_verification, audit_data_verification, properties | Item definitions |
| `info_vendors`, `info_tiers`, `info_device_categories`, `info_project_types`, `info_application_platforms`, `info_apns`, `info_ddr_assessment_results`, `info_maintenance_releases`, `info_workflow` | lookups | Reference data |
| `asbuilt_projects` | latest-release project_id, image | As-Built link |
| `audit`, `audit_history` | actor, action, details | Audit |
| `mails` | from, to, cc, bcc, subject, body, status | Mail queue |
| Schedule/WO/PO/invoice/price-list/TRP/labs tables | **unknown names** (see `class.schedule.php`, `get_trp_scope`) | Open question |

## SL schema (read cross-DB)
`sessions` (session_id, `access_tokens` JSON, module), `users_references` (SITE refs), `users`.

## Other configured schemas
TRP (`dbconfig_trp_online_tool`), Issues Tracker, As-Built — configured, connection usage unverified.

## Relations
projects 1—N projects_items / projects_stakeholders / history; projects self-link by `parent_id`; users N—M projects via `users_projects`.

## State
Project: OPEN → (draft flag) → workflow 1→2→4→8 → CLOSED (locked) or CANCELLED (locked). BACKFILL status referenced.

## Notes
- Stored function `JSON_FAST` required.
- Dates `0000-00-00` handled in code (legacy MySQL modes).
