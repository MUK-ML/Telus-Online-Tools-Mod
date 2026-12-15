# Implementation Plan: Technical Foundation

> **Superseded technology notice (2026-12-14):** The original plan was for
> .NET 10/ASP.NET Core. It is retained as historical implementation evidence;
> active implementation is governed by
> [005-nodejs-backend-migration](../005-nodejs-backend-migration/plan.md).

**Branch**: `002-technical-foundation` | **Date**: 2026-11-26 | **Spec**: [spec.md](./spec.md)

**Input**: User-approved discovery and target-architecture inputs and Foundation
specification.

**Approval Record (2026-11-26)**: The user approved the current Foundation
specification, plan, and tasks for implementation, with the analysis findings
tracked and the existing decision-specific gates retained. The user separately
approved D-01: an independently deployable Identity service for Foundation
authentication, ASP.NET Core controllers without a shared base, `/api/v1` routes,
REST status semantics, and Problem Details errors. The user also approved D-08's
local-only MySQL `8.4` image, untracked local credential injection, and
`127.0.0.1:3307` binding. At that approval, D-02 through D-07 and D-09 remained
pending; D-05's
MySqlConnector `2.6.2` approval is limited to local smoke validation. Client
database compatibility/access/test arrangements and D-08's client network route
remain unresolved and continue to block affected tasks. D-10's operational
diagnostics contracts are approved as recorded below.

**Additional Approval Record (2026-11-27)**: The user approved single-spa with
ten independently organized frontend applications, one per legacy tool, and
completed the FR-011 decisions: the shell owns top-level routes while each app
owns internal routes; app dependency versions are aligned with a small versioned
shared UI package; CSS Modules/namespaced tokens are used; authentication stays
behind a replaceable seam; inter-app communication is limited to path navigation
and minimal shell events; and each app is separately buildable. The proposed
local path prefixes are approved for development, not as production domains or
proof of legacy deployed URLs. Production hosting remains undecided. The user
also approved npm workspaces, Vitest + React Testing Library + jsdom, and CI
checks for tests and build only. Browser E2E, numeric coverage thresholds, and
lint/type-check CI gates were not selected.

**Additional Frontend Tooling Approval (2026-11-27)**: The user approved Vite as
the frontend build tool for the root shell and independently buildable app
artifacts, aligned with the approved Vitest setup.

## Summary

Establish a reusable .NET 10 / ASP.NET Core / Dapper backend baseline and a React /
TypeScript frontend workspace that can support independently organized
microfrontends. The Foundation scope includes credential sign-in endpoints,
Telus callback handling, and JWT issuance, as specified by the user. It also
establishes configuration, exception handling, structured logging, health checks,
OpenAPI, containerization with an isolated local-only MySQL connectivity-smoke
profile, and xUnit/frontend test foundations. The user approved the single-spa
shell and ten independently organized frontend applications, one per legacy
tool. Production hosting and real authentication remain separately gated.

The legacy source shows that Single Login currently uses PHP sessions, local
password checks/MFA, an OIDC callback, and a short-lived one-time tool-launch token.
That token is not JWT. The Foundation must analyze those flows and define a
reviewable transition without changing legacy source or assuming an all-at-once
cutover. The planning artifacts recommend approaches and record alternatives; they do not
approve token parameters, future service boundaries, detailed MFE integration
contracts, client database access, or production deployment choices. D-08's local smoke image and
configuration are approved as recorded below.

## Technical Context

**Language/Version**: C# / .NET 10; TypeScript with React. Single-spa is the
approved composition runtime; Vite is the approved frontend build tool; npm
workspaces manage the frontend workspace.

**Primary Dependencies**: ASP.NET Core, `Microsoft.AspNetCore.OpenApi` `10.0.14`
for Development-only OpenAPI, Dapper, MySqlConnector `2.6.2` for local smoke
validation only, xUnit, React, TypeScript, single-spa, Vitest, React Testing
Library, jsdom, Vite, and npm workspaces. Client MySQL provider compatibility
remains to be selected. No browser E2E tool is selected.

**Storage**: The client's existing MySQL remains the eventual application data
source. While client access is unavailable, an isolated Docker MySQL service is
approved for local Dapper connectivity smoke validation only. The smoke check is
schema-free (`SELECT 1`): it creates no tables, contains no client data, and does
not validate client-schema compatibility. Client schema, ownership, credentials,
and network access remain unknown.

