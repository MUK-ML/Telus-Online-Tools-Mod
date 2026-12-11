# Single Login Mock Quickstart

This starts the existing frontend workspace and opens the local-only Single Login
demo. It does not require the backend, a database, client credentials, or
external authentication/CAPTCHA services.

## Start the Frontend

From the repository root in PowerShell:

```powershell
Push-Location src\Frontend
npm ci
npm run dev
```

Open `http://localhost:5173/` in a browser to reach the login screen. The
`/single-login/` path remains a supported alias. Keep the dev server running
while testing.

## Try the Synthetic Journeys

| Journey | Input/action | Expected result |
|---|---|---|
| Local login success | Username `demo.user`, password `DemoOnly123`, then MFA code `123456` | Mock CAPTCHA/login success, MFA, then synthetic tool list |
| CAPTCHA failure | Username `captcha.fail`, password `DemoOnly123` | Local CAPTCHA failure; no MFA view |
| Credential failure | Any other valid username/password pair | Generic mock login failure |
| Invalid MFA | Any six-digit code except the success/expired fixtures | Invalid-code message; fifth failure restarts the mock flow |
| Expired MFA code | Code `000000` | Expired-code feedback stays on MFA; resend is available while the pre-authentication window is active |
| MFA resend | Select Resend code | Local cooldown; at most three resends, 30 seconds apart; a resend resets code expiry |
| Pre-authentication expiry | Advance the mock timer to 10 minutes after initial challenge | Challenge clears and the visitor returns to login; resends do not extend this window |
| SSO success | Select TELUS SSO on the default route | Synthetic success and tool list |
| SSO failure | Open `http://localhost:5173/single-login/?mockSso=failure`, then select TELUS SSO | Synthetic SSO failure; no external redirect |
| Reload reset | Reload after reaching the tool list | Return to sign-in; no mock identity persists |

The displayed fixture values are intentionally public synthetic examples. Never
use a real password or client account in this page.

## Validate

From `src\Frontend`:

```powershell
npm test
npm run build
```

The tests cover the user-visible flows, form constraints, shell navigation
visibility, MFA limits/timers, SSO outcomes, local tool routing, reload-reset
behavior, and absence of real network/authentication/CAPTCHA calls.

## Legacy parity notes

Compared with the read-only templates under
`Legacy/share-online/online-tools-single-login/online-tools-single-login/templates/bootstrap/`:

| Area | Status |
|---|---|
| Anonymous brand header without tool navigation | Verified against `template.header.php` / empty `template.navigation.php`; Foundation shell keeps brand and suppresses global tool links on `/single-login/`. |
| Login fields, Login + TELUS SSO actions, artwork, system message | Verified against `template.login.php`; artwork copied to the app asset folder (legacy source untouched). |
| Welcome / policy copy | Restored from `languages/en/lang.login.php` (`login_welcome_text`), using “Local Admin” for the `%s` admin placeholder. |
| MFA six-digit entry, Verify, resend copy | Verified against `template.mfa.php` and styles in `styles.css`. |
| Tool list columns and Enter / No Access | Verified against `template.index.php` with synthetic fixtures. |
| Colors `#521c78` / `#248700` | Verified from `custom.css` / `styles.css`. |
| Exact production font stack | Unresolved — no application-specific font declaration was found; the demo uses the system UI stack and records this as **Unknown**. |
| Production responsive breakpoints | Unresolved — narrow layouts remain usable; exact production breakpoints remain **Unknown**. |

