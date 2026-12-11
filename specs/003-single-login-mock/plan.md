# Implementation Plan: Single Login Mock Experience

**Branch**: `003-single-login-mock` | **Date**: 2026-11-27 | **Spec**:
[spec.md](spec.md)

**Input**: Feature specification from
`specs/003-single-login-mock/spec.md`

## Summary

Replace the Single Login microfrontend placeholder with a source-backed,
legacy-inspired local demo. Keep all login, CAPTCHA, MFA, SSO, identity, and tool
access outcomes inside a typed, in-memory mock provider. Preserve the anonymous
legacy header and page appearance, hide the Foundation's global tool menu on this
route, and show tool navigation only in the synthetic post-login list. No
authentication API or external service is introduced.

## Technical Context

**Language/Version**: TypeScript 7 and React 19, using the repository's Node 24
and npm 11 workspace.

**Primary Dependencies**: Existing React 19, single-spa 6, Vite 8, `@telus/ui`,
and the current frontend workspace. No new runtime or test dependency is planned.

**Storage**: In-memory mock state only; no browser storage, database, or API.

**Testing**: Existing Vitest 5, React Testing Library, user-event, and jsdom
through `src/Frontend` and `tests/Frontend.UnitTests`.

**Target Platform**: Modern browser using the existing local Vite shell at
`http://localhost:5173/single-login/`.

**Project Type**: Independently buildable React microfrontend in the existing
single-spa monorepo.

**Performance Goals**: No separate performance SLO for a local demonstration.
Pending mock outcomes must remain responsive and prevent duplicate submissions.

**Constraints**: No real login, identity provider, CAPTCHA provider, backend,
database, email, token, or session calls; no persistent mock identity; no edits
to `Legacy/share-online/`; preserve the registered local routes and existing
Foundation dependencies; keep authentication/API integration approval-gated.

**Scale/Scope**: One Single Login microfrontend, with login, mock CAPTCHA, MFA,
SSO, and a lightweight synthetic tool list.

## Constitution Check

- **SDD gate**: Specification and clarification are complete. This plan and its
  tasks still require human review and approval before implementation.
- **Boundaries**: Reuse the approved single-spa shell and the existing
  `/single-login/` registration. No new service, frontend runtime, or persistence
  boundary is introduced.
- **Identity and security**: All outcomes are synthetic and local. Do not use
  `@telus/auth-client` as production authentication or add a live adapter; its
  use requires the pending authentication decisions.
- **Legacy compatibility**: Treat legacy templates, styles, and assets as
  read-only evidence. Reuse the source artwork only as a copied app asset; do not
  edit legacy files. Record unknown rendered fonts and responsive breakpoints.
- **Automated quality**: Add focused component/interaction tests in the existing
  Vitest/RTL suite; run frontend tests and builds. No new tooling is needed.
- **Data and infrastructure**: No database, schema, backend, Docker, or
  infrastructure change is required.
- **Gate result**: Pass for design; implementation is blocked until this plan and
  its generated tasks are reviewed and approved.

## Project Structure

### Documentation (this feature)

```text
specs/003-single-login-mock/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── contracts/
│   └── local-demo.md
├── quickstart.md
└── tasks.md
```

### Source Code (repository root)

```text
src/Frontend/
├── apps/
│   ├── root-config/src/
│   │   ├── Shell.tsx
│   │   └── Shell.module.css
│   └── single-login/src/
│       ├── single-spa-entry.ts
│       ├── SingleLoginApp.tsx
│       ├── auth/
│       │   ├── demo-auth-provider.ts
│       │   └── demo-fixtures.ts
│       ├── components/
│       │   ├── LoginPage.tsx
│       │   ├── MfaPage.tsx
│       │   └── DemoHomePage.tsx
│       ├── assets/
│       │   └── DCC_Homepage_Feature_tile_1.webp
│       └── styles/
│           └── SingleLogin.module.css
└── ...
tests/Frontend.UnitTests/
├── SingleLogin.test.tsx
├── SingleLoginMfa.test.tsx
└── SingleLoginShell.test.tsx
```

**Structure Decision**: Keep all feature-specific behavior and styling within
`apps/single-login`; use the existing root shell and route registration. Adjust
the shell only as needed to retain its brand header while suppressing the global
tool menu and shell content width/padding on the anonymous Single Login route.
Other tool routes keep their current shell behavior. Place tests alongside the
existing root frontend test suite.

## Design Decisions

1. **Mock boundary**: A small asynchronous, typed provider interface supplies
   local login/CAPTCHA, MFA, SSO, and landing-data outcomes. The UI depends on
   that interface, while the sole implementation uses deterministic fixtures and
   makes no requests. Do not add a future API implementation in this feature.
2. **Synthetic fixture outcomes**: `demo.user` / `DemoOnly123` passes the local
   CAPTCHA fixture and advances to MFA; `captcha.fail` / `DemoOnly123` displays a
   simulated CAPTCHA failure; other valid form inputs display generic mock
   credential failure. MFA code `123456` succeeds, `000000` represents the
   deterministic expired-code outcome, and other six-digit values are invalid.
   Code expiry remains visible on the MFA view while the mock pre-authentication
   window is active; a resend resets code expiry but not that 10-minute window.
   The flow allows five verification attempts and three resends separated by a
   30-second cooldown.
3. **SSO outcome**: Clicking TELUS SSO succeeds by default in development. The
   local-only `?mockSso=failure` override selects the deterministic failure;
   another non-empty override displays a safe demo error. Gate the override to
   development mode and never redirect to an identity provider.
4. **Legacy UI isolation**: Use app-local CSS Modules and imported local assets.
   Keep legacy-specific styling out of root global CSS. Retain the shell brand
   but hide its global tool navigation on `/single-login/`, which is absent from
   the legacy anonymous login page.
5. **Tool list**: Use the existing approved local route registry for link targets
   and a clearly synthetic fixture for access status. Only entries marked
   accessible by that fixture navigate; no token or credential is passed.
6. **Testability**: Use user-event for forms and navigation, and fake timers for
   cooldown/expiry edges. Assert that the feature does not call `fetch`,
   `XMLHttpRequest`, or browser storage.

## Constitution Check (Post-Design)

- Existing React/single-spa architecture and testing tools are reused.
- The design contains no production authentication, API contract, database, or
  infrastructure decision.
- Source-backed UI changes remain traceable to the approved feature spec.
- No constitution exception or complexity justification is required.

## Approval Gate

No application code should change until the feature specification, this plan,
and the generated task list have been reviewed and explicitly approved. Changes
to the shared shell are limited to the route-specific legacy-parity behavior
described above.

