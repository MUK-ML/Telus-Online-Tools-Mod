# Clarifications: Issue Tracker (as-built)

## Resolved from code

| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| 1 | How does it authenticate? | Only via SL handoff. No local password or login form; `login` default action redirects to SL with `key_error`. | `modules\class.login.php` |
| 2 | Does it call SL `login_validation` over HTTP? | **No.** It reads SL's `sessions` table directly with a second DB connection (`$DB_SL_SECURE`). | `class.login.php`, `index.php` |
| 3 | Token TTL / reuse? | 60 s; `access_tokens` is blanked before validation, so single-use even on failure. | `class.login.php` |
| 4 | Which cookie identifies the SL session? | `PHPSESSID` (the SL cookie). IT's own cookie is `ISSUES_PUBLIC`. | `class.login.php`, `index.php` |
| 5 | How is SL user mapped to IT user? | SL `users_references` (`user_id`, `related_id = single_login_site_id`) → `link_id` = IT `users.user_id`. | `class.login.php` |
| 6 | Where do SL URL/passcode/site id live? | `configuration` rows `single_login_url`, `single_login_passcode`, `single_login_site_id` (values not recorded here). | `class.login.php`, `changelog.php` |
| 7 | Session store? | `Session_Database` on `php_session_store`, TTL 7200 s, plus IT `sessions` table for fingerprint/activity. | `index.php`, `class.session_database.php` |
| 8 | Session fingerprint? | sha256 of the User-Agent only; IP stored in a separate column of `sessions` and matched in the fallback lookup. | `class.session.php::CreateSessionTable` |
| 9 | Authorization model? | Module bitmask (`modules.access` AND `groups.modules`) + project membership; group 1 / user 1 / project -1 bypass. | `functions.php::app_check_permission` |
| 10 | Is module permission enforced for issues? | No: the call is commented out in `class.issues.php` constructor (and absent in `index`). | `class.issues.php:42` |
| 11 | CSRF design? | Single `md5(time())` token in session; compared with `==`; checked on POST saves and GET deletes/downloads. | `functions.php::create_csrf_token` |
| 12 | Are deletes state changes via GET? | Yes (issues, users, projects, groups, admin tables). | module `Delete` methods |
| 13 | Attachment storage? | GCS bucket `BUCKET_NAME`, prefix `uploads/issues-tracker/`; ClamAV REST scan; local `upload/projects` fallback. | `class.storage.php`, `class.attachments.php` |
| 14 | How are mails sent? | `mail_method=db` queues rows in `mails`; `issues_mailer.php` pulls via `mailer/webservice/mail.php` (localhost only) and sends through SES SMTP (us-east-1, port 587 TLS) using a fixed From address. | `mailer\*` |
| 15 | Who triggers the mailer? | `SendNotifications` does a cURL to `https://{HTTP_HOST}/issues/mailer/issues_mailer.php` after queueing; no cron is defined in the repo. | `class.issues.php` |
| 16 | How are SES creds supplied? | `sed` replaces placeholders `SES_ACCESS_KEY` / `SES_SECRET_KEY` in `mailer/issues_mailer.php` at image build. | `Dockerfile` |
| 17 | DB schema source? | No DDL; inferred from queries. DDL deltas exist as SQL in `changelog.php`. | `changelog.php` |
| 18 | Health check? | `healthz.php` returns `ok`; used by helm probes on 8080. | `healthz.php`, helm values |
| 19 | Does SDD doc match? | Largely yes on handoff (doc says SL session store + passcode). Doc does not flag the direct cross-DB access, weak CSRF, or disabled issue permission check as risks. | `docs\06-issue-tracker\SDD.md` |
| 20 | Is `globalsSanitization.php` active? | No: not included by any entry file. | grep / `index.php` |
| 21 | Is Composer used? | Only for `google/cloud-storage` and `phpoffice/phpspreadsheet`; rest is vendored legacy code. | `composer.json` |

## Open questions

| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| Q1 | Who schedules `issues_mailer.php` (cron/CronJob)? Only the post-save cURL was found. | Mails may only flush when a user saves an issue. | Confirm helm/CronJob; else add scheduler. |
| Q2 | What is the TRP DB (`$DB_trp`) used for exactly (INT-005 in docs)? | Third cross-DB coupling. | Treat as read-only project registry lookup. |
| Q3 | Is `webservice.php` (target of `.htaccess` rewrite `webservice/(.+)/(.+)`) deployed? | Possible dead or hidden endpoint. | Assume dead; remove rewrite. |
| Q4 | Where is trigger `trg_users_disable_account` defined, and what does it do? | Disabled-user logic lives outside the repo. | Obtain DDL. |
| Q5 | Are `changelog.php` SQL deltas applied manually? | Schema drift risk. | Adopt migrations. |
| Q6 | Why is IT permission check commented out in `issues`? Is project membership intended as the only gate? | Authorization gap. | Re-enable with proper bits. |
| Q7 | Is `Upload()` in `class.issues.php` (and `js_apis\filemanager`) reachable and safe? Not fully read. | File upload surface. | Review before rewrite. |
| Q8 | What do `tip`, `import`, `export`, `reports`, `projects`, `administration` do beyond the action map? | Spec rows marked map-level. | Second-pass review. |
| Q9 | Is the `dictionary`/`old_passwords`/`passwordValidator` code dead? | Leftover from local-password era. | Treat as dead. |
| Q10 | Does the IdP trust `IP_ADDRESS` from X-Forwarded-For (reversed list)? | IP in fingerprint/audit may be spoofable. | Trust only the ingress-added entry. |
| Q11 | Are ChartDirector native libs licensed/needed (`graphs\reports\chartdirector`)? | Packaging/licensing. | Prefer pchart or JS charts. |
| Q12 | Retention for `audit`, `issues_history`, `mails`, attachments? | Compliance. | Define policy. |
