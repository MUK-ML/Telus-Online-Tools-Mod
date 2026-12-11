# Tasks — Project Charter

## Phase 1 — As-built (documented)
- [x] T001 SL handoff and session creation — `modules\class.login.php`
- [x] T002 DB session handler — `php_libraries\class.session_database.php`
- [x] T003 Session timeout / recovery / module routing — `php_libraries\class.session_public.php`, `index.php`
- [x] T004 Config/env wiring — `application.config.php`, `application.dbconfig.php`
- [x] T005 Group/user permission model and tab matrix — `application.functions.php` (`app_tabs_*`, `app_users_preferences`)
- [x] T006 Project visibility rules — `get_all_accessible_projects_for_user`, `app_user_project_access`
- [x] T007 Project list/search/delete/cancel — `modules\class.index.php`
- [x] T008 Project creation/draft — `modules\class.project.php`
- [x] T009 Charter edit/workflow/history — `modules\class.charter.php`, `app_workflow_*`
- [x] T010 Close, clone, import, data verification, backfill, access grant — `class.charter.php`
- [x] T011 Schedule/WO — `modules\class.schedule.php`
- [x] T012 Parsers w/ ClamAV scan — `modules\class.parser.php`
- [x] T013 As-Built, search, export — `class.asbuilt.php`, `class.search.php`, `class.export.php`, `reports\`
- [x] T014 Webservices — `webservice.php`, `class.restutils.php`, `webservices\`
- [x] T015 Mail — `pc_mail_*`, `mailer\`
- [x] T016 Container/Helm/Cloud Deploy — `Dockerfile`, `custom-apache.conf`, `cicd\`
- [x] T017 Health check — `healthz.php`

## Phase 2 — Security gaps
- [ ] T101 Parameterise `Session_Public::GetModule` and other concatenated SQL in `class.session_public.php`
- [ ] T102 Fix SQLi in `ws_singlelogin` and `ws_linkgoogle`; drop md5 password flow
- [ ] T103 Replace `md5(time())` CSRF with `random_bytes` + `hash_equals`; per-form tokens
- [ ] T104 Make logout POST + CSRF (constitution IV)
- [ ] T105 Add CSRF to mass-delete, clone, import, backfill, approveWO and other unchecked actions
- [ ] T106 Restrict/remove `SID` session-id override in `index.php`
- [ ] T107 Use `hash_equals` for token/passcode; validate redirect_* params in handoff
- [ ] T108 Move to HTTP validation via SL instead of direct SL DB reads (or document exception by constitution amendment)
- [ ] T109 Remove build-time secret ARGs and `sed` SES injection; use runtime secrets
- [ ] T110 Add HSTS and nonce CSP; strengthen fingerprint (IP + UA)
- [ ] T111 Remove SL passcode from URL in `ws_singlelogin`; Referer check is not auth
- [ ] T112 Review `admin\` exposure and auth

## Phase 3 — Quality
- [ ] T201 Fix undefined vars in `SingleLogin_Logout` and `$change` in handoff
- [ ] T202 Remove dead code (`ereg_replace`, `ws_projects` exit, `echo "IN HERE"`)
- [ ] T203 Add `WS_GoogleID` or remove route; guard unknown modules
- [ ] T204 Clarify `workflow => (draft ? 8 : 8)` in project creation
- [ ] T205 Fix `sonar-project.properties` (PHP) and enable st/pr deploy targets
- [ ] T206 Unit/integration tests (handoff, permissions, workflow)
- [ ] T207 Disable `DEBUG_EXTRA`; align timezone doc

## Phase 4 — Rewrite readiness
- [ ] T301 Export DDL, `JSON_FAST`, seed data into repo
- [ ] T302 Consolidate DB layers onto prepared wrapper
- [ ] T303 Split mega-modules/templates
- [ ] T304 Document schedule/WO/TRP tables and parser item IDs
