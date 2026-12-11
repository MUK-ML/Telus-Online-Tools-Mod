# Feature Specification: Single Login Mock Experience

**Feature Branch**: `003-single-login-mock`

**Created**: 2026-11-27

**Status**: Draft

**Input**: User request to run the frontend and create the legacy Single Login
experience with synthetic mock data that can later be replaced by approved API
calls. This prototype must not perform real authentication.

## Clarifications

### Session 2026-11-27

- Q: How should a visitor trigger the mock TELUS SSO failure while keeping the
  legacy sign-in layout unchanged? → A local-only URL flag selects mock failure;
  without the flag, the SSO action returns mock success.
- Q: Should the local mock bypass reCAPTCHA entirely, or simulate its pass/failure
  outcomes without contacting Google? → Simulate deterministic pass/failure
  locally using synthetic fixtures, with no external CAPTCHA requests.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Demonstrate a Local Login (Priority: P1)

A user opens the Single Login development page, sees the familiar sign-in
experience, and can demonstrate a successful or unsuccessful local-login journey
using synthetic data only.

**Why this priority**: The local sign-in page is the primary entry point and the
first experience needed to validate legacy visual and interaction parity.

**Independent Test**: Run the frontend locally, open `/single-login/`, exercise a
synthetic successful sign-in through its next step, then exercise an unsuccessful
sign-in. Confirm that both outcomes are repeatable and do not authenticate a real
person.

**Acceptance Scenarios**:

1. **Given** a visitor opens the development page, **When** the sign-in view
   renders, **Then** it presents the legacy anonymous header, username/password
   fields, Login and TELUS SSO actions, system-message area, welcome content, and
   original page artwork where permitted, without exposing tool navigation before
   mock sign-in.
2. **Given** the visitor enters the documented synthetic success username and
   password, **When** the form is submitted, **Then** the prototype displays the
   corresponding mock outcome and does not send the entered values to a service.
3. **Given** an unsuccessful synthetic scenario or invalid input, **When** the
   visitor submits it, **Then** a user-visible error is shown without exposing
   implementation details or retaining the input as authentication state.
4. **Given** a synthetic CAPTCHA-pass fixture or CAPTCHA-failure fixture,
   **When** the visitor submits the local-login form, **Then** the matching local
   outcome is shown without loading or contacting an external CAPTCHA service.

---

### User Story 2 - Complete Local Login with MFA (Priority: P1)

A visitor can follow the legacy-visible six-digit MFA step, including successful,
invalid, expired, and resend outcomes, then reach the synthetic tool list without
an email being sent.

**Why this priority**: MFA is part of the confirmed local-login journey and its
screen and messages must remain consistent with the legacy experience.

**Independent Test**: Complete the local-login flow, exercise MFA outcomes, and
verify that a successful code displays the access-status tool list without
prototype or mock-data notices.

**Acceptance Scenarios**:

1. **Given** a mock sign-in requires MFA, **When** the MFA view opens, **Then** it
   displays six code positions, a Verify action, and a resend action consistent
   with the legacy page.
2. **Given** a valid synthetic MFA outcome, **When** the visitor verifies it,
   **Then** the prototype proceeds to the landing view with tool access statuses
   and user-facing content consistent with the legacy interface.
3. **Given** an invalid or expired synthetic outcome, **When** it is verified,
   **Then** the prototype displays the matching legacy-style error and allows the
   appropriate retry or restart.
4. **Given** a resend is available, **When** the visitor requests one, **Then** a
   local mock success/failure and cooldown are shown; no email or external request
   is made.

---

### User Story 3 - Demonstrate TELUS SSO (Priority: P2)

A visitor can demonstrate the TELUS SSO entry point, bypass the local-login MFA
step as the legacy SSO journey does, and view the same synthetic tool list after
mock success.

**Why this priority**: The legacy sign-in page offers both local login and TELUS
SSO; the source-backed SSO flow skips MFA and successful sign-in leads to the
Single Login tool list.

**Independent Test**: Use the TELUS SSO action to demonstrate mock success and
failure outcomes, then verify that a successful local or SSO demo reaches a
landing view with synthetic tool entries and local development navigation only.

**Acceptance Scenarios**:

