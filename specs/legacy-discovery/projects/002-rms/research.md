# Research — RMS

- **Style**: classic procedural PHP, one script per UI fragment/action. The shell (`index.php`) loads fragments with jQuery `.load()`/`.post()`; routing is by URL hash. No framework, no autoloader apart from Composer for GCS and PhpSpreadsheet.
- **Why direct SL DB access**: changelog #27 (Dec 2024) moved SL handoff from a web call to DB reads with `phpsessid` + `access_token`. The RMS DB user must therefore also read and write the SL DB (`DB_NAME_SL`).
- **Revisioning model**: identity = (`subject_id`, `subject_ref_id`). Each edit that touches a closed version makes a new `req_version`. `version` is a comma list of version ids that include that revision. Delta and exports select rows where `version LIKE '%,<ver>,%'`.
- **Scope flags**: `brands` and `device_category` are `::id::` lists; exports iterate brand × category and skip empty combos. `exclude_from_cm` / `exclude_from_spec` remove a row from one output.
- **Formats**: 1 requirement, 2/3 bullets under `bullet_parent_id` (inherit parent `header_id`), 4 reference (`header_id = -1`).
- **Exports**: generated server-side into GCS (PDF via FPDF with a TOC class; Excel via PhpSpreadsheet), streamed with keep-alive, then fetched by a follow-up POST that zips and deletes the objects.
- **Uploads**: image only, validated by finfo + `getimagesize` + extension, resized (GD), optional ClamAV (`filescanner_status`, fallback `filescanner_alt_url`).
- **Hardening history** (changelog): #34-41 CSRF, #42-44 and #112 headers, #45-58 upload limits, #64/#113 error suppression, #88 SameSite=Lax, #93 session check on cloud object view/delete, #94/#114 `hash_equals`, #103/#109 XSS, #108 SQL injection, #115/#117 image type and folder checks, #119 sanitiser no longer strips SQL keywords.
- **Role names** come only from a comment in `application.functions.php`; the `user_type` table (`tester_type`) is read at login into the session.
- **Leftovers from TRPMS**: many table-name constants (`projects`, `test_cases`, `versions`, …), the `else` branch in `update_version.php`, and `check_allow_user_type()`.
- **Sources compared**: `docs/02-rms/SDD.md` and `TDD.md`; differences are listed in `clarifications.md`.
