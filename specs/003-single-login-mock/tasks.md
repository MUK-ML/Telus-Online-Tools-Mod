# Tasks: Single Login Mock Experience

**Input**: Design documents from `specs/003-single-login-mock/`

**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`,
`contracts/local-demo.md`, and `quickstart.md`

**Tests**: Required by FR-012; write each story's tests before its implementation
and confirm they fail for the missing behavior.

**Organization**: Tasks are grouped by user story after the shared lifecycle and
provider contracts.

## Phase 1: Setup

**Purpose**: Reuse the existing workspace, app registration, and test tooling.

No setup changes or dependency additions are required. The `/single-login/`
route, app package, Vitest runner, and React Testing Library are already present.

## Phase 2: Foundational

**Purpose**: Establish the microfrontend lifecycle and typed mock boundary used
by all user stories.

- [x] T001 [P] Add failing mount/unmount lifecycle tests in `tests/Frontend.UnitTests/SingleLoginLifecycle.test.tsx` for mounting into `#tool-container`, rejecting a missing container, and cleaning up the React root.
- [x] T002 [P] Define typed provider operations and state/result shapes in `src/Frontend/apps/single-login/src/auth/demo-auth-provider.ts` and initialize the app entry in `src/Frontend/apps/single-login/src/SingleLoginApp.tsx`; map all constrained fields to [data-model.md](data-model.md): `DemoLoginInput.username`, `DemoLoginInput.password`, `DemoCaptchaOutcome.status`, `DemoCaptchaOutcome.message`, `MockMfaChallenge.status`, `MockMfaChallenge.createdAt`, `MockMfaChallenge.codeExpiresAt`, `MockMfaChallenge.preAuthExpiresAt`, `MockMfaChallenge.failedAttempts`, `MockMfaChallenge.resendCount`, `MockMfaChallenge.nextResendAt`, `MockIdentity.displayName`, `MockIdentity.toolEntries`, `MockToolEntry.name`, `MockToolEntry.route`, `MockToolEntry.hasAccess`, `DemoFlowState.view`, `DemoFlowState.notice`, and `DemoFlowState.pending`.
- [x] T003 Implement the feature-local React mount/unmount lifecycle in `src/Frontend/apps/single-login/src/single-spa-entry.ts` using the existing `#tool-container` contract; keep the lifecycle isolated from other microfrontends.

**Checkpoint**: The app mounts through the existing root shell and exposes a typed, replaceable mock-provider contract without implementing real authentication.

## Phase 3: User Story 1 - Demonstrate a Local Login (Priority: P1)

**Goal**: Reproduce the anonymous login page, validation, and synthetic CAPTCHA/login success and failure.

**Independent Test**: Open `/single-login/`; verify the legacy anonymous header and login content, submit the documented success and failure fixtures, and confirm invalid values are rejected without network calls.

### Tests for User Story 1

- [x] T004 [P] [US1] Add failing login interaction tests in `tests/Frontend.UnitTests/SingleLoginLogin.test.tsx` for username/password bounds, synthetic CAPTCHA pass/failure, generic credential failure, pending/duplicate-submit handling, accessible labels/names, visible focus, absence of prototype/mock-data notices, text-based error announcements, and no fetch/XHR/storage use; cite [data-model.md](data-model.md) for `DemoLoginInput.username` and `DemoLoginInput.password`.
- [x] T005 [P] [US1] Add failing route-shell tests in `tests/Frontend.UnitTests/SingleLoginShell.test.tsx` proving the global tool menu is hidden on `/single-login/`, the brand remains visible, and other tool routes keep their navigation.

### Implementation for User Story 1

