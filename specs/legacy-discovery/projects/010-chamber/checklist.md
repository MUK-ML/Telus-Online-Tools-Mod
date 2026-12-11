# Checklist: Chamber — as-built documentation

- [x] Every user flow has a Given/When/Then story (US1–US9)
- [x] FRs map to source files
- [x] NFRs stated, unmet ones flagged (NFR-005)
- [x] Data model inferred and marked as such
- [x] HTTP endpoints enumerated with auth/CSRF
- [x] SL handoff documented and compared with 001
- [x] Deployment (Docker, Helm, probes, env vars) documented
- [x] Discrepancies with `docs\10-chamber` flagged
- [x] No secrets copied
- [x] Constitution conformance I–IX recorded
- [ ] DDL obtained and compared with inferred schema (Q1)
- [ ] Sanitiser (`globalsSanitization.php`, `http_parse_incoming`) verified against A3
- [ ] Templates/language files fully reviewed
- [ ] High findings A1–A4 triaged with owners
- [ ] Open questions Q1–Q12 answered
