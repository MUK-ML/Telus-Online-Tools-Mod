# Quickstart — Single Login

1. Prereqs: Docker, MySQL 8 with an `single_login` schema plus a schema per tool (see `data-model.md`; obtain DDL, none in repo).
2. Env vars: `DB_HOST DB_USERNAME DB_PASSWORD DB_PORT DB_NAME_SL DB_NAME_{PC,TRP,CHAMBER,INVENTORY,RMS,POSTLAUNCH,TRPMS,IT,TESTLINE_INVENTORY,ASBUILT} CLIENT_ID CLIENT_SECRET AUTH_ENDPOINT TOKEN_ENDPOINT REDIRECT_URI HOME_URL SERVER_URL CAPTCHA_SITE_KEY CAPTCHA_SECRET_KEY AWS_SES_ACCESS_KEY AWS_SES_SECRET_KEY`.
3. Build: `docker build -t single-login --build-arg DB_HOST=... .`
4. Run: `docker run -p 8080:8080 single-login` → http://localhost:8080/single_login/
5. Seed: `configuration` rows (`check_recaptcha=0` for local dev), one `groups` row, one `users` row with a bcrypt `secretword`, one `info_sites` row.
6. Probe: `GET /single_login/keepalive.php`.
7. Mailer: run `php mailer/single_login_mailer.php` periodically (inside the container).
8. Deploy: `skaffold run` or Cloud Deploy pipeline with `cicd/deployment/helm/single-login-<env>.yaml`.
