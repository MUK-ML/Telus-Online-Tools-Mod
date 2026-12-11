# Requirements Quality Checklist: Issue Tracker

## Completeness
- [x] Every module has an action map in `contracts\http-endpoints.md`
- [x] Login handoff documented with failure codes
- [x] Entities and cross-DB tables listed
- [x] Constitution check for principles I–IX
- [ ] `tip`, `import`, `export`, `reports`, `projects`, `administration` read in depth
- [ ] `issues&action=upload` reviewed
- [ ] DDL recovered from `changelog.php`

## Clarity
- [x] FR table maps to source files
- [x] Open questions have suggested defaults
- [x] Docs-vs-code discrepancies flagged
- [ ] Status id map (live `telus_status`) confirmed

## Consistency
- [x] Route names match `index.php` dispatch (`module`/`action`)
- [x] No secret values recorded (passcode, SES keys, DB creds)
- [ ] Mail scheduler confirmed with deployment owners

## Security review
- [x] Authn, authz, CSRF, SQL, headers, secrets assessed
- [ ] Gap tasks T101–T117 triaged and scheduled
