# Foundation Conceptual Data Model

**Branch**: `002-technical-foundation`
**Status**: Conceptual planning model; not a physical database schema.

## Scope and constraints

This model identifies the data concepts and compatibility boundaries needed to plan
the Foundation. It does not declare columns, keys, tables, migrations, or database
ownership. No live database was inspected. The Foundation MUST NOT create or alter
schema. Any later Single Login schema proposal requires an approved feature data
model and compatibility/migration review.

Names such as `users`, `groups`, `sessions`, `users_references`, and
`login_rate_limit` are source-derived references, not verified deployed schema.
See the [legacy database overview](../legacy-discovery/database-overview.md) and
[Single Login inferred data model](../legacy-discovery/projects/001-single-login/data-model.md).

## Conceptual entities

| Entity | Conceptual attributes | Evidence and constraints |
|---|---|---|
| **Identity Principal** | Legacy account identifier, username, email, enabled/locked state, group association, password verifier, password-change state. | Confirmed source queries use `user_id`, `username`, `email`, `enabled`, `group_id`, `secretword`, `attempts`, and `locked_out_till`. The authoritative schema, uniqueness rules, and account lifecycle are not verified. Password material MUST never enter logs, JWT claims, or API responses. |
| **Authorization Profile** | Group membership, module permissions, tool/site grants, user-specific account links. | Source uses groups, modules, preferences, and user references. Exact role/permission semantics and resource ownership remain pending; do not equate group names with approved JWT roles. |
| **Legacy Interactive Session** | PHP session identifier, principal reference, last activity, target/application, optional IP/fingerprint metadata. | Source-backed session behavior exists in Single Login and consumers. Physical session stores and cross-application ownership are not fully verified. Target session, logout, timeout, and revocation semantics require approval. |
| **Credential Login Attempt** | Submitted account identifier, outcome, time, source address, throttling/lockout state. | Single Login source contains failed-login throttling, account lockout, and password checks. Retention, privacy, thresholds, and storage implementation require security approval. Never persist raw passwords. |
| **MFA Challenge** | Challenge reference, delivery method, expiration, attempt count, resend eligibility, completion state. | Source confirms email MFA, expiry, attempt limits, and resend controls. Target policy, persistence, delivery, bypass rules, and recovery require approval. Do not copy challenge values into logs or tokens. |
| **External Identity Transaction** | Provider, authorization request correlation, authorization code exchange result, validated subject/claims, completion/failure. | Single Login has an OIDC authorization-code callback. Source inspection found no `state` in the request construction and no signature/claims validation in the payload decoder. A secure target transaction must be designed and approved; provider response data is untrusted until validated. |
| **Platform Access Token** | Subject, issuer, audience, issue/expiry times, approved identity and authorization claims, signing-key identifier. | The Foundation is required to issue JWTs. Exact claims, issuer/audience values, expiry, algorithm, key management, refresh, revocation, and transport/storage are all pending approval. This is a token contract, not a new database entity. |
| **Tool Launch Grant** | User/principal, target site, launch time, one-use token, validation and consumption outcome. | Legacy `AccessTool()` stores a site/passcode/time payload in a shared session; checked consumer code uses an approximately 60-second window and consumes the token. This is source-backed behavior to analyze for parity, not a target JWT schema. |
| **Foundation Capability** | Backend, frontend, security, configuration, infrastructure, test, or documentation responsibility. | Defined by the feature specification as a reusable baseline; no business feature data is owned by this entity. |
| **Architecture Decision** | Decision topic, alternatives, rationale, impacts, open approvals, status. | Required to keep service boundaries, JWT design, database access, microfrontend integration, and test-tool choices explicit. |

## Relationships and ownership

- Source queries associate an Identity Principal with a group and associate a
  principal with tool/site records through user references. Confirmed foreign-key
  constraints and physical table ownership are **Unknown**.
- Legacy Interactive Sessions reference a user and may carry the Tool Launch Grant
  payload. This is a PHP-session coupling, not proof of a shared deployed schema.
- A successful local credential or validated external-identity flow may result in
  an approved Platform Access Token. The authentication-to-token policy and
  failure/rollback semantics require approval.
- Authorization Profile information must be mapped from source-backed group,
  module, and tool-access behavior. No roles or permissions are inferred from
  table names alone.
- The Foundation owns the authentication endpoints, credential validation, Telus
  callback, and JWT issuance as clarified in the feature specification. The
  subsequent Single Login modernization and application migrations remain staged
  and separately specified.

## Lifecycle constraints

1. A local login request is subject to account state, password verification,
   applicable anti-abuse controls, and any approved MFA requirement.
2. A Telus callback is accepted only after correlation and provider identity
   validation defined by the approved OIDC design.
3. Authorization is resolved from approved identity and permission mappings before
   an application token is issued.
4. Token expiration, refresh, logout, revocation, account disablement, and
   cross-application behavior must be explicit in approved contracts.
5. Legacy tool-launch token behavior is characterized per consumer before any
   replacement; no suite-wide cutover is assumed.

## Validation rules still requiring approval

- Canonical principal identifier and account uniqueness rules.
- Existing password-hash compatibility, reset, upgrade, and migration policy.
- MFA eligibility, challenge lifetime/attempt limits, recovery, and bypass policy.
- Role/permission mapping, claim contents, and per-application authorization.
- Identity-provider validation, account linking, and callback correlation.
- JWT issuer/audience/expiry/signature/key rotation and refresh/revocation model.
- Session/token storage and logout behavior across independently organized
  frontends.
- Any Single Login-only schema addition and its backward-compatible deployment and
  recovery plan.
