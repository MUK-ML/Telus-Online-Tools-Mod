# Research — Project Charter

- **Handoff design**: PC reads SL `sessions.access_tokens` JSON (`site_id`, `passcode`, `access_token`, `time_created`) keyed by the shared `PHPSESSID` cookie; implies same parent domain and SL DB reachability from PC.
- **Comparison**: `==` used for token/passcode (not `hash_equals`); passcode from `configuration.single_login_passcode`.
- **Session**: custom handler `Session_Database`; session name `PC_APPDEV_PUBLIC`; fallback recovery from `sessions` table (session id + IP + sha256(UA)).
- **Authorization**: JSON in `groups.preferences`/`users.preferences`; MySQL function `JSON_FAST` used in SQL; item visibility via bitmasks (`tiers`, `platforms`, `device_categories`) on `items`.
- **Tabs** (`app_tabs_bits`): Summary 1, Device Specification 2, Scope Matrix 4, Design Package 8, TRP 16; stage→tab matrix in `app_tabs_permission`.
- **Workflow**: `info_workflow`; stages 1/2/4/8; `notify_ts` flag in stage preferences.
- **Releases (MR)**: `parent_id`, `release_id`; latest release resolved by `get_all_latest_releases`.
- **Mail**: `pc_mail_insert_db` (queue in `mails`) or `pc_mail_send`; `mailer\pc_mailer.php` holds SES placeholders replaced at image build.
- **Legacy residue**: `ereg_replace` in `app_create_page_slug` (fatal on PHP 8, dead), `get_magic_quotes_gpc` comments, `mysql_*` comments, `echo "IN HERE"` in `class.export.php`.
- **Docs gap**: SDD says tokens validated via SL; actual is direct DB read.
