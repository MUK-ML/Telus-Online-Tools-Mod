# Foundation Validation Matrix

> **Superseded technology notice (2026-12-14):** Original .NET validation records
> are historical. Active validation is defined by
> [005-nodejs-backend-migration/quickstart.md](../005-nodejs-backend-migration/quickstart.md).

**Status**: Initial requirement-to-validation mapping; validation evidence and
results are updated as tasks are completed.

Acceptance shorthand (`US1-A1`, etc.) refers to the numbered acceptance scenarios
under the matching user story in [spec.md](./spec.md).

## Functional requirements

| Requirement | Acceptance coverage | Implementing / validation tasks | Current status and gate |
|---|---|---|---|
| FR-001 | US1-A1, US1-A5 | T005, T030, T043, T063, T066 | README and quickstart describe backend/frontend baselines and boundaries. Tool apps remain foundation placeholders; final independent acceptance is pending T066. |
| FR-002 | US1-A1 | T002, T013, T022, T030 | .NET 10 solution and Identity API composition build; remaining service boundaries are feature-specific. |
| FR-003 | US1-A1, US1-A2 | T018-T020, T022-T027 | DI/configuration, Problem Details, structured JSON logging, health checks, and Development-only OpenAPI are implemented; backend unit and diagnostics tests pass. |
| FR-004 | US1-A1 | T006, T027 | D-01 approves controllers without a shared base; REST conventions are documented and no base controller was added. |
| FR-005 | US1-A3, US1-A4 | T008, T011, T021, T028, T062 | Approved local Dapper `SELECT 1` passes; all 7 backend integration tests pass. Client DB compatibility/access remains gated by client-side D-05 evidence. |
| FR-006 | US3-A1, US3-A2 | T007, T045-T058 | Blocked by D-02/D-03/D-04 approval. |
| FR-007 | US3-A2 | T007, T048, T056, T058 | Blocked by D-02/D-03/D-04 approval. |
| FR-008 | US1-A2, US3-A2 | T018, T020, T023, T025, T056, T065 | Diagnostics/configuration responses are redacted and tested. Authentication remains gated; approved repository secret review is still open under T065. |
| FR-009 | US3-A2 | T046-T049, T064 | Blocked by approved authentication and authorization decisions. |
| FR-010 | US2-A1 | T009, T016, T037, T043 | Approved npm workspace contains the single-spa shell and ten independently organized React/TypeScript tool apps; each app builds separately. |
| FR-011 | US2-A1 | T009, T016, T041, T042 | Approved local composition, route ownership, auth seam, shared dependencies/UI, CSS Modules, minimal path/event communication, and separate builds are implemented; production hosting remains out of scope. |
| FR-012 | US2-A2-US2-A5 | T010, T017, T031-T043 | Shared UI, API client, forms, environment config, routing, auth seam, and frontend container are implemented. Frontend tests/build pass; production authentication is not implemented. |
| FR-013 | US2-A3 | T007, T034, T040, T050, T059 | Blocked by D-02/D-04 approval. |
| FR-014 | US3-A3 | T044, T045, T063, T066 | Reusable parity checklist and source-backed authentication/session evidence are recorded. Project-specific visual/behavior parity reviews are required for later migrations. |
| FR-015 | US3-A3 | T044, T066 | No business UI has been migrated; tool apps are placeholders and TELUS visual parity remains a per-project acceptance gate. |
| FR-016 | US1-A4, US2-A1 | T029, T042, T060-T062 | Identity and frontend Dockerfiles, health checks, and application Compose wiring are implemented and validated. |
| FR-017 | US1-A3, US1-A4 | T008, T011, T021, T028, T060, T062 | Local profile and Dapper test are local-only and table-free; client provider compatibility and access remain blocked. |
| FR-018 | US1-A4, US2-A1 | T025, T029, T042, T061, T065 | Backend/frontend config and container defaults avoid embedded credentials; repository-wide secret review remains open under T065. |
| FR-019 | US1-A5, US2-A4, US3-A2 | T014, T015, T018-T021, T046-T049, T064 | Backend unit tests pass 3/3 and integration tests pass 7/7. Authentication/business/client-schema tests remain gated and are not represented as passing. |
| FR-020 | US2-A4 | T010, T017, T031-T034, T050, T064 | Vitest + React Testing Library + jsdom approved; frontend tests pass 5 files/12 tests. No browser E2E, numeric coverage, lint, or type-check CI gate was selected. A local TypeScript check passes. |
| FR-021 | US1-A5, US3-A2 | T008, T015, T021, T047, T048, T064 | Local MySQL smoke uses only schema-free `SELECT 1`; client DB and auth test arrangements remain gated. |
| FR-022 | US1-A5, US2-A4, US3-A2 | T018-T021, T031-T034, T046-T050, T064 | Approved in-scope backend and frontend tests pass; blocked authentication behavior has no tests claiming unapproved outcomes. |
| FR-023 | US1-A1, US1-A5, US2-A1, US2-A4 | T030, T043, T061 | README and quickstart document backend/frontend setup, workspace commands, config, tests, containers, and known gates. |
| FR-024 | US3-A4 | T012, T063, T066 | Initial mapping is preserved and updated with current implementation/test evidence; independent acceptance remains pending T066. |
| FR-025 | US3-A4 | T005, T063, T066 | README and plan preserve Foundation → Single Login → one application at a time; no suite-wide cutover is implied. |

