# Candidate Foundation API Contract

> **Superseded technology notice (2026-12-14):** API intent remains applicable,
> but implementation now uses Node.js/TypeScript/NestJS. See
> [backend-api.md](../../005-nodejs-backend-migration/contracts/backend-api.md).

**Status**: Operational diagnostics contracts approved. Authentication routes,
schemas, and policies remain subject to architecture/security approval.

## API-wide behavior

- Use documented HTTP semantics, consistent validation, and the approved `/api/v1`
  route prefix for the Foundation Identity service.
- Document approved request/response schemas and authorization requirements in
  OpenAPI. Do not publish secret values, provider tokens, or sensitive account
  details in examples.
- Unhandled exceptions return HTTP 500 as `application/problem+json` with standard
  Problem Details fields `type`, `title`, `status`, and `instance`. Omit exception
  detail and stack traces. Business-error status mappings remain subject to their
  endpoint contracts.
- Authenticated API calls are expected to use the approved bearer-token contract.
  Token audience, claims, lifetime, delivery, storage, and refresh are not yet
  approved.

## Health operations

| Candidate operation | Contract intent | Approval / validation notes |
|---|---|---|
| `GET /health/live` | Report that the API process is running with HTTP 200, independent of MySQL availability. | Approved path and semantics. |
| `GET /health/ready` | Report readiness with HTTP 200 only when `ConnectionStrings:LocalSmoke` is valid and Dapper `SELECT 1` succeeds; otherwise return HTTP 503. | Approved path and semantics. Missing, invalid, or unavailable local smoke configuration/dependency does not prevent startup; responses reveal no connection details and perform no schema changes. |

## Authentication operations

The Foundation owns credential sign-in, authentication endpoints, the Telus
callback, and the callback-to-token handoff. This outline specifies operation
responsibilities only; exact paths, payloads, response schemas, and status codes
remain pending.

| Operation | Request / response responsibility | Security and approval gates |
|---|---|---|
| Local sign-in | Accept the approved credential identifier and secret; return an authentication result or an MFA-required outcome. | Define anti-abuse, generic failure messaging, enabled/locked account handling, password-hash compatibility, CSRF/origin protection if cookie-based, and audit-safe logging. Never echo credentials. |
| Telus sign-in start | Begin the approved OpenID Connect authorization-code flow and preserve correlation to the initiating browser transaction. | Define issuer/discovery metadata, redirect URI, scopes, state, nonce, PKCE/client authentication as applicable, and secret/key management. The legacy source's request construction does not show state; do not assume parity means copying that omission. |
| Telus callback | Receive the authorization response, exchange the code server-side, validate the provider response and map the external principal to an approved local identity. | Require state/correlation and protocol validation, safe redirect handling, failure behavior, account-linking policy, and callback-to-token approval. Do not trust decoded JWT claims without cryptographic and claim validation. |
| MFA challenge and verification | Start, verify, expire, resend, and terminate an approved second-factor challenge. | Preserve required user behavior while approving channels, lifetime, retry/rate limits, recovery, and bypass policy. Never return challenge secrets in normal API responses or logs. |
| Token issue / refresh | Issue the approved platform access token after successful authentication; support refresh only if explicitly approved. | Issuer, audience, expiry, signing/key rotation, claims, revocation, refresh-token storage, and delivery mechanism must be approved. No token is placed in a URL. |
| Logout / session end | End the approved authentication session and define what happens to current and refresh tokens. | Define server-side revocation, browser cookie clearing, cross-app sign-out, timeout, and replay behavior. |
| Current principal | Return only the approved identity and authorization projection for the current authenticated request. | Do not expose password, MFA, provider-token, or private account data. |

## Cross-application use

- Define how each API validates tokens and maps approved claims to authorization
  policies.
- Define frontend authentication ownership, route handling, token transport/storage,
  CSRF/XSS protections, and inter-application sign-out before composing apps.
- Existing legacy consumers do not all use identical session/token checks. Capture
  each consumer contract and rollout/rollback behavior before enabling any new
  application integration.

## Contract completion criteria

Before implementation, an approved OpenAPI contract or equivalent must define
routes, methods, authentication, request/response schemas, validation, error
responses, rate limits, claims, versioning, and compatibility behavior. The outline
above is not approval to implement those operations.
