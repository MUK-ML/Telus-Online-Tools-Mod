# Quickstart: Issue Tracker (as-built)

## Prerequisites
- Docker, a MySQL host with the Issue Tracker, Single Login and TRP schemas (DDL not in repo; obtain a dump), a GCP project/bucket (or accept attachment errors), optional ClamAV endpoint.
- A registered Single Login site whose id, URL and passcode are stored in the IT `configuration` table (`single_login_url`, `single_login_passcode`, `single_login_site_id`). Do not commit values.

## Build and run
1. Create `.env` with: `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME_ISSUE_TRACKER`, `DB_NAME_SL`, `DB_NAME_TRP`, `DB_PORT`, `PROJECT_ID`, `BUCKET_NAME`, `CLAMAV_FILE_SCANNER_URL`, `DOMAIN_NAME`, and the SES key pair (build args).
2. `docker compose up --build` (maps host 80 → container 8080; `init.sh` is Mac/XAMPP-specific).
3. Open `http://localhost/issues/` – unauthenticated requests redirect to `$_SERVER['DOMAIN_URL']` / Single Login.
4. Sign in on SL, choose Issue Tracker; SL redirects to `index.php?module=login&do=single_login&access_token=…`.

## Verify
- `GET /healthz.php` → `ok`.
- Token replay: reuse the same URL → redirected with `token_expired`/`key_error`.
- Disabled user (`users.enabled=0`) → `message_code=disabled`.
- Create an issue in a project you belong to; confirm row in `issues`, history on edit, mail row in `mails`.
- Open the same issue as a second user → read-only while the lock is active.

## Gotchas
- The SL cookie `PHPSESSID` must be visible to the IT host (same parent domain/path).
- Mail delivery needs the SES placeholders substituted at build and something calling `/issues/mailer/issues_mailer.php`.
- `webservice.php` rewrite is dead; mailer webservice is `mailer/webservice/mail.php` (localhost only).
