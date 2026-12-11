# Data Model — Single Login Mock Experience

All records below are synthetic and exist only in the running browser application.
No model is written to browser storage or sent to a service. Reloading the page
discards the mock journey.

## Entities

### DemoLoginInput

| Field | Type | Constraints |
|---|---|---|
| username | string | Required; 3-20 characters, matching the legacy form bounds |
| password | string | Required; maximum 20 characters; cleared after submit |

The provider compares input only with synthetic fixtures. It does not retain the
password as mock identity or include it in a result.

### DemoCaptchaOutcome

| Field | Type | Constraints |
|---|---|---|
| status | `passed \| failed` | Deterministic local fixture outcome |
| message | string | Generic and safe for display |

The CAPTCHA outcome is not a token or a provider response. It never leaves the
mock provider.

### MockMfaChallenge

| Field | Type | Constraints |
|---|---|---|
| status | `pending \| codeExpired \| verified \| exhausted \| preAuthExpired` | In-memory lifecycle state |
| createdAt | number | Initial mock challenge timestamp |
| codeExpiresAt | number | Initially created time plus 600 seconds; reset by an allowed resend |
| preAuthExpiresAt | number | Created time plus 600 seconds; never extended by resend |
| failedAttempts | number | At most five verification attempts |
| resendCount | number | At most three resend outcomes |
| nextResendAt | number | At least 30 seconds after an allowed resend |

The synthetic code `123456` verifies successfully, `000000` selects the immediate
expired-code demonstration outcome, and other six-digit codes are invalid. Code
expiry leaves the visitor on the MFA view with expired feedback and a resend
action while the pre-authentication window remains active. An allowed resend
resets `codeExpiresAt` but not `preAuthExpiresAt`. When the pre-authentication
window expires, the mock challenge is cleared and the flow returns to login. No
code is delivered by email.

### MockIdentity

| Field | Type | Constraints |
|---|---|---|
| displayName | string | Synthetic display value only |
| toolEntries | `MockToolEntry[]` | Synthetic tool list for the landing view |

The identity is held only in application memory and is discarded on reload or
restart.

### MockToolEntry

| Field | Type | Constraints |
|---|---|---|
| name | string | Synthetic display name |
| route | string | Must match an approved local tool route |
| hasAccess | boolean | Synthetic fixture only; not an authorization decision |

Only entries with `hasAccess: true` render an enabled local navigation action.
Entries without access render a disabled No Access state.

### DemoFlowState

| Field | Type | Constraints |
|---|---|---|
| view | `login \| mfa \| home` | Determines the visible page |
| notice | optional string | User-facing message; no raw provider details |
| pending | boolean | Prevents duplicate submission while awaiting a mock result |

This state is volatile and must not contain a token, persistent session, or
production identity.

## Relationships and Lifecycle

- `DemoFlowState` begins at `login`.
- A successful synthetic login/CAPTCHA result creates `MockMfaChallenge` and
  advances to `mfa`.
- A verified challenge creates `MockIdentity` and advances to `home`.
- An invalid code increments `failedAttempts`; reaching five attempts clears the
  challenge and returns to `login` with safe feedback.
- Code expiry sets `status` to `codeExpired` and keeps the visitor on `mfa` with
  safe feedback; a permitted resend returns the challenge to `pending` and resets
  `codeExpiresAt`.
- Pre-authentication expiry sets `status` to `preAuthExpired`, clears the
  challenge, and returns to `login`.
- Mock SSO success creates the same synthetic `MockIdentity` without a real MFA
  challenge; mock SSO failure stays on `login`.
- `MockIdentity` owns its synthetic `MockToolEntry[]`.
- Reloading or restarting returns to `login` and discards all in-memory state.

