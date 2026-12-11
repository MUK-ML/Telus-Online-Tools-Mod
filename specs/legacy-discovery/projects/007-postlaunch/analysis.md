# Analysis (/speckit-analyze) — Post Launch

Cross-check of spec ↔ plan ↔ tasks ↔ code ↔ constitution ↔ `docs/07-postlaunch/SDD.md`.

## Coverage
FR-001..FR-020 map to as-built tasks T001–T020. No requirement is without code. Tests: 0 of 20 covered.

## Findings
| Sev | ID | Finding | Ref |
|---|---|---|---|
| High | A1 | PLIT reads and writes the SL DB directly (clears tokens, updates sessions, inserts/updates `users_references`) with shared credentials; SL `login_validation` is never called. | FR-001, T102 |
| High | A2 | No server-side role check on issue create/modify (and `projects-list`, `search`, export). Any authenticated user, including read-only roles, can write. | FR-006, T101 |
| High | A3 | Secrets baked into the image: DB password via Apache `SetEnv` in build, SES key via `sed` into mailer source. | T103 |
| High | A4 | `getLogin()` (username-only admin login) and `$Session->testing` bypass exist; currently unreachable but one change away from auth bypass. | T104 |
| Med | A5 | `getMenu()` for non-admins uses undefined `$access` → empty menu. | T201 |
| Med | A6 | Device model split: `issues.projects` is `array_sum` of ids (not bits); `getProjects()` LIKE misses the last pipe id; delete guard uses the bitmask → can delete devices with issues. Bitmask overflows. | T202 |
| Med | A7 | History: old values only, 14 fields; client hard-coded catalog ranges; server doesn't verify catalog ids. | T203, T204 |
| Med | A8 | New-issue email only from dashboard add, not shell add; failure silent; mailer trigger via synchronous curl without timeout; no cron. | T217, T218 |
| Med | A9 | Export file is stored on the pod's /tmp; token is in the shared session → download fails if routed to another replica (HPA 2–3). | T208 |
| Med | A10 | Session fingerprint is UA-only; DB fallback does not re-check `enabled`; `$vars['IP_ADDRESS']` never set. | T105 |
| Med | A11 | `sql_mode=''`; `die(connect error)` leaks DB host details; weak `srand/rand`; deprecated `utf8_encode`. | T110, T111, T211, T212 |
| Med | A12 | Same-origin check passes when Origin and Referer are both absent; CSRF token regenerated on each shell load (multi-tab breakage); SL logout GET with unencoded parameters. | T107, T108 |
| Med | A13 | `admin-users-add.php`: Last Name required-check tests First Name; user `email` uniqueness only by config; `reported_by` printed unescaped in form value. | T209, T106 |
| Med | A14 | Dashboard `class.add.php` constructor references `$Session` without `global` → submitter-access check dead. | T210 |
| Med | A15 | `http_parse_incoming` drops array POST fields (`$k2` undefined); `config_set` `$$dbId_old` bug; `config_load` uncached (many queries per request). | T207 |
| Low | A16 | Sonar config malformed and JS-targeted; `.htaccess` rewrite to missing `webservice.php`; Dockerfile `rm -rf` no-op; 3 copies of Excel lib; duplicate `php_libraries`/`includes`; placeholder `postlaunch/index.php`; Thumbs.db. | T214–T216 |
| Low | A17 | `initInternalPage` redirects to unhandled `login.php?mode=logout`. | contracts |
| Info | A18 | No DDL/migrations; FULLTEXT indexes assumed. | Q6 |

## Discrepancies vs `docs/07-postlaunch/SDD.md`
| # | SDD says | Code does |
|---|---|---|
| 1 | Device ≥ 1 required | Enforced only on dashboard `add`; not in the shell form. |
| 2 | History old→new for every meaningful change | Old value only; 14 fields (omits `status_2`, `related_to`, brands, root-cause/fixed dates, devices). |
| 3 | Viewer read-only / Analyst create-edit | Only group 1 is checked. |
| 4 | Tool calls SL to validate the token | Reads SL DB directly (same 60 s TTL). |
| 5 | Mail on new issue | Only via dashboard submission path. |
| 6 | Export token ~300 s | ✅ matches (`task-export-excel.php`). |
| 7 | Dashboard Open/Monitor/Closed tabs | ✅ matches (`selectedTab` regex), filtered by `status_2`. |
| 8 | Hard-delete blocked when related issues exist | Users ✅; devices guard uses legacy bitmask (unreliable). |

## Constitution conformance
I ⚠️ (A1), II ⚠️ (A4, A10), III ⚠️, IV ⚠️ (A12), V ⚠️, VI ⚠️ (A7), VII ❌ (A3), VIII ✅ (A9 caveat), IX ❌.

## Ambiguities carried forward
Q1–Q13 in `clarifications.md`.

## Verdict
Functionally complete and documented as-built, with a hardened shell (CSRF, one-time export, SL-only login). Blockers before reuse or rewrite: server-side authorization (A2), SL boundary (A1), secret handling (A3), removal of dead auth paths (A4), a normalised device model (A6) and tests.
