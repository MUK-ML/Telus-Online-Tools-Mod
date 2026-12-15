# Feature Specification: Technical Foundation

> **Superseded technology notice (2026-12-14):** This foundation was originally
> specified for .NET 10/ASP.NET Core. It is retained as historical approved
> evidence. The active backend technology is Node.js/TypeScript/NestJS per
> [Node.js Backend Migration](../005-nodejs-backend-migration/spec.md).

**Feature Branch**: `002-technical-foundation`

**Created**: 2026-11-25

**Status**: Approved for implementation with decision-specific gates

**Input**: User description: "Create a reusable technical foundation for future .NET 10 backend services and React/TypeScript micro-frontends, including security, configuration, infrastructure, Docker, testing, documentation, and legacy parity standards."

## Clarifications

### Session 2026-11-25

- Q: Should the Foundation include issuing JWTs and handling login credentials, or only validate tokens from a separately approved identity authority? → A: The Foundation issues JWTs and owns the login/authentication endpoints and credential handling.
- Q: What accessibility baseline should reusable frontend components and migrated pages meet? → A: No formal WCAG conformance target; follow general accessibility best practices.
- Q: Can the new sign-in foundation replace the current sign-in system before all its important features—such as multi-factor sign-in, external sign-in, account linking, and lockout controls—are supported? → A: No big-bang cutover: establish the Foundation first, modernize the Single Login project next, then migrate one application at a time.
- Q: Should the Foundation or the later Single Login project own the actual credential sign-in and Telus callback flow? → A: The Foundation owns credential sign-in, authentication endpoints, the Telus callback, and JWT issuance; the Single Login project is modernized afterward.
- Q: Should the conditional permission to add database tables apply to Foundation or only to later Single Login work? → A: Only Single Login may propose necessary schema changes, subject to an approved data model and compatibility/migration review; Foundation makes no schema changes.

### Session 2026-11-26

- Q: Which local database scope should Foundation use while client database access is unavailable? → A: Use a Docker-only MySQL database for infrastructure/Dapper smoke validation; do not create authentication or business tables, and do not use client credentials or production data.
- Q: Should the Docker-only smoke database contain a dedicated probe table, or should tests verify connectivity with a schema-free query? → A: Use a schema-free Dapper connectivity query; create no tables in the local smoke database.

### Session 2026-11-27

- Q: For the Single Login React prototype, should sign-in, MFA, and Telus SSO interactions be simulated locally with mock success/failure states, without real credentials, backend calls, or database access? → A: Simulate the legacy-visible sign-in, MFA, and Telus SSO journeys locally using synthetic fixtures only; do not make real authentication, backend, or database calls.
- Q: Which microfrontend composition and application boundaries should the Foundation use? → A: Use a single-spa shell and ten independently organized tool applications, one per legacy tool. The shell owns top-level routes and each app owns internal routes. Use the proposed local path prefixes in the plan; production domains remain undecided. Align app dependency versions and use a small versioned shared UI package, CSS Modules/namespaced tokens, a replaceable authentication seam, minimal path/event communication, and separately buildable app artifacts. Real authentication remains gated by D-02/D-03/D-04; production hosting remains undecided.
- Q: Which frontend test tooling should the Foundation use? → A: Use npm workspaces with Vitest, React Testing Library, and jsdom for unit/component tests. The baseline CI checks are tests and build only. Do not select browser E2E tooling, numeric coverage thresholds, or lint/type-check CI gates yet.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Start a Backend Service (Priority: P1)

Backend teams need a documented, reusable starting point for creating, configuring,
running, and testing future services without each team inventing its own baseline.

**Why this priority**: Consistent service behavior, security, and diagnostics are
prerequisites for safely modernizing the business applications.

**Independent Test**: A developer follows the approved setup guide to build and run
the backend foundation, inspect its documented health and API endpoints, and run
the backend test suites without undocumented manual steps.

**Acceptance Scenarios**:

1. **Given** a clean checkout and the documented prerequisites, **When** a developer
   follows the backend setup guide, **Then** the API starts with environment-specific
   configuration and exposes the approved health and API documentation endpoints.
2. **Given** a request that causes a handled application error, **When** it reaches
   the API, **Then** the client receives the documented error shape and operators
   receive structured diagnostic information without secrets.
3. **Given** a service needs MySQL access, **When** its approved configuration is
   supplied, **Then** it can use the existing client MySQL source through the
   approved data-access boundary without changing that database's schema. While
   client access is unavailable, the local smoke profile verifies Dapper
   connectivity against its isolated Docker MySQL service using a schema-free
   query and creates no tables.
4. **Given** the approved local backend environment, **When** a developer starts
   the containerized backend, **Then** its health checks report actual process
   and dependency state, and the optional local smoke profile uses only its
   isolated Docker MySQL service, with no client credentials/data or other data
   store. Frontend health is validated independently in User Story 2.