## Success criteria

| Criterion | Validation tasks | Current status and gate |
|---|---|---|
| SC-001 | T012, T063 | Initial FR-to-acceptance/test mapping remains in this matrix and now reflects implemented frontend and backend evidence. |
| SC-002 | T030, T043, T060-T062 | Backend/frontend workspace instructions, builds, Docker image builds, Compose health, and route checks pass. No clean-machine setup run was performed. |
| SC-003 | T064 | Backend unit 3/3, integration 7/7, frontend 12/12 pass; authentication/business/client-DB validation remains gated. Browser E2E is not selected. |
| SC-004 | T007, T046-T059 | Blocked by D-02/D-03/D-04. |
| SC-005 | T009, T010, T016, T017, T031-T043 | D-06/D-07 decisions are approved and local shell/apps/test tooling are implemented; production hosting remains open. |
| SC-006 | T011, T021, T028, T062 | Disposable MySQL smoke and Dapper `SELECT 1` pass with a temporary local password; no tables are created and no client DB is accessed. |
| SC-007 | T044, T045, T066 | Reusable parity checklist and auth evidence are recorded; each future migrated project still requires its own parity record and review. |
| SC-008 | T018, T020, T065 | Configuration and error-redaction tests pass. A scoped manual review found no supplied credentials in the reviewed configuration/docs; the approved repository secret scan remains unavailable and SC-008 is not claimed complete. |
| SC-009 | T031, T035, T066 | Shared component accessibility tests pass; independent QA review is pending. |
| SC-010 | T005, T063, T066 | Staged delivery sequence is recorded in README and the plan; final review remains pending. |

## Decision gates and implementation baseline

- **Approved**: D-01 Identity service boundary and API conventions; MySqlConnector
  `2.6.2` for local smoke only.
- **Approved**: D-10 unhandled-error Problem Details shape and health/readiness
  behavior.
- **Approved for local smoke only**: D-08 official `mysql:8.4`, local-only
  password supplied through untracked `.env`, and loopback binding
  `127.0.0.1:3307`.
- **Approved**: D-06 single-spa composition, ten tool apps, route ownership,
  shared dependency/UI policy, auth seam, CSS isolation, inter-app communication,
  and separately buildable apps; D-07 npm workspaces, Vitest + React Testing
  Library + jsdom, and tests/build-only CI checks.
- **Pending**: D-02/D-03/D-04 authentication and security behavior; D-05 client
  MySQL provider compatibility and ownership/access/test arrangement; D-08
  client DB network route; D-09 production quality targets; and D-06 production
  hosting/domain. Browser E2E, a numeric coverage threshold, lint gate, and
  type-check gate were not selected.
- Backend build passed with zero warnings/errors. Unit tests passed 3/3; the full
  integration suite passed 7/7, including Development-only OpenAPI, API health,
  Dapper `SELECT 1`, and a zero-table assertion. The disposable container and
  database-smoke network were removed after the run. No client DB was accessed.
- Identity API Docker image build passed. A production-mode container became
  healthy with no database configuration; liveness returned 200 and readiness
  returned 503, as specified.
- `docker compose --profile db-smoke config --quiet` passed, and the profile
  listed only `mysql-smoke`. `dotnet list package --vulnerable
  --include-transitive` reported no vulnerable API dependencies.
- Frontend tests passed: 5 test files, 12 tests. All ten app artifacts and the
  root shell built successfully; `npx tsc --noEmit -p tsconfig.json` passed.
  Browser route checks previously verified all ten local route prefixes and
  Compose health checks returned healthy for frontend/API. These results validate
  the foundation shell only; no business UI or production authentication was
  implemented.
- T065 remains open: no repository-approved secret-scanner configuration or
  scanner executable was found during this pass. A manual review of `.env.example`,
  backend appsettings, Dockerfiles, Compose, Nginx config, ignore files, frontend
  CI, README, and quickstart found no supplied credentials, additional data store,
  or unsafe database fallback. `.env.example` contains only a replacement
  placeholder. This scoped review does not substitute for or claim a
  repository-wide secret scan.
- Independent code review found no new blocking findings and confirmed that the
  prior task/validation traceability issue is resolved. Its recommendation is
  approval with conditions. QA verified requirement traceability and the recorded
  test evidence, but did not grant final acceptance while T065 and independent
  accessibility/traceability disposition remain open; T066 is still open.
- The Identity solution and xUnit project shells (T013-T015) were created before
  this initial mapping. The user approved clarifying T012 to treat those shells as
  setup scaffolding; the mapping is established before user-story behavior work.
  The approved operational diagnostics and schema-free smoke behavior are
  implemented. The frontend shell, ten tool placeholders, shared packages,
  component tests, Dockerfile, and Compose service are also implemented.
  Authentication behavior and business screens remain unimplemented because
  their decision gates and feature-specific specifications remain unresolved.