**Testing**: xUnit for backend unit/integration foundations. Vitest + React
Testing Library with jsdom is approved for frontend unit/component tests. CI
checks tests and build only; no browser E2E tool, numeric coverage threshold,
lint gate, or type-check gate is selected. Client MySQL provider compatibility
remains a decision gate. The approved local smoke
check uses MySqlConnector `2.6.2` and MySQL `8.4` for schema-free connectivity
validation only; client database tests require authorized access and an approved
non-production arrangement. Production data is prohibited.

**Target Platform**: Docker-based local execution is required. Production hosting,
container registry, ingress, runtime OS, and database-network route are not
specified.

**Project Type**: Reusable backend service baseline and React/TypeScript monorepo
with a single-spa shell and ten independently organized tool applications; not a
business application migration.

**Performance Goals**: No latency, throughput, availability, or recovery SLO is
specified. Do not invent a numeric target. Obtain owner approval before production
readiness criteria are finalized.

**Constraints**:

- Keep `Legacy/share-online/` read-only.
- Preserve behavior, APIs, identity handling, and TELUS visual identity unless a
  reviewed change is approved.
- Use the client's existing MySQL as the eventual application data source. The
  only approved additional database is an isolated local Docker MySQL service for
  schema-free connectivity smoke validation; no client data, client-schema
  changes, or other data stores.
- Never hardcode secrets or credentials; do not put tokens in URLs.
- Preserve the approved staged sequence: Foundation, Single Login, then one
  application at a time.
- Human approval is required for authentication design, MFE choices, schema
  changes, new infrastructure, major dependencies, and material contract changes.

**Scale/Scope**: Ten legacy applications are candidates for staged modernization.
Actual active-user volume, request rate, data size, availability, and deployment
scale are unknown and remain outside numeric acceptance criteria until supplied.

## Constitution Check

**Gate before Phase 0: PASS FOR PLANNING ONLY.** On 2026-11-26, the user reviewed
and approved the discovery package, target architecture specification, and
Foundation specification as inputs to planning. This does not approve any
unresolved architecture choice or authorize implementation.

| Constitution requirement | Planning check | Gate |
|---|---|---|
| SDD order: discovery → reviewed architecture → Foundation | Discovery and target architecture are approved as planning inputs; this plan is the next SDD artifact. | Pass for planning |
| .NET 10, ASP.NET Core, Dapper, existing MySQL | Fixed by the user and constitution. MySqlConnector `2.6.2` is approved only for local smoke; client provider/access details remain open. | Pass for local smoke only; client DB-dependent work remains gated |
| React/TypeScript and independently organized microfrontends | Fixed stack; single-spa, ten app boundaries, route ownership, dependency/UI policy, authentication seam, CSS isolation, inter-app communication, and separately buildable apps approved 2026-11-27. Production hosting remains open. | Pass for composition planning; production deployment remains gated |
| JWT and identity behavior grounded in legacy evidence | Foundation ownership is confirmed; token parameters, issuer mechanics, provider validation, claims, refresh, and migration remain open. | Pass for research only; security approval blocks auth implementation |
| No schema or extra datastore without approval | User explicitly approved one isolated Docker MySQL service for local smoke validation only; it has no tables and does not change the client database. Single Login may propose client schema changes under its separately approved data model and compatibility/migration review. | Pass for this scoped local exception |
| Existing database access and test arrangements | Client schema, credentials, ownership, and network access remain unknown. The local smoke check is schema-free and is not client-schema parity evidence. | Pass for local connectivity planning; client DB-dependent implementation/tests remain gated |
| xUnit and approved frontend test tooling | xUnit is fixed; npm workspaces, Vitest, React Testing Library, jsdom, and tests/build-only CI checks approved 2026-11-27. No browser E2E tool or numeric coverage threshold is selected. | Pass for component testing; app implementation and validation remain |
| Legacy source read-only and parity evidence | Planning cites source and discovery artifacts only; no legacy files are modified. | Pass |
| Human approval before affected implementation | Unresolved decisions are listed in the Decision Register and contracts. | Pass; implementation remains blocked |

No constitutional violation is proposed. Do not turn a recommendation in this plan
into an approved architecture decision by implementation convenience.

## Phase 0: Research

Completed in [research.md](./research.md). Research combines source-backed legacy
evidence, the approved planning inputs, and primary technical references. It
compares alternatives without selecting options requiring human approval.

Key source findings include:

- Single Login's `modules/class.index.php::AccessTool()` performs a guarded tool
  launch and creates a short-lived random handoff token in the shared session.
- The TRP consumer validates and consumes that handoff; other consumers differ and
  need individual parity review.
