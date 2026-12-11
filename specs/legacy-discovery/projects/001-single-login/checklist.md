# Requirements Quality Checklist — Single Login

- [x] Every user story has Given/When/Then outcomes
- [x] Every FR maps to a source file
- [x] Edge cases listed (token expiry, proxy headers, LB session loss, maintenance)
- [x] NFRs stated (health, sessions, config, timeout)
- [x] Data model covers all tables referenced by queries
- [x] Endpoints and CSRF requirements documented
- [x] Deployment documented
- [ ] DDL verified against a real database (Q3, Q4)
- [ ] IdP details confirmed (Q1)
- [ ] Mailer scheduler confirmed (Q7)
- [ ] Acceptance tests exist (T202)
