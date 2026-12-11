# Requirements Quality Checklist — RMS

## Content quality
- [x] User stories have Given/When/Then and priorities (US1–US9)
- [x] Every FR maps to a real source file
- [x] NFRs, entities, success criteria and assumptions stated
- [x] Edge cases captured
- [x] No secrets copied; only placeholders and env var names

## Completeness
- [x] Auth handoff described from code, not from docs
- [x] Endpoint contract with auth and CSRF per endpoint
- [x] Data model inferred from queries and marked as such
- [x] Deployment (Docker, Apache, Helm, Skaffold, Cloud Deploy) documented
- [x] Discrepancies against `docs/02-rms/SDD.md` listed (D1–D8)
- [ ] Role matrix per `user_type` (Q7)
- [ ] DDL, indexes and defaults (Q2)
- [ ] Line-by-line review of `subject_requirements.php` and `export_cm_to_excel.php`

## Readiness
- [x] Open questions have a suggested default (Q1–Q12)
- [x] Constitution check completed (I–IX)
- [x] Gap tasks ranked by severity (T101–T112, T201–T210, T301–T305)
- [ ] Tests exist for any FR
- [ ] High findings A1–A4 resolved
