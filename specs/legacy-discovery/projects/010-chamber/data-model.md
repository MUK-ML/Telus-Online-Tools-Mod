# Data Model: Chamber — as-built

No DDL exists in the repo; schema inferred from queries (Q1). Two schemas: Chamber (`DB_NAME_CHAMBER`) and Single Login (`DB_NAME_SL`).

## Chamber schema

| Table | Key columns | Purpose |
|-------|-------------|---------|
| `booking` | `booking_id` PK, `chamber` (1–6), `booking_date` (Y-m-d), `start_time`, `end_time` (int hours), `duration`, `booked_by` (users.user_id), `tester_name`, `phone_number`, `booking_comment`, `status`, `added_by`, `date_added`, `modified_by`, `date_modified` | Reservations |
| `booking_history` | `booking_id`, `old_value` JSON, `new_value` JSON, `date_added`, `added_by` | Change snapshots |
| `users` | `user_id` PK, `group_id`, `firstname`, `lastname`, `email` (unique, #61), `enabled`, `admin_access`, `admin_email`, `last_activity`, `last_real_activity`, `preferences` JSON (`language`, `results_per_page`, filters) | Chamber users (no password) |
| `groups` | `group_id`, `name`, `description`, `admin_access`, `preferences` JSON (`view_all_bookings`, `booking_restriction_1w`) | Roles |
| `configuration` | `configname`, `configvalue`, `configdescription`, `configtype` | Runtime config |
| `sessions` | `session_id`, `phpsessid`, `user_id`, `last_activity`, `last_activity_int`, `module`, `ip_address`, `target`, `fingerprint` | Login sessions |
| `php_session_store` | `session_id`, `session_data`, `last_activity`, `updated_at` | PHP session handler |
| `mails` | queued mail rows (to/cc/bcc, subject, body, status) | Outbox |
| `audit`, `audit_history` | user, action, details, timestamp | Audit trail |
| `modules_public`, `modules`, `groups_modules` | module registry / permissions | Routing (permissions use unclear, Q2) |
| `info_vendors`, `languages`, `attachments`, `attachments_temp` | legacy scaffold | Unused by Chamber flows |
| `users_references` | local copy of link table | Present in schema, SL copy is the one used |

## Single Login schema (read/written by Chamber)
- `sessions` — read `access_tokens` JSON (`site_id`, `passcode`, `time_created`, `access_token`) by `session_id`; cleared on use; `module`/`last_activity` written on logout.
- `users_references` (`ref_type='SITE'`, `user_id`, `related_id`=site, `link_id`=Chamber user) — read at login; inserted/updated by `Users::updateSingleLoginUserReference`.
- `users` — read by email; inserted for new `@telus.com` users; `UPDATE users SET attempts=0` run in login (A5).
- `info_sites` — site name lookup.

## Relations
`booking.booked_by → users.user_id → groups.group_id`; `booking_history.booking_id → booking`; `users_references.link_id ↔ users.user_id` (cross-schema, no FK).

## State: booking.status
```
(new, non-admin) tentative ──approve──► confirmed ◄── (new, admin)
tentative ──reject──► reject
any ──cancel──► cancelled        (cancel_pending: admin form only)
confirmed ──non-admin material edit──► tentative
```

## Configuration keys
`single_login_url, single_login_passcode, single_login_site_id, session_timeout, date_format_session, date_gmt, site_maintenance, mail_enabled, mail_method, mail_from, mail_smtp_*, mail_port, mail_sendmail_path, mail_priority, site_application_name, site_application_version, site_language, admin_name, default_record_limit, schedule_start_time, schedule_end_time, booking_admin`.

## Known deltas / notes
- Dropped columns: `password`, `username`, `role`, `phone` (changelog #23–26, #62–64).
- `JSON_FAST()` is a custom MySQL function (definition not in repo).
- `User_Group_Delete` runs `DELETE FROM group …` (table is `groups`) — will fail (A12).
- Connections run `SET sql_mode=''` (non-strict).
