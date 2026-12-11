# Research — Single Login Mock Experience

Research was limited to the approved frontend foundation, existing Single Login
discovery artifacts, and read-only legacy source. No external authentication or
CAPTCHA provider was contacted, and no new technology was evaluated because the
project already has an approved React/single-spa/Vitest architecture.

## Decisions

### D1. Use the existing Single Login microfrontend and route

- **Decision**: Implement within `src/Frontend/apps/single-login` and retain the
  existing `/single-login/` route and root-config registration.
- **Rationale**: The app is already independently buildable and registered by the
  approved single-spa shell; its current entry is only a placeholder.
- **Alternatives considered**: Add another app or route; rejected because it
  duplicates the existing feature boundary.
- **Evidence**: `apps/single-login/src/single-spa-entry.ts`,
  `apps/root-config/src/applications.ts`, and
  `apps/single-login/package.json`.

### D2. Isolate synthetic behavior behind an in-memory provider

- **Decision**: Use a typed asynchronous provider interface whose implementation
  returns deterministic fixtures; do not add a live API adapter.
- **Rationale**: This separates screen behavior from data outcomes and permits a
  later, explicitly approved adapter without coupling UI components to transport.
  Async methods let the UI represent pending/error states consistently.
- **Alternatives considered**: Put fixture decisions directly in components;
  rejected because it would make future replacement and outcome tests harder.
  Reuse `@telus/auth-client`; rejected because it does not implement the mock
  login/MFA/SSO journey and real authentication decisions remain approval-gated.
- **Evidence**: Feature requirements FR-003..FR-009 and the constitution's
  identity approval gates.

### D3. Reuse existing frontend test tooling

- **Decision**: Add focused Vitest/React Testing Library tests to
  `tests/Frontend.UnitTests`.
- **Rationale**: The root test runner already targets this directory and provides
  jsdom, `user-event`, and matcher setup. Tests can cover forms, states,
  accessibility, route navigation, and absence of external calls without adding
  dependencies.
- **Alternatives considered**: Add another runner or E2E framework; rejected
  because it is unnecessary for this local behavior and would expand Foundation
  scope.
- **Evidence**: `src/Frontend/vitest.config.ts`,
  `src/Frontend/package.json`, and
  `tests/Frontend.UnitTests/NavigationAndForms.test.tsx`.

### D4. Preserve source-backed behavior while treating security controls as mock states

- **Decision**: Model the legacy MFA time/attempt/resend limits locally, and
  simulate optional reCAPTCHA outcomes without contacting Google. Keep every
  response a demonstration outcome rather than a security control.
- **Rationale**: This retains the observable flow and deterministic edge cases
  without creating real sessions, sending email, or making external requests.
- **Alternatives considered**: Call the production CAPTCHA or identity service;
  prohibited by the approved mock-only scope.
- **Evidence**: In the read-only legacy
  `modules/class.login.php`, `ProcessMFA()` sets a 10-minute session expiry and
  five-attempt limit. Code expiry returns to the MFA view with an expired
  message. `ResendMFACode()` enforces a 10-minute pre-authentication window,
  three resends, and a 30-second cooldown; its call to `sendMFACode()` resets
  the code's 10-minute expiry. `template.mfa.php` exposes six one-character
  inputs, the expired-code message, and resend UI.
  `template.login.php` conditionally loads reCAPTCHA v3 only when enabled.

### D5. Match anonymous shell and dashboard ownership

- **Decision**: Preserve the shared shell brand but suppress its global tool
  navigation on the Single Login route. Render the source-backed tool/access list
  only after mock success.
- **Rationale**: The legacy anonymous page renders a brand header, while
  `template.navigation.php` is empty. The legacy dashboard then renders tool
  names, access status, and Enter/No Access actions. The Foundation shell
  currently exposes all app links on every route.
- **Alternatives considered**: Keep the global menu on the login route; rejected
  because it is not present in the legacy anonymous page and exposes tool
  navigation before the mock flow completes.
- **Evidence**: Legacy `template.header.php`, `template.navigation.php`,
  `template.index.php`, and Foundation `apps/root-config/src/Shell.tsx`.

### D6. Keep UI styling and assets feature-local

- **Decision**: Use scoped CSS Modules and the existing page artwork as an app
  asset where permitted; do not edit legacy source or root global styles for
  login-specific appearance.
- **Rationale**: This preserves TELUS brand colors and avoids cross-MFE style
  leakage. The inspected page uses Bootstrap styling, TELUS purple `#521c78`,
  green action `#248700`, and the existing feature-tile image.
- **Alternatives considered**: Replace branding or apply feature styles
  globally; rejected by the legacy parity and CSS-isolation requirements.
- **Evidence**: `template.login.php`, `template.header.php`,
  `templates/bootstrap/css/custom.css`, and the referenced
  `DCC_Homepage_Feature_tile_1.webp`.

## Unresolved Evidence (Not Blocking the Mock Plan)

- **Unknown**: The rendered production font and any deployment-level font
  overrides; the reviewed custom stylesheet did not declare an app-specific font.
- **Unknown**: Exact production breakpoints and hostnames.
- **Constraint**: These unknowns must remain documented; do not invent brand or
  production behavior. Validate responsive layouts against the available source
  and record remaining parity gaps during implementation review.

