# Quality Checklist — TRP

## Documentation completeness
- [x] User stories with Given/When/Then
- [x] FRs mapped to source files
- [x] NFRs and entities listed
- [x] Edge cases captured
- [x] Open questions logged (clarifications.md)
- [x] Endpoint contract documented
- [x] Data model inferred; DDL absence noted
- [x] SDD/TDD discrepancies flagged (research.md, analysis.md)
- [x] No secrets copied into docs

## Product/behaviour (as-built)
- [x] SL handoff single-use and time-limited
- [x] Role-based project visibility (OEM, external lab)
- [x] Optimistic concurrency on results
- [x] Project change log
- [x] Admin endpoints enforced server-side

## Gaps (open)
- [ ] CSRF on every state-changing request
- [ ] No direct SL DB access / cross-DB writes
- [ ] Secrets out of image layers and source
- [ ] Full security headers (CSP, HSTS, Referrer-Policy)
- [ ] Unified session timeout
- [ ] Transactional imports and project writes
- [ ] DDL baseline committed
- [ ] Automated tests
- [ ] Prod pipeline targets (st/pr) enabled and workflows renamed
- [ ] Dead code removed