5. **Given** a backend foundation contribution is ready for verification, **When**
   its documented test commands run, **Then** unit and approved integration
   results are reported and failures are not suppressed.

---

### User Story 2 - Start a Frontend Micro-frontend (Priority: P1)

Frontend teams need reusable React and TypeScript foundations that support multiple
independently organized applications while preserving clear ownership of routes,
shared components, and communication.

**Why this priority**: Future business application work must be independently
organized without locking the project into an unreviewed runtime or creating hidden
coupling.

**Independent Test**: A developer follows the approved frontend guide to build,
run, and test the frontend foundation and can identify the approved ownership and
integration boundaries for an additional application.

**Acceptance Scenarios**:

1. **Given** the approved frontend architecture, **When** a team adds an application
   project, **Then** its ownership, routing, shared dependencies, styling boundary,
   and build/deployment expectations follow documented decisions.
2. **Given** a user interaction that calls an API, **When** the API is loading,
   succeeds, or fails, **Then** the shared communication and UI patterns expose
   the approved loading, success, and error behavior.
3. **Given** a form or route requires authentication, **When** it is used, **Then**
   validation, navigation, and authentication behavior follow approved contracts
   and are covered by frontend tests.
4. **Given** the frontend foundation is ready for verification, **When** its
   documented test commands run, **Then** the selected test tooling exercises the
   applicable components, interactions, forms, API states, authentication, and
   navigation.
5. **Given** a user navigates shared components and forms, **When** using keyboard
   input or assistive technology, **Then** controls have meaningful accessible
   names, keyboard focus is visible, and validation/errors are not communicated by
   color alone.

---

### User Story 3 - Validate Security and Legacy Continuity (Priority: P1)

Product, security, and engineering reviewers need evidence that authentication,
authorization, database access, infrastructure, and future UI modernization preserve
approved behavior and do not silently introduce unsafe defaults.

**Why this priority**: The legacy suite contains shared identity and data behavior
that cannot safely be replaced by assumed JWT, database, or visual conventions.

**Independent Test**: Review the approved decisions, configuration guidance, test
results, and parity evidence to verify that unresolved security and integration
choices are explicit and no unapproved data store or secret is introduced.

**Acceptance Scenarios**:

1. **Given** the legacy Single Login flow and its consumers, **When** authentication
   is designed, **Then** the current identity, password, session, permissions,
   launch, timeout, Telus callback, and consumer behavior are analyzed before the
   Foundation's JWT issuer, credential-handling flow, and callback-to-token handoff
   are finalized.
2. **Given** a JWT or authorization implementation is proposed, **When** it is
   reviewed, **Then** its issuer, audience, expiration, signing/key management,
   claims, role/permission mapping, refresh behavior, and endpoint contracts have
   explicit approval before implementation.
3. **Given** a future feature migrates a legacy page, **When** its parity evidence
   is reviewed, **Then** it covers the original page/templates, styles, scripts,
   fonts, colors, logos/images, layouts, navigation, responsive behavior, and
   interactions, with any intentional differences approved.
4. **Given** the foundation is proposed for acceptance, **When** reviewers inspect
   its documentation and test evidence, **Then** they can trace each approved
   requirement to a task and relevant validation result, and identify unresolved
   decisions or limitations.

---

### Edge Cases

- Required authentication or database configuration is missing or invalid: startup
  or readiness MUST report the failure clearly without substituting insecure
  defaults or exposing secret values.
- A database connection cannot be reached: health reporting MUST distinguish
  process liveness from dependency readiness and MUST NOT attempt to create or
  modify schema objects.
- The legacy identity flow or a consumer behavior cannot be traced: record it as
  Unknown and keep dependent authentication decisions blocked pending evidence and
  approval.
- More than one micro-frontend composition, routing, or shared-dependency strategy
  is viable: document alternatives and trade-offs and obtain an architecture
  decision instead of selecting one implicitly.
- A local container cannot reach the existing MySQL provisioning: document the
  required host/network configuration. The approved local-only smoke database may
  validate Dapper connectivity, but MUST NOT be represented as client database
  parity or used as a fallback for client data. It MUST NOT require or create
  tables.
- A legacy page has no known responsive behavior, original font, design token, or
  asset provenance: record the gap and seek review rather than inventing branding
  or representing an assumption as confirmed.
- A formal accessibility conformance obligation is identified by organizational
  policy or a migrated project's owner: record it as a new requirement and obtain
  approval rather than claiming conformance under the Foundation's best-practice
  baseline.
- A proposed API or UI behavior differs from legacy behavior: preserve the approved
  behavior or record and obtain approval for the intentional change.
