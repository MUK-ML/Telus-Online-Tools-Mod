# Requirements Quality Checklist — Post Launch

- [x] Every user story has Given/When/Then outcomes
- [x] Every FR maps to a source file
- [x] Edge cases listed (token expiry, missing cookie, session loss, bitmask, absent Origin)
- [x] NFRs stated (security, availability, performance, observability)
- [x] Data model covers all tables referenced by queries (tool DB and SL DB)
- [x] Endpoints, auth and CSRF requirements documented
- [x] Deployment documented (Docker, Helm, probes, sidecar)
- [x] Discrepancies against `docs/07-postlaunch/SDD.md` recorded
- [x] No secrets copied (only env var names)
- [ ] DDL and FULLTEXT indexes verified against a real database (Q6)
- [ ] Role/group semantics confirmed (Q4, Q5)
- [ ] SL DB access rationale confirmed (Q1, Q2, Q3)
- [ ] Mailer scheduler confirmed (Q7)
- [ ] Column types for bitmasks confirmed (Q9)
- [ ] Acceptance tests exist (T301, T302)
