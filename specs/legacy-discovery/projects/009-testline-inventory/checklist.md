# Checklist — Testline Inventory spec quality

## Completeness
- [x] User stories with Given/When/Then (US1–US10)
- [x] FR table mapped to source files; NFRs with evidence
- [x] Entities and inferred schema documented (`data-model.md`)
- [x] HTTP contract with auth/CSRF per endpoint
- [x] Resolved vs open questions separated
- [x] Constitution check I–IX
- [x] Docs/code discrepancies flagged (`research.md`, F18)
- [x] No secrets copied

## Verification still needed
- [ ] DB schema and triggers confirmed against a real database (Q1, Q3, Q7)
- [ ] Carrier and SIM-type reference data captured (Q1)
- [ ] Mailer scheduling and alert job intent confirmed (Q2, Q4)
- [ ] Users search SQL injection confirmed or ruled out with a test (Q10)
- [ ] SL `info_sites` row and passcode provisioning documented (Q6)
- [ ] Helm `st`/`pr` values diffed against `dev`

## Quality gates for the next iteration
- [ ] Characterisation tests for handoff, SIM save/clone/change/bulk, export
- [ ] Sonar clean on new code
- [ ] All Phase 2 security tasks closed
- [ ] Spec updated when behaviour changes
