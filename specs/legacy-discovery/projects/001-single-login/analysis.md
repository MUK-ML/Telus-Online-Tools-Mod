# Analysis (/speckit-analyze) — Single Login

Cross-check of spec ↔ plan ↔ tasks ↔ code ↔ constitution.

## Coverage
All FR-001..FR-019 map to as-built tasks T001–T017. No requirement is without code. Tests: 0 of 19 covered.

## Findings
| Sev | ID | Finding | Ref |
|---|---|---|---|
| High | A1 | OIDC JWT payload is decoded without signature or claims verification. `email` is trusted. | FR-001, T101 |
| High | A2 | Tool validation uses a GET with the passcode in the query string (logged by proxies). | FR-010, T102 |
| High | A3 | The passcode is stored in plaintext and duplicated in the `sessions.access_tokens` JSON. | T103 |
| Med | A4 | String-concatenated SQL in `Session_Public` violates Principle III. | T104 |
| Med | A5 | Cross-DB hash comparison and account cloning (`add_new_user` copies a tool's `secretword`). | T105 |
| Med | A6 | MD5 still verifiable. | T106 |
| Med | A7 | SES secrets are injected into the image layers via `sed`. | T108 |
| Low | A8 | The Sonar config is for JS. The duplicate function bodies drift. | T204, T205 |
| Low | A9 | Behaviours documented in older changelog entries (e.g. #33 unlink removed) conflict with endpoints still present. | clarif. #7 |
| Info | A10 | The existing `docs/01-single-login` SDD omits OIDC, reCAPTCHA, rate limit, MFA and CSRF. | T208 |

## Constitution conformance
I ✅, II ⚠️ (A1), III ⚠️ (A4), IV ⚠️ (A2), V ✅, VI ✅, VII ⚠️ (A7), VIII ✅, IX ❌.

## Ambiguities carried forward
Q1–Q7 in `clarifications.md`.

## Verdict
Functionally complete and recently hardened (2026-06 changelog). Remaining risk is concentrated in A1–A3.
