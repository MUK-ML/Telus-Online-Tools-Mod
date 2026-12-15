---

description: "Implementation tasks for the approved-planning Technical Foundation"

---

# Tasks: Technical Foundation

> **Superseded technology notice (2026-12-14):** Tasks in this file describe the
> removed .NET implementation. Do not execute them. Use
> [005-nodejs-backend-migration/tasks.md](../005-nodejs-backend-migration/tasks.md).

**Input**: Design documents from `specs/002-technical-foundation/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/`, and `quickstart.md`

**Status**: Approved for implementation with task-specific decision gates. The user approved the specification, plan, and tasks. D-06's single-spa runtime, ten-app boundary, and composition contracts are approved for local development. D-07's npm workspace, Vitest + React Testing Library + jsdom stack, and tests/build-only CI baseline are approved. Authentication, client database, and production hosting decisions remain gated.

**Tests**: Tests are required by `spec.md` and the project constitution. For each user story, write the listed tests first and verify they fail for the intended missing behavior before implementing it.

**Organization**: Tasks are grouped by the three P1 user stories. Tasks T001-T017 are shared gates and project setup; they do not approve any pending technical decision by themselves.

## Phase 1: Setup

**Purpose**: Establish repository-level tooling and record the required SDD approval gate.

- [X] T001 Obtain human approval of `specs/002-technical-foundation/spec.md`, `specs/002-technical-foundation/plan.md`, and `specs/002-technical-foundation/tasks.md`; record approval in `specs/002-technical-foundation/plan.md` before source implementation.
- [X] T002 Pin the repository to an approved .NET 10 SDK and document the selected SDK version in `global.json`.
- [X] T003 [P] Add consistent C# and TypeScript formatting rules to `.editorconfig`.
- [X] T004 [P] Extend `.gitignore` for generated .NET, frontend, test, and local-secret artifacts while preserving existing entries in `.gitignore`.
- [X] T005 Create the root `README.md` as the development entry point, linking to `specs/002-technical-foundation/quickstart.md` and recording the Foundation's scope and approval gates.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Obtain required decisions and establish approved project/test shells before user-story implementation.

**CRITICAL**: Keep affected implementation tasks blocked until each decision below is explicitly approved and recorded. A recommendation in `research.md` is not an approval.

- [X] T006 Obtain and record approval for D-01: define independently deployable backend service boundaries, including the identity/authentication service boundary and its approved service name/path, API versioning/error conventions, endpoint style, and whether a shared controller base or other shared abstraction is justified; update `specs/002-technical-foundation/research.md` and `specs/002-technical-foundation/contracts/service-baseline.md`.
- [ ] T007 Obtain and record approval for D-02, D-03, and D-04: token issuer/audience/lifetime/signing and key management/claims/roles and permissions/refresh and revocation; legacy credential and identity handling; Telus callback validation; endpoint schemas; logout; and browser token transport/storage; update `specs/002-technical-foundation/research.md` and `specs/002-technical-foundation/contracts/foundation-api.md`.
- [ ] T008 Obtain data-owner and architecture approval for client-side D-05: confirm client MySQL provider/version compatibility, database ownership/access and schema evidence, and a client non-production integration-test arrangement; record unavailable evidence as Unknown in `specs/002-technical-foundation/research.md`. MySqlConnector `2.6.2` is approved for local smoke only. Do not connect to production or propose Foundation schema changes.
- [X] T009 Complete D-06 approval: record the approved single-spa runtime, ten tool-app boundaries, route ownership, authentication seam, shared dependencies/UI, CSS Modules/namespaced tokens, minimal path/event communication, and separately buildable apps against route evidence in `specs/002-technical-foundation/research.md`.
- [X] T010 Complete D-07 approval: record npm workspaces, Vitest + React Testing Library + jsdom, tests/build-only CI checks, and that browser E2E tooling, numeric coverage thresholds, lint gates, and type-check gates are not selected in `specs/002-technical-foundation/research.md`.
- [X] T011 Obtain and record infrastructure approval for D-08, including the local-only MySQL image/version, credential injection, and loopback-only host port; create an isolated `db-smoke` profile in `docker-compose.yml` for schema-free `SELECT 1` validation that creates no tables and contains no client data/credentials. Record the still-unknown client database network path in `specs/002-technical-foundation/research.md`.
- [X] T012 Review the decision register after T006-T011; record approvals and unresolved blockers in `specs/002-technical-foundation/plan.md` and create the initial FR-to-acceptance/test mapping in `specs/002-technical-foundation/validation-matrix.md` before user-story behavior implementation. Project/test shells are setup scaffolding and may precede this mapping.
- [X] T013 Create `src/Backend/OnlineTools.sln` and the .NET 10 API, Application, Domain, and Infrastructure project shells under `src/Backend/Services/Identity/` for the independently deployable Identity service approved in D-01; do not collapse future approved service boundaries into this deployment.
- [X] T014 [P] Create `tests/Backend.UnitTests/Backend.UnitTests.csproj` using xUnit and reference only the approved backend projects.
- [X] T015 [P] Create `tests/Backend.IntegrationTests/Backend.IntegrationTests.csproj` using xUnit and the approved ASP.NET Core test-host approach; do not add production database credentials or schema setup.
- [X] T016 Create the npm workspace under `src/Frontend/` using the approved single-spa runtime, including `apps/root-config/`, one app each for `single-login/`, `rms/`, `trpms/`, `trp/`, `project-charter/`, `issue-tracker/`, `postlaunch/`, `inventory/`, `testline-inventory/`, and `chamber/`, plus the approved shared UI package and workspace scripts.
- [X] T017 [P] Create `tests/Frontend.UnitTests/` with Vitest + React Testing Library + jsdom and npm workspace scripts.

