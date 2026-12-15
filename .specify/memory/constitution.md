<!--
Sync Impact Report
Version: 1.2.0 -> 2.0.0
Modified principles: II (Node.js backend boundary), III (Node.js runtime and data/security stack), IV (Node.js dependency and operational standards), V (Node.js backend quality tooling)
Added: Node.js runtime and MySQL access constraints
Removed: .NET 10, ASP.NET Core, C#, Dapper, and xUnit requirements
Follow-up TODOs: None for the Node.js migration decisions; all future database,
authentication, infrastructure, and service-boundary changes remain approval-gated
-->

# Online Tools Transformation Constitution

## Core Principles

### I. Specification-Driven Development
Every product feature and material architecture change MUST begin with a Spec Kit
specification. The specification, plan, and tasks MUST be reviewed and approved
before implementation begins. Approved requirements, tasks, and architecture
decisions are the source of truth; implementation MUST NOT silently change their
scope.

### II. Explicit Service and Frontend Boundaries
Backend capabilities MUST use Node.js and be designed as independently deployable
microservices with explicit responsibilities and documented API contracts. Frontend
capabilities MUST use React and TypeScript and be designed as independently
organized microfrontends. Services and frontend modules MUST communicate through
documented contracts rather than hidden coupling. Service decomposition,
microfrontend composition, routing ownership, shared dependencies, CSS isolation,
inter-application communication, and deployment boundaries MUST be decided and
approved in architecture artifacts; they MUST NOT be assumed from legacy filenames.

### III. Established Technology, Data, and Security
Backend services MUST use Node.js 24, TypeScript, and NestJS to access the existing
MySQL system. Frontend microfrontends MUST use React and TypeScript. The project MUST NOT
introduce another database, ORM, schema, migration, persistence engine, or database
infrastructure without explicit human approval. Database changes MUST preserve
existing data and document compatibility, deployment, and recovery.

The approved MySQL client is mysql2, the backend test runner is Jest, and API
documentation uses Nest Swagger. Any replacement of these tools, or introduction
of an ORM, migration framework, alternate database, or additional persistence
infrastructure, MUST be selected and approved in an architecture decision or feature
specification. A library must not be
introduced merely because it is commonly used; the approved design MUST document
its compatibility with MySQL, dependency maintenance, security, and operational
behavior.

Authentication and authorization MUST support approved requirements and MUST be
based on analysis of the legacy identity, password, session, and permission
behavior. JWT is a target requirement, not permission to replace the legacy
Single Login flow by assumption. Before implementing authentication, the
specification and architecture decisions MUST document and obtain approval for the
issuer, audience, expiration, signing algorithm and key management, claims,
role/permission mapping, refresh-token requirements, authentication endpoint
contracts, and identity/password handling. Signing secrets and credentials MUST
never be hardcoded or committed.

### IV. Clean Design and SOLID
Code MUST favor clear names, small cohesive units, explicit dependencies, and
separation of concerns. Dependency injection and environment-specific configuration
MUST be used consistently. Centralized exception handling, structured logging,
health checks, and documented API conventions MUST be established in the backend
foundation. API documentation MUST describe approved HTTP API contracts.
Reusable route modules, shared libraries, and abstractions MUST be introduced only
when a demonstrated common behavior justifies them.

### V. Evidence-Based Compatibility and Automated Quality
The legacy source MUST remain read-only unless a human explicitly authorizes a
specific change. The legacy implementation is the primary evidence for current
behavior. Findings MUST cite source paths and symbols and distinguish Confirmed,
Inferred, and Unknown behavior. Existing business behavior, API contracts,
permissions, and visual identity MUST be preserved unless a documented change is
approved.

For each migrated UI project, the original pages, PHP templates, HTML, CSS,
JavaScript, fonts, colors/design tokens, logos, images, layouts, navigation,
responsive behavior, and interactions MUST be inspected and recorded before
replacement. Appropriate original assets MUST be reused where permitted. Arbitrary
replacement branding is prohibited. Any intentional difference MUST be documented
and approved.

