# Implementation Plan: Identity Service Foundation

**Status**: Draft — requires review and approval before implementation

**Branch**: `006-identity-service-foundation` | **Date**: 2026-12-15 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from [spec.md](./spec.md)

## Summary

Organize the existing NestJS Identity foundation around explicit API, application,
domain, and infrastructure responsibilities while preserving current health,
error, and API-prefix behavior. Keep the domain framework-independent, do not add
authentication or database behavior, and align backend tests with the
constitution's approved Jest runner.

## Technical Context

**Language/Version**: TypeScript on Node.js 24

**Primary Dependencies**: NestJS 12, existing Nest configuration/Swagger/health
packages, Jest, Nest testing utilities, and Supertest for API tests

**Storage**: None added. No database connection, persistence, schema, or migration
is part of this feature.

**Testing**: Jest for backend unit and API tests, as required by the constitution.
The existing Vitest-based NestJS tests/configuration must be migrated as part of
this feature so the backend has one approved runner.

**Target Platform**: Existing Node.js 24 backend development and container
targets; no deployment changes

**Project Type**: Independently deployable backend web service

**Performance Goals**: Not applicable to a structure-only foundation; existing
health behavior is preserved

**Constraints**: Do not add authentication, authorization, database access,
business rules, new HTTP contracts, or other service projects. Preserve the
existing `/api/v1`, health, and Problem Details behavior. Keep domain code
independent of NestJS and external systems.

**Scale/Scope**: One Identity service and its existing NestJS test suite only

## Constitution Check

- PASS: The Identity service boundary and API conventions are already approved
  by D-01.
- PASS: Node.js 24, TypeScript, and NestJS remain the approved backend stack.
- PASS: No database, schema, migration, persistence, or infrastructure is added.
- PASS: Authentication and authorization remain excluded while their decisions
  are pending.
- PASS: Legacy PHP sources remain read-only.
- PASS: No RMS, Project Charter, Issue Tracker, TRP/TRPMS, or other service
  boundary is created.
- PASS: API, application, domain, and infrastructure responsibilities remain
  distinct; domain code does not depend on framework or external adapters.
- PASS: Backend tests use Jest, matching the constitution and the user's
  clarification.
- GATE: Existing backend tests and their Vitest configuration must be migrated
  to Jest before implementation can meet the approved tooling requirement.
- GATE: The feature specification, plan, and tasks require human review and
  approval before source changes.

## Design

### Responsibility Boundaries

- **API**: HTTP controllers, request/response transport types, and mapping between
  transport and application inputs/outputs.
- **Application**: Use-case orchestration and ports required by approved
  identity workflows. Do not add speculative use cases or ports in this
  structure-only change.
- **Domain**: Framework-independent identity concepts and rules. No behavior is
  introduced until source-backed requirements and identity decisions are
  approved.
- **Infrastructure**: Adapters for approved external dependencies and runtime
  composition. This feature adds no database or identity-provider adapter.

Dependencies point inward: API and infrastructure may depend on application;
application may depend on domain; domain depends on none of these outer layers.
Composition remains at the existing NestJS application boundary.
Each layer's guide records its responsibility, allowed dependencies, and
appropriate test boundary without inventing behavior to populate the layer.

### API Compatibility

Keep `/api/v1`, `GET /health/live`, `GET /health/ready`, the existing
Problem Details exception behavior, and the current root sample response
unchanged. The root `Hello World!` route is existing scaffold behavior, not an
approved Identity or business API contract. Do not introduce login, token,
logout, callback, or authorization endpoints. The exact preserved behavior is recorded in
[identity-service-baseline.md](./contracts/identity-service-baseline.md).

API tests must apply the same `/api/v1` prefix and health-route exclusions as the
production bootstrap so they verify the externally visible paths rather than
only the unprefixed Nest module paths.

### Backend Test Runner

Use Jest for the existing backend unit and API tests. Replace the NestJS
Vitest-specific scripts, configuration, imports, and test dependencies as
needed. Tests must not require or connect to a client or production database;
external connectivity is mocked or not exercised by this scaffold suite.

## Project Structure

### Documentation (this feature)

```text
specs/006-identity-service-foundation/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── identity-service-baseline.md
├── checklists/
│   └── requirements.md
└── tasks.md
```

### Source Code

```text
src/Backend/
├── src/
│   ├── identity/
│   │   ├── api/
│   │   ├── application/
│   │   ├── domain/
│   │   └── infrastructure/
│   ├── common/
│   ├── health/
│   └── database/          # Existing local smoke baseline only; unchanged
└── test/                  # Existing backend tests migrated to Jest
```

**Structure Decision**: Keep the existing single NestJS application and create
Identity responsibility boundaries within it, matching the already approved
independently deployable Identity service boundary without creating new
deployables. Keep shared operational concerns at the current application level.
Do not introduce placeholder business logic, database adapters, or cross-service
packages merely to populate directories.

## Complexity Tracking

No constitution violations are proposed. Jest alignment replaces the currently
configured Vitest backend runner because the constitution names Jest as the
approved backend test runner.
