# Local Demo Contract

This is a browser-only interaction contract, not an HTTP API. The mock provider
must not use `fetch`, `XMLHttpRequest`, cookies, local storage, a backend, a
database, email, an identity provider, or a CAPTCHA provider.

## Route and Shell

- The local development route is `/single-login/`.
- The existing shell retains its brand header but does not show the global tool
  navigation or constrained content layout on this route.
- Before mock success, no tool links are shown.
- After mock success, the local tool list displays synthetic access status and
  links only accessible entries to approved local routes.

## Deterministic Login Fixtures

| Synthetic input | Outcome |
|---|---|
| Username `demo.user`, password `DemoOnly123` | CAPTCHA passes; mock login advances to MFA |
| Username `captcha.fail`, password `DemoOnly123` | Local CAPTCHA failure; do not advance to MFA |
| Any other valid username/password pair | Generic mock credential failure |

These are public demonstration values, not real credentials. They must not be
sent, logged, or persisted. Existing source-observed form constraints apply:
username 3-20 characters and password maximum 20 characters.

## Deterministic MFA Fixtures

| Input/action | Outcome |
|---|---|
| Six-digit code `123456` | Verify successfully and display mock landing view |
| Six-digit code `000000` | Display deterministic expired-code feedback on the MFA view |
| Any other six-digit code | Display invalid-code feedback; after five failed verification attempts, clear the mock challenge and return to login |
| Code expires after 10 minutes while pre-authentication is active | Keep the visitor on the MFA view, display expired-code feedback, and allow resend if the cooldown and limit permit |
| Allowed resend | Display local success, increment the resend count, and reset the code expiry to 10 minutes from resend time |
| Resend action | Allow at most three resends, at least 30 seconds apart; show a safe failure at the limit |
| Initial pre-authentication window reaches 10 minutes | Clear the mock challenge and return to login; resends do not extend this window |

No MFA email is sent. Tests use fake timers for cooldown and expiry behavior.

## TELUS SSO Fixtures

| URL/action | Outcome |
|---|---|
| Click TELUS SSO without an override | Mock success and synthetic landing view |
| Local development URL includes `?mockSso=failure` | Mock SSO failure on the login page |
| A non-empty unrecognized `mockSso` value | Safe demonstration error |

The override is honored only in development mode. No SSO URL is opened and no
identity provider is contacted.

## Accessibility and Errors

- Login and MFA forms are keyboard-operable and provide associated labels,
  visible focus, and text-based error/status feedback. Tests assert accessible
  names, labels, focus behavior, and error/status roles rather than relying only
  on color or keyboard completion.
- The six MFA positions expose their position in the accessible name and support
  sequential entry, backspace navigation, and complete-code paste.
- Invalid form values do not call the mock provider.
- Pending operations prevent duplicate submissions; failures show recoverable
  feedback and do not expose implementation details.

