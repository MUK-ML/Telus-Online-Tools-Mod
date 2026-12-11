# Research: Issue Tracker (as-built)

## R1 – SL handoff by direct DB read
- **Decision (observed)**: IT validates the token by querying SL `sessions` (`access_tokens`, `user_id`) with a second mysqli connection, not by calling `tools&do=login_validation`.
- **Consequences**: IT needs SL DB credentials (`DB_NAME_SL`); schema coupling; IT can write SL tables (user creation, `users_references`, session logout update).
- **Alternative**: call SL `login_validation` over HTTP (constitution I).

## R2 – Passcode and token semantics
`access_tokens` JSON carries a passcode compared to config `single_login_passcode`; `time_created + 60 s` freshness; field blanked before validation (single-use, also on failure → an attacker holding a victim's `PHPSESSID` value could burn tokens).

## R3 – Local session model
PHP session in `php_session_store` (`Session_Database`, TTL 7200 s) plus IT `sessions` row for idle tracking and recovery. Recovery path rebuilds session if PHP session is lost and the row matches session id + IP + UA hash.

## R4 – Authorization
Two layers: module bitmask and project membership; field-level read/write via `issues_groups_fields.access` (1 read, 2 write). Gaps listed in `analysis.md`.

## R5 – Issue locking
`issues.readonly/readonly_date/locked_by`; expiry from `issues_locking_time`; `app_unload()` unlocks on navigation away; category gating via `groups.categories`.

## R6 – Notifications
Recipients: project owner, OEM contact, issue creator (minus actor, disabled users). `mail_method=db` aggregates multiple events per recipient into one pending `mails` row. Bodies from `file_load_email_template`. Sender is fixed (`online_project_charter@…`), user address becomes Reply-To.

## R7 – File handling
GCS prefix `uploads/issues-tracker/`; ClamAV scan via multipart POST (HTTP status check commented out, scan result JSON returned to caller); downloads stream whole object into memory (`downloadAsString`).

## R8 – Encoding
Input is HTML-entity encoded globally (`string_clean_value`) and text saves transliterate to ISO-8859-1; output decoding is manual (`string_unclean_value`, `html_entity_decode`) – XSS depends on consistent handling per template.

## R9 – Deployment
Build ARGs → Apache `SetEnv` (read via `$_SERVER`); helm probes `/healthz.php`; Cloud Deploy pipelines for dev/PR; Sonar workflow configured for JS paths that do not exist.

## R10 – Docs vs code
SDD claims CSRF on state changes (NFR-004) and permission by bitmask (FR-003): both only partly true. See `analysis.md`.