**Checkpoint**: No story implementation may begin until T001 and the applicable decision gates are complete. Client MySQL access may block client-schema/business validation; the approved local smoke profile validates connectivity only and must never use client or production data.

---

## Phase 3: User Story 1 - Start a Backend Service (Priority: P1) - MVP

**Goal**: Provide a reusable .NET 10 / ASP.NET Core service baseline with safe configuration, diagnostics, OpenAPI, Dapper access to the existing MySQL source, Docker support, and documented tests.

**Independent Test**: From a clean checkout, follow the approved backend setup guide, build and run the API with environment-specific configuration, inspect its approved health/OpenAPI endpoints, and execute unit and approved integration tests. Confirm liveness does not depend on MySQL and the optional local smoke profile verifies Dapper connectivity without creating tables or touching the client database.

### Tests for User Story 1

> Write these tests first and verify they fail for the intended missing behavior.

- [X] T018 [P] [US1] Add unit tests for the approved error response shape and secret/stack-trace redaction in `tests/Backend.UnitTests/GlobalExceptionHandlerTests.cs`.
- [X] T019 [P] [US1] Add integration tests for API startup and the approved liveness/readiness contracts in `tests/Backend.IntegrationTests/ApiHealthEndpointTests.cs`; verify liveness remains available when MySQL is unavailable.
- [X] T020 [P] [US1] Add configuration tests for missing, invalid, and secret-safe `ConnectionStrings:LocalSmoke` readiness validation in `tests/Backend.UnitTests/ConfigurationValidationTests.cs`.
- [X] T021 [P] [US1] Add a Dapper connectivity integration test using the T011 local-only `db-smoke` profile and schema-free `SELECT 1` in `tests/Backend.IntegrationTests/MySqlAccessTests.cs`; read only `ConnectionStrings__LocalSmoke`, verify no tables are created, and ensure the test never falls back to a client/production database.

### Implementation for User Story 1

