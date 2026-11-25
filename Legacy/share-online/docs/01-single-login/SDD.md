# Spec-Driven Development (SDD) — Single Login

## Document control

| Field | Value |
|-------|-------|
| **Title** | Single Login — Spec-Driven Development Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-single-login\online-tools-single-login\` |
| **Audience** | Product, engineering, security, rewrite teams |
| **Stack stance** | Language/stack agnostic — behavioral specification only |

---

## 1. Purpose & business context

**Single Login (SL)** is the central authentication and tool-launch portal for the TELUS Online Tools suite (RMS, TRPMS, TRP, Project Charter, Chamber, Inventory, Issue Tracker, Postlaunch, Testline Inventory, As-Built, and related tools).

Users authenticate once (password + MFA, or corporate OAuth SSO), see the tools they are entitled to use, and launch a selected tool via a short-lived **`access_token`** handoff. SL also administers the online-tools registry, user groups, cross-tool account linking, and related security controls.

Business value: one identity surface for Wireless Device Realization / WTDC tooling; consistent access control; reduced password sprawl across sibling apps.

---

## 2. Scope

### In scope

- User authentication (password, MFA, corporate SSO)
- Session lifecycle (idle timeout, logout, disabled-user kick)
- Home tool catalog and **Enter** launch via `access_token`
- Auto- and admin-assisted linking of SL users to remote tool accounts (by email + preference match)
- Admin: users, groups, online-tools registry, configuration toggles, cross-tool session visibility
- Self-service password change (non-SSO)
- Email delivery for MFA codes and operational messages
- Rate limiting, reCAPTCHA (optional), audit of security-relevant events

### Out of scope

- Domain features of individual Online Tools (requirements, charters, test execution, etc.)
- Permanent password recovery / forgot-password flows (removed from current product)
- LDAP as a primary IdP (not present in current behavior)
- Native mobile clients

---

## 3. Actors & personas

| Actor | Description |
|-------|-------------|
| **End user (General)** | Authenticates and launches linked tools |
| **SSO user** | Corporate IdP user (`@telus.com` preferred); skips MFA/password UX |
| **Administrator** | `admin_access` via user or group; manages users/groups/sites |
| **Super administrator** | Highest privilege group (conceptually group id 1); alone may elevate admin flags |
| **System / mail worker** | Processes queued mail |
| **Remote Online Tool** | Consumer of `access_token` handoff; validates against SL session store |
| **Corporate IdP** | OAuth/OIDC provider for SSO |
| **reCAPTCHA provider** | Optional bot protection |

---

## 4. Glossary

| Term | Definition |
|------|------------|
| **Online Tool / Site** | Registered application in the tools registry (`info_sites` conceptually) with login URL and shared passcode |
| **access_token** | One-time, short-lived opaque token used to launch a remote tool |
| **Site passcode** | Shared secret between SL and a registered tool; included in launch payload |
| **User reference / link** | Mapping from SL user + site → remote tool local user id |
| **tools_access** | Group preference listing which site ids a group may see/launch |
| **preference_match** | Rule JSON on a site that remote group/user prefs must satisfy before auto-link |
| **MFA** | Email one-time code secondary factor for password login |
| **App session** | Application-tracked session record used for MFA pre-auth and tool launch payload |
| **PHP/web session** | HTTP session store (conceptually DB-backed for LB affinity) |

---

## 5. Functional requirements

### Authentication & session

| ID | Priority | Requirement |
|----|----------|-------------|
| FR-001 | Must | Support username/password login with honeypot, optional reCAPTCHA, and rate limiting |
| FR-002 | Must | Lock account after repeated failed password attempts (configurable policy; current: 5 failures → 60 min lock) |
| FR-003 | Must | Require MFA email code for password login unless user is MFA-exempt |
| FR-004 | Must | MFA codes expire (current: 10 minutes); limit attempts and resends |
| FR-005 | Must | Support corporate OAuth/OIDC SSO (openid email profile); complete login by email |
| FR-006 | Must | Prefer SSO for `@telus.com` emails; allow password login for those emails only if allowlisted |
| FR-007 | Must | Auto-provision SL account from SSO when matching account rules allow (default general-user group) |
| FR-008 | Must | Enforce idle session timeout from configuration |
| FR-009 | Must | Support secure logout (CSRF-protected) |
| FR-010 | Must | Kick disabled users on subsequent requests |
| FR-011 | Must | Regenerate session identity after successful authentication |
| FR-012 | Should | Refresh SSO tokens while SSO session is active |

### Tool launch & linking

| ID | Priority | Requirement |
|----|----------|-------------|
| FR-020 | Must | Show home list of tools the user may access |
| FR-021 | Must | Launch tool via POST with CSRF; issue `access_token` and redirect to tool `login_url?access_token=…` |
| FR-022 | Must | Persist launch payload on the user’s app session: `{site_id, access_token, passcode, time_created}` |
| FR-023 | Must | Require active user↔site link before launch |
| FR-024 | Must | Enforce group `tools_access` when configured (non-empty list) |
| FR-025 | Must | Auto-link remote accounts by email when site preference_match succeeds |
| FR-026 | Must | Unlink when remote account is missing, disabled, or preference_match fails |
| FR-027 | Must | Support admin manual link/unlink of tool accounts |
| FR-028 | Should | Expose legacy validation API for remotes: validate site passcode + session and clear launch payload |
| FR-029 | Should | Accept remote activity heartbeats to update SL session last activity |

### Administration & account

| ID | Priority | Requirement |
|----|----------|-------------|
| FR-040 | Must | Admin CRUD for users (create, edit, enable/disable, unlock) |
| FR-041 | Must | Admin CRUD for user groups including `tools_access` |
| FR-042 | Must | Admin CRUD for online tools registry (name, login_url, passcode, preference_match, enabled) |
| FR-043 | Must | Restrict elevating `admin_access` to super admins |
| FR-044 | Must | Self-service password change with password policy (complexity, history, dictionary) |
| FR-045 | Must | Force password change when policy flag requires it (non-SSO) |
| FR-046 | Should | Show cross-tool live sessions for a user (admin) |
| FR-047 | Could | Toggle reCAPTCHA and other runtime config from System UI |
| FR-048 | Must | Queue and send transactional email (MFA, etc.) |

---

## 6. Non-functional requirements

| ID | Category | Requirement |
|----|----------|-------------|
| NFR-001 | Security | All mutating actions CSRF-protected; SameSite/HttpOnly/Secure session cookies |
| NFR-002 | Security | Launch redirect only to HTTPS absolute URLs without credentials; origin/referer checks |
| NFR-003 | Security | Store passwords with modern one-way hashing; upgrade legacy hashes on verify |
| NFR-004 | Security | Security headers: CSP (nonces where applicable), HSTS, frame denial, etc. |
| NFR-005 | Security | Session fingerprint (e.g. User-Agent hash) to reduce hijack risk |
| NFR-006 | Security | Launch tokens: cryptographically random, single-use at consumer, short TTL (consumer enforces ~60s) |
| NFR-007 | Performance | Support multi-instance web tier via shared session store |
| NFR-008 | Availability | Health probe endpoint that does not require session/DB when possible |
| NFR-009 | Audit | Record security-relevant admin and auth events |
| NFR-010 | Availability | Configurable maintenance mode |
| NFR-011 | A11y | Login and MFA forms usable with keyboard; labels associated with controls |
| NFR-012 | Ops | Configurable session TTL and idle timeout |

---

## 7. User journeys / use cases

### UC-001 — Password login with MFA

- **Preconditions:** User has enabled SL account; not locked; not forced to SSO-only.
- **Steps:**
  1. User opens login; optionally completes reCAPTCHA.
  2. Submits username/password (honeypot empty).
  3. System validates credentials and rate limits.
  4. System creates MFA pre-auth session token; emails 6-digit code.
  5. User enters code; system verifies token age, session binding, attempt limits.
  6. System creates authenticated session; redirects to home.
- **Postconditions:** Authenticated session; MFA fields cleared.

### UC-002 — SSO login

- **Preconditions:** Corporate IdP configured; user authorized at IdP.
- **Steps:** User starts SSO → IdP consent → callback with auth code → SL exchanges tokens → finds or provisions user by email → authenticated session → home.
- **Postconditions:** `IS_SSO` session; Profile password UI hidden.

### UC-003 — Launch Online Tool (`access_token` protocol)

- **Preconditions:** User authenticated; linked to site; group allows site (if `tools_access` set); site enabled with valid HTTPS login URL.
- **Steps:**
  1. User clicks **Enter** on a tool (POST `access_tool` + CSRF + `site_id`).
  2. SL validates CSRF, origin/referer, session, group access, and user reference.
  3. SL generates 32-hex token; writes JSON launch payload to app session `access_tokens`.
  4. SL redirects browser to `{login_url}?access_token={token}` (Cache-Control: no-store).
  5. Remote tool validates payload (see BR / INT), clears token, creates local session.
- **Postconditions:** User is authenticated in remote tool; SL launch payload cleared (by consumer).
- **Failures:** Remote redirects back with `message_code` ∈ {`token_expired`, `key_error`, `disabled`, `not_found`, `timeout`, `session_not_found`, `logout`}.

### UC-004 — Admin registers a tool and links a user

- **Preconditions:** Admin authenticated.
- **Steps:** Create/edit site registry entry → ensure remote user exists → link SL user to remote user id for that site → user sees tool on home.
- **Postconditions:** `users_references` link active.

### UC-005 — Auto-link on home scan

- **Preconditions:** User authenticated; remote user exists with matching email and preference_match.
- **Steps:** Home load scans enabled sites; creates missing links; removes invalid links; shows Enter vs No Access.
- **Postconditions:** Links refreshed to match remote state.

### UC-006 — Logout / timeout

- **Preconditions:** Authenticated session.
- **Steps:** User logs out or idle exceeds timeout → session destroyed → login (or message on home).
- **Postconditions:** No valid SL session.

---

## 8. Business rules

| ID | Rule |
|----|------|
| BR-001 | `@telus.com` accounts use SSO unless email is in password-login allowlist |
| BR-002 | MFA required for password login unless MFA-exempt allowlist |
| BR-003 | MFA window 10 minutes; max 5 bad codes → logout; resend cooldown/limit |
| BR-004 | 5 failed password attempts → lock ~60 minutes; tarpit on failure |
| BR-005 | IP+username rate limit window (e.g. 300s / 10 attempts / cooldown) |
| BR-006 | Empty group `tools_access` → show tools with active links; non-empty → intersection with list |
| BR-007 | Launch requires both permission and active remote link |
| BR-008 | Launch URL must be absolute HTTPS without embedded credentials |
| BR-009 | Launch token is opaque random; payload includes site passcode for consumer verification |
| BR-010 | SL stores `time_created` but consumers enforce freshness (typically 60 seconds) and single-use clear |
| BR-011 | Only super admins may change `admin_access` on users/groups |
| BR-012 | New SSO-provisioned users join default general-user group without admin |
| BR-013 | SSO users skip forced password change and Profile password UI |
| BR-014 | Password policy: modern hash; history; dictionary ban; complexity (e.g. 3 of 4 character classes) |
| BR-015 | Disabled user cannot keep an active session |
| BR-016 | preference_match must pass before auto-link |

---

## 9. Data requirements (logical)

### User
- id, username, passwordHash, groupId, firstName, lastName, email, phone  
- enabled, failedAttempts, lockedUntil, adminAccess, role, preferences (JSON)  
- mustChangePassword, lastPasswordChange, lastActivity  
- mfaCode, mfaExpiry, recaptchaExpiry  

### Group
- id, name, description, adminAccess, preferences (JSON; includes `tools_access`)

### AppSession
- sessionId, userId, username, lastActivity, module, ipAddress, target, fingerprint  
- accessTokens (either MFA opaque token **or** launch JSON payload)

### WebSessionStore
- sessionId, sessionData, lastActivity (for multi-instance affinity)

### OnlineTool (Site)
- siteId, name, loginUrl, passcode, preferenceMatch (JSON), enabled, dbLogicalName (optional)

### UserSiteLink
- refType (`SITE`), userId (SL), relatedId (siteId), linkId (remote user id)

### ConfigurationEntry
- name, value, description, type

### LoginRateLimit
- throttleKey, windowStart, attemptCount, cooldownUntil

### MailMessage
- recipients, subject, body, status (queued/sent/failed), timestamps

### PasswordHistory / Dictionary
- supporting entities for password policy

### AuditEvent
- actor, action, target, timestamp, details

### ModuleRegistry
- public/admin modules for routing and menus

---

## 10. External integrations

| ID | Integration | Direction | Notes |
|----|-------------|-----------|-------|
| INT-001 | Corporate OAuth/OIDC IdP | Outbound | Auth code + refresh |
| INT-002 | reCAPTCHA v3 | Outbound | Optional; score threshold |
| INT-003 | SMTP / mail worker | Outbound | Queue then send |
| INT-004 | Sibling tool databases / APIs | Outbound | Account discovery, link validation, cross-tool sessions |
| INT-005 | Remote Online Tools (HTTP) | Bidirectional | Launch redirect; message_code return; optional login_validation API |

---

## 11. Permissions / authorization matrix

| Capability | End user | Admin | Super admin |
|------------|----------|-------|-------------|
| Login / MFA / SSO | ✓ | ✓ | ✓ |
| View allowed tools / launch | ✓ (scoped) | ✓ | ✓ |
| Change own password (non-SSO) | ✓ | ✓ | ✓ |
| Manage users | — | ✓ | ✓ |
| Elevate admin_access | — | — | ✓ |
| Manage groups / tools_access | — | ✓ | ✓ |
| Manage online tools registry | — | ✓ | ✓ |
| View cross-tool sessions | — | ✓ | ✓ |
| Toggle system config | — | ✓ | ✓ |

**Launch authorization:** group `tools_access` (if set) **AND** UserSiteLink for site **AND** site enabled.

---

## 12. Acceptance criteria mapping to FRs

| FR | Acceptance criteria (summary) |
|----|-------------------------------|
| FR-001–004 | Password login blocked when honeypot filled, rate-limited, or MFA invalid/expired |
| FR-005–007 | SSO user lands on home; unknown email provisions general user when rules allow |
| FR-006 | Non-allowlisted `@telus.com` cannot password-login |
| FR-020–024 | Unauthorized site shows No Access; authorized Enter opens tool with token |
| FR-021–022 | After launch, session store contains JSON payload then consumer clears it |
| FR-025–026 | Home scan creates/removes links consistent with remote account state |
| FR-040–043 | Non-super-admin cannot grant admin_access |
| FR-044–045 | Weak/reused passwords rejected; forced change blocks home until complete |
| NFR-006 | Replay of same `access_token` after consume fails with token/session error |

---

## 13. Assumptions & open questions

### Assumptions

- Sibling tools implement the consumer side of the `access_token` protocol (60s TTL, single-use clear, passcode check, users_references resolution).
- Shared or reachable data stores allow SL to discover remote users by email for linking.
- Corporate IdP remains source of truth for TELUS employees.

### Open questions

1. Should SL itself enforce launch-token TTL, or remain consumer-enforced only?
2. Should launch stop relying on shared session cookie (`PHPSESSID`) and move to pure token + back-channel exchange?
3. Is restoring self-service password recovery required for rewrite?
4. Should OAuth `state` CSRF be mandatory in the SSO redesign (changelog mentions it; verify IdP flow)?
5. Target model for cross-DB linking vs. API-based account federation?