- [x] T006 [P] [US1] Copy the permitted legacy feature artwork from `Legacy/share-online/online-tools-single-login/online-tools-single-login/templates/bootstrap/images/DCC_Homepage_Feature_tile_1.webp` to `src/Frontend/apps/single-login/src/assets/DCC_Homepage_Feature_tile_1.webp` without modifying the legacy source.
- [x] T007 [P] [US1] Implement deterministic local login and CAPTCHA outcomes in `src/Frontend/apps/single-login/src/auth/demo-auth-provider.ts` and `src/Frontend/apps/single-login/src/auth/demo-fixtures.ts`; conform to [data-model.md](data-model.md): `DemoLoginInput.username`, `DemoLoginInput.password`, and `DemoCaptchaOutcome.status`/`DemoCaptchaOutcome.message`.
- [x] T008 [P] [US1] Build the legacy-inspired login form and scoped styles in `src/Frontend/apps/single-login/src/components/LoginPage.tsx` and `src/Frontend/apps/single-login/src/components/LoginPage.module.css`; apply `DemoLoginInput.username` and `DemoLoginInput.password` rules from [data-model.md](data-model.md), use the copied artwork, and keep prototype implementation details out of the user-facing interface.
- [x] T009 [US1] Update `src/Frontend/apps/root-config/src/Shell.tsx` and `src/Frontend/apps/root-config/src/Shell.module.css` to retain the brand header but suppress global tool navigation and constrained shell layout on `/single-login/`; preserve current shell behavior on other routes.
- [x] T010 [US1] Connect the login page and provider to `src/Frontend/apps/single-login/src/SingleLoginApp.tsx`; represent pending/error state using `DemoFlowState.view`, `DemoFlowState.notice`, and `DemoFlowState.pending` from [data-model.md](data-model.md), clear the submitted password, and advance successful local login to the MFA view.

**Checkpoint**: Local login and its synthetic CAPTCHA outcomes work, the anonymous view matches the approved shell behavior, and no external request is made.

## Phase 4: User Story 2 - Complete Local Login with MFA (Priority: P1)

**Goal**: Complete local login with source-backed MFA limits and a synthetic access-status tool list.

**Independent Test**: Complete the successful local fixture, exercise valid/invalid/expired codes and resend limits, and verify successful MFA displays the synthetic landing list with only accessible local links.

### Tests for User Story 2

- [x] T011 [P] [US2] Add failing MFA and local-landing tests in `tests/Frontend.UnitTests/SingleLoginMfa.test.tsx` for six-digit entry, success/invalid/expired outcomes, five failed attempts, code-expiry feedback remaining on MFA, resend resetting only code expiry, 10-minute pre-authentication expiry returning to login, three resends, 30-second cooldown, access-status rendering, absence of prototype/mock-data notices, accessible names/labels/focus/text status, keyboard use, and no email/network calls; use [data-model.md](data-model.md) as the canonical source for `MockMfaChallenge` and `MockToolEntry` constraints.

### Implementation for User Story 2

- [x] T012 [P] [US2] Implement local MFA verification, separate code/pre-authentication expiry, attempt counting, and resend cooldown in `src/Frontend/apps/single-login/src/auth/demo-auth-provider.ts`; conform to [data-model.md](data-model.md): `MockMfaChallenge.status`, `MockMfaChallenge.createdAt`, `MockMfaChallenge.codeExpiresAt`, `MockMfaChallenge.preAuthExpiresAt`, `MockMfaChallenge.failedAttempts`, `MockMfaChallenge.resendCount`, and `MockMfaChallenge.nextResendAt`.
- [x] T013 [P] [US2] Build the accessible six-position MFA form and scoped styles in `src/Frontend/apps/single-login/src/components/MfaPage.tsx` and `src/Frontend/apps/single-login/src/components/MfaPage.module.css`; use the challenge state defined by [data-model.md](data-model.md) and support sequential entry, backspace, complete-code paste, accessible names, visible focus, text-based errors, and resend status.
- [x] T014 [P] [US2] Build the synthetic post-login tool list in `src/Frontend/apps/single-login/src/components/DemoHomePage.tsx` and `src/Frontend/apps/single-login/src/components/DemoHomePage.module.css`; conform to [data-model.md](data-model.md): `MockIdentity.displayName`, `MockIdentity.toolEntries`, `MockToolEntry.name`, `MockToolEntry.route`, and `MockToolEntry.hasAccess`.
- [x] T015 [US2] Connect MFA verification and local-login success to the landing view in `src/Frontend/apps/single-login/src/SingleLoginApp.tsx`; clear the challenge on failure/restart, keep identity in memory only, and navigate only for accessible entries registered in `src/Frontend/apps/root-config/src/applications.ts`.

**Checkpoint**: The local-login path reaches a synthetic tool list through MFA; expired, invalid, exhausted, resend, and cooldown states remain local-only.

## Phase 5: User Story 3 - Demonstrate TELUS SSO (Priority: P2)

**Goal**: Demonstrate local SSO success/failure and reuse the post-login synthetic tool list without showing MFA.

**Independent Test**: Click TELUS SSO with and without `?mockSso=failure`; verify success reaches the existing tool list directly, failure remains on login, unknown overrides show a safe error, and no identity-provider request or redirect occurs.

### Tests for User Story 3

