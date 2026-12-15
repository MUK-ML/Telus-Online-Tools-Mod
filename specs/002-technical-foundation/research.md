# Foundation Planning Research

> **Superseded technology notice (2026-12-14):** This document records original
> .NET research and is retained only for migration traceability. Active backend
> decisions are in [005-nodejs-backend-migration/research.md](../005-nodejs-backend-migration/research.md).

**Branch**: `002-technical-foundation`
**Date**: 2026-11-26
**Status**: Planning recommendations and approved decisions; unresolved choices require approval before affected implementation.

This research resolves the Foundation planning questions to candidate approaches.
It does not approve identity parameters, future service boundaries, microfrontend
composition, database changes, or deployment choices. The user approved the
discovery package, target architecture, and Foundation specification as inputs to
planning, then approved the Foundation artifacts for implementation subject to
decision-specific gates.

## Fixed constraints and confirmed planning decisions

| Area | Decision | Rationale and evidence |
|---|---|---|
| Backend | Use .NET 10, ASP.NET Core, and Dapper with the existing MySQL system. | Mandated in the constitution and Foundation FR-002/FR-005. MySqlConnector `2.6.2` is approved only for the local smoke service; client provider/version compatibility remains Unknown. |
| Frontend | Use React and TypeScript with an approved single-spa shell, ten independently organized tool applications, and Vite builds. | The user approved the single-spa runtime, one app per legacy tool, route ownership, shared dependency/UI policy, auth seam, CSS isolation, inter-app communication, and separate buildability on 2026-11-27, then approved Vite for the shell and app builds. Production hosting remains Unknown. |
| Backend tests | Use xUnit; keep database tests on approved non-production arrangements. | Mandated in Foundation FR-019/FR-021 and constitution Principle V. |
| Foundation data | The client's MySQL remains the eventual application data source. The user approved one isolated Docker MySQL database for local connectivity smoke validation only; the check is schema-free and creates no tables. | Foundation FR-005/FR-017/FR-021 and the user's 2026-11-26 clarification. No client data/credentials, client-schema changes, auth/business tables, or additional data stores are approved. A later Single Login feature may propose client schema changes only with an approved data model and compatibility/migration review. |
| Legacy source | Keep `Legacy/share-online/` read-only and use source-backed evidence ahead of older SDD/TDD prose. | Modernization charter and constitution Principle V. |
| Delivery | Foundation first, Single Login next, then one application at a time; no suite-wide cutover. | Foundation FR-025 and its clarification. |

## 1. Backend service and API foundation

**Approved D-01 decision (2026-11-26):** the Foundation's authentication,
credential sign-in, Telus callback, and JWT issuance belong to one independently
deployable Identity service, organized into focused API, Application, Domain, and
Infrastructure projects. Use ASP.NET Core controllers without a shared controller
base, `/api/v1` routes, REST status semantics, and Problem Details errors. Future
backend capabilities require their own evidence-based boundaries and deployment
decisions; the ten PHP applications are not an automatic service map.

**Alternatives considered:** one service per legacy tool versus a smaller set of
capability-oriented, independently deployable services. One service per tool can
reproduce old coupling and add operational overhead; a capability-oriented set
requires evidence-based data/API ownership. A single deployment with only later
service extraction does not satisfy the current constitution's independent
microservice requirement and is not an allowed default.

**Still open:** future capability-service boundaries, any shared library, and
service-to-service API ownership. These require evidence-based decisions in the
relevant feature architecture; they do not change the approved Identity-service
boundary.

## 2. Identity, credentials, Telus callback, and JWT

**Confirmed legacy evidence:**

- `modules/class.index.php::AccessTool()` validates a POST and CSRF token, checks
  origin and user/site access, creates a random token, writes a site/passcode/time
  payload to the active `sessions` record, and redirects with `access_token`.
- `online-tools-trp/singleLogin_check_login.php` validates the supplied token,
  site passcode, and a 60-second creation window, then consumes the stored token
  transactionally. The discovery package reports other consumers have differences;
  consumer-by-consumer parity is still required.
- `modules/class.login.php` includes local password verification, account-enabled
  and lockout checks, MFA, and throttling. `application.functions.php::app_password_verify()`
  accepts modern hashes and legacy MD5 hashes; `app_password_needs_rehash()` marks
  legacy hashes for upgrade on successful login. This is evidence, not approval of
  a credential migration strategy.
- `sso/login.php` initiates an authorization-code request. `sso/callback.php`
  exchanges the received code and stores upstream tokens/session data. In the
  inspected `SSO::initiateAuthFlow()` request construction, no `state` parameter is
  included; the discovery endpoint summary lists state. Reconcile this source/docs
  discrepancy before specifying callback behavior.
