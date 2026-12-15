# Foundation Validation Quickstart

> **Superseded technology notice (2026-12-14):** This guide describes the removed
> .NET backend. Use [the Node.js migration quickstart](../005-nodejs-backend-migration/quickstart.md).

**Status**: The Identity backend shell, operational diagnostics, Dapper smoke check,
and backend test projects are implemented. The user approved a single-spa shell,
ten tool applications, npm workspaces, and Vitest + React Testing Library + jsdom.
The user approved Vite for the frontend shell and independent app builds.
Frontend workspace, component tests, and static container are implemented.
Production hosting and real authentication remain separately gated.

## Prerequisites

- .NET 10 SDK selected by `global.json`.
- Docker Engine and Docker Compose for local database/container checks.
- Node.js 24 and npm 11 are required by the frontend workspace.
- For the local database smoke profile, copy `.env.example` to an untracked local
  `.env` and replace `LOCAL_SMOKE_MYSQL_ROOT_PASSWORD` with a randomly generated,
  local-only value. The approved MySQL `8.4` service is reachable only at
  `127.0.0.1:3307`; never reuse client credentials or put client/production data
  in the local database.
- Authorized client database access and an approved non-production arrangement
  remain prerequisites for client-schema/business-query tests; the local smoke
  database does not replace those arrangements.
- Do not commit `.env` files containing credentials, JWT signing keys, provider
  secrets, or database passwords.

## Validate the backend

Solution path: `src/Backend/OnlineTools.sln`.

```powershell
dotnet restore src/Backend/OnlineTools.sln
dotnet build src/Backend/OnlineTools.sln --no-restore
dotnet test tests/Backend.UnitTests/Backend.UnitTests.csproj
docker compose --profile db-smoke up -d --wait
$env:ConnectionStrings__LocalSmoke = "Server=127.0.0.1;Port=3307;User ID=root;Password=<same-local-only-password>;Connection Timeout=10"
dotnet test tests/Backend.IntegrationTests/Backend.IntegrationTests.csproj
docker compose --profile db-smoke down
```

The local MySQL profile must be running for the full integration suite. Current
tests cover configuration validation and Problem Details redaction, API health
behavior, development-only OpenAPI, and schema-free Dapper `SELECT 1`; they create
no tables. Authentication, business-rule, client-schema, and authorization tests
remain blocked by the recorded security and client-database approvals.

Run the API locally in development mode to inspect its diagnostics and OpenAPI
document:

```powershell
$env:ASPNETCORE_ENVIRONMENT = "Development"
dotnet run --project src/Backend/Services/Identity/Api/Identity.Api.csproj
```

The API starts without database configuration. `/health/live` returns 200;
`/health/ready` returns 503 until the approved local smoke connection is supplied
and its `SELECT 1` check succeeds. `/openapi/v1.json` is available only in the
Development environment. Production-oriented containers do not expose OpenAPI.

Build the backend container from the repository root:

```powershell
docker build -f src/Backend/Services/Identity/Dockerfile -t identity-api:local .
```

The Dockerfile is independently buildable. Compose wiring is documented below.

## Frontend status

The frontend workspace uses Vite, approved after the original architecture
decisions, with a single-spa root shell and one independently organized app per
tool. The shell owns top-level routes; app-specific internal routes remain
feature work. Each app has its own build command. CSS Modules, aligned React
dependencies, a versioned shared UI package, a replaceable authentication
interface, and minimal path navigation are established. Development path
prefixes and source evidence are in `research.md`; they do not establish
production URLs. npm workspaces and Vitest + React Testing Library + jsdom are
used. The approved CI baseline is tests and build only; no browser E2E, numeric
coverage threshold, lint gate, or type-check gate is selected.

Current local verification passes all 12 component tests across five test files,
builds the shell and all ten app artifacts, and passes the TypeScript no-emit
check. The tool apps are foundation placeholders, not migrated business screens.

From the repository root:

```powershell
Push-Location src/Frontend
npm ci
npm run dev
Pop-Location
```

The local shell is served at `http://localhost:5173`. The approved development
paths are `/single-login/`, `/rms/`, `/trpms/`, `/trp/`, `/project-charter/`,
`/issue-tracker/`, `/postlaunch/`, `/inventory/`, `/testline-inventory/`, and
`/chamber/`. They are not production host mappings.

Run the frontend component tests and independent workspace builds:

```powershell
Push-Location src/Frontend
npm test
npm run build
npm run build --workspace @telus/tool-rms
Pop-Location
```

The optional `VITE_API_BASE_URL` value is read from frontend environment
configuration; it must contain only an approved API base URL or relative path.
No API call or real authentication flow is wired into the shell. The
authentication package is an interface seam only while D-02/D-03/D-04 remain
unresolved. The Single Login screen and its synthetic sign-in/MFA/SSO mock
journeys belong to a separate approved feature specification.

Build the production-oriented static frontend image from the repository root:

```powershell
docker build -f src/Frontend/Dockerfile -t online-tools-frontend:local .
```

The image serves the SPA on port 8080 as an unprivileged Nginx process and exposes
`/health/live`. Compose wiring is validated separately below.

## Validate local containers

The Compose path is `docker-compose.yml`. Its `db-smoke` profile starts one
disposable local MySQL service for schema-free Dapper connectivity validation.
It must not create tables, contain client data, or act as a fallback for client
database configuration. No other data store is permitted.

```powershell
docker compose -f docker-compose.yml config --quiet
docker compose -f docker-compose.yml up -d --build --wait identity-api frontend
Invoke-WebRequest http://localhost:8080/health/live
Invoke-WebRequest http://localhost:8081/health/live
docker compose -f docker-compose.yml ps
docker compose -f docker-compose.yml down
```

Compose includes the Identity API and frontend containers on an application
network. The local MySQL smoke service remains isolated on its opt-in
`db-smoke` profile and is not connected to application containers; it exists only
for the approved host-side schema-free Dapper connectivity check. The backend
Docker health check reports process liveness independently of MySQL. API readiness
separately reports the local smoke dependency.
The host ports default to `8080` (frontend) and `8081` (Identity API); override
`FRONTEND_HOST_PORT` and `IDENTITY_API_HOST_PORT` in the local environment when
those ports are already in use. Both ports bind only to loopback.

To run the optional database smoke profile, first set a random local-only
`LOCAL_SMOKE_MYSQL_ROOT_PASSWORD` in the ignored root `.env` file:

```powershell
docker compose -f docker-compose.yml --profile db-smoke up -d --wait mysql-smoke
```

The local database is deliberately not attached to the application network and
is never used as an API fallback.

Before running the host integration suite, set
`ConnectionStrings__LocalSmoke` to host `127.0.0.1`, port `3307`, and the local-only
credentials. Compose's ignored `.env` file is not automatically inherited by
PowerShell. Client database connectivity remains separately gated on authorized
access and schema/ownership review.

## Behavioral acceptance checks

1. Missing local smoke configuration does not prevent startup; readiness returns
   503 without connection details. Liveness remains 200 independently of MySQL.
2. Readiness returns 200 only when the approved local endpoint accepts Dapper
   `SELECT 1`; invalid or unavailable endpoints return 503.
3. Unhandled errors return the approved Problem Details shape without exception
   details or stack traces.
4. OpenAPI is available in Development only.
5. Authentication, authorization, frontend, and legacy-parity behavior remain
   unimplemented until their applicable decisions and feature-specific evidence
   are approved.

## Reporting

Record command, environment (without secrets), test results, failures, skipped
database scenarios, and unresolved approvals. A skipped test or inaccessible
dependency is not a passing result.