- [x] T016 [P] [US3] Add failing SSO integration tests in `tests/Frontend.UnitTests/SingleLoginSso.test.tsx` for default success, the local failure override, invalid override, direct landing without MFA, approved local links/access status, reload reset, and no external requests or tokens.

### Implementation for User Story 3

- [x] T017 [US3] Implement deterministic SSO success/failure and synthetic identity/tool fixtures in `src/Frontend/apps/single-login/src/auth/demo-auth-provider.ts` and `src/Frontend/apps/single-login/src/auth/demo-fixtures.ts`; use `MockIdentity.displayName`, `MockIdentity.toolEntries`, and `MockToolEntry.name`/`MockToolEntry.route`/`MockToolEntry.hasAccess` from [data-model.md](data-model.md), and gate the URL override to development mode.
- [x] T018 [US3] Connect the TELUS SSO action and the existing landing view in `src/Frontend/apps/single-login/src/SingleLoginApp.tsx`; default to local success, apply the development-only failure override, reject unknown overrides safely, and bypass MFA only for the synthetic SSO success state.

**Checkpoint**: Both local and SSO journeys reach the same demo-only landing view; neither issues a token or contacts an identity provider.

## Phase 6: Polish and Cross-Cutting Validation

**Purpose**: Document how to run the feature, verify legacy parity, and run all affected frontend checks.

- [x] T019 [P] Update `README.md` to link to `specs/003-single-login-mock/quickstart.md` and identify `/single-login/` as a local development route with synthetic-only data.
- [x] T020 Compare the login, MFA, and landing views with the read-only legacy templates at desktop and narrow viewport widths; record verified differences and unresolved font/breakpoint evidence in `specs/003-single-login-mock/quickstart.md` without editing `Legacy/share-online/`.
- [x] T021 From `src/Frontend`, run `npm test` and `npm run build` as defined in `src/Frontend/package.json`; fix feature-related failures and report the exact validation results.

## Dependencies and Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No changes required; the approved workspace and app route already exist.
- **Foundational (Phase 2)**: Complete lifecycle tests, app lifecycle, and typed provider contract before story work.
- **User Story 1 (Phase 3)**: Depends on Phase 2; establishes login and CAPTCHA behavior.
- **User Story 2 (Phase 4)**: Depends on User Story 1; completes the local login journey and adds the tool list.
- **User Story 3 (Phase 5)**: Depends on User Story 2's landing view; adds the independent SSO entry path.
- **Polish (Phase 6)**: Depends on all three user stories.

### User Story Dependencies

- **US1 (P1)**: Depends only on the foundational lifecycle/provider contract.
- **US2 (P1)**: Depends on US1's login transition to MFA.
- **US3 (P2)**: Depends on US2's completed landing view so SSO can reuse it.

### Parallel Opportunities

- T001 and T002 can be authored in parallel because lifecycle tests and provider types are separate files.
- In US1, T004, T005, and T006 can run in parallel; after those tests exist, T007 and T008 can run in parallel, and T009 can proceed independently. T010 integrates their outputs.
- In US2, T012, T013, and T014 can run in parallel after T011; T015 integrates them.
- In US3, T016 is written first, then provider and app integration changes can proceed in separate files.
- T019 can run independently during the final validation phase.

## Parallel Example: User Story 1

```text
Task: T004 login and CAPTCHA interaction tests
Task: T005 route-shell parity tests
Task: T006 copy the permitted feature artwork
```

After these complete, provider behavior and the login view can be implemented in parallel; wire them into the app only after both are ready.

## Implementation Strategy

### MVP

Deliver User Stories 1 and 2 together: the legacy-inspired local login, synthetic
CAPTCHA outcome, complete MFA interaction, and post-login tool list. The local
login cannot be demonstrated end-to-end without MFA, so US1 alone is not a useful
standalone release. Implement User Story 3 next to add SSO using the same landing
view.

### Incremental Delivery

1. Complete lifecycle/provider groundwork.
2. Deliver local login and CAPTCHA outcomes; validate US1.
3. Add MFA and the synthetic tool list; validate the full local journey (MVP).
4. Add SSO outcomes and validate direct navigation to the same landing view.
5. Update run documentation, compare legacy appearance, then run tests and builds.

### Notes

- Tests are required by the feature specification and are written before their corresponding story implementation.
- `[P]` marks tasks that modify separate files and have no dependency on incomplete tasks.
- Do not add a real API adapter, authentication service, CAPTCHA integration, token, storage, or backend as part of this task list.