- `SSO::getAccessTokenPayload()` base64-decodes token payload data without verifying
  its signature or claims, and `AuthWrapper::setSSOSession()` trusts the decoded
  email/expiry. Do not carry that pattern into the target.
- The source and discovery describe the legacy `access_token` as a short-lived,
  one-time PHP-session handoff, not a JWT. The exact deployed database schema and
  all consumer behavior are not verified.

**Recommendation (security approval required):** preserve Foundation ownership of
credential sign-in endpoints, the Telus callback, and the callback-to-token flow as
specified. Treat the Telus exchange as an upstream OpenID Connect flow and validate
the identity response using the provider's signing keys and approved issuer,
audience, time, nonce/state, and identity mapping rules. Issue a platform token only
after successful, approved identity and authorization checks. Do not treat decoding
as validation or treat the upstream provider token as the application's JWT without
an explicit decision.

Microsoft's ASP.NET Core guidance distinguishes token issuance from bearer-token
validation and recommends established OAuth/OIDC standards; OpenID Connect Core
defines authorization-code response and token-validation requirements. RFC 9700
provides current OAuth security best practice. These references support the
validation approach but do not decide whether the Foundation itself is a
standards-compliant token issuer or brokers an approved identity provider.

**Alternatives considered:** a standards-based Foundation issuer; reuse of a
provider-issued access token for downstream APIs; a backend-for-frontend/session
approach with JWTs restricted to API boundaries. A browser-held bearer token,
secure cookie, one-time code exchange, and server-side session have different
cross-application and CSRF/XSS risks. No token transport/storage choice is made.

**Approval needed before authentication implementation:** token issuer and
audience; lifetime and signing/key management; claims and role/permission mapping;
refresh and revocation behavior; credential hashing/migration; Telus callback
validation and failure/rollback; account linking; MFA/reCAPTCHA/lockout continuity;
logout/session semantics; endpoint contracts; and token delivery/storage across
microfrontends. The user approved Foundation ownership, not these protocol values.
Any new persistent table remains outside Foundation scope.

## 3. Dapper and existing MySQL

**Confirmed evidence:** source configuration reads database host, username,
password, port, and database names from environment variables. The discovery package
has not queried a live database and does not establish physical schema, complete
table ownership, cross-application write ownership, client database access, or
client database provisioning. The discovered table names are source-derived
candidates, not a verified schema. Legacy Compose files do not establish the target
client database access method; no client database topology is inferred from them.

**Approved local scope (2026-11-26):** while client credentials/access are
unavailable, one separate Docker MySQL database may be used for local Dapper
connectivity smoke validation only. The smoke check uses schema-free `SELECT 1`;
it creates no tables and contains no client data or credentials. It does not test
client schema compatibility or make authentication/business persistence runnable.

**Approved D-05 local scope:** MySqlConnector `2.6.2` is approved only for the
local `mysql:8.4` connectivity smoke check. This does not establish compatibility
with the client's unknown MySQL server/version or authorize client database
access, queries, schema assumptions, or integration testing.

**Approved D-08 local configuration:** use the official `mysql:8.4` image, publish
only on `127.0.0.1:3307`, and inject a randomly generated local-only root password
through the ignored `.env` file using `LOCAL_SMOKE_MYSQL_ROOT_PASSWORD`. The
disposable profile has no application database, tables, initialization scripts,
or persistent volume. It supports schema-free `SELECT 1` connectivity validation
only and does not establish a client MySQL version or network route.

**Implementation guidance:** keep Dapper as the query mapper and use the approved
MySqlConnector `2.6.2` provider only for local smoke connectivity; use parameterized
SQL, async connection operations, explicit connection lifetimes, and narrow query
ownership. A schema-free `SELECT 1` is sufficient; no probe table or seed data is
needed. Obtain an authorized client schema/data dictionary, confirmed provider
compatibility, and a non-production client connection before client-schema
integration tests or compatibility claims.

**Alternatives considered:** MySqlConnector versus another supported MySQL ADO.NET
provider; schema-free local Docker connectivity smoke validation versus waiting
until an approved external non-production client database is available. The user
selected the former only for local smoke testing. This does not authorize
production/client data, client-schema changes, runtime DDL, Foundation migrations,
authentication/business tables, or silent schema substitution.

**Approval needed:** client MySQL version/provider compatibility; client database
owner/access/provisioning and schema/table ownership; client non-production
integration-test arrangement; and any Single-Login-only schema proposal. If
authentication needs persistence that cannot use an existing approved client
structure, stop and request a separately scoped decision. The local smoke
database is not an authentication persistence solution.

