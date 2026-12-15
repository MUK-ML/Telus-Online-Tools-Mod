# Identity Service Baseline Contract

**Status**: Draft — preserve existing approved behavior; this feature adds no
identity or business API contract.

## Existing behavior to preserve

- Global API prefix: `/api/v1`
- Liveness: `GET /health/live`
- Readiness: `GET /health/ready`
- Unhandled errors: existing safe Problem Details response behavior
- Existing root sample response: `GET /api/v1/` returns `Hello World!`; preserve
  for this foundation change, but treat it as generated scaffold behavior, not
  an approved Identity or business API contract
- Development API documentation location: unchanged

Readiness and test behavior must not expose credentials or connection details.
Feature tests must not use client or production database configuration.

## Explicitly not introduced

- Sign-in, callback, token issuance, token refresh, logout, or authorization
  endpoints
- New identity claims, roles, permissions, credential rules, or session behavior
- New database queries, tables, schemas, migrations, or database infrastructure
- New RMS, Project Charter, Issue Tracker, TRP/TRPMS, or other service APIs

Any change to the preserved behavior or addition of an identity contract requires
an approved specification and decision record.
