# Technical Design Document (TDD) — Single Login

## Document control

| Field | Value |
|-------|-------|
| **Title** | Single Login — Technical Design Document |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Source codebase** | `D:\share-online\online-tools-single-login\online-tools-single-login\` |
| **Companion SDD** | `docs/01-single-login/SDD.md` |
| **Stack stance** | Language/stack agnostic logical design |

---

## 1. Goals & constraints for redesign

### Goals

- Preserve centralized AuthN for the Online Tools suite
- Preserve (or improve) the **tool launch handoff** contract so existing and new tools can onboard consistently
- Support multi-instance deployment with shared session state
- Keep admin registry, groups, and account linking behaviors
- Improve security posture (SSO state, token exchange, least privilege) without breaking consumer tools during migration

### Constraints

- Consumers today expect query param `access_token`, ~60s freshness, single-use clear of launch payload, and `users_references` mapping
- Failure UX relies on redirect back with `message_code`
- Password + MFA and SSO must both remain available during transition
- Cross-tool account linking currently depends on reachable tool user stores

---

## 2. System context diagram

```mermaid
flowchart LR
  User[User Browser]
  IdP[Corporate IdP OAuth/OIDC]
  SL[Single Login App]
  SLDB[(SL Data Store)]
  Mail[Mail Worker]
  Captcha[reCAPTCHA]
  ToolA[Online Tool A]
  ToolB[Online Tool B]
  ToolDB[(Tool Data Stores)]

  User -->|Login / MFA / Home| SL
  User -->|SSO| IdP
  IdP -->|Auth code callback| SL
  SL --> SLDB
  SL --> Captcha
  SL --> Mail
  User -->|access_token redirect| ToolA
  User -->|access_token redirect| ToolB
  ToolA -->|Validate launch / link user| SLDB
  ToolB -->|Validate launch / link user| SLDB
  SL -->|Discover/link accounts| ToolDB
  ToolA -->|Activity heartbeat optional| SL
```

---

## 3. Logical architecture

| Layer | Responsibility |
|-------|----------------|
| **Presentation** | Login, MFA, home tool grid, admin UIs, account |
| **Application / use-case** | Auth flows, AccessTool, linking, admin commands |
| **Domain** | User, Group, Site, Session, LaunchToken, Mail |
| **Integration** | IdP client, captcha, mail, tool-account adapters |
| **Infrastructure** | Web session store, app session repository, config, audit, rate limiter |

Front controller / router dispatches public modules (login, index, account) vs admin-gated modules (users, system).

---

## 4. Module / component catalog

| Component | Responsibility | Key interfaces |
|-----------|----------------|----------------|
| **LoginService** | Password login, MFA issue/verify, SSO completion | `login`, `verifyMfa`, `completeSso` |
| **SessionService** | Create/destroy/regenerate; idle checks; fingerprint | `createAuthenticatedSession`, `touch`, `logout` |
| **ToolCatalogService** | List visible tools; auto-link scan | `listToolsForUser` |
| **AccessToolService** | Issue launch token + redirect URL | `issueLaunch(siteId)` → `{redirectUrl}` |
| **LaunchTokenStore** | Persist/read/clear launch payload on session | `put`, `consume` |
| **AccountLinkService** | Find remote user; create/remove UserSiteLink | `autoLink`, `adminLink`, `unlink` |
| **UserAdminService** | CRUD users, unlock, generate passwords | commands |
| **GroupAdminService** | CRUD groups + tools_access | commands |
| **SiteRegistryService** | CRUD online tools | commands |
| **PasswordPolicyService** | Validate/change passwords | `validate`, `change` |
| **RateLimiter** | Login/MFA throttles | `check`, `hit` |
| **MailQueue** | Enqueue MFA and notices | `enqueue` |
| **ConfigService** | Runtime key/value config | `get` |
| **LegacyToolsApi** (optional during migration) | `login_validation`, activity update | HTTP |

---

## 5. AuthN / AuthZ design — `access_token` launch protocol

### 5.1 Authentication methods

1. **Password + MFA:** verify hash → issue MFA challenge bound to pre-auth session → verify code → authenticated session.  
2. **SSO:** OAuth authorization code → id/access token → email claim → find/provision user → authenticated session (no MFA).  
3. **Session continuation:** shared web session store + app session row; idle timeout from config.

### 5.2 Authorization for tool visibility and launch

```text
canSee(site) =
  site.enabled
  AND (group.tools_access empty ? hasLink(user, site) : siteId ∈ tools_access)
  // UX may still show "No Access" when allowed by group but unlinked