## 4. React microfrontend architecture

**Approved decision (2026-11-27):** use a single-spa composition shell and ten
independently organized React/TypeScript application projects, one per legacy
tool. The shell owns top-level route registration; each app owns internal routes.
Use the local path prefixes in the table below. Production domains and hosting
remain Unknown.

**Alternatives considered:**

- **single-spa:** a root configuration registers separately mounted applications
  and supports independent deployment; it introduces lifecycle and root-config
  ownership.
- **Module Federation:** independent applications can expose and consume modules
  and share dependencies; runtime versioning and shared-dependency compatibility
  need explicit governance.
- **Build-time composition or separate apps joined by host routing:** simpler
  runtime coupling, but independent composition/deployment behavior depends on
  packaging and routing design.

**Approved local route prefixes and source evidence:** the user approved these
development paths. Their relationship to deployed legacy URLs remains Inferred
from the tool inventory; legacy sources confirm tool identity and workflow entry
points. Production domains, ports, aliases, and host/path mapping remain Unknown.

| Tool application | Approved local path prefix | Confirmed legacy evidence |
|---|---|---|
| Single Login | `/single-login/` | `Legacy/share-online/online-tools-single-login/online-tools-single-login/modules/class.index.php::Index::AccessTool()` |
| RMS | `/rms/` | `Legacy/share-online/online-tools-rms/online-tools-rms/req_editor.php`, `req_versions.php`, `delta_generator.php` |
| TRPMS | `/trpms/` | `Legacy/share-online/online-tools-trpms/online-tools-trpms/trp_editor.php`, `scope_bundle.php` |
| TRP | `/trp/` | `Legacy/share-online/online-tools-trp/online-tools-trp/score_capture.php`, validation pages, and `api/getValidationProjectList.php` |
| Project Charter | `/project-charter/` | `Legacy/share-online/online-tools-project-charter/online-tools-project-charter/index.php` |
| Issue Tracker | `/issue-tracker/` | `Legacy/share-online/online-tools-issue-tracker/online-tools-issue-tracker/modules/class.issues.php::Issues::AddIssue()` |
| Post Launch | `/postlaunch/` | `Legacy/share-online/online-tools-post-launch/online-tools-post-launch/pages/issues-add.php`, `pages/projects-list.php` |
| Inventory | `/inventory/` | `Legacy/share-online/online-tools-inventory/online-tools-inventory/modules/class.inventory.php::Inventory::Main()` |
| Testline Inventory | `/testline-inventory/` | `Legacy/share-online/online-tools-testline-inventory/online-tools-testline-inventory/modules/class.system.php::System::SIM_Assignments()` |
| Chamber | `/chamber/` | `Legacy/share-online/online-tools-chamber/online-tools-chamber/modules/class.index.php::Index::requestBooking()` |

**Approved supporting contracts (2026-11-27):**

- The root-config shell owns top-level path registration; each app owns internal
  routes and local page state.
- Each app is separately buildable. Production hosting and release/rollback
  infrastructure remain a later decision.
- Align app dependency versions and use a small versioned shared UI package.
- Keep authentication behind a replaceable interface. Real authentication,
  token delivery, and authorization behavior remain blocked by D-02/D-03/D-04;
  the local mock prototype cannot establish those contracts.
- Use CSS Modules and namespaced tokens rather than global app styles; inspect
  legacy branding/assets before visual changes.
- Limit inter-app communication to path navigation and minimal shell events.
  Never place credentials or permission decisions in URLs or browser events.
- Use npm workspaces for the frontend monorepo. Production host/path mapping is
  not implied by the development route prefixes.

Legacy evidence can justify route aliases or redirects during parity review; the
approved local prefixes above do not establish the old deployed URL structure.

## 5. Containers and operation

**Recommendation:** use backend and frontend images plus an opt-in Compose profile
for one local-only MySQL connectivity-smoke service. The MySQL profile must be
isolated, use local synthetic credentials supplied outside source control, create
no schema/tables, and run only a schema-free `SELECT 1` check. The client's actual
database remains a separate future configuration requiring authorized host/network
details and credentials; the local database must never silently replace it. Keep
liveness separate from readiness, with readiness reporting dependency failure
without schema creation.

**Alternatives considered:** an opt-in local MySQL profile for connectivity only,
or waiting for an approved external non-production client database. The user
approved the local smoke profile. It cannot validate client schema, authentication
persistence, or business queries. No production platform, container registry,
ingress, host routing, or secret-management product is selected.

## 6. Testing and quality gates