- `modules/class.login.php` and `application.functions.php::app_password_verify()`
  show password, MFA, lockout, throttling, and legacy hash compatibility behavior.
- `sso/callback.php` exchanges an authorization code. In the inspected
  `SSO::initiateAuthFlow()` source no `state` is sent, and the legacy token payload
  decoder does not perform signature/claims validation. These are legacy findings,
  not target behavior to copy.
- Physical client database schema and provisioning remain unverified. On
  2026-11-26, the user approved a separate Docker-only MySQL database for local
  connectivity smoke validation while client credentials are unavailable. The
  smoke scope creates no tables, uses no client data, and does not authorize
  authentication/business schemas or client-schema changes.

## Phase 1: Design and Contracts

Completed for planning in the following artifacts:

- [data-model.md](./data-model.md): conceptual identity, authorization, session,
  challenge, and token concepts; explicitly not a physical schema.
- [contracts/foundation-api.md](./contracts/foundation-api.md): candidate health
  and authentication operation contract outline; routes and schemas remain subject
  to approval.
- [contracts/service-baseline.md](./contracts/service-baseline.md): backend
  configuration, API, health, logging, and database behavior expectations.
- [quickstart.md](./quickstart.md): planned backend, frontend, Docker, and
  behavioral validation guide. Commands are not runnable until source projects are
  implemented.

### Decision Register and Implementation Gates

| ID | Decision | Current status | Required gate |
|---|---|---|---|
| D-01 | Foundation Identity service boundary, API ownership/versioning/error conventions, endpoint style, and shared abstractions | Approved 2026-11-26: independently deployable Identity service; controllers without a shared base; `/api/v1`; REST status semantics; Problem Details | Identity-service implementation may proceed subject to other decision gates; future service boundaries require their own approved feature decisions |
| D-02 | Foundation-issued JWT issuer/audience, expiry, signing/key management, claims, roles/permissions, refresh/revocation | Pending security decision | Explicit security and human approval before authentication implementation |
| D-03 | Local password compatibility, account linking, MFA/reCAPTCHA/lockout continuity, Telus callback validation, logout and rollback | Source evidence collected; target behavior pending | Source-backed contract and security approval |
| D-04 | Platform token delivery/storage across frontends and API authorization scheme | Alternatives recorded; unresolved | Security and MFE architecture approval |
| D-05 | MySQL provider, authoritative client schema/table ownership, client access, and client non-production test arrangement | MySqlConnector `2.6.2` approved for the local smoke check only. Client MySQL version/provider compatibility, schema ownership, access, and non-production arrangement remain Unknown. | Local Dapper `SELECT 1` validation may use the approved local provider. Client DB integration and compatibility claims remain blocked until authorized client evidence and a non-production test arrangement are available. |
| D-06 | MFE composition runtime, boundaries, routing ownership, authentication integration, shared dependencies/UI, CSS isolation, inter-app communication and independent deployment | Approved 2026-11-27: single-spa; ten tool apps; shell/app route ownership; aligned dependency versions and small versioned UI package; replaceable auth seam; CSS Modules/namespaced tokens; minimal path/event communication; separately buildable apps. Approved local route prefixes and evidence are in `research.md` §4. Production hosting remains Unknown. | Approved for local frontend composition; production hosting/domain and artifact delivery remain out of scope |
| D-07 | Frontend package manager, test runner, DOM environment, browser E2E tool, and CI checks | Approved 2026-11-27: npm workspaces, Vitest + React Testing Library + jsdom, tests/build-only CI checks. No browser E2E tool, numeric coverage threshold, lint gate, or type-check gate selected. | Frontend workspace, component tests, and builds are implemented and validated; apply the approved baseline to later feature work |
| D-08 | Local MySQL smoke profile, Docker image/version, local credential injection and loopback port binding, and future client DB/container network path | Approved: official `mysql:8.4`, local-only root password from untracked `.env`, and host binding `127.0.0.1:3307`; no application tables or client data. Client DB route remains unknown. | The approved local smoke profile may be used. Client DB route remains gated on authorized access details and schema/ownership review. |
| D-09 | Performance, availability, recovery, scaling, and compliance acceptance targets | No targets supplied | Product/security/operations input before production readiness |
| D-10 | API operational error, liveness, readiness, and required local smoke configuration behavior | Approved: unhandled errors return standard `application/problem+json` Problem Details with `type`, `title`, `status`, and `instance`, no exception detail/stack; `/health/live` stays 200 independently of MySQL; `/health/ready` returns 200 only when `ConnectionStrings:LocalSmoke` is valid and `SELECT 1` succeeds, otherwise 503 without connection details. API startup does not require the smoke profile. | API diagnostics and local-readiness implementation may proceed. Authentication and business API contracts remain gated by D-02/D-03/D-04. |

