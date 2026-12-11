# Quickstart: Chamber — as-built

1. **Prereqs**: Docker, MySQL with Chamber and Single Login schemas (DDL not in repo, Q1), a running SL instance sharing the `PHPSESSID` cookie host.
2. **Env vars** (Apache `SetEnv` in Dockerfile): `DB_HOST, DB_USERNAME, DB_PASSWORD, DB_PORT, DB_NAME_CHAMBER, DB_NAME_SL, DOMAIN_URL, DOMAIN_NAME, PROJECT_ID, BUCKET_NAME`. Build args `AWS_SES_ACCESS_KEY`, `AWS_SES_SECRET_KEY` (inject into mailer at build — avoid committing values).
3. **Build/run**: `init.sh` (reads `.env`) builds the image; `docker-compose.yaml` maps host 80 → container 8080.
4. **Seed**: set `configuration` rows: `single_login_url`, `single_login_passcode` (equal to SL's site passcode), `single_login_site_id`, `session_timeout`, `schedule_start_time`, `schedule_end_time`, `booking_admin`, `mail_*`. Create a group with `admin_access=1`, an enabled user, and an SL `users_references` row (`ref_type='SITE'`, `related_id`=site id, `link_id`=Chamber user_id).
5. **Probe**: `curl http://localhost/chamber/healthz.php` → `ok`.
6. **Login**: sign in at SL, choose Chamber; SL redirects to `/chamber/index.php?module=login&do=single_login&access_token=…`.
7. **Smoke**: open schedule, add a booking to the cart, submit; as admin open "Tentative" tab and approve; check `booking_history`, `audit`.
8. **Mailer**: with `mail_method=db`, rows go to `mails` and the app curls `127.0.0.1:8080/chamber/mailer/chamber_mailer.php` (external access returns 403).
9. **Deploy**: Skaffold + Cloud Deploy using `cicd/deployment/helm/chamber-{dev,pr,st}.yaml`; probes `/healthz.php`.