canLaunch(site) =
  canSee rules for launch
  AND hasLink(user, site)
  AND CSRF + origin checks pass
```

Admin UI gated by `user.adminAccess OR group.adminAccess`. Elevating admin flags: super-admin only.

### 5.3 Launch protocol (issuer — Single Login)

**Request:** authenticated POST `access_tool` with `site_id` + CSRF token (open new browsing context).

**Issuer algorithm:**

1. Validate CSRF; validate Origin/Referer (same-origin) or CSRF fallback if both missing.  
2. Validate session, userId, siteId.  
3. Enforce `tools_access` if non-empty.  
4. Require UserSiteLink for `(user, site)`.  
5. Load site `loginUrl` + `passcode`; normalize to absolute HTTPS; reject URLs with credentials.  
6. `access_token ← hex(random_bytes(16))` (32 hex chars).  
7. Persist on **current app session**:

```json
{
  "site_id": 123,
  "access_token": "<32-hex>",
  "passcode": "<site passcode>",
  "time_created": 1730000000
}
```

8. Redirect: `{loginUrl}?access_token={token}` (use `&` if query exists). Headers: `Cache-Control: no-store`, `Referrer-Policy: no-referrer`. Provide HTML/JS fallback if headers already sent.

**Note:** Issuer does not clear the payload; **consumer must single-use clear**. Issuer records `time_created` for consumer TTL checks.

### 5.4 Launch protocol (consumer — every non-SL Online Tool)

Canonical consumer behavior (RMS/TRPMS/TRP/Project Charter today):

1. Receive `access_token` query param; typically also present shared browser session id cookie used as SL `sessions.session_id` key (legacy coupling).  
2. Read SL app session row; parse `access_tokens` JSON.  
3. **Immediately clear** `access_tokens` (single-use).  
4. Accept only if:
   - `hash_equals(stored.access_token, request.access_token)`
   - `hash_equals(sitePasscode, stored.passcode)`
   - `stored.time_created + 60 > now` (≈60 second TTL)
5. Resolve `UserSiteLink` for `(slUserId, siteId)` → `linkId` = local user id.  
6. Load local user; require enabled/active.  
7. Create local authenticated session; optionally heartbeat SL `last_activity` with module name.  
8. On failure, redirect to SL home with `message_code` and optional `site_id`.

**TRP variant:** may locate session by token content if cookie absent (`access_tokens LIKE …`), with row lock before consume.

### 5.5 Legacy back-channel (optional)

`login_validation(site_id, passcode, session_id)` → if match, return success and clear `access_tokens`. Useful for tools that validate server-side without trusting the browser alone.

### 5.6 Redesign recommendation (compatible evolution)

Prefer a **back-channel token introspection** endpoint:

```text
POST /oauth-compatible/launch/consume
{ access_token, client_id, client_secret } → { local_subject hints, exp, site_id }
```

Keep query-param redirect as the browser hop; stop requiring shared session cookie over time. Migrate consumers behind a compatibility adapter.

---

## 6. Domain model

```mermaid
erDiagram
  USER ||--o{ USER_SITE_LINK : has
  GROUP ||--o{ USER : contains
  SITE ||--o{ USER_SITE_LINK : referenced
  USER ||--o{ APP_SESSION : owns
  USER ||--o{ PASSWORD_HISTORY : has
  APP_SESSION ||--o| LAUNCH_PAYLOAD : may_carry
  SITE {
    int siteId
    string name
    string loginUrl
    string passcode
    json preferenceMatch
    bool enabled
  }
  USER_SITE_LINK {
    string refType
    int userId
    int siteId
    int linkId
  }
  LAUNCH_PAYLOAD {
    int siteId
    string accessToken
    string passcode
    int timeCreated
  }
```

---

## 7. API / interface contracts (logical)

| Contract | Type | Input | Output |
|----------|------|-------|--------|
| `Auth.LoginPassword` | Command | username, password, captchaToken? | MFA_REQUIRED \| AUTHENTICATED \| FAIL |
| `Auth.VerifyMfa` | Command | code, preAuthToken | AUTHENTICATED \| FAIL |
| `Auth.BeginSso` / `CompleteSso` | Command | — / authCode | redirect / AUTHENTICATED |
| `Auth.Logout` | Command | csrf | cleared session |
| `Tools.List` | Query | userId | tools[{siteId,name,status: ENTER\|NO_ACCESS}] |
| `Tools.IssueLaunch` | Command | siteId, csrf | redirectUrl |
| `Admin.User*` | CRUD | … | … |
| `Admin.Group*` | CRUD | … | … |
| `Admin.Site*` | CRUD | … | … |
| `Tools.LoginValidation` | Query (legacy) | siteId, passcode, sessionId | ok + clear payload |
| `Tools.UpdateActivity` | Command | sessionId, module | ack |
| `Mail.Enqueue` | Command | message | id |

**Return message codes to SL UI:** `token_expired`, `key_error`, `disabled`, `not_found`, `timeout`, `session_not_found`, `logout`.

---

## 8. UI information architecture

```text
Login
 ├─ Password form (+ SSO button, honeypot, captcha)
 └─ MFA challenge
Home (tool list)
 └─ Enter / No Access per site
Account (password) — hidden for SSO
Admin
 ├─ Users (list, form, unlock, link tools, sessions)
 └─ System
     ├─ Online tools registry
     ├─ User groups
     └─ Config toggles (e.g. reCAPTCHA)
```

---

## 9. Integration design

| Integration | Design |
|-------------|--------|
| **SSO** | Authorization code + refresh; store SSO flags in session; validate/refresh on request |
| **Email** | Persist mail row; async worker sends; MFA depends on timely delivery |
| **Tool account adapters** | Per-site adapter: find user by email, read preference fields, list live sessions |
| **Captcha** | Verify server-side; bind short-lived success to user record if required |
| **Launch consumers** | Documented in §5; version the contract |

---

## 10. Cross-cutting

| Concern | Design |
|---------|--------|
| **Sessions** | Dual: HTTP session store (shared) + AppSession for MFA/launch/admin visibility |
| **Audit** | Record admin changes, lockouts, link changes |
| **Config** | DB-backed key/value with typed coercion |
| **Mail queue** | Status machine queued→sent/failed; retry policy |
| **CSRF** | Synchronizer token on all state-changing POSTs |
| **Rate limit** | Keyed by IP+username (and MFA resend keys) |

---

## 11. Security design

- Password hashing with upgrade path; password policy service  
- MFA bound to pre-auth session token + session id  
- Launch tokens: CSPRNG, HTTPS-only redirect, no-store, single-use consume, short TTL  
- Origin checks on launch; CSRF everywhere mutating  
- Session fixation: regenerate on auth  
- Fingerprint + optional IP consistency checks  
- Security headers (CSP, HSTS, X-Frame-Options)  
- Maintenance mode kill switch  
- Secrets (IdP client secret, DB, captcha) only via environment/secret manager  

---

## 12. Deployment & environments

```mermaid
flowchart TB
  LB[Load Balancer / Ingress]
  Web1[SL Web Instance]
  Web2[SL Web Instance]
  DB[(Primary Data Store)]
  MailW[Mail Worker]
  Secrets[Secret Manager]
  IdP[IdP]

  LB --> Web1
  LB --> Web2
  Web1 --> DB
  Web2 --> DB
  MailW --> DB
  Web1 --> Secrets
  Web1 --> IdP
```

Conceptual environments: local, non-prod, prod. Health probe should be cheap. Web instances must share session store.

---

## 13. Migration notes from current PHP implementation

**Preserve behaviorally:**

- Home tool list + Enter launch semantics and `message_code` contract  
- Launch JSON shape and 32-hex token  
- MFA email challenge parameters (length, TTL, attempt limits) roughly equivalent  
- Group `tools_access` and UserSiteLink model  
- SSO email matching / auto-provision to general users  
- Admin registry fields: login_url, passcode, preference_match  
- Rate limit / lockout / honeypot / optional captcha  
- Forced password change for non-SSO  

**Improve carefully:**

- Decouple shared session cookie between SL and tools  
- Add issuer-side TTL enforcement and introspection API  
- Enforce OAuth `state`  
- Replace direct cross-DB reads with adapters/APIs  
- Formalize audit event schema  

**Data to migrate:** users, groups, sites, links, config, password hashes (or force reset), mail templates/settings.

---

## 14. Suggested modern target stack options (optional)

| Area | Options |
|------|---------|
| App | Any server framework with strong session/CSRF support |
| IdP integration | Standard OIDC client library |
| Data | Relational store + redis/memory for rate limits/sessions |
| Mail | Queue (SQS/PubSub/Rabbit) + worker |
| Edge | TLS terminator, WAF, bot management |

Stack choice is non-normative; contracts in §5–§7 are normative for compatibility.
