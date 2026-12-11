# Quickstart — Post Launch

1. Prereqs: Docker, MySQL 8 with the tool schema and the SL schema (no DDL in repo — obtain it; Q6).
2. Env vars: `DB_HOST DB_USERNAME DB_PASSWORD DB_PORT DB_NAME_POSTLAUNCH DB_NAME_SL` (+ SES build args for the mailer, `DOMAIN_NAME`).
3. Build: `docker build -t postlaunch --build-arg DB_HOST=... .` (note: args are baked into the image — dev only).
4. Run: `docker compose up` (maps 80→8080, mounts source) → `http://localhost/postlaunch/`.
5. Seed: `configuration` rows (`single_login_url`, `single_login_passcode` = passcode of the PLIT `info_sites` row, `single_login_site_id`, `session_timeout`, `date_format_session`, `site_application_version`, `mail_enabled`=0 for dev), a `groups` row with id 1, one `users` row linked to an SL user via `users_references`, catalog rows, a vendor and a device.
6. Sign in: log in to SL, open the PLIT tool; PLIT redirects `login.php?access_token=…` → shell. Direct access redirects back to SL (`key_error`).
7. Probe: `GET /postlaunch/healthz.php` → 200 `ok`.
8. Mailer: dashboard issue submit triggers `curl http://127.0.0.1:8080/postlaunch/mailer/postlaunch_mailer.php`; or run it from inside the container periodically.
9. Deploy: `skaffold run` / Cloud Deploy with `cicd/deployment/helm/postlaunch-<env>.yaml`; DB credentials come from secret `postlaunch-db`.
