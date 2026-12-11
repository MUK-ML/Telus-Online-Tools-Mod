# Feature Specification: Share Online Target Architecture

**Feature Branch**: `001-target-architecture`

**Created**: 2026-11-25

**Status**: Approved as Foundation-planning input; unresolved architecture decisions remain gated

**Input**: User description: "After reverse-engineering the legacy applications, define the target architecture for the Share Online modernization before creating the Foundation."

## User Scenarios & Testing

### User Story 1 - Review a Source-Traceable Architecture (Priority: P1)

Architecture reviewers need a target architecture that accounts for all ten legacy
applications, their business capabilities, dependencies, existing data, identity
handoffs, and user experiences.

**Why this priority**: An incomplete or assumed architecture risks losing existing
behavior or introducing unsafe database and authentication changes.

**Independent Test**: Review the architecture package against the ten application
analyses and confirm that every target capability is linked to confirmed evidence or
an explicit open question.

**Acceptance Scenarios**:

1. **Given** the approved discovery package, **When** a reviewer traces each legacy
   application, **Then** its purpose, workflows, data dependencies, integrations,
   permissions, UI references, and unknowns are represented.
2. **Given** conflicting prose and legacy behavior, **When** a requirement is
   reviewed, **Then** the source behavior is identified and no change is treated as
   approved without human approval.

---

### User Story 2 - Understand Modernization Boundaries (Priority: P2)

Development teams need approved backend, frontend, data, identity, testing, and
deployment boundaries so future work can be delivered incrementally without
unintended coupling.

**Why this priority**: The ten PHP applications do not automatically correspond to
ten backend services or ten independently deployed frontend modules.

**Independent Test**: For a proposed capability, reviewers can identify its owning
boundary, dependencies, contracts, data responsibilities, user experience, and
required tests from the architecture package.

**Acceptance Scenarios**:

1. **Given** a capability that crosses legacy applications, **When** the architecture
   is reviewed, **Then** its dependencies and ownership are explicit and justified.
2. **Given** an undecided integration or deployment choice, **When** the plan is
   reviewed, **Then** the alternatives, trade-offs, recommendation, and approval
   status are recorded rather than silently assumed.

---

### User Story 3 - Approve the Foundation Prerequisites (Priority: P3)

Project stakeholders need to review and approve the target architecture before any
new Foundation code or infrastructure is created.

**Why this priority**: The charter makes architecture approval a gate before
Foundation implementation.

**Independent Test**: Inspect the architecture decision register and approval record
before authorizing Foundation tasks.

**Acceptance Scenarios**:

1. **Given** the proposed architecture, **When** a database, identity, contract,
   deployment, or major dependency decision is unresolved, **Then** Foundation
   implementation remains blocked.
2. **Given** all required architecture decisions, **When** authorized reviewers
   approve the proposal, **Then** the approved decisions and constraints are
   available to Foundation planning.

### Edge Cases

- Legacy source and an existing SDD/TDD disagree: record both references, treat
  source behavior as evidence, and request a decision for any intended change.
- A data relationship or integration cannot be traced: mark it Unknown and keep
  the affected target boundary undecided.
- A legacy PHP file resembles an API but its dispatch path is incomplete or
  unreachable: treat the interface as unverified until its live consumer behavior
  is established.
- A proposed boundary requires a schema change or new persistence infrastructure:
  stop that decision and request explicit approval.
- The legacy authentication handoff cannot satisfy a proposed identity design:
  document the gap and migration options; do not replace it by assumption.
- A UI asset or behavior cannot be reproduced from the source repository: record
  the missing evidence and request a product decision.

## Requirements

### Functional Requirements

- **FR-001**: The architecture package MUST account for all ten applications listed
  in `specs/legacy-discovery/project-inventory.md`.
- **FR-002**: Each target capability and boundary MUST trace to legacy source evidence
  or be explicitly labeled as an open question.
- **FR-003**: The architecture MUST document business capability ownership,
  application dependencies, integration contracts, and proposed backend boundaries.
- **FR-004**: The architecture MUST define frontend application boundaries,
  composition, routing ownership, shared dependencies, authentication integration,
  CSS isolation, inter-application communication, and deployment expectations.
