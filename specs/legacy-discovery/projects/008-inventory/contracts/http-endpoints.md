# Contract: HTTP endpoints — Inventory

All routes are `index.php?module=<m>&do=<a>` (public) or `admin/index.php?module=<m>&do=<a>`. Mount point `/inventory`.

## Public app (`INVENTORY_PUBLIC`)
| Module / do | Method | Auth | CSRF | Purpose |
|-------------|--------|------|------|---------|
| `login` / `single_login` | GET | SL cookie + `access_token` | n/a | SSO handoff |
| `login` / (default) | GET | session | – | Effective logout → SL |
| any / `logout` | ANY | session | ❌ | Logout (GET allowed) |
| `index` / main | GET | session | – | Dashboard + request form |
| `index` / `search-dropdowns`, `search-dropdowns-software-release` | GET | session | – | Cascading filters |
| `index` / `model-info` | POST | session | ⚠️ | Model details (ajax) |
| `index` / `signout-save` | POST | session | ✅ | Create requests |
| `inventory` / main | GET | session | – | My devices |
| `requests` / main | GET | session | – | My requests |
| `requests` / `delete` | GET | session | ✅ token in query (GET mutates) | Delete one |
| `requests` / `batch` (task `delete`) | POST | session | ✅ | Delete many |
| `special` / main | GET | session | – | Pool assets |
| `special` / `transfer`, `ownership` | GET | session | – | Forms |
| `special` / `transfer-save` | POST | session | ❌ | Transfer asset |
| `special` / `ownership-save` | POST | session | ✅ | Change owner + emails |
| `special` / `model-info` | GET/POST | session | – | Asset lookup |
| `special` / `export-csv` | GET | session | – | CSV (no pool check) |
| `healthz.php` | GET | none | – | `ok` |

## Admin app (`INVENTORY_ADMIN`, `admin_access=1`)
| Module | do | Method | CSRF |
|--------|----|--------|------|
| `login` | `login` | GET | n/a (requires public session) |
| `assets` | new/edit/save/modify/delete/batch/edit-batch(-save)/sign-out(-save)/returns(-save)/ownership(-save)/transfer(-save)/vendor(-save)/disposal(-save)/extend(-save)/model-info/search-dropdowns | GET/POST | ✅ on 9 save/delete paths |
| `assets` | `import` | GET | ❌ (legacy migration) |
| `requests` | save/delete/batch/delete | POST/GET | ✅ (3 checks) |
| `overdue` | main/view/`reminder_email` | GET/POST | ❌ |
| `models`, `vendors`, `users`, `special_inventory` | new/edit/save/modify/delete/batch(/disable) | GET/POST | ✅ |
| `administration` | version / version-save | GET/POST | ✅ |
| `export` | main (param `extra_url` JSON → `export_module`) | GET | ❌ |

## Message codes (redirect to SL, `message_code=`)
`session_not_found`, `token_expired`, `not_found`, `disabled`, `key_error`, `logout`.

## Token handoff
SL writes `{site_id, access_token, passcode, time_created}` into SL `sessions.access_tokens`; tool reads it by the `PHPSESSID` cookie, requires `time_created+60 > now`, equality of token and configured passcode, then clears it.
