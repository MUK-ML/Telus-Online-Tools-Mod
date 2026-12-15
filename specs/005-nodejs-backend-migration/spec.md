# Feature Specification: Node.js Backend Migration

**Feature Branch**: `005-nodejs-backend-migration`

**Created**: 2026-12-14

**Status**: Approved for implementation; implementation complete

**Input**: Replace the existing .NET backend foundation with a Node.js backend using
TypeScript and NestJS while preserving the approved frontend, API behavior,
configuration, health diagnostics, and legacy MySQL compatibility.

## User Scenarios & Testing

### User Story 1 - Replace the Backend Runtime (Priority: P1)

A developer can check out the repository and run, build, test, and package the
backend without requiring the .NET SDK or C# project infrastructure.

**Why this priority**: The runtime migration is the primary user-requested
technology change and must remove the old foundation as the active implementation.

**Independent Test**: From a clean checkout, complete a documented Node.js setup,
start the backend, and call its health and API routes. Confirm the repository
contains no active .NET solution or C# application source.

**Acceptance Scenarios**:

1. **Given** a supported Node.js environment, **When** dependencies are installed
   and the backend is started, **Then** the service reports healthy liveness and
   serves the documented API routes.
2. **Given** an existing frontend, **When** it calls the backend, **Then** route
   paths, request shapes, response shapes, and authorization behavior remain
   compatible with the approved API contracts.
3. **Given** the repository after migration, **When** a developer searches active
   source and build configuration, **Then** no C#, .NET solution, or
   ASP.NET-specific implementation remains in the new foundation.

### User Story 2 - Preserve Safe MySQL Access (Priority: P1)

A developer can use the existing MySQL configuration to perform an approved,
schema-free connectivity check without changing database structures or accessing
production data.

**Why this priority**: Preserving the existing database boundary is a constitution
constraint and prevents destructive or unapproved infrastructure changes.

**Independent Test**: Run the local-only database smoke path against a disposable
MySQL instance and confirm that it executes only a connectivity query, creates no
tables, and never falls back to client or production credentials.

**Acceptance Scenarios**:

1. **Given** valid local smoke configuration, **When** readiness is requested,
   **Then** the readiness response succeeds only after a successful schema-free
   MySQL connectivity check.
2. **Given** missing or invalid local smoke configuration, **When** readiness is
   requested, **Then** the service remains startable and reports readiness failure
   without exposing credentials or connection details.
3. **Given** a database configuration that is not designated as the local smoke
   profile, **When** tests execute, **Then** the service does not access it.

### User Story 3 - Update Governance and Project Guidance (Priority: P2)

Reviewers can identify the Node.js/NestJS technology decision consistently across
the constitution, charter, architecture, feature specifications, plans, tasks,
agents, and setup documentation.

**Why this priority**: Inconsistent governance and instructions would permit future
work to silently reintroduce the old backend stack.

**Independent Test**: Search project-managed documentation and agent instructions
for active .NET backend requirements and confirm they are replaced or explicitly
labeled as historical migration evidence.

**Acceptance Scenarios**:

1. **Given** a reviewer opens the constitution or modernization charter,
   **When** the backend stack is examined, **Then** Node.js/TypeScript/NestJS is
   the stated target and unresolved implementation choices are explicitly gated.
2. **Given** a reviewer opens the Foundation and migration documentation,
   **When** setup or test commands are examined, **Then** they use Node.js tooling
   and no longer require dotnet commands.
3. **Given** legacy discovery or historical ADR text, **When** it mentions .NET,
   **Then** it is distinguished as obsolete planning content or retained only as
   source-backed history rather than current implementation guidance.

## Edge Cases

- Local smoke database details are missing: startup remains possible and readiness
  reports an unavailable or misconfigured dependency.
- A database client package is unavailable: installation and startup fail clearly
  with actionable configuration and dependency errors.
- Existing frontend route, health, or OpenAPI expectations differ: the migration
  records the intentional compatibility decision and adds parity tests.
- Database credentials are set for client or production data: smoke and test paths
  refuse to use them unless a separately approved non-production arrangement exists.
- Old build artifacts remain in the worktree: active source and build scripts must
  be migrated, and generated artifacts must not be treated as source.

## Requirements

### Functional Requirements

- **FR-001**: The backend foundation MUST use Node.js, TypeScript, and NestJS.
- **FR-002**: The active .NET solution, C# application projects, and
  .NET-specific application dependencies MUST be removed or migrated to Node.js
  equivalents.
- **FR-003**: The Node.js backend MUST preserve the approved API route prefix,
  health endpoints, diagnostics behavior, configuration keys, and response
  contracts unless an approved change is documented.
- **FR-004**: The backend MUST use safe environment-specific configuration and
  MUST NOT commit secrets or production credentials.
- **FR-005**: The backend MUST provide centralized exception handling, structured
  logging, health checks, API documentation, and dependency composition.
- **FR-006**: MySQL access MUST be implemented through an approved Node.js database
  client and MUST remain restricted to approved, non-production arrangements.
- **FR-007**: Local database validation MUST perform no schema creation, migration,
  table alteration, or data modification.
- **FR-008**: Backend unit and integration tests MUST use approved Node.js tooling
  and MUST verify health, API, configuration, error handling, and database
  connectivity behavior.
- **FR-009**: Project guidance, setup documentation, role instructions, and
  Foundation specifications/plans/tasks MUST consistently describe the Node.js
  backend stack.
- **FR-010**: Legacy PHP source under `Legacy/share-online/` MUST remain read-only.

### Key Entities

- **Backend Service**: Independently deployable NestJS application responsible for
  approved API and infrastructure behavior.
- **MySQL Smoke Connection**: An explicit, local-only connection configuration used
  solely to validate database reachability without schema or data changes.
- **API Contract**: Consumer-visible HTTP routes, inputs, outputs, validation,
  authorization, and errors preserved across the runtime migration.
- **Foundation Configuration**: Environment variables and local files that control
  startup, logging, health checks, database access, and API documentation.

## Success Criteria

### Measurable Outcomes

- **SC-001**: A clean checkout can install dependencies, build the backend, start
  it, and pass all affected backend tests using only documented Node.js tools.
- **SC-002**: 100 percent of documented Foundation health and API routes remain
  callable after migration or have an explicitly approved contract change.
- **SC-003**: The local database smoke check executes zero data-definition or
  data-modification statements and never uses client or production credentials.
- **SC-004**: Active project guidance contains no unsupported .NET implementation
  requirement and no C# or dotnet setup instruction for the backend foundation.
- **SC-005**: The migration passes an independent code review against the
  constitution and approved parity requirements.

## Assumptions

- NestJS is the approved Node.js framework for this migration.
- TypeScript is the backend implementation language.
- The existing React frontend and microfrontend composition remain unchanged.
- Existing database, schema, authentication, and API decisions still require
  explicit approval and are not changed merely by moving runtimes.
- The existing MySQL access arrangement remains the database source; no migration,
  ORM, extra database, or local container may be introduced without approval.