- A Single Login UI prototype is created while authentication decisions are pending:
  use synthetic mock states only; do not accept real credentials, call a backend or
  identity provider, issue tokens, or imply production authentication.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The foundation MUST provide a documented, reusable baseline for future
  backend services and frontend micro-frontends; it MUST NOT implement any one
  business application's feature set.
- **FR-002**: The backend baseline MUST use .NET 10 and ASP.NET Core and provide a
  solution structure and API bootstrap suitable for the approved service boundaries.
- **FR-003**: The backend MUST provide dependency-injection registration,
  environment-specific configuration, centralized exception handling, structured
  logging, health endpoints, documented HTTP/REST conventions, and Swagger/OpenAPI
  documentation.
- **FR-004**: A reusable controller base MUST be included only if the approved
  design establishes repeated controller behavior that cannot be handled more
  simply with framework conventions or focused services.
- **FR-005**: The backend MUST access the existing MySQL database through Dapper
  using approved configuration as the eventual application data source. While
  client database access is unavailable, the foundation MAY use a separate,
  isolated Docker MySQL database for local connectivity smoke validation only.
  The local database MUST NOT contain client data or credentials and MUST NOT be
  treated as a replacement for the client database. The foundation MUST NOT
  create or alter schema in the client database, introduce client-schema
  migrations, or require another persistence service. Local connectivity
  validation MUST use a schema-free query and MUST NOT create local tables.
- **FR-006**: The foundation MUST provide JWT issuance and login/authentication
  endpoints that handle credential validation and the existing Telus callback,
  based on an approved design informed by source-backed analysis of legacy identity,
  password, session, permission, and Single Login consumer behavior. The Foundation
  owns the callback-to-token handoff.
- **FR-007**: Before JWT authentication is implemented, approved architecture
  decisions MUST document the token issuer, audience, expiration, signing algorithm,
  key management, claims structure, role and permission mapping, refresh-token
  requirements, authentication endpoint contracts, and existing password and
  identity handling.
- **FR-008**: Authentication and authorization MUST NOT use hardcoded or
  source-controlled secrets or credentials. Missing required security configuration
  MUST NOT result in a success-shaped insecure fallback.
- **FR-009**: Backend authorization policies and authentication behavior MUST be
  covered by automated tests against the approved requirements.
- **FR-010**: The frontend baseline MUST use React and TypeScript and support
  multiple independently organized application projects within the repository.
- **FR-011**: Before selecting a micro-frontend runtime or composition framework,
  an approved architecture decision MUST define boundaries, shared dependencies,
  routing ownership, authentication integration, shared UI components, CSS
  isolation, independent build/deployment requirements, and inter-application
  communication.
- **FR-012**: The frontend baseline MUST provide reusable components and utilities,
  centralized API communication, routing, authentication integration, error
  handling, form validation, responsive layout support, and environment
  configuration according to approved contracts and decisions. Shared components
  MUST support keyboard operation, meaningful accessible names, visible focus, and
  validation/error communication that does not rely on color alone.
- **FR-013**: Frontend authentication MUST follow approved security decisions and
  MUST NOT invent token storage, refresh, session, or cross-application behavior.
  Until those decisions and backend contracts are approved, Single Login
  authentication journeys MAY be represented only by synthetic local mock states;
  the prototype MUST NOT accept real credentials, call an identity provider or
  backend, issue tokens, or imply production authentication.
- **FR-014**: For each subsequently migrated legacy project, its parity evidence
  MUST identify the original page and inspect the relevant PHP/HTML templates, CSS,
  JavaScript, fonts, colors/design tokens, logos, images, layouts, navigation,
  responsive behavior, and interactions. It MUST distinguish confirmed evidence
  from unknown behavior and record any approved differences.
- **FR-015**: Migrated interfaces MUST preserve the approved legacy experience and
  visual identity, including original branding and assets where permitted.
  Arbitrary replacement logos, images, fonts, or branding MUST NOT be introduced.
- **FR-016**: The foundation MUST provide backend and frontend Dockerfiles and a
  Docker Compose local development configuration with appropriate networking,
  environment configuration, and container health checks, as defined by approved
  architecture decisions.
- **FR-017**: Local container configuration MUST use the existing MySQL database as
  its eventual application data source. Docker Compose MAY define one local-only
  MySQL service for Dapper connectivity smoke validation while client access is
  unavailable. That service MUST be isolated from client environments, use
  synthetic data only, and MUST NOT be used as a silent fallback for client
  database configuration. Client database connectivity MUST remain gated on
  authorized access details and schema/ownership review; Compose MUST NOT define
  any other data store. The smoke check MUST use a schema-free query and MUST NOT
  create tables.
- **FR-018**: Container configuration MUST distinguish development and
  production-oriented settings and MUST avoid committing secrets or credentials.
