# HTTP Contracts — Post Launch (base `/postlaunch/`)

Shell pages are fragments or JSON; all `pages/*` call `Disable_Direct_Access()` (session row check + same-origin Origin/Referer; allowed if both missing).

| Path | Method | Auth | CSRF | Purpose |
|---|---|---|---|---|
| `healthz.php` | GET | none | – | 200 `ok` probe |
| `login.php?do=single_login[&access_token=]` | GET | SL cookie `PHPSESSID` | – (token single-use, 60 s) | Handoff; redirects to shell or SL with `message_code` |
| `login.php` (POST `logout`) | POST | session | yes | Logout, notify SL, redirect to SL (`message_code=logout`) |
| `login.php` (anything else) | any | – | – | Redirect to SL `key_error` |
| `index.php` | GET | session | issues token | Desktop shell (menu, panels) |
| `pages/vendors-view.php` | GET | session | – | Vendor/device tree with counts |
| `pages/filter.php` | GET | session | – | Status filter widget |
| `pages/search.php` | GET | session (origin only) | – | Search form |
| `pages/issues-view.php?vendor=&project=&filter_status=&term=&action=search` | GET | session | – | Issue list (unpaginated) |
| `pages/issues-add.php` | GET/POST | session (no role check) | yes (`token`) | Form; save/modify issue → JSON `{status,message}` |
| `pages/issues-delete.php?action=remove` | POST | admin (group 1) | yes | Toggle `deleted` |
| `pages/projects-list.php` | GET | session | – | Device list |
| `pages/projects-add.php` (`project_save`/`project_modify`) | GET/POST | admin | yes | Device create/modify |
| `pages/projects-delete.php` (`enable`/`remove`) | POST | admin | yes | Toggle / guarded delete |
| `pages/admin-users-list.php` | GET | admin | – | User list |
| `pages/admin-users-add.php` (`user_save`/`user_modify`) | GET/POST | admin | yes | User create/modify + SL link |
| `pages/admin-users-delete.php` (`enable`/`remove`) | POST | admin | yes | Toggle / guarded delete |
| `pages/admin-application-settings.php?action=save` | GET/POST | admin | yes | Set `site_application_version` |
| `pages/task-export-excel.php?project=&vendor=&filter_status=&term=&action=search[&ajax=1]` | GET | session (origin only) | – | Build `.xls`; returns link or JSON `{path}` |
| `download.php?file=&token=` | GET | session | one-time token 300 s | Stream and delete `.xls` |
| `dashboard/index.php?module=login&do=single_login` | GET | SL cookie | – | Dashboard handoff (session `POSTLAUNCH_DASHBOARD_PUBLIC`) |
| `dashboard/index.php?module=index[&search=&selectedTab=#tabs-(open\|monitor\|closed)]` | GET | session | – | Dashboard |
| `dashboard/index.php?module=add[&do=save]` | GET/POST | session | yes | Submit issue (+ mail queue) |
| `mailer/postlaunch_mailer.php` | GET | 127.0.0.1 only | – | Send queued mail via SES |
| `mailer/webservice/mail.php?type=retrieve\|sent&ids=` | GET | 127.0.0.1 only | – | Queue read / ack |

**Message codes to SL**: `key_error`, `session_not_found`, `token_expired`, `not_found`, `disabled`, `logout`, `timeout`.

**Handoff (as-built)**: SL → `Location: {tool}/login.php?access_token=<hex>`; PLIT stores the token in session, redirects clean, reads SL `sessions.access_tokens`, clears it, checks token, passcode, age, link, local user. No SL API call.

**Known inconsistencies**: `.htaccess` rewrites `webservice/…` to a missing `webservice.php`; `initInternalPage` emits a redirect to `login.php?mode=logout`, which `login.php` does not handle.
