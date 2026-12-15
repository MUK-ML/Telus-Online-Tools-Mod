# Node.js Backend API Contract

## API-wide behavior

- Preserve the approved `/api/v1` route prefix.
- Use JSON request and response bodies.
- Return validation and unhandled errors as Problem Details-style JSON.
- Never expose credentials, stack traces, signing material, provider tokens, or
  sensitive identity data.

## Health operations

| Operation | Behavior |
|---|---|
| `GET /health/live` | Return HTTP 200 while the NestJS process is running. |
| `GET /health/ready` | Return HTTP 200 only after a successful local smoke `SELECT 1`; otherwise HTTP 503. |

## Database behavior

- Use only `MYSQL_LOCAL_SMOKE_*` configuration for smoke readiness.
- Execute a parameter-free `SELECT 1`.
- Never create tables, execute migrations, seed data, alter schema, or fall back
  to client/production configuration.

## Existing authentication contract

Authentication routes and business API operations remain gated. This migration
does not implement or alter credential, MFA, OIDC, JWT, or authorization behavior.
