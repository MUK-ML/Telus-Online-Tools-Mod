# HTTP Endpoints — TRP

All under `/TRP/`. "Ref" = `Disable_Direct_Access()` (Referer host must equal `SERVER_NAME`; spoofable, **not** CSRF protection). "Sess" = `Start_Session()` + `CheckSession()`.

| Module / endpoint | Method | Auth | CSRF | Purpose |
|-------------------|--------|------|------|---------|
| `singleLogin_check_login.php?access_token=` | GET | SL token (+ cookie/`phpsessid`) | n/a | Consume token, create session, redirect `/TRP/` |
| `index.php` | GET | Sess (else redirect to SL) | – | SPA shell |
| `check_session.php` (`log`=1 heartbeat, 3 logout) | POST | Sess + Ref | ❌ | Returns `session_0/1/2/3`, `singleLogin_logout::<url>`, `reload` |
| `healthz.php` | GET | none | – | `ok` probe |
| `api/getValidationProjectList.php` (`inactive`, `show_years`) | POST (JSON/form) | Sess + role filter | ❌ (read) | Project list JSON `{success,message,error,data,meta}` |
| `api/getUserPreference.php` | GET | Sess + Ref | – | Saved list filters |
| `api/saveUserPreference.php` (`preference` JSON) | POST | Sess + Ref | ❌ | Upsert `project_list_preference` |
| `validation_projectList.php` | POST/GET fragment | Sess + Ref | – | Project list UI |
| `validation_projectForm.php` (`formType` 1–5) | POST | Sess + Ref | issues token | Project form fragment |
| `validation_updateProject.php` (`updateType` 1 add, 2 update, 3 phase info) | POST | Sess + Ref | ✅ types 1–2 | Create/update project |
| `validation_validationTool.php` | POST | Sess + Ref | – | Dashboard |
| `validation_validationTool_TCGSubject.php` / `_scopeBundle.php` | POST | Sess + Ref + assignment | – (materialises results on open: write on read) | Area / bundle execution list |
| `validation_validationTool_resultForm.php` | POST | Sess + Ref + prime/assignment | ✅ | Result form / save |
| `validationTool_TCGSubjectComment.php` (`type` 1 view, 2 save, 3 delete) | POST | Sess + Ref + assignment | ✅ types 2–3 | Area comments |
| `update_testcase.php` | POST | Sess + Ref + tester_type | ✅ | Test-case metadata |
| `past_results.php`, `test_result_summary.php`, `show_req.php`, `logs.php` | POST | Sess + Ref | – | Read views |
| `score_capture.php`, `score_results.php`, `score_history.php`, `score_show_ranking.php`, `score_ranking_project_details.php` | POST | Sess + Ref | token issued | SCORE views |
| `score_saved.php` | POST | Sess + Ref | ✅ | Save SCORE |
| `admin_tool.php` (`check` 1–7) | POST | Sess + `user_type==1` (403) | ✅ 4,5,6,7; ❌ 1; 2/3 read | Users, OEM, import, app version |
| `get_trp_array.php?key=&tier=&category=&brands=` | GET | static key + Ref | – | Scope/count JSON for sibling tools |

## Message / response codes
- `check_session.php`: `session_0` none, `session_1` OK, `session_2` timeout, `session_3`, `singleLogin_logout::…`, `reload`.
- Redirects to SL: `message_code` = `session_not_found`, `token_expired`, `not_found`, `disabled`, `key_error`, `timeout`, `logout`.
- Project update results: 0 exists, 1 added, 2 updated, 3 phase info.
- JSON API errors: `{success:false,error:{code,details}}` (e.g. `DATABASE_ERROR`, `JSON_ENCODING_ERROR`).

## Token handoff
SL → `access_token` (single use, 60 s) → TRP locks SL `sessions`, validates token + passcode, clears `access_tokens`, maps `users_references` → TRP `users`, sets `$_SESSION` (`trp_user_id`, `user_type`, `tester_type`, `ext_lab`, `single_login_*`), inserts TRP `sessions` row, redirects.