- [X] T022 [US1] Implement the ASP.NET Core API composition root, environment-specific configuration loading, and approved dependency-injection registrations in `src/Backend/Services/Identity/Api/Program.cs` and `src/Backend/Services/Identity/Api/DependencyInjection.cs`.
- [X] T023 [US1] Implement centralized exception handling with the approved Problem Details contract and no secret-bearing responses in `src/Backend/Services/Identity/Api/Errors/GlobalExceptionHandler.cs`.
- [X] T024 [US1] Configure structured logging and approved correlation fields without recording credentials, tokens, signing material, or sensitive identity data in `src/Backend/Services/Identity/Api/Observability/LoggingConfiguration.cs`.
- [X] T025 [US1] Bind and validate required environment-specific backend settings without insecure defaults or embedded secrets in `src/Backend/Services/Identity/Api/Configuration/ConfigurationValidation.cs`, `src/Backend/Services/Identity/Api/appsettings.json`, and `src/Backend/Services/Identity/Api/appsettings.Development.json`.
- [X] T026 [US1] Implement the approved liveness and readiness health checks, keeping process liveness independent of MySQL and exposing no connection details, in `src/Backend/Services/Identity/Api/Health/HealthCheckConfiguration.cs`.
- [X] T027 [US1] Configure OpenAPI and document the approved `/api/v1`, REST status, validation, controller, and Problem Details conventions in `src/Backend/Services/Identity/Api/OpenApi/OpenApiConfiguration.cs` and `specs/002-technical-foundation/contracts/service-baseline.md`.
- [X] T028 [P] [US1] Implement an explicitly scoped, asynchronous Dapper connection factory using only the approved provider and environment-specific configuration in `src/Backend/Services/Identity/Infrastructure/Data/MySqlConnectionFactory.cs`; support the T021 schema-free smoke query without adding tables, migrations, or a client-database fallback.
- [X] T029 [US1] Add a multi-stage Dockerfile for the independently deployable Identity service, with production-oriented runtime defaults and container health behavior in `src/Backend/Services/Identity/Dockerfile`.
- [X] T030 [US1] Document backend prerequisites, configuration keys without secret values, startup, health/OpenAPI endpoints, and xUnit commands in `README.md` and `specs/002-technical-foundation/quickstart.md`.

**Checkpoint**: User Story 1 is independently verifiable without a frontend runtime or production database access.

---

## Phase 4: User Story 2 - Start a Frontend Micro-frontend (Priority: P1)

**Goal**: Provide reusable React/TypeScript apps and shared packages for API communication, UI, routing, validation, environment configuration, accessibility, and approved authentication integration.

**Independent Test**: Follow the approved frontend guide to build and test an app and shared packages; verify API loading/success/error behavior, routes, forms, keyboard accessibility, and the approved app boundaries/build expectations.

### Tests for User Story 2

> Write these tests first and verify they fail for the intended missing behavior.

- [X] T031 [P] [US2] Add shared-component rendering and accessibility tests for meaningful names, visible keyboard focus, and non-color-only validation feedback in `tests/Frontend.UnitTests/AccessibleComponents.test.tsx`.
- [X] T032 [P] [US2] Add API client tests for pending/loading, success, and failure behavior in `tests/Frontend.UnitTests/ApiClient.test.ts`.
- [X] T033 [P] [US2] Add route-registration tests for all ten approved tool prefixes and form-validation interaction tests, including keyboard use and visible errors, in `tests/Frontend.UnitTests/NavigationAndForms.test.tsx`.
- [X] T034 [P] [US2] Add frontend authentication-seam and protected-route tests that assert only behavior specified by approved decisions in `tests/Frontend.UnitTests/ProtectedRoute.test.tsx`; do not infer pending D-02/D-04 behavior.

### Implementation for User Story 2

- [X] T035 [US2] Implement reusable, keyboard-operable UI components with visible focus and accessible validation/error presentation in `src/Frontend/packages/ui/src/`.
- [X] T036 [US2] Implement the centralized typed API client and its approved request, response, pending/loading, and error behavior in `src/Frontend/packages/api-client/src/client.ts`.
- [X] T037 [US2] Implement the approved composition shell and register the ten tool-app entry points at the reviewed local route prefixes, leaving business screens and Single Login mock journeys to their own approved feature scope, in `src/Frontend/apps/root-config/src/`.
- [X] T038 [US2] Implement shared form-validation and user-visible error utilities using the approved frontend conventions in `src/Frontend/packages/forms/src/validation.ts`.
- [X] T039 [US2] Implement validated environment configuration for frontend apps without exposing secrets in `src/Frontend/packages/config/src/environment.ts`.
- [X] T040 [US2] Define the frontend authentication adapter contract and protected-route seam without choosing token transport, storage, refresh, logout, or cross-app behavior before D-02/D-04 approval in `src/Frontend/packages/auth-client/src/auth-client.ts`.
- [X] T041 [US2] Implement the approved responsive layout and CSS isolation/shared-style boundary without substituting legacy logos, fonts, images, or branding in `src/Frontend/packages/ui/src/styles/`.
- [X] T042 [US2] Add a frontend Dockerfile with build/runtime behavior and health checks consistent with the approved deployment/composition decision in `src/Frontend/Dockerfile`.
- [X] T043 [US2] Document frontend workspace commands, app/package ownership, test commands, configuration, and independent build expectations in `README.md` and `specs/002-technical-foundation/quickstart.md`.

