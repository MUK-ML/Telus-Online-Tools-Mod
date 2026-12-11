# Data Model — Testline Inventory (inferred from queries; no DDL in repo)

Tool DB (`DB_NAME_TESTLINE_INVENTORY`):

| Table | Key columns (as seen in code) | Notes |
|-------|-------------------------------|-------|
| `users` | `user_id`, `group_id`, `firstname`, `lastname`, `email`, `enabled`, `admin_access`, `admin_email`, `preferences` (JSON), `last_activity`, `last_real_activity` | Tool-local user; no password column used. `dummy@email.only` marks missing email |
| `groups` | `group_id`, `name`, `description`, `admin_access`, `preferences` (JSON `{sim_expiry_alert}`) | Reserved word, back-ticked by regex |
| `configuration` | `configname`, `configvalue` | Keys seen: `sim_expiry_range`, `email_admin`, `single_login_url`, `single_login_site_id`, `single_login_passcode`, `session_timeout`, `site_maintenance`, `site_language`, `default_record_limit`, `template`, `date_format_session`, mail_* keys |
| `sessions` | `session_id`, `user_id`, `ip_address`, `fingerprint`, `last_activity_int`, `module` | Tool-side session table (`CreateSessionTable`, `UpdateSessionTable`, `PurgeSessionTable`) |
| `php_session_store` | id, data, timestamp | PHP session handler, TTL 7200 s |
| `audit` | `user_id`, `session_id`, `action`, `ip_address`, `browser`, `keywords`, `date_added`, `module`, `description` | Description is `var_export` of request+session |
| `mails` | `mail_id`, `mail_from/to/cc/bcc/subject/body`, `mail_date`, `mail_sent` (0 pending, 1 sent, 2 failed), `mail_sent_date` | No producer in code |
| `info_ban` | `ban` (key), `carrier`, `user`, `type`, `enabled` | Type Business/Consumer/Prepaid |
| `info_carrier` | `carrier_id`, `carrier_name` | Reference; values unknown |
| `info_sim_type` | `sim_type_id`, `sim_type_name` | Reference |
| `sim_assignments` | `iccid`, `msisdn`, `imsi`, `ban`, `sim_status`, `sim_category`, `sim_type`, `requestor`, `current_sim_user`, `vip`, `project`, `description`, `misc_mod`, `current_rate`, `int_calling`, `int_voice_roam`, `int_data_roam`, `5g`, `given_out`, `expire_date`, `created_by`, `modified_by`, `date_created`, `last_modified` | Core entity |
| `sim_assignment_history` | `iccid`, `old_value`, `new_value` (JSON), `added_by`, `date_added` | Written on change |
| `sim_assignment_comments` | `iccid`, `comment_type`, `comment`, `added_by`, `date_added` | |
| `info_modules` (unused) | `module_id` | `app_modules_data` only |

Single Login DB (`DB_NAME_SL`), accessed directly:

| Table | Use here |
|-------|----------|
| `sessions` | read `access_tokens`, `user_id` by `session_id`; update `module`, `last_activity(_int)` at logout |
| `users` | find by email; **insert** new SL users (`group_id=2`, `enabled=1`, bcrypt `secretword`, `change_password=1`) |
| `users_references` | read `link_id`; **insert/update** (`ref_type='SITE'`, `related_id=site_id`, `link_id=tool user_id`) |
| `info_sites` | read site name at logout |
| `old_passwords`, `dictionary` | read by `PasswordValidator` |

## Relations and state
- `sim_assignments.ban → info_ban.ban`; `.sim_type → info_sim_type`; `.current_sim_user`, `.modified_by`, `.created_by → users.user_id` (value 0 = none). No FKs known.
- Status: `not activated` → `active` ⇄ `suspended` → `cancelled`; Change SIM: old → `cancelled`, new `active`. Cancel clears `msisdn`. Any state can be bulk-deleted.
- Token JSON in SL `sessions.access_tokens`: `site_id`, `passcode`, `access_token`, `time_created`.
- `users.preferences` JSON: `system_picture`, `results_per_page`, `language`, `users_filters`, `system_sim_assignments_filters`.

## DDL deltas needed (proposal)
- PK on `sim_assignments.iccid`; FKs to `info_ban`, `info_sim_type`, `users`; indexes on `current_sim_user`, `sim_status`, `expire_date`.
- Version `trg_users_disable_account`, `sessions`, `php_session_store`.
- Replace `sql_mode=''` reliance (invalid dates, truncation).
- Replace hard delete of history with soft delete or archive.

## Cross-schema notes
One DB account reaches both schemas; the tool writes SL tables. A rewrite should use SL's `login_validation` and an SL provisioning API.
