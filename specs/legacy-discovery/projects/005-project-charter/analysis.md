# Analysis — Project Charter

## Coverage
Read in depth: bootstrap, login/session, permissions, project/index, charter (save/close sections), webservices, deployment. Skimmed only (route list/grep): schedule, parser, asbuilt, export, search, admin, mailer, attachment endpoints, changelog.

## Findings

| Sev | ID | Finding | Ref |
|-----|----|---------|-----|
| High | F1 | SQL injection: `modules_public` lookup concatenates `module` | `class.session_public.php::GetModule` |
| High | F2 | SQL injection via username/secretword/password | `webservices\class.ws_singlelogin.php`, `class.ws_linkgoogle.php` |
| High | F3 | Weak CSRF (`md5(time())`, `==`), missing on several actions | `application.functions.php`, `class.index.php` |
| High | F4 | Logout via GET changes state | `Session_Public::Logout`, `class.login.php` |
| High | F5 | Build ARGs (DB password, SES keys) baked into image layers | `Dockerfile` |
| Med | F6 | Direct cross-DB read of SL tokens (bypasses SL API) | `class.login.php` |
| Med | F7 | `SID` param overrides session id | `index.php` |
| Med | F8 | Token/passcode compared with `==`; redirect params unvalidated | `class.login.php` |
| Med | F9 | Session fingerprint = UA only | `class.session_public.php` |
| Med | F10 | WS: SL passcode sent in URL; Referer check spoofable | `ws_singlelogin`, `webservice.php` |
| Med | F11 | New projects always workflow 8 (`?8:8`) | `class.project.php` |
| Low | F12 | Undefined vars in `SingleLogin_Logout`, `$change` | `class.login.php` |
| Low | F13 | Dead/legacy code (`ereg_replace`, `ws_projects`, debug echo) | various |
| Low | F14 | `WS_GoogleID` missing; unknown WS module fatals | `webservice.php` |
| Low | F15 | Sonar config is JS; only dev deploy target | `sonar-project.properties`, `cicd` |
| Info | F16 | No tests; DDL/`JSON_FAST` not in repo | repo |

## Constitution conformance
See `plan.md` table: I ⚠️, II N/A, III ⚠️, IV ⚠️, V ⚠️, VI ✅/⚠️, VII ⚠️, VIII ⚠️, IX ❌.

## Doc-vs-code discrepancies (SDD/TDD)
- SDD describes SL validation as helper/token flow; code reads SL DB directly.
- SDD silent on SQLi, missing `WS_GoogleID`, disabled `ws_projects`.
- SDD "close only at workflow 8" not verified in `CloseProject` (no stage check seen).
- TDD and suite overview not fully cross-checked.

## Ambiguities
See `clarifications.md` open questions 1–10.

## Verdict
Functionally documented; **not constitution-conformant**. Fix F1–F5 before any rewrite or hardening milestone.