1. **Given** the visitor chooses TELUS SSO on the local development route,
   **When** the demo is run without an override, **Then** synthetic success is
   displayed; with `?mockSso=failure`, synthetic failure is displayed. Neither
   outcome contacts an identity provider or opens a real sign-in flow. Success
   proceeds directly to the tool list without showing MFA.
2. **Given** a mock sign-in succeeds, **When** the landing view renders, **Then**
   it uses synthetic profile/tool data, displays each tool's access status, and
   allows navigation only for synthetic-accessible entries at approved local
   tool routes; it does not issue or transport a login token.
3. **Given** the visitor restarts or reloads the prototype, **When** the page is
   opened again, **Then** the mock signed-in state is cleared and no real session
   is implied.

---

### Edge Cases

- Username or password is empty or outside the legacy form's documented length
  limits; show field-level feedback without submitting.
- An unknown or malformed demonstration scenario is requested; show a safe error
  and do not silently treat it as successful.
- The CAPTCHA-failure fixture is submitted; show a generic local error and do not
  proceed to MFA.
- The local SSO override has an unrecognized value; show a safe demonstration
  error rather than silently selecting an outcome.
- MFA input is incomplete, invalid, or expired; an expired code is shown on the
  MFA view and can be resent while the mock pre-authentication window remains
  active.
- The mock pre-authentication window expires 10 minutes after the initial
  challenge; a resend resets the code expiry but does not extend this window.
- MFA verification reaches the five-attempt limit, or resend is requested during
  the 30-second cooldown or after three resends.
- A mock operation fails or is delayed; show a recoverable state and prevent
  duplicate submissions.
- The browser reloads or the user restarts; discard the in-memory mock identity.
- The development route is opened on a narrow viewport or keyboard-only; preserve
  usable layout, focus visibility, and readable validation.
- A future API integration is proposed before the authentication/security
  decisions are approved; keep real calls disabled and treat the integration as
  out of scope for this feature.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The sign-in view MUST preserve the source-backed legacy structure
  and visual identity, including the anonymous header, username and password
  fields, Login and TELUS SSO actions, system-message area, welcome content, and
  original artwork where permitted. It MUST NOT expose tool navigation before
  mock sign-in.
- **FR-002**: The sign-in form MUST apply the source-observed username length
  bounds (3-20 characters) and password maximum length (20 characters), with
  visible feedback for invalid or missing values.
- **FR-003**: The visitor MUST be able to trigger deterministic success and failure
  demonstration outcomes using documented synthetic sign-in inputs. Only the
  synthetic fixtures MUST produce mock success; other inputs MUST produce mock
  failure feedback. The page MUST NOT add a scenario selector that changes the
  legacy sign-in layout.
- **FR-004**: The prototype MUST use synthetic fixtures only. It MUST NOT
  authenticate real credentials, send credentials to a backend or identity
  provider, access a database, contact an external CAPTCHA service, send email,
  create a real session, issue tokens, or persist mock identity across a reload.
- **FR-005**: The MFA view MUST reproduce the legacy six-digit code interaction
  and provide synthetic successful, invalid, and expired outcomes. A mock code
  MUST expire after 10 minutes. Code expiry MUST display feedback on the MFA
  view and allow resend while the mock pre-authentication window is active.
  Resending MUST reset the code expiry but MUST NOT extend the pre-authentication
  window, which expires 10 minutes after the initial challenge and returns the
  visitor to login. The visitor MUST have no more than five verification
  attempts and MUST be able to request at most three resends with a 30-second
  cooldown between requests. These are demonstration states, not security
  controls or delivery of a real challenge.
- **FR-006**: The TELUS SSO action MUST simulate success by default and failure
  when the local development route includes `?mockSso=failure`. A successful
  mock SSO flow MUST proceed directly to the tool list without an MFA step. An
  unrecognized non-empty override MUST show a safe demonstration error. The
  action MUST NOT navigate to or contact an identity provider.
- **FR-007**: A successful mock flow MUST display a lightweight landing view using
  synthetic profile and tool-list data, including each entry's access status.
  Only synthetic-accessible entries MUST be navigable, using approved local
  development routes without credentials or tokens.
- **FR-008**: Mock data behavior MUST be separate from the user-visible screen
  behavior so a future, explicitly approved API source can replace it without
  changing the approved sign-in, MFA, SSO, and landing interactions. The live API
  source and its contracts are not part of this feature.