Each change MUST include appropriate automated tests. Backend test tooling MUST use
the Node.js ecosystem tools selected through an approved architecture decision;
frontend test tooling MUST be selected through an approved architecture decision.
Tests MUST verify real behavior at applicable unit, service, API, integration,
authentication/authorization, database, component, and user-workflow boundaries.
Database test arrangements MUST be approved and MUST NOT use production data.
Legacy parity MUST be evaluated for input/output behavior, business rules,
validation, API contracts, database interactions, authentication/authorization,
user workflows, and UI appearance/interactions. Tests MUST be run for affected
areas before completion, and failures MUST be reported rather than hidden.

## Technology and Data Constraints

- The backend foundation MUST establish a Node.js application structure and API
  bootstrap, explicit dependency composition, configuration, centralized exception
  handling, structured logging, health endpoints, REST conventions, API
  documentation, and safe access to the existing MySQL database.
- A reusable route or controller abstraction MUST be added only if approved design
  demonstrates shared behavior that cannot be handled more simply through framework
  conventions or focused services.
- The frontend foundation MUST support multiple independently organized React and
  TypeScript application projects, shared utilities and components, centralized API
  communication, routing, authentication integration, error handling, form
  validation, responsive layouts, and environment configuration.
- No microfrontend runtime or composition framework is selected by this
  constitution. Its alternatives and decision require architecture review and
  approval.
- Backend and frontend Dockerfiles, Docker Compose, container health checks,
  networking, development configuration, and production-oriented configuration
  MUST follow the approved architecture. The existing MySQL remains the database
  source. The existing database provisioning and access method MUST be established
  before configuring local containers. Compose MUST NOT automatically create a
  MySQL container or another data store.
- Secrets MUST be supplied through approved environment-specific configuration or
  secret management and MUST NOT be checked into source control.
- Backend unit and integration test foundations MUST use the approved Node.js test
  tooling. Frontend test
  tools, such as Vitest and React Testing Library, and any browser end-to-end
  tooling MUST be selected and recorded in an approved architecture decision.
- Do not create one microservice per legacy application by default. Service and
  microfrontend boundaries MUST follow approved architecture decisions.
- Legacy UI pages and assets are the reference for modernization. Layout,
  interactions, fonts, colors, logos, images, and branding MUST be preserved unless
  a documented change is approved.
- This constitution does not select a microfrontend composition framework, service
  communication protocol, deployment platform, secret-management product, or
  migration tool. Those decisions belong in the relevant approved specification
  and plan.

## SDD Workflow and Quality Gates

- Use the repository's GitHub Copilot Spec Kit skills for the SDD cycle:
  `/speckit-specify`, `/speckit-clarify` when needed, `/speckit-plan`,
  `/speckit-tasks`, `/speckit-analyze`, and `/speckit-implement`.
- Work in order: legacy discovery; reviewed and approved target architecture;
  approved Foundation; then one business application at a time.
- Discovery MUST cover all ten legacy applications and record cross-application
  dependencies before target architecture begins. Store discovery deliverables in
  `specs/legacy-discovery/`.
- The Foundation MUST NOT be planned for implementation until discovery and target
  architecture have been reviewed and approved. Foundation implementation MUST NOT
  begin until its specification, plan, and tasks have also been reviewed and
  approved.
- For each feature, resolve material ambiguities before planning. Keep
  specifications, plans, contracts, decisions, tasks, implementation, and tests
  consistent; update the relevant artifacts when approved scope changes.
- QA MUST assess parity against approved requirements and legacy evidence without
  changing application behavior or expected outcomes to conceal failures.
- Before completion, run applicable tests and checks, review the diff, and report
  validation results, deviations, and known limitations.
- Human approval is required for database changes, new databases/infrastructure,
  authentication/authorization design, changed business rules, breaking
  contracts, material UI changes, major dependencies, technology changes, feature
  removal, and production deployment.

## Governance

This constitution governs project work and MUST be checked during specification,
planning, implementation, testing, and review. A change that conflicts with it
requires an approved constitution amendment before implementation.

Amendments MUST be reviewed and documented in version control. The constitution
version follows semantic versioning: MAJOR for incompatible governance or
principle changes, MINOR for new or materially expanded principles or constraints,
and PATCH for clarifications and non-semantic refinements. Reviews MUST verify
compliance with the approved specification and plan, applicable quality gates, and
preservation of existing data, contracts, behavior, and visual identity.

**Version**: 2.0.0 | **Ratified**: 2026-11-25 | **Last Amended**: 2026-12-14
