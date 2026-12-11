# HTTP Contracts: Issue Tracker (as-built)

All routes are `index.php?module=<m>&action=<a>` (params merged GET+POST, HTML-entity encoded). Base path `/issues/`. Auth = valid local session unless noted. "Perm" = `app_check_permission` called. CSRF = `validate_csrf_token` (token in POST `token` or GET `token`).

| Module / action | Method | Auth | Perm | CSRF | Purpose |
|---|---|---|---|---|---|
| `healthz.php` | GET | none | – | – | Probe, returns `ok` |
| `login` `do=single_login` (`access_token`, cookie `PHPSESSID`) | GET | SL token | – | – | Handoff; 302 to index or SL with `message_code` |
| `login` (default) | GET | none | – | – | 302 to SL `key_error` |
| `index` (default/`main`) | GET | session | no | – | Issue list, filters (`project`, `page`, `order`, `searchtext`…) |
| `index` `mobile_main`, `mobile_detail` | GET | session | no | – | Mobile views (`mobile\index.php`) |
| `issues` `add`/`edit` (`issueID`) | GET | session + project | **no (commented)** | token generated | Issue form, acquires lock |
| `issues` `save`/`modify` | POST | session + project | **no** | yes (POST) | Create/update; redirects |
| `issues` `delete` (`issueID`,`reason`) | **GET** | session; owner or group ≤ 2 | no | yes (GET) | Soft delete |
| `issues` `indexinfo` (`issueID`) | GET | session | no | – | Issue JSON incl. history; project permission not checked here |
| `issues` `upload` | POST | session | no | not seen | Upload handler (not fully read) |
| `attachments` `download` (`fileId`,`token`,`issueID`) | GET | session | yes | yes | Stream attachment; no project check on `fileId` |
| `attachments` `delete` (`fileId`) | GET/POST | session | yes | **no** | Delete GCS object + row; JSON |
| `attachments` `deleteTempUpload` (`file_hash`,`bucketFileName`) | GET/POST | session | yes | **no** | Delete temp object; JSON |
| `attachments` `downloadpdf` (`file`) | GET | session | yes | no | Stream `export/pdf/<file>` |
| `notifications` `main` | GET (AJAX) | session | yes | – | Return and clear user notifications |
| `projects` `main|add|edit|save|modify|delete|edittip|savetip` | GET/POST | session | yes | save/delete | Project admin *(map-level)* |
| `groups` `main|add|edit|save|modify|delete` | GET/POST | session | yes | save/delete | Group admin *(map-level)* |
| `users` `main|add|edit|save|modify|delete` | GET/POST | session | yes | save (POST), delete (GET) | User admin + SL link |
| `administration` `main|delete(ref=sessions)|broadcast|email|tables|add_tables|save_tables|delete_tables|system_variables|audit|tip|update_version` | GET/POST | session | yes | save/delete | System admin *(map-level)* |
| `export` `excel|pdf|tip|tip_export` | GET | session | yes | – | Exports *(map-level)* |
| `import` `main|issues_*|vendors_*|business_*|upload` | GET/POST | session | yes | – | Spreadsheet import *(map-level)* |
| `tip` `export|remove|save|excel` | GET/POST | session | yes | – | TIP *(map-level)* |
| `reports` `get` | GET | session | yes | – | Reports/charts *(map-level)* |
| `mailer/issues_mailer.php` | GET | **none** | – | – | Triggers mail shipping; called by cURL after save |
| `mailer/webservice/mail.php?type=retrieve|sent&ids=` | GET | localhost IP only | – | – | Pull pending mails / mark sent |

## Redirect codes (SL)
`message_code` ∈ `session_not_found`, `token_expired`, `not_found`, `disabled`, `key_error`, `logout`, `timeout`.

## Response conventions
HTML pages gzip/no-cache; AJAX endpoints return JSON (`status`, `message`/`error`). Errors: `trigger_error(E_USER_ERROR)` rendered as an error page (also used for authorization denial).
