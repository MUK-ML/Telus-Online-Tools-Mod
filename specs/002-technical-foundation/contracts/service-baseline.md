# Candidate Backend Service Baseline Contract

> **Superseded technology notice (2026-12-14):** The ASP.NET/Dapper baseline is
> removed. Active implementation guidance is in
> [005-nodejs-backend-migration/plan.md](../../005-nodejs-backend-migration/plan.md).

**Status**: D-01 and D-10 diagnostics conventions are approved. Authentication,
business API, and client-database behavior remain gated by their decision records.

## Service responsibilities

- Provide the approved ASP.NET Core API bootstrap and dependency-injection
  conventions.
- Read environment-specific configuration without embedded secrets. Missing or
  invalid local smoke configuration does not prevent startup; readiness returns
  503 with a safe diagnostic. Authentication configuration remains gated.
- Use centralized exception handling and structured diagnostics without returning
  stack traces, credentials, signing material, provider tokens, or sensitive
  identity data to clients.
- Emit structured JSON console logs in UTC. Unhandled-exception logs contain the
  exception type and request trace identifier only; do not log exception messages,
  stack traces, credentials, tokens, signing material, or sensitive identity data.
- For unhandled exceptions, return HTTP 500 as `application/problem+json` with
  standard Problem Details fields `type`, `title`, `status`, and `instance`; omit
  exception detail and stack traces. Business-error mappings remain endpoint
  contract decisions.
- Use Dapper with the approved ADO.NET MySQL provider. The client's existing
  MySQL is the eventual application data source; while client access is unavailable,
  an isolated local Docker MySQL service may be used for schema-free connectivity
  smoke validation only. Client ownership and query boundaries remain to be
  established.
- Expose liveness and readiness health operations as outlined in
  [foundation-api.md](./foundation-api.md). Liveness remains independent of
  MySQL. Readiness requires a valid `ConnectionStrings:LocalSmoke` value and a
  successful schema-free `SELECT 1`; failures return 503 without connection
  details or schema changes. Missing smoke configuration does not prevent startup.
- Generate the `v1` OpenAPI document at `/openapi/v1.json` only in Development.
  The Foundation has no approved authentication/business operations to publish
  yet; new operations require approved contracts.

## Request and response conventions

The project must approve:

- API prefix and versioning approach. D-01 approves `/api/v1` routes for the
  Foundation Identity service; health routes remain `/health/live` and
  `/health/ready`.
- Validation and error response schema. D-01 approves Problem Details errors;
  D-10 specifies unhandled errors as `application/problem+json` with `type`,
  `title`, `status`, and `instance`, and no exception details or stack traces.
- ASP.NET Core controllers without a shared controller base for the Identity
  service.
- Pagination/filtering conventions for later business APIs.
- Authentication scheme, claims projection, and authorization policy naming.
- CORS and browser-origin behavior.
- Trace correlation uses the request `TraceIdentifier`; identity fields that may
  be logged remain unapproved and are not logged by the Foundation baseline.

No reusable controller base is approved. Revisit only if multiple approved
controllers demonstrate stable repeated behavior that is not better implemented
with framework conventions or focused services.

## Database behavior

- Use parameterized Dapper queries and explicit connection lifetimes.
- Do not add schema creation, migrations, seed data, authentication/business
  tables, or another persistence service to Foundation. The approved local smoke
  service creates no tables and uses only a schema-free Dapper connectivity query.
- The local smoke database is disposable, contains no client data/credentials, and
  must not silently replace the client's database configuration.
- Separate process liveness from dependency readiness. Database readiness must not
  attempt DDL or reveal connection strings.
- Use the approved local smoke database only for connectivity validation. Any
  client-schema or business-query integration test requires an authorized
  non-production client database arrangement; never use production data.