**Checkpoint**: User Story 2 is independently verifiable as a frontend foundation; its authentication adapter must remain blocked if D-02/D-04 are unresolved.

---

## Phase 5: User Story 3 - Validate Security and Legacy Continuity (Priority: P1)

**Goal**: Implement and verify the approved credential, Telus callback, JWT, authorization, and frontend authentication behavior, with source-backed parity evidence and no unapproved persistence or security defaults.

**Independent Test**: Review approved decision records and source-backed parity evidence; run credential, callback, token, authorization, frontend, and applicable E2E tests. Confirm every unresolved choice is identified as a blocker and configuration contains no hardcoded secret.

### Tests and parity evidence for User Story 3

> Write the tests first and verify they fail for the intended missing behavior. Auth implementation is blocked until T007 is approved.

- [X] T044 [P] [US3] Create a reusable legacy parity checklist covering source pages/templates, CSS/JavaScript, fonts, colors/design tokens, assets, layouts, navigation, responsive behavior, interactions, and Confirmed/Inferred/Unknown evidence in `specs/002-technical-foundation/legacy-parity-checklist.md`.
- [X] T045 [P] [US3] Record source-backed legacy identity, password, MFA, lockout, session, Telus callback, and consumer behavior with source paths/symbols and Confirmed/Inferred/Unknown confidence in `specs/002-technical-foundation/legacy-auth-parity.md`; preserve the source/document discrepancy and do not edit `Legacy/share-online/`.
- [ ] T046 [P] [US3] Add credential-authentication unit tests for approved account state, password compatibility, generic failures, throttling/lockout, and MFA outcomes in `tests/Backend.UnitTests/CredentialAuthenticationTests.cs`.
- [ ] T047 [P] [US3] Add Telus callback integration tests using a controlled test provider for approved correlation, protocol validation, account mapping, and failure behavior in `tests/Backend.IntegrationTests/TelusCallbackTests.cs`.
- [ ] T048 [P] [US3] Add token issuance/validation integration tests for the approved issuer, audience, expiry, signature/key handling, claims, refresh, and revocation behavior in `tests/Backend.IntegrationTests/PlatformTokenTests.cs`.
- [ ] T049 [P] [US3] Add authorization tests for approved role/permission mapping and insufficient or missing claims in `tests/Backend.UnitTests/AuthorizationPolicyTests.cs`.
- [ ] T050 [P] [US3] Add frontend sign-in, MFA, logout, and protected-navigation tests for the approved auth contract in `tests/Frontend.UnitTests/AuthenticationFlow.test.tsx`.
- [X] T051 [US3] Record in `specs/002-technical-foundation/research.md` that browser E2E is not selected for this Foundation, including the scope rationale and the requirement to revisit browser testing in the Single Login and subsequent application specifications.

### Implementation for User Story 3

