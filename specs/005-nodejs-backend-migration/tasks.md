# Tasks: Node.js Backend Migration

**Input**: Design documents from `/specs/005-nodejs-backend-migration/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/

**Organization**: Tasks are grouped by user story so the runtime, database smoke,
and documentation updates can be tested independently.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel because it changes a different file or independent area.
- **[Story]**: Maps the task to a user story in spec.md.

## Phase 1: Setup

- [X] T001 Create the NestJS application structure in `src/Backend/`.
- [X] T002 Add Node.js 24/npm 11 package metadata and dependencies in `src/Backend/package.json`.
- [X] T003 [P] Configure TypeScript, Nest CLI, Vitest, and environment examples in `src/Backend/tsconfig.json`, `src/Backend/nest-cli.json`, `src/Backend/.env.example`, `src/Backend/vitest.config.ts`, and `src/Backend/vitest.config.e2e.ts`.
- [X] T004 [P] Remove the active .NET solution and C# application source from `src/Backend/` and `tests/Backend.UnitTests/` / `tests/Backend.IntegrationTests/`.
- [X] T005 [P] Update repository ignore and SDK/tooling files in `.gitignore`, `.editorconfig`, and `global.json`.

## Phase 2: Foundational

**Purpose**: Shared NestJS bootstrap and operational infrastructure.

- [X] T006 Implement the application bootstrap in `src/Backend/src/main.ts`.
- [X] T007 Implement module composition in `src/Backend/src/app.module.ts`.
- [X] T008 [P] Implement environment validation and configuration in `src/Backend/src/common/environment.ts`.
- [X] T009 [P] Implement centralized exception handling and Problem Details responses in `src/Backend/src/common/`.
- [X] T010 [P] Configure structured JSON logging and trace identifiers in `src/Backend/src/common/`.
- [X] T011 [P] Configure Development-only Swagger/OpenAPI in `src/Backend/src/main.ts`.
- [X] T012 [P] Implement the Docker runtime for Node.js in `src/Backend/Dockerfile`.
- [X] T013 [P] Add Docker Compose/backend service configuration in `docker-compose.yml` or the existing approved compose location.

**Checkpoint**: NestJS foundation is ready and no active .NET implementation remains.

## Phase 3: User Story 1 - Replace the Backend Runtime (P1)

**Goal**: Run and test the Identity Foundation as TypeScript/NestJS while preserving API prefixes and health behavior.

**Independent Test**: Install, build, start, and call the NestJS health/API routes; run unit and integration tests.

- [X] T014 [P] [US1] Add liveness and readiness route tests in `src/Backend/test/app.e2e-spec.ts`.
- [X] T015 [P] [US1] Add application bootstrap and module unit tests in `src/Backend/test/app.spec.ts`.
- [X] T016 [US1] Implement `GET /health/live` in `src/Backend/src/health/health.controller.ts`.
- [X] T017 [US1] Implement `GET /health/ready` and dependency-state response behavior in `src/Backend/src/health/health.controller.ts`.
- [X] T018 [US1] Implement `/api/v1` routing conventions in `src/Backend/src/app.module.ts` and `src/Backend/src/main.ts`.
- [X] T019 [US1] Implement centralized configuration, startup, and shutdown behavior in `src/Backend/src/main.ts`.
- [X] T020 [US1] Remove stale .NET setup instructions and replace backend setup commands in `README.md`.

**Checkpoint**: User Story 1 has a runnable Node.js API with liveness/readiness and documented commands.

## Phase 4: User Story 2 - Preserve Safe MySQL Access (P1)

**Goal**: Provide local-only schema-free MySQL readiness validation.

**Independent Test**: Run the smoke test with approved local configuration and confirm only `SELECT 1` executes without DDL or client/production fallback.

- [X] T021 [P] [US2] Add mocked schema-free smoke and failure tests in `src/Backend/test/database.spec.ts`.
- [X] T022 [P] [US2] Add unit tests for smoke configuration validation in `src/Backend/test/database.spec.ts`.
- [X] T023 [US2] Implement `MYSQL_LOCAL_SMOKE_*` validation for `SmokeConnectionConfiguration` fields in `src/Backend/src/common/environment.ts`.
- [X] T024 [US2] Implement the mysql2 smoke connection service in `src/Backend/src/database/mysql-smoke.service.ts`.
- [X] T025 [US2] Wire readiness to the smoke service only and prevent client/production fallback in `src/Backend/src/health/`.
- [X] T026 [US2] Update database safety and smoke commands in `README.md` and `specs/005-nodejs-backend-migration/quickstart.md`.

**Checkpoint**: User Story 2 passes readiness smoke validation without schema/data changes.

## Phase 5: User Story 3 - Update Governance and Project Guidance (P2)

**Goal**: Make Node.js/NestJS the consistent active technology throughout project-owned guidance.

**Independent Test**: Search project-owned documentation and agent instructions for active .NET build requirements and confirm no contradiction remains.

- [X] T027 [P] [US3] Replace active .NET backend requirements in `docs/modernization-charter.md`.
- [X] T028 [P] [US3] Replace backend role instructions in `.github/agents/backend-dev.agent.md`.
- [X] T029 [P] [US3] Replace architecture role instructions in `.github/agents/architect.agent.md`.
- [X] T030 [P] [US3] Replace reviewer instructions in `.github/agents/code-reviewer.agent.md`.
- [X] T031 [P] [US3] Replace active foundation stack references in `specs/002-technical-foundation/spec.md`, `plan.md`, `research.md`, `quickstart.md`, `tasks.md`, `validation-matrix.md`, and `contracts/`.
- [X] T032 [P] [US3] Update `.github/copilot-instructions.md` and `.github/skills/speckit-implement/SKILL.md` for the Node.js backend.
- [X] T033 [US3] Update historical discovery rewrite alternatives in `specs/legacy-discovery/projects/001-single-login/`, `007-postlaunch/`, and `010-chamber/` to distinguish old .NET alternatives from current Node.js/NestJS planning.
- [X] T034 [US3] Update final status and approval references in `specs/002-technical-foundation/` and `specs/005-nodejs-backend-migration/` so implementation status is unambiguous.

**Checkpoint**: Project guidance is internally consistent and active .NET instructions are removed.

## Phase 6: Polish

- [X] T035 [P] Verify no secrets or local smoke passwords are present in changed files.
- [X] T036 [P] Run `npm ci`, `npm run build`, `npm test`, and `npm run test:e2e` in `src/Backend/`.
- [X] T037 [P] Run frontend tests/build to confirm the backend migration does not alter existing frontend behavior.
- [X] T038 Search active project files for `.NET`, `ASP.NET`, `Dapper`, `C#`, `xUnit`, `dotnet`, and `csproj` and classify remaining matches.
- [X] T039 Run an independent code review of the migration diff against `.specify/memory/constitution.md`.
- [X] T040 Update `specs/005-nodejs-backend-migration/quickstart.md` with verified commands and actual implementation paths.

## Dependencies

- Phase 1 setup and Phase 2 foundational infrastructure must complete before
  story implementation.
- User Story 1 and User Story 2 share no database schema or business behavior,
  but both depend on the NestJS bootstrap.
- User Story 3 can proceed in parallel with implementation once the active
  technology decisions are established.

## Parallel Opportunities

- T003-T005 can run in parallel after T001-T002 establish the backend location.
- T008-T013 are independent foundation files after T006-T007.
- T014-T015 and T021-T022 are independent test suites.
- T027-T033 can update separate documentation files in parallel.

## Implementation Strategy

MVP is User Story 1 plus the NestJS bootstrap. Add User Story 2 for database
safety, then complete documentation/guidance updates in User Story 3. Run the
focused test, build, and documentation-search validations before completion.
