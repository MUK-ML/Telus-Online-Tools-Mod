# Legacy Authentication and Session Evidence

**Scope**: Source-backed inventory for Foundation planning. This is not a target
authentication design, security assessment, or approval to replace PHP sessions
with JWT. `Legacy/share-online/` remains read-only.

The findings below are summarized from the reviewed
[Foundation research](./research.md) and
[legacy security overview](../legacy-discovery/security-overview.md). The
per-project discovery records remain the detailed evidence source.

## Confirmed source behavior

| Area | Evidence and observed behavior | Status |
|---|---|---|
| Tool launch | `Legacy/share-online/modules/class.index.php::AccessTool()` checks POST/CSRF, origin, and user/site access; creates a random token; stores a site/passcode/time payload in the active PHP session; and redirects with `access_token`. | Confirmed |
| Consumer validation | `Legacy/share-online/online-tools-trp/singleLogin_check_login.php` validates the token, site passcode, and approximately 60-second window, then consumes the stored token transactionally. Other consumers are not identical. | Confirmed for inspected TRP consumer; other consumer-specific behavior remains to be reviewed |
| Passwords and account state | `Legacy/share-online/modules/class.login.php` handles local password verification, enabled/lockout checks, MFA, and throttling. `Legacy/share-online/application.functions.php::app_password_verify()` accepts modern and legacy MD5 hashes; `app_password_needs_rehash()` identifies legacy hashes for upgrade after successful login. This describes existing behavior only. | Confirmed |
| Telus callback | `Legacy/share-online/sso/login.php` starts an authorization-code request; `Legacy/share-online/sso/callback.php` exchanges the code and stores upstream token/session data. The inspected `SSO::initiateAuthFlow()` request construction does not send `state`. | Confirmed in inspected source |
| Upstream token handling | `SSO::getAccessTokenPayload()` decodes token payload data without verifying its signature or claims; `AuthWrapper::setSSOSession()` trusts decoded email/expiry. This is a legacy risk, not acceptable target behavior. | Confirmed |
| Session behavior | Single Login uses a PHP session store with a database-backed session implementation and fingerprint fallback, described in discovery as a response to load-balancer session loss. | Confirmed by discovery evidence; full timeout/logout/revocation parity remains incomplete |

## Discrepancies and unknowns

- Existing SDD/TDD material describes a simplified handoff and omits source-observed
  OIDC, reCAPTCHA, rate limiting, MFA, and CSRF behavior. Source evidence takes
  precedence; the discrepancy is recorded in
  [Single Login research](../legacy-discovery/projects/001-single-login/research.md).
- The discovery endpoint summary lists `state`, but the inspected
  `SSO::initiateAuthFlow()` request construction does not include it. Reconcile
  this before specifying the target callback.
- The legacy `access_token` is a short-lived, one-time PHP-session handoff, not a
  JWT. Every consumer's validation, expiry, use, permissions, and failure behavior
  requires separate parity review.
- Physical database schema, identity ownership, all permission mappings, session
  timeout/logout behavior, and client non-production test access remain Unknown.
- This evidence does not approve JWT issuer/audience/expiry/signing/claims, refresh
  or revocation, password migration, MFA policy, callback validation, endpoint
  contracts, token transport/storage, or a cutover approach. These remain gated by
  D-02/D-03/D-04 in the Foundation plan.