- [ ] T052 [US3] Implement credential verification and account-state handling against the approved existing identity/data boundary in `src/Backend/Services/Identity/Application/Authentication/CredentialAuthenticationService.cs`; do not create or alter schema.
- [ ] T053 [US3] Implement only the approved legacy password verification/upgrade behavior in `src/Backend/Services/Identity/Infrastructure/Identity/PasswordVerifier.cs`; never log or return password material and do not invent a hash migration.
- [ ] T054 [US3] Implement approved MFA, throttling, and lockout behavior through the approved persistence/delivery boundary in `src/Backend/Services/Identity/Application/Authentication/ChallengeService.cs`; leave the task blocked if implementation would require an unapproved schema change.
- [ ] T055 [US3] Implement the Telus authorization-code callback with approved correlation, provider metadata, signature/claim validation, safe redirects, and failure handling in `src/Backend/Services/Identity/Infrastructure/Identity/TelusOidcClient.cs`.
- [ ] T056 [US3] Implement platform JWT issuance and validation using only approved issuer/audience/lifetime/algorithm/key/claims and refresh/revocation decisions in `src/Backend/Services/Identity/Infrastructure/Identity/PlatformTokenService.cs`; load key material from the approved secret source.
- [ ] T057 [US3] Implement approved authorization policies and role/permission mapping without assuming legacy group names are token roles in `src/Backend/Services/Identity/Api/Authorization/AuthorizationConfiguration.cs`.
- [ ] T058 [US3] Implement the approved sign-in, Telus start/callback, MFA, logout, and current-principal API contracts in `src/Backend/Services/Identity/Api/Authentication/AuthenticationEndpoints.cs` and update `specs/002-technical-foundation/contracts/foundation-api.md` to the approved schemas.
- [ ] T059 [US3] Implement the approved frontend authentication adapter and route behavior in `src/Frontend/packages/auth-client/src/auth-client.ts` against the API/token lifecycle decisions; complete the T040 seam without putting tokens in URLs or inventing storage behavior.

**Checkpoint**: No auth endpoint, credential migration, callback, token, authorization, or frontend auth behavior may be implemented from a recommendation alone; T007 approval and source-backed parity evidence are prerequisites.

---

## Phase 6: Polish and Cross-Cutting Concerns

**Purpose**: Complete local execution, traceability, validation, and independent review without expanding the approved Foundation scope.

- [X] T060 Extend `docker-compose.yml` with every approved independently deployable backend service and the frontend services, health checks, and networks while preserving T011's opt-in local-only `db-smoke` profile; do not add another data store or client database.
- [X] T061 Create a secret-free `.env.example` with approved local smoke configuration key names/placeholders and update `README.md` to explain generation of local-only credentials and external client-secret injection.
- [X] T062 Validate Compose configuration and service health using `specs/002-technical-foundation/quickstart.md`; verify the Dapper `SELECT 1` smoke test and that no tables are created. Report client database reachability as blocked until authorized details are available.
- [X] T063 Update `specs/002-technical-foundation/validation-matrix.md` with FR/SC evidence, test results, and unresolved limitations; preserve its initial pre-implementation mapping from T012.
- [X] T064 Run backend unit/integration tests and the approved frontend Vitest/build checks; record exact results and report blocked client database/authentication validation and the approved absence of browser E2E in `specs/002-technical-foundation/validation-matrix.md`.
- [ ] T065 Run the approved repository secret check and review Foundation configuration, Dockerfiles, Compose, logs, and documentation for credentials, unapproved data stores/schema changes, and unsafe fallback behavior; record findings in `specs/002-technical-foundation/validation-matrix.md`.
- [ ] T066 Obtain QA and independent code-review approval for parity evidence, accessibility review results, requirements traceability, test results, and remaining limitations; record acceptance status in `specs/002-technical-foundation/validation-matrix.md` and `specs/002-technical-foundation/plan.md`.

---

## Dependencies and Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: T001 approval is required before source implementation; repository-level setup tasks follow the approval gate.
- **Foundational (Phase 2)**: Depends on Phase 1. D-01, local D-05, approved D-06/D-07 decisions, and D-08 approvals gate their corresponding project setup and implementation. D-02/D-03/D-04 approval gates all real authentication work. T012 must record decision status before story work.
- **User Stories (Phases 3-5)**: Depend on the approved project/test shells in Phase 2. User Stories 1 and 2 can proceed in parallel after shared setup and their applicable decisions are approved. User Story 3 depends on the backend/API and frontend/auth boundaries from User Stories 1 and 2.
- **Polish (Phase 6)**: Depends on the desired user stories and their approved tests being complete.

### User Story Dependencies

- **User Story 1 (P1)**: Local-only backend baseline and smoke validation may proceed after the Phase 2 backend shells and the applicable D-01/D-05-local/D-08 approvals. Client database integration and compatibility claims remain blocked by client-side D-05 evidence. It does not depend on User Story 2.
- **User Story 2 (P1)**: Starts after the Phase 2 frontend shells. Its real-auth adapter additionally requires approved D-02/D-04 decisions. It does not depend on User Story 1 for its UI/API-client baseline.
- **User Story 3 (P1)**: Depends on the API/configuration baseline in User Story 1, the frontend auth boundary in User Story 2, and explicit D-02/D-03/D-04 approval. Do not implement auth while any of these gates remain unresolved.

