# TELUS Online Tools Modernization

This repository is modernizing the legacy PHP applications into independently
deployable .NET 10 backend services and independently organized React/TypeScript
microfrontends. The legacy source in `Legacy/share-online/` remains read-only and
is the primary evidence for existing behavior and visual identity.

## Delivery sequence

1. Establish and validate the shared technical Foundation.
2. Modernize the Single Login project.
3. Migrate one application at a time through its own approved specification,
   plan, tasks, and parity evidence.

A suite-wide cutover is not assumed.

## Foundation status

The Foundation specification, plan, and tasks are approved for implementation,
subject to their recorded decision-specific gates. Review
[`specs/002-technical-foundation/plan.md`](specs/002-technical-foundation/plan.md)
before starting work; a research recommendation is not an architecture approval.

The current implementation includes the .NET 10 Identity service shell, API
diagnostics, development-only OpenAPI, Dapper connectivity smoke support, xUnit
projects, and a backend Dockerfile. The frontend workspace provides a single-spa
shell and ten independently buildable React/TypeScript tool apps, shared UI and
utility packages, component tests, and a production-oriented static container.
The [Foundation quickstart](specs/002-technical-foundation/quickstart.md)
documents local validation and the remaining decision gates. Real authentication,
Single Login workflows, and business screens are not implemented; client database
integration remains blocked on authorized client evidence.

## Database safety

The client's existing MySQL remains the eventual application data source. The
approved local Docker MySQL scope is limited to disposable, schema-free Dapper
connectivity smoke validation (`SELECT 1`). It must not contain client data or
credentials, create tables, or become a client-database fallback. Authentication
or business persistence is not provided by this smoke database.

For local smoke testing, copy `.env.example` to `.env` and replace its placeholder
with a randomly generated, local-only password. Keep `.env` untracked and never
reuse client credentials. Supply future client secrets only through an approved
external environment-specific secret source; no client credentials are available
or configured in this repository.

Generate a local-only value in PowerShell without printing it:

```powershell
Copy-Item .env.example .env
$randomBytes = New-Object byte[] 32
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
try { $rng.GetBytes($randomBytes) } finally { $rng.Dispose() }
$localPassword = [Convert]::ToBase64String($randomBytes)
$localConfig = Get-Content .env -Raw
$localConfig = $localConfig -replace '^LOCAL_SMOKE_MYSQL_ROOT_PASSWORD=.*$', "LOCAL_SMOKE_MYSQL_ROOT_PASSWORD=$localPassword"
Set-Content -NoNewline -Path .env -Value $localConfig
[Array]::Clear($randomBytes, 0, $randomBytes.Length)
Remove-Variable localPassword, randomBytes, rng
```

## Backend quick checks

The backend targets the .NET 10 SDK selected in `global.json`. Run the following
from the repository root:

```powershell
dotnet restore src/Backend/OnlineTools.sln
dotnet build src/Backend/OnlineTools.sln --no-restore
dotnet test tests/Backend.UnitTests/Backend.UnitTests.csproj
```

The Identity API can start without local database configuration. `/health/live`
reports process liveness, `/health/ready` requires the local smoke connection and
a successful `SELECT 1`, and `/openapi/v1.json` is available only in Development.
The [Foundation quickstart](specs/002-technical-foundation/quickstart.md) includes
the database integration-test and container commands and documents the remaining
approval gates.

## Frontend quick checks

The approved React/TypeScript workspace lives in `src/Frontend/`. From that
directory, run `npm ci`, `npm run dev`, `npm test`, and `npm run build`. The
development shell serves the approved local tool prefixes; each tool app also
has an independent build. The frontend test suite uses Vitest, React Testing
Library, and jsdom.

Opening `http://localhost:5173/` loads the Single Login screen (mock data only;
`/single-login/` remains an alias). See
[`specs/003-single-login-mock/quickstart.md`](specs/003-single-login-mock/quickstart.md)
for journeys and fixtures.

Build the static frontend container from the repository root with
`docker build -f src/Frontend/Dockerfile -t online-tools-frontend:local .`.
The frontend CI workflow at `.github/workflows/frontend-ci.yml` runs the approved
test and build checks only.

## Spec Kit artifacts

- [Foundation specification](specs/002-technical-foundation/spec.md)
- [Foundation plan and decision gates](specs/002-technical-foundation/plan.md)
- [Foundation implementation tasks](specs/002-technical-foundation/tasks.md)
- [Foundation validation matrix](specs/002-technical-foundation/validation-matrix.md)
- [Foundation validation quickstart](specs/002-technical-foundation/quickstart.md)
- [Legacy UI parity checklist](specs/002-technical-foundation/legacy-parity-checklist.md)
- [Legacy authentication and session evidence](specs/002-technical-foundation/legacy-auth-parity.md)
- [Legacy discovery](specs/legacy-discovery/discovery-overview.md)
- [Target architecture](specs/001-target-architecture/spec.md)
- [Single Login mock quickstart](specs/003-single-login-mock/quickstart.md)

Use the repository's Spec Kit workflow for changes. Do not begin a task while its
required architecture, security, database, or infrastructure approvals remain
unresolved.
