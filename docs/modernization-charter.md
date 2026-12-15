# Share Online Modernization Charter

**Purpose:** Operating summary of the user-supplied modernization charter,
`D:\Share Online baseline informaton.docx`.

## Mission and source of truth

Modernize the ten PHP applications in `Legacy/share-online/` to Node.js /
TypeScript / NestJS and React + TypeScript while preserving approved
functionality, user workflows, existing MySQL compatibility, and TELUS visual
identity. Use the approved MySQL client for database access, Jest or approved
Node.js test tooling for backend tests, and appropriate frontend tests.

The legacy implementation is the primary source for current behavior. Do not invent
business rules, API contracts, permissions, data relationships, or UI behavior.
Keep `Legacy/share-online/` read-only unless a human explicitly approves a specific
change.

## Required phase order

1. **Discovery:** inspect all ten applications, individually and as a suite. Record
   business workflows/rules, data access, APIs/integrations, authentication and
   authorization, UI/UX and assets, shared code, jobs, dependencies, and risks.
   Deliver findings under `specs/legacy-discovery/` for human review.
2. **Architecture:** after discovery review, define and approve the monorepo,
   backend boundaries, React microfrontend integration, shared components,
   authentication, deployment, Docker, testing, and migration approach.
3. **Foundation:** only after architecture approval, specify, plan, implement, test,
   and obtain approval for the backend and frontend foundations.
4. **Modernization:** modernize one business application at a time using its
   reviewed Spec Kit specification, plan, tasks, parity tests, and approval.

Do not begin Foundation implementation before discovery is reviewed and target
architecture is approved. Do not create a microservice per legacy application by
default. Do not assume Module Federation, single-spa, or any other frontend runtime.

## Discovery evidence

Every important finding must record the application, source path, relevant function
or component, related database tables if known, related UI/workflow, observed
behavior, and confidence: **Confirmed**, **Inferred**, or **Unknown**. Mark missing
information as an open question. Existing SDD/TDD documents are useful indexes, but
source evidence takes precedence.

## Data, security, and compatibility constraints

- Reuse the existing MySQL database. During discovery, do not connect to production,
  change data/schema, add migrations, or introduce another database or persistence
  service.
- Any database change, new infrastructure, authentication/authorization design,
  changed business rule, breaking API, material UI change, major dependency, or
  removed feature requires explicit human approval.
- Investigate every Single Login consumer before replacing its PHP session and
  `access_token` handoff with JWT. Obtain approval for issuer, audience, signing-key
  management, claims, expiry, roles, refresh behavior, and identity ownership.
- Preserve the current UI's layouts, interactions, fonts, colors, logos, images,
  and assets unless a change is documented and approved.
- Do not expose credentials or copy production data into discovery documents.

## Spec Kit and completion

Use the installed GitHub Copilot Spec Kit workflow for constitution, specify,
clarification, planning, tasks, analysis, and implementation. Every implementation
must trace to an approved requirement and task. Test backend behavior with the
approved Node.js test tooling,
add appropriate frontend tests, verify legacy parity, update documentation, and
report failures, deviations, and incomplete work. Code generation alone is not
completion; required human approval is part of the Definition of Done.

## Initial assignment

The first assignment is legacy reverse engineering only. Do not create the new
backend or frontend, alter database structures, or begin Foundation implementation
until the discovery package and target architecture have been reviewed and approved.