**Approved frontend test decision (2026-11-27):** use npm workspaces with Vitest,
React Testing Library, and jsdom for frontend unit/component tests. The CI
baseline runs tests and build only. No browser E2E tool, numeric coverage
threshold, lint gate, or type-check gate is selected.

**Recommendation:** backend unit/service/business-rule tests use xUnit; API
integration tests can use ASP.NET Core's test host and an in-memory server, with
approved external integration arrangements for database-specific behavior.
Frontend tests should verify user-visible DOM behavior using the approved Vitest
and React Testing Library stack. Browser-level E2E remains unselected.

**E2E rationale and limitation:** defer browser E2E for this Foundation because
its approved scope establishes reusable app shells and component behavior rather
than production business workflows, and real identity/test-account arrangements
remain unapproved. This is an Inferred scope rationale. It leaves shell-level
browser navigation without E2E coverage; revisit browser testing in the
Single Login and subsequent application specifications before those workflows
are accepted.

**Alternatives considered:** frontend alternatives may include Jest-based test
setups and other browser runners. Database tests against production or an
unapproved local database are prohibited. Mocks alone are not evidence of
database-contract correctness; use a separately approved non-production database
arrangement for the tests that require one.

**Approval needed:** whether browser E2E is needed for a later feature, MySQL
provider/image versions, client non-production database arrangement, and any
future coverage/performance thresholds. No unsupported numeric threshold is
introduced by this plan.

## 7. Quality attributes and remaining evidence

The specification requires structured logging, health endpoints, safe
configuration, testability, and parity, but supplies no latency, throughput,
availability, recovery, scaling, or compliance target. Do not invent SLOs. Record
the absence as a planning limitation and obtain product/security/operations input
before production readiness is claimed. Metrics/tracing, localization, and
deployment-platform requirements also remain unselected unless an approved
architecture decision establishes them.

## References

### Repository evidence

- [Modernization charter](../../docs/modernization-charter.md)
- [Project constitution](../../.specify/memory/constitution.md)
- [Foundation specification](./spec.md)
- [Target architecture specification](../001-target-architecture/spec.md)
- [Discovery overview](../legacy-discovery/discovery-overview.md)
- [Legacy Single Login endpoint contract](../legacy-discovery/projects/001-single-login/contracts/http-endpoints.md)
- [Legacy Single Login research](../legacy-discovery/projects/001-single-login/research.md)
- Legacy sources:
  `Legacy/share-online/online-tools-single-login/online-tools-single-login/modules/class.index.php::AccessTool()`,
  `Legacy/share-online/online-tools-single-login/online-tools-single-login/modules/class.login.php::ProcessMFA()`,
  `Legacy/share-online/online-tools-single-login/online-tools-single-login/application.functions.php::app_password_verify()`,
  `Legacy/share-online/online-tools-single-login/online-tools-single-login/sso/login.php`,
  `Legacy/share-online/online-tools-single-login/online-tools-single-login/sso/callback.php`,
  `Legacy/share-online/online-tools-single-login/online-tools-single-login/php_libraries/class.sso.php::initiateAuthFlow()`,
  `Legacy/share-online/online-tools-single-login/online-tools-single-login/php_libraries/class.sso.php::getAccessTokenPayload()`,
  and `Legacy/share-online/online-tools-trp/online-tools-trp/singleLogin_check_login.php`.

### Primary technical references

- [ASP.NET Core JWT bearer authentication (.NET 10)](https://learn.microsoft.com/en-us/aspnet/core/security/authentication/configure-jwt-bearer-authentication?view=aspnetcore-10.0)
- [OpenID Connect Core 1.0](https://openid.net/specs/openid-connect-core-1_0.html)
- [OAuth 2.0 Security Best Current Practice, RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html)
- [ASP.NET Core health checks (.NET 10)](https://learn.microsoft.com/en-us/aspnet/core/host-and-deploy/health-checks?view=aspnetcore-10.0)
- [ASP.NET Core integration tests (.NET 10)](https://learn.microsoft.com/en-us/aspnet/core/test/integration-tests?view=aspnetcore-10.0)
- [Dapper](https://github.com/DapperLib/Dapper) and [MySqlConnector](https://mysqlconnector.net/)
- [Docker Compose networking](https://docs.docker.com/compose/how-tos/networking/) and [environment variables](https://docs.docker.com/compose/how-tos/environment-variables/)
- [React documentation](https://react.dev/learn)
- [Vitest](https://vitest.dev/guide/) and [React Testing Library](https://testing-library.com/docs/react-testing-library/intro/)
- [single-spa architecture overview](https://single-spa.js.org/docs/getting-started-overview/) and [Module Federation quick start](https://module-federation.io/guide/start/quick-start)
