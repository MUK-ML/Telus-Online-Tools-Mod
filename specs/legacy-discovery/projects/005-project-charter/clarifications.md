# Clarifications — Project Charter

## Resolved from code

| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| 1 | How does PC authenticate? | SL access-token handoff only; local login disabled. | `class.login.php` `Main` → `SingleLogin_Logout`; `ProcessSingleLogin` |
| 2 | Does PC call SL `login_validation` over HTTP? | No for the browser handoff: it reads SL DB `sessions.access_tokens` directly. Only `ws_singlelogin` calls SL over HTTP. | `class.login.php`; `webservices\class.ws_singlelogin.php` |
| 3 | Token lifetime / reuse? | 60 s, cleared before validation (single use). | `ProcessSingleLogin` |
| 4 | How is SL user mapped? | SL `users_references` (`related_id`=site_id → `link_id`) to PC `users.user_id`. | `class.login.php` |
| 5 | Session store? | DB (`php_session_store`), cookie `PC_APPDEV_PUBLIC`; plus PC `sessions` row. | `index.php`, `class.session_database.php` |
| 6 | Idle timeout? | `configuration.session_timeout` (minutes). | `class.session_public.php::TimeOut` |
| 7 | Authorization model? | Group `preferences` JSON + user `preferences` JSON + project membership. | `app_users_preferences`, `get_all_accessible_projects_for_user` |
| 8 | Workflow stages? | Values 1,2,4,8; `submit` doubles the stage, capped at 8; new projects start at 8. | `app_workflow_get_next`, `class.project.php` |
| 9 | Submit threshold? | `config project_pct_submit`, checked when workflow ≥ 4. | `Charter::Save` |
| 10 | Webservice auth? | `X-API-KEY` (`hash_equals`) AND active session AND Referer host = SERVER_NAME. | `webservice.php`, `class.restutils.php` |
| 11 | CSRF? | `md5(time())` per session, `==` compare, POST `token`. | `application.functions.php` |
| 12 | Deployment? | Docker `php:8.3-apache`, Helm + Cloud Deploy (dev only active), Cloud SQL proxy. | `Dockerfile`, `cicd\` |
| 13 | Attachments storage? | Google Cloud Storage via `google/cloud-storage`. | `composer.json`, `cloudObjectData.php` |
| 14 | Tests? | None in repo. | file tree |

## Open questions

| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| 1 | Where is the DB DDL, including stored function `JSON_FAST`? | Needed to rebuild/migrate | Export from a live schema |
| 2 | Are TRP / Issues-Tracker / As-Built DB configs actually used? | Cross-DB coupling | Treat as unused until proven |
| 3 | What does `app_execute_jobs` run and who runs `mailer\pc_mailer.php`? | Email delivery path | Document as cron/external |
| 4 | Is `modules_public` seed content versioned? | Routing/ACL data | Add seed script |
| 5 | Does `WS_GoogleID` exist elsewhere? | Webservice currently fatals | Remove module entry |
| 6 | What does `admin\` authenticate with and is it exposed? | Separate attack surface | Block at ingress |
| 7 | Is ClamAV scan mandatory or flag-controlled? | Upload safety | Make mandatory |
| 8 | Is `globalsSanitization.php` sufficient for `module` param injection? | SQLi in `GetModule` | Parameterise anyway |
| 9 | Why does new project insert `workflow = 8` for both draft and submit? | Looks unintended (`($_is_draft)?8:8`) | Confirm with product |
| 10 | st/pr Helm values exist but pipeline targets are commented out — intended? | Release path | Enable via pipeline |
