# Quickstart — TRPMS (as-built)

1. **Prereqs**: Docker, a MySQL server holding the TRPMS schema, the RMS tables and the SL schema (no DDL in repo — Q3); a GCS bucket and credentials for exports.
2. **Env vars**: `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`, `DB_NAME_TRPMS`, `DB_NAME_SL`, `DOMAIN_URL`, `DOMAIN_NAME`, `PROJECT_ID`, `BUCKET_NAME` (put in `.env`; never commit).
3. **Seed config** (table `configuration`): `single_login_url`, `single_login_passcode` (must equal SL's), `cookie_name_public_trpms`, `site_application_version_trpms`. Seed `user_type` and a linked admin `users` row (e-mail matching an SL user).
4. **Build/run**: `init.sh` (reads `.env`) or `docker-compose up --build` → image `trpms_app`, host port 80 → container 8080; app served under `/TRPMS/`.
5. **Sign in**: browse to SL, log in, open TRPMS; SL redirects to `/TRPMS/singleLogin_check_login.php?access_token=…`. The `PHPSESSID` cookie must be shared with SL.
6. **Probe**: `curl http://localhost/healthz.php` → `ok` (no DB check).
7. **Smoke test**: open `#trpVersions-0`, create a version, add a test area and test case, export to Excel.
8. **Deploy**: Skaffold (`skaffold.yaml`, `skaffold-pr.yaml`), Cloud Deploy (`clouddeploy*.yaml`), Helm values `cicd\deployment\helm\trpms-{dev,pr,st}.yaml`, GitHub workflows under `.github\workflows`.