- **FR-005**: The architecture MUST preserve the existing MySQL system and data.
  Any schema change, migration, or additional persistence infrastructure MUST be
  separately justified and explicitly approved before implementation.
- **FR-006**: The architecture MUST document existing Single Login behavior and
  propose an identity migration that preserves required workflows. Identity and
  authorization decisions MUST be explicitly reviewed and approved.
- **FR-007**: API contracts MUST describe consumer-visible behavior, validation,
  error responses, authorization, and versioning requirements without assuming that
  legacy PHP endpoints already follow REST conventions.
- **FR-008**: The architecture MUST address shared configuration, dependency
  management, exception handling, structured logging, health checks, API
  documentation, and environment-specific operation.
- **FR-009**: The architecture MUST define a local and deployment container strategy
  without automatically adding a MySQL container or duplicating the existing
  database.
- **FR-010**: The architecture MUST define backend, frontend, integration, and
  legacy-parity testing responsibilities and identify any test-tool choices requiring
  approval.
- **FR-011**: The architecture MUST propose an incremental migration sequence for
  the ten applications and explain its dependencies and risks.
- **FR-012**: Material architecture decisions MUST record alternatives considered,
  rationale, impacts, open questions, and human approval status.
- **FR-013**: Foundation implementation MUST remain out of scope until the
  architecture decisions affecting that implementation are explicitly approved.

### Key Entities

- **Legacy Application**: One of the ten existing PHP tools, including its source,
  workflows, users, data access, interfaces, and assets.
- **Business Capability**: A cohesive user or business responsibility discovered in
  one or more legacy applications.
- **Architecture Boundary**: A proposed owner for a capability, contract, data
  responsibility, frontend module, or deployment unit.
- **Integration Contract**: A source-backed description of a cross-boundary
  interaction, including actors, inputs, outputs, authorization, and failure
  behavior.
- **Architecture Decision**: A documented recommendation with alternatives,
  rationale, consequences, open questions, and approval status.

## Success Criteria

### Measurable Outcomes

- **SC-001**: All 10 legacy applications have a source-linked architecture
  crosswalk; every unsupported relationship is labeled as an open question.
- **SC-002**: All required architecture areas—backend, frontend, data, identity,
  APIs, deployment, testing, and migration—have a documented recommendation or an
  explicit pending decision.
- **SC-003**: Every decision requiring human approval has an identified approval
  status; no unapproved decision is presented as final.
- **SC-004**: No legacy source, database schema, or production data is changed as
  part of the architecture phase.
- **SC-005**: Foundation implementation does not start before architecture approval.

## Assumptions

- On 2026-11-26, the user reviewed and approved the discovery package and this
  target architecture specification as inputs to Foundation planning. Unresolved
  architecture decisions remain pending; this approval does not authorize
  implementation or treat those choices as final.
- The existing ten application SDD/TDD documents are reference material and must
  remain subordinate to conflicting source evidence.
- The project constitution and modernization charter define fixed technology and
  data constraints; implementation-specific choices belong in the architecture
  plan, not as unsupported assumptions in this specification.
- Source now confirms selected table-name candidates, some JSON endpoint contracts,
  runtime session-table DDL paths, and a Project Charter webservice handler with an
  early exit before dispatch. Physical database schema, database ownership, runtime
  UI behavior, and other integration contracts remain open until evidence is
  obtained.
- The plan will present options for unresolved architecture decisions and will not
  authorize implementation by itself.

## Architecture Decision Questions

- What backend capability boundaries and deployment units best preserve domain
  ownership while avoiding an automatic one-service-per-legacy-tool mapping?
- Which frontend composition and deployment approach best meets independent
  microfrontend needs while minimizing shared-runtime coupling?
- What target identity protocol and migration preserve the existing Single Login
  user, session, permissions, logout, and tool-launch behavior?
- How will services own and access existing MySQL data without introducing
  unapproved schemas, migrations, or additional persistence?
- What local container and test arrangements work with the existing MySQL
  provisioning model?
- Which cross-application API contracts, storage integrations, mail jobs, and
  deployment dependencies must be retained or replaced?
- Which shared libraries are justified by consistent behavior rather than similar
  legacy filenames?
