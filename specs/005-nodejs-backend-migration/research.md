# Node.js Backend Migration Research

## Runtime and framework

- **Decision**: Node.js 24, TypeScript, and NestJS.
- **Rationale**: The repository already uses Node.js 24 in the frontend workspace;
  NestJS provides modules, dependency injection, exception filters, Swagger,
  health integration, and test utilities in one TypeScript framework.
- **Alternatives considered**: Express with custom composition was simpler but
  duplicates dependency composition, validation, health, and API documentation
  conventions; Fastify was viable but not the approved user choice.

## MySQL connectivity

- **Decision**: Use `mysql2/promise` for the schema-free `SELECT 1` smoke query.
- **Rationale**: It supports Promise-based pool/connection APIs, parameterized
  queries, and Node.js 24.
- **Alternatives considered**: Sequelize and Knex add migrations/ORM behavior that
  is not needed or approved for this foundation and are therefore excluded.

## Health and API conventions

- **Decision**: Preserve `/health/live`, `/health/ready`, `/api/v1`, and
  Problem Details-style JSON errors.
- **Rationale**: These contracts are already documented and approved as Foundation
  diagnostics behavior.
- **Alternatives considered**: Replacing URLs or adopting framework-specific
  health responses would create avoidable parity changes.

## Testing

- **Decision**: Jest for unit/API/integration tests with Nest's testing utilities.
- **Rationale**: NestJS documentation and established Node.js tooling provide
  module overrides, HTTP test hosts, mocks, and coverage.
- **Alternatives considered**: Vitest could test the Nest service but is already
  selected for frontend tests; Jest minimizes additional framework-specific
  uncertainty for the backend.

## API documentation

- **Decision**: `@nestjs/swagger` for OpenAPI generation.
- **Rationale**: It integrates with Nest controllers and dependency metadata and
  can expose a Development-only OpenAPI document.
- **Alternatives considered**: Separate hand-maintained OpenAPI JSON would drift
  from runtime routes.

## Cleanup

- **Decision**: Remove active `src/Backend` C#/project files and
  `tests/Backend.UnitTests` / `tests/Backend.IntegrationTests`, then replace them
  with NestJS source and Jest tests.
- **Rationale**: Leaving executable .NET projects alongside Node.js instructions
  creates conflicting build sources and governance.
- **Alternatives considered**: Retaining the .NET implementation as an archive
  would preserve stale executable dependencies; historical references may remain
  only in migration/plan evidence.
