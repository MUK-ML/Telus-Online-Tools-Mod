# HTTP Endpoints — TRPMS (as-built)

All endpoints are PHP files at the app root (served under `/TRPMS/`). "Auth" = `CheckSession()`; "Referer" = `Disable_Direct_Access()` (Referer host must equal `SERVER_NAME`). Writes return plain text `updateResult_N` or an error string/HTML.

## Authentication / session

| File | Method | Auth | CSRF | Purpose |
|------|--------|------|------|---------|
| `singleLogin_check_login.php?access_token=` | GET | token + passcode | n/a | SL handoff; redirects |
| `check_session.php` (`log`) | POST | session | optional `csrf_token` | `log=1/2` heartbeat, `3` logout; returns `session_0/1/2/3`, `reload`, `singleLogin_logout::<url>` |
| `healthz.php` | GET | none | – | `ok` |

## Pages (GET/POST fragments)

| File | Auth | Referer | Purpose |
|------|------|---------|---------|
| `index.php` | session | – | Shell |
| `trp_versions.php`, `trp_editor.php`, `version_details.php` | yes | verify | Version list, editor lists, forms (`formType` 1–5) |
| `subject_summary.php`, `subject_trp.php`, `subject_trp_view.php` | yes | yes | Summary/RTST, test-case editor, read-only view |
| `scope_bundle.php`, `scope_bundle_view.php` | yes | yes | Bundle edit/view |
| `admin_tool.php` (`check` 2–5) | yes | verify | User admin |
| `changelog.php` | yes | verify | History |
| `delta_generator.php`, `delta_generator_result.php`, `req_mapping_checker.php` | yes | **no** | Tools |
| `req_map_check_result.php`, `req_map_check_result_req.php` | yes | yes | Mapping results |
| `ajax_req_list.php` | yes | yes | Requirement picker (CSRF `csrf_token`) |
| `help_scope.php`, `help_req_select.php` | yes | **no** | Help pop-ups |

## Write endpoints

| File / `updateType` | Method | Auth | CSRF | Purpose |
|---------------------|--------|------|------|---------|
| `update_version.php` 1/2 | POST | yes | yes | Create (+clone) / update version |
| `update_subject.php` | POST | yes | yes | Create test area |
| `update_general_info.php` | POST | yes | yes | Rename test area |
| `update_general_info_scope_bundle.php` | POST | yes | yes | Rename bundle |
| `update_header.php` 1/2 | POST | yes | yes | Add/update header |
| `update_header.php` 3 | POST | yes | no | Index drop-down |
| `update_testcase.php` 1/2 | POST | yes | yes | Add/update test case |
| `update_testcase.php` 3 | POST | yes | no | Index drop-down |
| `update_testcase.php` 4 | POST | yes | **no** | Batch header move |
| `update_scope_bundle.php` 1–4 | POST | yes | yes | Create bundle, add TCs, delete one/many |
| `export_*_to_excel.php` | POST | yes | verify | Generate (`check` other) / `999` download / `998` zip |

No role checks exist on any endpoint (see `analysis.md` A1).

## Message codes
- To SL: `session_not_found`, `not_found`, `token_expired`, `disabled`, `key_error`, `logout`.
- Writes: `updateResult_1/2/4`, "Page token expired. Please refresh the page and try again.", "All fields are identical to the current record. No changes made.".

## Token handoff
SL → `singleLogin_check_login.php?access_token=T`. Tool reads SL `sessions.access_tokens` for `$_COOKIE['PHPSESSID']`, clears it, requires age ≤ 60 s, `hash_equals(T)` and `hash_equals(passcode)`, maps user through `users_references`, then sets session `user_id`, `display_name`, `email`, `user_type`, `tester_type`, `login_method=single_login`.