- **FR-019**: Backend unit and integration test foundations MUST use xUnit and cover
  applicable service behavior, business rules, validation, API behavior,
  authentication, authorization, and approved database arrangements.
- **FR-020**: Frontend test tooling MUST be selected through an approved
  architecture decision. The test foundation MUST cover component rendering,
  interaction, validation, API integration, authentication, navigation, error
  handling, and user-visible behavior as applicable.
- **FR-021**: Integration and database tests MUST use approved non-production
  arrangements and MUST NOT create or alter the existing production database
  schema or use production data.
- **FR-022**: Tests MUST verify specified behavior and MUST NOT be changed to conceal
  a defect or unexplained difference.
- **FR-023**: Development documentation MUST describe prerequisites, configuration
  without secrets, local startup, health and API documentation endpoints, test
  execution, container use, and known architecture decisions or limitations.
- **FR-024**: Foundation behavior and contracts MUST be traceable from approved
  requirements through implementation tasks to relevant tests and validation
  results.
- **FR-025**: Delivery MUST establish the Foundation first, modernize the Single
  Login project next, and then migrate one application at a time through its own
  approved specification and plan. A simultaneous suite-wide cutover MUST NOT be
  assumed.

### Key Entities *(include if feature involves data)*

- **Foundation Capability**: A reusable backend, frontend, security, configuration,
  infrastructure, testing, or documentation responsibility established for future
  application work.
- **Architecture Decision**: An approved record of a material design choice,
  including alternatives, rationale, impacts, constraints, and approval status.
- **Service Baseline**: The common backend behavior and configuration expected of
  future services.
- **Micro-frontend Baseline**: The independently organized frontend capabilities
  and integration contracts established for future application projects.
- **Legacy Parity Record**: Source-backed evidence of an original workflow, data or
  API behavior, UI appearance, assets, and approved modernization differences.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Every Foundation functional requirement is mapped to at least one
  reviewable acceptance scenario or validation check before implementation begins.
- **SC-002**: A developer can follow the documented setup instructions from a clean
  checkout to run and validate the approved backend and frontend baselines without
  undocumented manual steps.
- **SC-003**: All required Foundation test suites have recorded results, and no
  failing test is reported as passing or omitted from the completion report.
- **SC-004**: Before authentication implementation begins, every required
  authentication and authorization decision has recorded human approval.
- **SC-005**: Before frontend application composition is implemented, every
  required boundary and integration decision has a recorded, approved architecture
  decision.
- **SC-006**: Local smoke validation uses only the isolated Docker MySQL service
  approved for this purpose, contains synthetic data only, and documents connection
  settings without credentials. Client database use remains gated on authorized
  access and schema/ownership review, and no local database silently replaces it.
- **SC-007**: Every migrated project has a reviewed legacy parity record covering
  each applicable item in FR-014, and intentional differences have approval.
- **SC-008**: Repository checks find no hardcoded signing secrets or credentials in
  Foundation configuration or documentation.
- **SC-009**: Accessibility review results for shared components are recorded,
  covering keyboard operation, accessible names, visible focus, and
  validation/error communication.
- **SC-010**: The approved delivery sequence identifies the Foundation first,
  Single Login second, and individual application migrations thereafter, with no
  suite-wide cutover.

## Assumptions

- The user approved this specification, plan, and tasks for implementation on
  2026-11-26, with analysis findings tracked. Work remains gated on the applicable
  architecture and security decisions recorded in the plan.
- The target stack is .NET 10, ASP.NET Core, Dapper, MySQL, React, and TypeScript,
  as directed by the user and project constitution.
- The client's existing MySQL instance remains the eventual authoritative
  application data source. A separate Docker MySQL instance is approved only for
  isolated local connectivity smoke validation while client access is unavailable.
- The local smoke database is not a client-schema replica and must not contain
  client data or credentials and has no tables; connectivity is verified with a
  schema-free query. The Foundation makes no schema changes to the client database.
  Any later Single Login schema proposal requires an approved data model and
  compatibility/migration review.
- The legacy discovery documents are the current source-backed baseline. Unknown
  legacy behavior remains unknown until investigated; the existing PHP session
  handoff is not assumed to be interchangeable with JWT.
- The micro-frontend composition framework, service boundaries, JWT parameter
  values and credential-verification/migration method, frontend test tooling, and
  database test arrangement remain subject to approved architecture decisions.
- The Foundation establishes reusable technical capabilities only. Business
  application migrations and their feature-specific UI implementations are out of
  scope; each migration must follow the legacy parity requirements in this
  specification.
- Delivery is staged: create the Foundation, including its credential sign-in and
  Telus callback flow; then modernize Single Login and select and implement
  applications one at a time.