- **FR-009**: The sign-in, MFA, and landing views MUST NOT display prototype,
  demonstration, mock-data, or placeholder disclaimers. User-facing labels and
  messages MUST follow the legacy experience; synthetic behavior MUST remain
  internal to the prototype and MUST NOT be presented as a change to the
  approved production authentication design.
- **FR-010**: The experience MUST preserve the source-backed layout and branding
  at supported viewport sizes, use original assets where permitted, and record
  unresolved font or responsive details rather than inventing them.
- **FR-011**: Forms, controls, messages, and navigation MUST be keyboard-operable,
  have meaningful accessible names and visible focus, and communicate errors
  without relying on color alone.
- **FR-012**: Automated frontend tests MUST cover each approved mock outcome,
  field validation, MFA interactions, SSO simulation, local navigation, reload
  reset, CAPTCHA pass/failure simulation, and the absence of real authentication
  or CAPTCHA-service calls.
- **FR-013**: When representing the legacy optional reCAPTCHA check, the
  prototype MUST simulate deterministic pass and failure outcomes using
  synthetic fixtures. A simulated CAPTCHA failure MUST show generic feedback and
  MUST NOT proceed to MFA.

### Key Entities

- **Synthetic User**: A non-real demo identity with display information used only
  by the mock experience.
- **Mock Scenario**: A deterministic local outcome for credential login, MFA, or
  TELUS SSO.
- **Mock Tool Entry**: A synthetic tool name, access indicator, and approved local
  route used on the mock landing view.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: All four demonstration paths—local success, local failure, MFA
  outcomes, and TELUS SSO outcomes—can be reproduced deterministically.
- **SC-002**: The prototype makes zero real authentication, identity-provider,
  backend, database, email, or CAPTCHA-service requests and stores zero real
  credentials or persistent mock sessions.
- **SC-003**: Reviewers can trace every reproduced sign-in/MFA/SSO visual element
  and interaction to legacy evidence, and any difference is recorded for approval.
- **SC-004**: A future approved API source can provide the same user-visible
  outcomes without changing the approved screen and navigation behavior.
- **SC-005**: A developer can start the frontend using the documented quickstart
  and open the Single Login development route without client credentials or
  database access.

## Assumptions

- The Foundation clarification approves local synthetic sign-in, MFA, and TELUS
  SSO journeys only. This feature does not implement real authentication.
- Scope includes the sign-in page, mock MFA step, mock SSO outcome, and a
  lightweight post-login tool-list view. User/group administration, account
  linking, profile/password management, mail delivery, persistent sessions, and
  production tool authorization remain out of scope.
- The approved development route is `/single-login/`; it does not establish a
  production URL.
- The local demonstration uses documented synthetic username, password, and MFA
  values. These values are test fixtures, not real credentials, and are never
  sent to or stored by an authentication service.
- **Confirmed**: The legacy sign-in form and its image/welcome content are in
  [template.login.php](../../Legacy/share-online/online-tools-single-login/online-tools-single-login/templates/bootstrap/template.login.php);
  the page header and navigation are in
  [template.header.php](../../Legacy/share-online/online-tools-single-login/online-tools-single-login/templates/bootstrap/template.header.php);
  MFA fields, verification, and resend interactions are in
  [template.mfa.php](../../Legacy/share-online/online-tools-single-login/online-tools-single-login/templates/bootstrap/template.mfa.php)
  and `modules/class.login.php`; the landing tool table is in
  [template.index.php](../../Legacy/share-online/online-tools-single-login/online-tools-single-login/templates/bootstrap/template.index.php).
  The anonymous header has no tool navigation (`template.navigation.php`), and
  the legacy SSO path skips MFA.
- **Confirmed**: The login template references
  `templates/bootstrap/images/DCC_Homepage_Feature_tile_1.webp`. The login theme
  uses TELUS purple (`#521c78`) and the green sign-in/MFA action (`#248700`) in
  `templates/bootstrap/css/custom.css` and `styles.css`. The header loads
  Bootstrap and Bootstrap Icons.
- **Inferred**: The framework's default font stack is used; no application-specific
  font declaration was found in the reviewed custom stylesheet. Confirm the
  rendered font during visual implementation.
- **Unknown**: Exact production hostnames, deployed responsive breakpoints, and
  any font overrides supplied outside the reviewed page styles.
- Any real API-backed behavior requires a separately approved contract and the
  pending Foundation security decisions D-02/D-03/D-04.
