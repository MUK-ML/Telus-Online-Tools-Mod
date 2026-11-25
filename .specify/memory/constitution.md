<!--
Sync Impact Report
Version: unratified template -> 1.0.0
Modified principles: none
Added: five core principles; Technology and Data Constraints; SDD Workflow and Quality Gates
Removed: unresolved template placeholders
Follow-up TODOs: none
-->

# Online Tools Transformation Constitution

## Core Principles

### I. Specification-Driven Development
Every product feature and material architecture change MUST begin with a Spec Kit
specification. The specification and plan MUST be reviewed and approved before
implementation begins. The approved tasks and decisions are the source of truth;
implementation MUST NOT silently change their scope.

### II. Explicit Service and Frontend Boundaries
Backend capabilities MUST be designed as independently deployable microservices,
with explicit responsibilities and API contracts. Frontend capabilities MUST be
designed as independently evolvable React microfrontends. Services and frontend
modules MUST communicate through documented contracts rather than hidden coupling.
Specific decomposition and integration mechanisms MUST be decided in a feature plan,
not assumed by this constitution.

### III. Established Technology and Data Access
Backend services MUST use .NET 10 and access MySQL through Dapper. Frontend
microfrontends MUST use React. The existing MySQL database MUST be reused; adopting
another database, ORM, or framework requires an approved specification and plan.
Database changes MUST preserve existing data and document compatibility and
deployment considerations.

### IV. Clean Design and SOLID
Code MUST favor clear names, small cohesive units, explicit dependencies, and
separation of concerns. SOLID principles MUST guide design where they improve
maintainability, testability, and service boundaries; abstractions without a
demonstrated need MUST NOT be introduced.

### V. Automated Quality and Test-First Changes
Each change MUST include appropriate automated tests. New behavior MUST be
specified with acceptance criteria and tested at the relevant unit, integration,
or contract boundary. Tests MUST be run for affected areas before completion, and
failures MUST be reported rather than hidden.

## Technology and Data Constraints

- The backend baseline is .NET 10 microservices; the frontend baseline is React
  microfrontends.
- MySQL is the existing system of record, and Dapper is the project-wide data
  access approach.
- Feature specifications and plans MUST define service ownership, API contracts,
  frontend integration, and any database changes needed for that feature.
- Database changes MUST be reviewed for compatibility with existing data and
  consumers. Destructive changes require explicit approval and a documented
  recovery plan.
- This constitution does not select a microfrontend composition framework,
  service communication protocol, deployment platform, or migration tool. Those
  decisions belong in the relevant approved specification and plan.

## SDD Workflow and Quality Gates

- Use the repository's GitHub Copilot Spec Kit skills for the SDD cycle:
  `/speckit-specify`, `/speckit-clarify` when needed, `/speckit-plan`,
  `/speckit-tasks`, and `/speckit-implement`.
- Do not begin feature implementation until the specification and plan have been
  reviewed and approved. Resolve material ambiguities before planning.
- Keep specifications, plans, contracts, and tasks consistent with implementation.
  Update the relevant SDD artifacts when approved scope or decisions change.
- Before completion, run applicable tests and checks, review the diff, and report
  validation results and any known limitations.

## Governance

This constitution governs project work and MUST be checked during specification,
planning, implementation, and review. A change that conflicts with it requires an
approved constitution amendment before implementation.

Amendments MUST be reviewed and documented in version control. The constitution
version follows semantic versioning: MAJOR for incompatible governance changes,
MINOR for new or materially expanded principles, and PATCH for clarifications.
Reviews MUST verify that changes follow the approved specification and plan, meet
the applicable quality gates, and preserve existing data and contracts.

**Version**: 1.0.0 | **Ratified**: 2026-11-25 | **Last Amended**: 2026-11-25
