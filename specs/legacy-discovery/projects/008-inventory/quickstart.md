# Quickstart: Inventory

1. **Prereqs**: Docker, MySQL 8 with the tool schema and the SL schema (DDL not in repo — obtain from an environment dump), a running Single Login.
2. **Env vars** (Apache `SetEnv`, see `Dockerfile`/`application.dbconfig.php`): `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`, `DB_NAME_IN`, `DB_NAME_SL`, plus build args `DOMAIN_URL`, `DOMAIN_NAME`, `PROJECT_ID`, `BUCKET_NAME`, `AWS_SES_ACCESS_KEY`, `AWS_SES_SECRET_KEY`. Provide values from your secret store; never commit them.
3. **Config rows** (`configuration`): `single_login_url`, `single_login_passcode`, `single_login_site_id`, `session_timeout`, `mail_enabled`, `mail_method`, `mail_from`, `requests_recipients`, `site_maintenance`.
4. **Build/run**: `docker build -t inventory .` then `docker run -p 8080:8080 inventory` (or `docker-compose.yaml` for local dev; `init.sh` assumes macOS XAMPP).
5. **Seed**: register the site in SL (`info_sites`, id 9 expected), create `users_references` for your SL user, create a local `users` row + group, rows in `modules_public`, `modules`, `groups_modules`.
6. **Probe**: `curl http://localhost:8080/inventory/healthz.php` → `ok`.
7. **Login**: open SL, click Inventory → lands on `module=inventory&do=main`. Admin: `/inventory/admin/` with a user whose group has `admin_access=1`.
8. **Mail**: set `mail_method=db`; actions queue to `mails` and trigger `mailer/inventory_mailer.php` on localhost.
9. **Deploy**: Cloud Deploy via `cicd\deployment\clouddeploy*.yaml`, Skaffold, Helm `inventory-{dev,st,pr}.yaml`; secret `inventory-db` via `envFrom`.
