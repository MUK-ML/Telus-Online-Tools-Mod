# Checklist — TRPMS spec quality

- [x] Purpose and boundaries (authoring vs execution) stated
- [x] User stories with Given/When/Then (US1–US11)
- [x] FR table mapped to real source files
- [x] NFRs, entities, success criteria, assumptions
- [x] Data model inferred from queries; DDL gap flagged
- [x] Endpoint contract with auth/CSRF/referer columns
- [x] Single Login handoff documented, including direct SL DB read
- [x] Constitution I–IX conformance assessed
- [x] Discrepancies with `docs\03-trpms` flagged (research.md, A19)
- [x] No secrets copied into docs
- [ ] Real DDL obtained and verified (Q3)
- [ ] Role matrix confirmed with product (Q6)
- [ ] `PHPSESSID` / cookie behaviour confirmed in a deployed environment (Q1)
- [ ] Line-by-line review of `subject_trp.php` and export pages completed
- [ ] Security tasks T101–T112 scheduled
- [ ] Automated tests exist for revision, RTST and scope-bundle logic
