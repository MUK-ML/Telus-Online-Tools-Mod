# Analysis: Inventory

## Coverage
Public and admin apps, SSO, sessions, mail, deploy reviewed. Not fully read: every admin template, `export_extensions` internals, remaining admin module bodies (assets 4k lines) — findings below are from targeted reading.

## Findings
| Sev | ID | Finding | Ref |
|-----|----|---------|-----|
| High | A1 | `special` `transfer-save`: no CSRF, no pool/ownership/status check | `modules\class.special.php` |
| High | A2 | `special` `ownership-save`: no pool membership or server-side SIGNED OUT check | same |
| High | A3 | `special` `export-csv`: any user can export any pool (IDOR) | same |
| High | A4 | Secrets baked at build: SES keys `sed`-injected, DB creds in `SetEnv` image layers | `Dockerfile` |
| High | A5 | SL passcode value committed in `changelog.php`; plaintext in `configuration`; compared with `==` | `changelog.php`, `class.login.php` |
| High | A6 | `do=import` reachable by GET, no CSRF, legacy migration code | `admin\modules\class.assets.php::ImportAssets` |
| Med | A7 | GET `logout` and GET request delete mutate state | `class.session_public.php`, `class.requests.php` |
| Med | A8 | Overdue reminder and export lack CSRF | `admin\modules\class.overdue.php`, `class.export.php` |
| Med | A9 | `$single_login_url` undefined in `session_not_found` branch | `class.login.php` |
| Med | A10 | Concatenated SQL remnants (`PurgeSessionTable`, `app_users_data(... 'email="'.$email.'"')`) | `class.session.php`, `class.users.php` |
| Med | A11 | Audit stores `var_export` of request + session | `functions.main.php` |
| Med | A12 | Admin UI shows temp password for new non-TELUS SL users; app writes SL `users` | `class.users.php::linkSingleLoginAccount` |
| Med | A13 | Global sanitizer corrupts/double-encodes data | `globalsSanitization.php` |
| Med | A14 | Only `frame-ancestors` CSP; `expose_php=On` | `custom-apache.conf`, `php.ini` |
| Med | A15 | Users can delete requests in any status (SDD says pending) | `class.requests.php` |
| Low | A16 | Mailer: no failure state, From copied from another tool, `utf8_encode`, synchronous self-HTTP | `mailer\inventory_mailer.php` |
| Low | A17 | `include_path` missing leading slash; unused `storage.php`, `vendor\` | `index.php` |
| Low | A18 | Sonar config targets JS `./src` | `sonar-project.properties` |
| Low | A19 | Single CSRF token regenerated per form render (multi-tab) | `application.functions.php` |
| Info | A20 | No DDL/tests; schema only in changelog | repo |
| Info | A21 | Dockerfile lacks `USER`; Helm enforces uid 1001 | `Dockerfile`, Helm |

## Constitution conformance
I ✅ · II ⚠️ · III ⚠️ · IV ❌ · V ⚠️ · VI ⚠️ · VII ❌ · VIII ⚠️ · IX ❌ (details in `plan.md`).

## Ambiguities
See `clarifications.md` Q1–Q11.

## Verdict
Functionally complete and documented as-built. Not constitution-conformant: close A1–A6 (access control, secrets) before further feature work.
