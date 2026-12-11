# Quickstart — RMS (local)

1. Requirements: Docker, a MySQL with an RMS schema (`trpms_rms`) and an SL schema, and a GCS bucket with credentials (application default) — or accept that uploads/exports fail.
2. Create `.env` with the keys used as build args: `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_PORT`, `DB_NAME_SL`, `DB_NAME_RMS`, `DOMAIN_URL`, `DOMAIN_NAME`, `PROJECT_ID`, `BUCKET_NAME`, `CLAMAV_FILE_SCANNER_URL`. Use placeholder or local values only; never commit it.
3. Seed `configuration` with `single_login_url`, `single_login_passcode` (must equal the passcode of the RMS row in SL `info_sites`), `cookie_name_public_rms`, `site_application_version_rms`, `filescanner_status`.
4. Make sure the SL user has a `users_references` row for the RMS site id, and an RMS `users` row with active `account_status`.
5. Build and run: `docker compose up --build` (host port 80 → container 8080). Open `/RMS/`.
6. Log in through SL, then press Enter on the RMS tile. You should land on the version list.
7. Smoke test: create a subject, a version, a header and a requirement; close the version; edit the requirement and confirm a new `req_version` row. Generate Spec and CM packages.
8. Health: `curl http://localhost/healthz.php` returns the probe response.
9. Without Docker: `init.sh` targets macOS XAMPP; it reads `.env` the same way.
10. Static analysis: the shared workflow `.github/workflows/code-analysis.yaml` (fix `sonar-project.properties` first — see T203).
