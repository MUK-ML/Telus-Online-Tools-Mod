# Research: Inventory

- **Why SL via DB read?** Changelog #104 replaced the HTTP validation with a direct `SELECT access_tokens,user_id FROM sessions` on the SL schema. Faster, but couples the tool to SL’s schema and shares DB credentials across both schemas (constitution Constraint “SL reads tool schemas” is inverted here: the tool reads SL, and admin `linkSingleLoginAccount` even **writes** SL `users`/`users_references`).
- **Two apps, one session store:** admin validates the public `sessions` row (cookie `INVENTORY_PUBLIC`) then creates its own (target `B`). Public rows use target `F`.
- **Global input sanitizer** (`globalsSanitization.php`, auto-prepended) encodes `& < > " ' / \ = \` %` for every GET/POST/COOKIE. Alternative: output-encode at render. Current approach corrupts data and double-encodes; `app_assets_data` partially reverses it.
- **Self-HTTP mailer:** `send_db_mails()` curls localhost with the user’s cookie. Alternatives: CronJob/Cloud Scheduler worker, or Pub/Sub. Failures are not recorded (`mail_sent=2` only for empty recipient).
- **Schema management:** hand-written SQL in `changelog.php`; DB name drifted `inventory`→`wtdc_inventory`. No migrations tool.
- **Existing docs discrepancies** (`docs\08-inventory\SDD.md`):
  1. “Delete own pending requests” — code deletes any status.
  2. Special custody “limited to managers” — not enforced.
  3. “Object storage helper / Attachment” — `storage.php` unused.
  4. “Import assets” — implemented as legacy one-off (`employees`/`assets_copy`).
  5. Health check — present as `healthz.php` (SL uses `keepalive.php`).
  6. Changelog #220 “bcrypt CSRF” — code uses `random_bytes`.
- **Rewrite alternatives:** (a) keep PHP, harden in place; (b) port to the suite’s newer stack with a proper authorization layer. Recommended (a) first because of no tests.
- **Dead/stub code:** `inventory\index.php` stub, `storage.php`, committed `vendor\`, `.htaccess` rewrite to missing `webservice.php`, `include_path` typo (`var/www/html/php_libraries`).