### Within Each User Story

- Write and fail the listed tests before implementing the behavior.
- Keep each test arrangement non-production; add no DDL. The only approved
  database service is the isolated T011 local `db-smoke` profile.
- Implement API/configuration boundaries before endpoint integration.
- Implement approved identity validation before token issuance or authorization integration.
- Do not add a reusable controller base or other abstraction unless the approved design demonstrates repeated behavior that requires it.
- If an approval or legacy fact is unavailable, record it as Unknown/blocked and stop only the affected task; do not silently substitute an assumption.

### Parallel Opportunities

- **Setup**: T003 and T004 can run in parallel after the approval gate; T002 is independent of those repository-file edits.
- **Foundational**: T014 and T015 can be created in parallel after T013. T016 and T017 can proceed in parallel now that D-06/D-07 are approved; neither depends on backend implementation.
- **User Story 1**: T018-T021 target separate test files and can be authored in parallel after test project setup. T028 can be developed separately from API middleware after the approved infrastructure project exists.
- **User Story 2**: T031-T034 target separate test files and can be authored in parallel. UI primitives and API client can be implemented in separate packages, then integrated by the app routes.
- **User Story 3**: T044-T051 target separate evidence/test files and can be prepared in parallel after the applicable decision review. Keep all auth implementation blocked until the complete approved contract is recorded.

---

## Parallel Examples

### User Story 1

```text
Task T018: Add error-response and redaction unit tests in tests/Backend.UnitTests/GlobalExceptionHandlerTests.cs
Task T019: Add API health contract tests in tests/Backend.IntegrationTests/ApiHealthEndpointTests.cs
Task T020: Add configuration validation tests in tests/Backend.UnitTests/ConfigurationValidationTests.cs
Task T021: Add local schema-free Dapper SELECT 1 smoke test in tests/Backend.IntegrationTests/MySqlAccessTests.cs
```

### User Story 2

```text
Task T031: Add accessible component tests in tests/Frontend.UnitTests/AccessibleComponents.test.tsx
Task T032: Add API client state tests in tests/Frontend.UnitTests/ApiClient.test.ts
Task T033: Add navigation and form interaction tests in tests/Frontend.UnitTests/NavigationAndForms.test.tsx
Task T034: Add approved authentication route tests in tests/Frontend.UnitTests/AuthenticationRoutes.test.tsx
```

### User Story 3

```text
Task T046: Add credential behavior tests in tests/Backend.UnitTests/CredentialAuthenticationTests.cs
Task T047: Add Telus callback tests in tests/Backend.IntegrationTests/TelusCallbackTests.cs
Task T048: Add platform token tests in tests/Backend.IntegrationTests/PlatformTokenTests.cs
Task T049: Add authorization policy tests in tests/Backend.UnitTests/AuthorizationPolicyTests.cs
Task T050: Add frontend authentication workflow tests in tests/Frontend.UnitTests/AuthenticationFlow.test.tsx
```

---

## Implementation Strategy

### MVP First: User Story 1

1. Complete Phase 1 and obtain approval of this task list.
2. Complete the applicable Phase 2 architecture/data decisions and create the project/test shells.
3. Implement User Story 1 and validate the backend independently without production database access.
4. Stop and review the backend baseline, errors, health behavior, OpenAPI, Dapper boundary, Dockerfile, and test results.

User Story 1 is an independently testable MVP increment, not acceptance of the complete Foundation. The full Foundation also requires User Stories 2 and 3, approved security decisions, frontend tests, and cross-cutting validation.

### Incremental Delivery

1. Complete shared setup and approval gates.
2. Complete User Story 1 (backend baseline) and User Story 2 (frontend baseline) independently or in parallel.
3. Complete User Story 3 only after its auth/security gates and both technical baselines are ready.
4. Complete Compose, requirements traceability, test reporting, parity review, and independent acceptance.
5. Continue the separately approved delivery sequence: Foundation, Single Login, then one application at a time; do not assume a suite-wide cutover.