The initial FR-to-acceptance/test mapping and current implementation evidence are
tracked in [validation-matrix.md](./validation-matrix.md). The backend diagnostics
slice and the approved frontend workspace are implemented: the frontend contains
the single-spa shell, ten independently buildable app placeholders, shared
packages, component tests, and a static container. Backend unit tests pass 3/3,
backend integration tests pass 7/7 with the disposable local MySQL smoke service,
and frontend tests pass 12/12; the frontend shell and all ten apps build and the
TypeScript no-emit check passes. The local MySQL service uses a separate Docker
network from application containers and publishes only on loopback. These results
do not implement business UI or authentication behavior and do not establish
client DB compatibility. A scoped manual review found no supplied credentials or
unsafe database fallback in the reviewed Foundation configuration and docs, but
T065's repository secret scan remains open because no approved scanner is
available. Independent code review found no new blockers and confirmed the
traceability correction, with approval conditional on T065/T066. QA verified the
recorded traceability and test evidence but did not grant final acceptance while
the secret scan and independent accessibility/traceability disposition remain
open; T066 remains open. The unresolved D-02/D-04 authentication, D-05 client
database, and production-hosting gates continue to block affected work.

The user approved a one-time clarification to T012: project/test shells T013-T015
are setup scaffolding and may precede the initial mapping; the mapping must exist
before user-story behavior implementation.

## Project Structure

The source layout below records the implemented Identity backend baseline and
ten-app frontend workspace. Remaining authentication, client database, and
production decisions are listed in the Decision Register.

### Documentation (this feature)

```text
specs/002-technical-foundation/
├── plan.md
├── research.md
├── data-model.md
├── contracts/
│   ├── foundation-api.md
│   └── service-baseline.md
├── quickstart.md
└── tasks.md                 # Created by /speckit-tasks, not by this plan
```

### Source layout

```text
src/
├── Backend/
│   ├── OnlineTools.sln
│   └── Services/
│       └── Identity/
│           ├── Api/
│           ├── Application/
│           ├── Domain/
│           ├── Infrastructure/
│           └── Dockerfile
└── Frontend/
    ├── Dockerfile
    ├── apps/
    │   ├── root-config/     # approved single-spa shell; top-level routing owner
    │   ├── single-login/
    │   ├── rms/
    │   ├── trpms/
    │   ├── trp/
    │   ├── project-charter/
    │   ├── issue-tracker/
    │   ├── postlaunch/
    │   ├── inventory/
    │   ├── testline-inventory/
    │   └── chamber/
    └── packages/            # Shared UI/utilities only after ownership is approved

tests/
├── Backend.UnitTests/
├── Backend.IntegrationTests/
├── Frontend.UnitTests/
└── E2E/                     # No browser E2E tool selected for this Foundation

README.md                    # Development prerequisites and setup guide
docker-compose.yml           # Backend/frontend plus approved local-only DB smoke profile; no client DB
```

**Structure Decision**: D-01 approves the independently deployable Foundation
Identity service at `src/Backend/Services/Identity/`, whose API, Application,
Domain, and Infrastructure projects and backend Dockerfile are now present.
Future backend capabilities receive their own approved boundaries and deployment
artifacts; they are not assumed to be one service per legacy application. D-06
approves the single-spa shell, ten independently organized frontend tool apps,
route ownership, and shared integration contracts for local composition.

## Constitution Check After Design

**Gate: APPROVED WITH TASK-SPECIFIC IMPLEMENTATION GATES.** The user approved the
current specification, plan, and tasks on 2026-11-26. The design artifacts preserve
the client's MySQL as the eventual application data source and allow only the
user-approved, isolated, schema-free local smoke database. They keep
`Legacy/share-online/` read-only and distinguish confirmed legacy behavior from
unapproved target choices. JWT parameters, callback security, credential
migration, future service boundaries, production hosting, MySQL provider/client
database access and test setup remain explicit approval gates. D-08's approved local MySQL smoke configuration does not resolve the
client database route. Implementation may proceed only for tasks whose required
decisions are approved; pending decisions continue to block their affected tasks.

## Complexity Tracking

No constitutional violations or extra abstractions are approved. Alternatives and
their costs are recorded in [research.md](./research.md); defer package and service
choices to the decisions listed above.
