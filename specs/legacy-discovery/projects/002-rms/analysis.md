# Analysis (/speckit-analyze) — RMS

Cross-check of spec ↔ plan ↔ tasks ↔ code ↔ constitution.

## Coverage
All FR-001..FR-026 map to as-built tasks T001–T024. Tests: 0 of 26 covered. Some large files (`subject_requirements.php`, `export_cm_to_excel.php`) were reviewed through targeted reads of SQL, gating and endpoints, not line by line.

## Findings
| Sev | ID | Finding | Ref |
|---|---|---|---|
| High | A1 | No server-side authorization. `check_allow_user_type()` is never called. Any signed-in user can POST `admin_tool.php` (`check=4/5/6`: promote self to Admin, create users, change app version) and all `update_*.php`. | FR-021, T101 |
| High | A2 | `deleteObjectFromCloud.php` deletes any object named by `objectName` (no prefix limit, no CSRF, no role). `export_*` `check=999` downloads and then deletes any object name in the bucket. | FR-017, T102 |
| High | A3 | `update_req.php` types 3 and 4 (remove from version, mass header move) have no CSRF token. | FR-022, T103 |
| High | A4 | CSRF token is `md5(time())`, one per session, guessable; logout has no CSRF. | T103 |
| Med | A5 | A Closed version can be reopened or edited through a crafted POST; the lock is UI-only. | SC-002, T104 |
| Med | A6 | Unescaped output of DB/user values (`show_diagram.php`, `show_ext.php`, `admin_tool.php` search results, `ajaximage.php` filename, list pages). Stored-XSS risk limited only by the blacklist. | T105 |
| Med | A7 | `ajaximage.php` does not validate `subject_id` before using it in the object name. | T106 |
| Med | A8 | The global sanitiser is a regex blacklist applied through `auto_prepend_file`; it mutates data and is bypassable. | T107 |
| Med | A9 | RMS reads and writes the SL DB directly with shared credentials, bypassing `login_validation`. The token is consumed before it is validated (a failure burns it). | Principle I, T108 |
| Med | A10 | DB credentials are baked into image layers (`ARG` → `SetEnv`); the SL passcode is stored in plaintext in `configuration`. | Principle VII, T109 |
| Low | A11 | `index.php` redirects an anonymous visitor without `exit`; the shell still renders. | T110 |
| Low | A12 | Fingerprint is the User-Agent hash only. | T110 |
| Low | A13 | `configuration.php` hard-codes a public PoC bucket URL for diagrams. | T111 |
| Med | A14 | No audit trail for approvals, closing, exports or user changes. | Principle VI, T112 |
| Med | A15 | Version clone, revision split and bullet re-indexing are multi-statement without transactions. | T201 |
| Med | A16 | Membership as comma strings plus `LIKE` — no integrity, no index use, and `admin_tool.php` validates nothing about `account_type`. | T202 |
| Low | A17 | `sonar-project.properties` has two keys on one line and a missing source dir. | T203 |
| Low | A18 | Dead code and leftovers (TRPMS tables/branches, `webservice` rewrite, temp images in repo). | T204 |
| Low | A19 | Duplicate revisioning code in three files will drift. | T205 |
| Low | A20 | A missing `$_POST['token']` raises a TypeError (PHP 8 `hash_equals(null)`); `getAffectedRows` is used as a SELECT row count. | T207 |
| Info | A21 | `docs/02-rms/SDD.md` is out of step with the code (D1–D8). | T210 |
| Info | A22 | No DDL in the repo. | T206 |

## Constitution conformance
I ⚠️ (A9), II ⚠️ (A12), III ⚠️ (A16), IV ❌ (A3, A4), V ⚠️ (A6, A8), VI ❌ (A14), VII ⚠️ (A10), VIII ⚠️ (A17), IX ❌.

## Ambiguities carried forward
Q1 cookie name, Q2 DDL, Q3/Q8 legacy tables, Q4 bucket, Q5 ClamAV, Q7 role matrix, Q10 closing irreversibility, Q12 export cleanup.

## Verdict
RMS works as a document-as-is tool, but authorization (A1, A2) must be fixed before any new feature or rewrite. Next: T101–T104, then T108–T112.
