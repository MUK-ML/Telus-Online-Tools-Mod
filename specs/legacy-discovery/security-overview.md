# Legacy Security Overview

This is a behavior inventory, not a security certification or penetration test.

## Source-confirmed behavior

- Single Login has password, MFA, SSO, throttling, and tool-launch code in
  `modules/class.login.php` and `modules/class.index.php`. The tool launch requires
  HTTPS, generates a random token, suppresses caching/referrers, and records the
  token in the shared session.
- The checked consumer handlers validate the token against a site passcode and
  creation time, then clear the stored token. Implementations are not identical; the
  per-project files document the source differences.
- RMS and TRPMS editor pages create CSRF tokens. Post Launch issue save requires POST
  and validates a CSRF token. Issue Tracker checks project membership during issue
  access. Testline Inventory's administrative system module checks administrative
  access before dispatching mutations.
- The SDD/TDD pack describes group/module permissions, user preferences, local
  sessions, admin/public surfaces, and project-scoped Issue Tracker permissions.

## Design constraints

The charter requires a future JWT foundation but also requires investigation and
approval of issuer, audience, expiry, algorithm/key handling, claims, role mapping,
refresh behavior, and identity/password ownership. Existing PHP session behavior
must be documented first. JWT is not permission to replace the current one-time
handoff without a reviewed migration plan.

No secrets, production configuration values, or database credentials are included in
this report. A complete authz matrix, session/logout parity analysis, and threat model
remain architecture inputs.
