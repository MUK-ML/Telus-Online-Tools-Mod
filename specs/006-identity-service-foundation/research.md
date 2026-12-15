# Identity Service Foundation Research

## Responsibility boundaries

- **Decision**: Organize the existing Identity service into API, application,
  domain, and infrastructure responsibilities. Keep NestJS composition in the
  outer application boundary and the domain independent of NestJS.
- **Rationale**: The independently deployable Identity service and its API
  conventions are already approved in D-01. Separating concerns provides the
  requested clean architecture without approving additional deployables.
- **Alternatives considered**: A separate deployable for each layer would add
  unnecessary service boundaries. Keeping all concerns in the current root
  module would not make identity responsibilities explicit. Placeholder
  business logic or ports were rejected because no identity workflows have
  approved requirements yet.

## Authentication and persistence scope

- **Decision**: Add no authentication, authorization, identity-provider,
  database, or persistence behavior.
- **Rationale**: The identity and client-database decisions remain gated. The
  user requested a base structure without database access.
- **Alternatives considered**: Implementing sample login/token flows or a
  database adapter was rejected because it would imply unapproved contracts and
  security/data decisions.

## Backend test runner

- **Decision**: Use Jest for the NestJS backend suite.
- **Rationale**: The current constitution identifies Jest as the approved
  backend test runner, and the user selected Jest after the existing Vitest
  configuration was identified as inconsistent.
- **Alternatives considered**: Retaining Vitest would require an explicit
  project-decision amendment. Running both tools would create a mixed backend
  test standard. Both are excluded; migrate the backend tests and configuration
  to Jest.

## API compatibility and health checks

- **Decision**: Preserve the existing API prefix, baseline route, liveness and
  readiness endpoints, and Problem Details exception behavior without adding
  identity endpoints.
- **Rationale**: The existing Foundation contracts are approved, while
  authentication and business API contracts are not.
- **Alternatives considered**: Renaming routes, changing response formats, or
  adding login/token routes would be unrelated or require additional approval.

## Database validation

- **Decision**: Do not add database connectivity or persistence to this feature.
  Keep the existing schema-free local smoke baseline unchanged; tests for the
  Identity scaffold must not access client or production databases.
- **Rationale**: The request is for structure only and client database access is
  unavailable.
- **Alternatives considered**: Reusing the smoke check for Identity workflows
  was rejected because there are no approved persistence workflows.
