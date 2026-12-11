# Quickstart — Project Charter (as-is)

1. Provision MySQL schemas (PC, SL; optionally TRP/IT/As-Built) — DDL and `JSON_FAST` must come from an existing environment (not in repo).
2. Set env vars read by `application.dbconfig.php`: `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`, `DB_NAME_PC`, `DB_NAME_SL`, `DB_NAME_TRP`, `DB_NAME_ASBUILT`, `DB_NAME_IT`, plus `DOMAIN_URL`, `DOMAIN_NAME`, `PROJECT_ID`, `BUCKET_NAME`, `CLAMAV_FILE_SCANNER_URL`, SES keys (use secrets, never commit).
3. Seed PC `configuration`: `single_login_url`, `single_login_passcode` (must equal SL's passcode for this site), `single_login_site_id`, `ws_api_key`, `session_timeout`, `project_pct_submit`.
4. Seed `modules_public`, groups and users; link users to SL via `users_references`.
5. `composer install`; build `docker build` (Dockerfile) or use `docker-compose.yaml` / `init.sh` locally (init.sh assumes macOS XAMPP).
6. Serve on 8080; app at `/pc/`; check `/pc/healthz.php` → `ok`.
7. Log in at SL, open PC tile → handoff at `/pc/index.php?module=login&do=single_login&access_token=...`.
8. Verify: project list loads; create draft; submit; close; check `audit` rows.
9. Deploy: Cloud Deploy pipeline `project-charter` (dev target) with Helm values in `cicd\deployment\helm`.
