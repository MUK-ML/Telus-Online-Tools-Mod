# HTTP Contracts — RMS (base `/RMS/`)

Pages are flat scripts. "Session" = `Start_Session()` + `CheckSession()`. "Referer" = `Disable_Direct_Access()` (Referer host must equal `SERVER_NAME`). Role checks are **not** enforced server-side on any endpoint (analysis A1).

| Endpoint | Method | Auth | CSRF | Purpose |
|---|---|---|---|---|
| `singleLogin_check_login.php?access_token=` | GET | `PHPSESSID` cookie + token | token + passcode | SL handoff, creates RMS session, redirects `/` |
| `index.php` | GET | session | – | App shell (menu by `user_type`) |
| `check_session.php` | POST | session, Referer | none | Heartbeat → `session_1/0/2`; `log=3` logout → `singleLogin_logout::<url>` |
| `healthz.php` | GET | none | – | Probe |
| `req_versions.php` | GET/POST | session, Referer | – | Version list |
| `version_details.php` | POST | session, Referer | token issued | Version form |
| `update_version.php` | POST | session, Referer | yes | `updateType` 1 create (+clone), 2 update |
| `subject_summary.php` | POST | session, Referer | – | Version summary (`ver_id`) |
| `req_editor.php` | GET | session, Referer | token issued | Subject list |
| `update_subject.php` | POST | session, Referer | yes | Add subject |
| `update_general_info.php` | POST | session, Referer | yes | Subject intro/scope/description |
| `update_header.php` | POST | session, Referer | yes (1,2) | 1 add, 2 edit, 3 index options |
| `subject_requirements.php` | POST | session, Referer | token issued | Editor |
| `subject_requirements_view.php` | POST | session, Referer | – | Read-only view |
| `get_req_index.php`, `get_bullet_index.php` | POST | session, Referer | – | Position selectors |
| `update_req.php` | POST | session, Referer | yes for 1,2; **none for 3,4** | 1 add, 2 edit, 3 remove from version, 4 mass header change |
| `update_ext_req.php` | POST | session, Referer | yes | 1 add, 2 edit external requirement |
| `update_diagram.php` | POST | session, Referer | yes | 1 add, 2 edit visual aid (renames temp image) |
| `show_ext.php`, `show_diagram.php` | GET | session | – | Popups by `id` (int) |
| `ajaximage.php` | POST multipart | session | yes | Upload `photoimg`, `subject_id` |
| `cloudObjectData.php?object=uploads/diagrams/…` | GET | session | – | Stream image (prefix + `..` check) |
| `deleteObjectFromCloud.php` | POST | session | **none** | Delete any bucket object by `objectName` |
| `export_spec_to_pdf.php` | POST | session | none | Default: generate; `check=998` zip package; `check=999` single download (deletes object) |
| `export_cm_to_excel.php` | POST | session | none | Same pattern, Excel |
| `delta_generator.php`, `delta_generator_result.php` | GET/POST | session (result: no Referer check) | – | Compare two versions |
| `admin_tool.php` | GET/POST | session, Referer | yes | `check` 2 search, 3 edit form, 4 update type/status (+SL link), 5 create user, 6 set app version |
| `changelog.php` | GET | session | – | Change log page |

Responses are HTML fragments or short codes (`updateResult_1-<id>`, `updateResult_3`, "Page token expired. Please refresh…"); no JSON API.

Dead references: JS calls `login.php`, `results_stats.php`, `preferences.php`, `webservice.php`; `.htaccess` rewrites `^webservice/` to the missing `webservice.php`.
