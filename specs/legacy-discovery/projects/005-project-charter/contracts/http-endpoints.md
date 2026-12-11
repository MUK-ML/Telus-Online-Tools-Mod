# HTTP Endpoints — Project Charter (base `/pc/`)

Auth "S" = valid PC session; "S+perm" = also group permission; CSRF = `token` POST param.

| Module/do | Method | Auth | CSRF | Purpose |
|-----------|--------|------|------|---------|
| `healthz.php` | GET | none | – | Health |
| `login` (default) | GET | none | – | Redirect to SL |
| `login/single_login` | GET (`access_token`, `PHPSESSID` cookie) | SL token | – | Handoff |
| `login/single_login_logout`, `logout` | GET | S | No (⚠ GET) | Logout |
| `index/main` | GET | S + `access.pc` | – | Project list |
| `index/delete` (`task=mass-delete`) | POST | S + `projects.delete` | Not seen in view (verify) | Delete projects |
| `index/cancel` | POST | S + delete/cancel | Yes | Cancel |
| `account/main`, `save` | GET/POST | S | verify | Own profile |
| `project/main`, `save`, `get_data` | GET/POST | S + `projects.add` | save: Yes | Create project / related data |
| `charter/main` | GET | S + project access | – | Charter view |
| `charter/save`, `save-continue` | POST | S + access | Yes | Save/advance |
| `charter/close` | POST | S + access | Yes | Close |
| `charter/clone`, `import`, `save_import`, `follow_up`, `upload`, `data_verification`, `audit_data`, `pcv-*`, `bulk_backfill`, `apply_backfill` | GET/POST | S + access (+ `bulk_backfill`, `audit_data`) | Partial/unverified | Misc charter ops |
| `charter/access`, `access_save` | GET/POST | S + access | Yes (per code review) | Grant access |
| `schedule/*` (save, save-date, updatePO, requestWO, approveWO, cancelWO, *custom_WO, editInvoice, clonePriceList, overview, wo_report*) | GET/POST | S | Partial | WO/PO |
| `search/*` (main, ta_tip, logs) | GET | S | – | Search |
| `parser/*` (upload_*, parse_*, anritsu_*) | POST | S | Yes on uploads | File parsing |
| `asbuilt/*` | GET/POST | S | – | As-Built views/reports |
| `export/*` | GET | S | – | xlsx/pdf/csv |
| `ajaxattachment.php`, `ajaximage.php`, `cloudObjectData.php`, `deleteObjectFromCloud.php` | POST/GET | verify | verify | Attachments (GCS) |
| `webservice/users|vendors|platforms|projecttypes|linkgoogle|singlelogin/<csv id>` | GET | `X-API-KEY` + session + Referer | – | REST helpers; `googleid` class missing |

## Message codes (redirect to SL)
`session_not_found`, `not_found`, `token_expired`, `disabled`, `timeout`.
