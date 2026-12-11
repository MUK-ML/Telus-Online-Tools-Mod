# Quickstart — TRP (local)

1. Prerequisites: Docker, a MySQL server holding the TRP schema and the SL schema (no DDL in repo — restore from an environment dump), and an SL instance reachable at `DOMAIN_URL`.
2. Create `.env` (not committed) with `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, `DB_NAME_TRP`, `DB_NAME_SL`, `DOMAIN_URL`, `DOMAIN_NAME`. Never commit it.
3. Build and run: `init.sh` (reads `.env`, builds the image, runs with the source mounted) or `docker-compose.yaml`; app listens on 8080 behind Apache `Alias /TRP`.
4. Seed `configuration`: `single_login_passcode` (same as SL), `single_login_site_id`, `cookie_name_public`, `session_timeout`, `site_application_version`.
5. Ensure a TRP `users` row exists (with `user_type`, `account_status=1`) and an SL `users_references` row (`related_id` = TRP site id, `link_id` = TRP `user_id`).
6. Browse `/TRP/` → redirected to SL → log in → returned via `singleLogin_check_login.php` → Project List.
7. Health: `GET /healthz.php` → `ok`.
8. Smoke: open Project List (JSON from `api/getValidationProjectList.php`), open a project's Validation Tool, save a result, check `db_changes_log` via Logs.
9. Deploy: `skaffold` dev profile / Cloud Deploy `trp` pipeline (dev target); Helm values in `cicd/deployment/helm/`.
