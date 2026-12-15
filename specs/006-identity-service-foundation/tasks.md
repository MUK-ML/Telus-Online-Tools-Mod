# Tasks: Identity Service Foundation

**Input**: Design documents from `specs/006-identity-service-foundation/`

**Prerequisites**: `spec.md`, `plan.md`, `research.md`, `data-model.md`,
`contracts/identity-service-baseline.md`, and `quickstart.md`

**Status**: Draft — do not execute until the specification, plan, and tasks are
reviewed and approved.

**Organization**: Tasks are grouped by the two P1 user stories. Implementation is
limited to the Identity foundation; no business-service projects are included.

## Format

`- [ ] T### [P?] [Story?] Description with file paths`

- **[P]**: Can run in parallel without editing the same files or depending on
  incomplete work.
- **[Story]**: Maps a user-story task to `spec.md`.

## Phase 1: Setup

**Purpose**: Align the NestJS backend test runner with the approved backend
standard.

- [ ] T001 Update backend test dependencies and scripts for Jest in `src/Backend/package.json` and `src/Backend/package-lock.json`.

## Phase 2: Foundational

**Purpose**: Establish a working Jest test environment before the Identity
structure or scope checks are changed.

- [ ] T002 Configure Jest and TypeScript test transformation in `src/Backend/jest.config.ts` and `src/Backend/tsconfig.json`.
- [ ] T003 Convert the existing unit, API, and database-smoke tests from Vitest to Jest in `src/Backend/src/app.controller.spec.ts`, `src/Backend/test/app.e2e-spec.ts`, and `src/Backend/test/database.spec.ts`.
- [ ] T004 Remove obsolete Vitest backend configuration files `src/Backend/vitest.config.ts` and `src/Backend/vitest.config.e2e.ts`.

**Checkpoint**: The current backend suite runs under Jest and retains its
existing mocked, schema-free database-smoke coverage. No live database is used.

## Phase 3: User Story 1 - Establish an Identity Service Baseline (Priority: P1)

**Goal**: Make the Identity responsibility boundaries clear without introducing
identity behavior.

**Independent Test**: The backend builds, existing API/health tests pass under
Jest, and the responsibility documentation identifies API, application,
domain, and infrastructure ownership and dependency direction.

### Implementation for User Story 1

- [ ] T005 [US1] Add layer guides documenting responsibility, allowed dependencies, and test boundaries for API, application, domain, and infrastructure in `src/Backend/src/identity/api/README.md`, `src/Backend/src/identity/application/README.md`, `src/Backend/src/identity/domain/README.md`, and `src/Backend/src/identity/infrastructure/README.md`.
- [ ] T006 [US1] Document the Identity layer map, inward dependency direction, deferred authentication decisions, and no-new-database scope in `src/Backend/README.md`.

**Checkpoint**: The Identity structure is documented without adding speculative
domain types, use cases, external adapters, or public endpoints.

## Phase 4: User Story 2 - Keep Unapproved Identity Behavior Out (Priority: P1)

**Goal**: Demonstrate that this structure-only change remains independent of
client/production database access and preserves the existing API baseline.

**Independent Test**: Jest API tests use empty smoke configuration regardless of
process or `.env` values, readiness reports unavailable without attempting a
connection, and existing API/health response tests pass.

### Tests for User Story 2

- [ ] T007 [US2] Override database smoke configuration with an empty test configuration regardless of process or `.env` values, apply the production `/api/v1` prefix and health exclusions, and verify `GET /api/v1/`, liveness, and unconfigured readiness behavior in `src/Backend/test/app.e2e-spec.ts`.

**Checkpoint**: No client or production database access is needed for the
Identity foundation test suite, and no authentication contract is added.

## Phase 5: Polish and Cross-Cutting Validation

**Purpose**: Verify the approved behavior and keep implementation within scope.

- [ ] T008 Run the backend build using `src/Backend/package.json` and resolve any TypeScript or NestJS errors.
- [ ] T009 Run backend unit and API tests with Jest using `src/Backend/package.json` and verify no client or production database is contacted.
- [ ] T010 Run the existing backend lint command using `src/Backend/package.json`.
- [ ] T011 Review `src/Backend/src/` and `src/Backend/package.json` to confirm no authentication endpoints, database adapters, schema changes, or extra service projects were introduced.
- [ ] T012 Verify the documented setup and validation commands in `specs/006-identity-service-foundation/quickstart.md`.

## Dependencies and Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: T001 establishes the approved Jest dependencies and
  scripts.
- **Foundational (Phase 2)**: T002-T004 depend on T001 and block all story work.
- **User Stories (Phases 3-4)**: Both depend on the Jest baseline; they may
  proceed independently after Phase 2.
- **Polish (Phase 5)**: Depends on both stories.

### User Story Dependencies

- **US1 (P1)**: Can begin after Phase 2. Documents the clean responsibility
  structure and excluded behavior.
- **US2 (P1)**: Can begin after Phase 2. Protects no-database validation and
  existing API behavior; it does not depend on US1 source files.

### Parallel Opportunities

- T005 and T007 can proceed in parallel after Phase 2 because they modify
  separate files.
- After US1 and US2 are complete, T008-T010 can be run as independent
  validation commands.

## Implementation Strategy

### MVP

1. Complete T001-T004 to align the backend suite with Jest.
2. Complete T005-T006 to document the Identity responsibility boundaries.
3. Complete T007-T008 to verify no database connection is attempted and the
   current API baseline remains intact.
4. Run all Phase 5 checks before requesting completion approval.

### Scope Guard

Do not implement sign-in, tokens, authorization, password handling, database
access, persistence, RMS, Project Charter, Issue Tracker, TRP/TRPMS, or other
service boundaries in these tasks.
