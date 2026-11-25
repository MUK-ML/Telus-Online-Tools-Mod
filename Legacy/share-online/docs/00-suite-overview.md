# TELUS Online Tools — Suite Overview

| Field | Value |
|-------|-------|
| **Document** | Suite Overview |
| **Version** | 1.0 |
| **Date** | 2026-11-03 |
| **Scope** | All ten Online Tools under `D:\share-online` |
| **Audience** | Product, architecture, and rewrite teams |

---

## 1. Purpose

TELUS Online Tools is a suite of internal web applications used by Wireless Device Realization / TS Devices & Applications teams to plan device programs, author and execute test requirements, operate lab resources, and track technical issues across the device lifecycle.

All tools share a common identity hub (**Single Login**) and are documented with **language/stack-agnostic** SDD/TDD specs so a rewrite into a modern stack can preserve behavior without carrying PHP/MySQL implementation details as requirements.

---

## 2. How the ten tools relate

```mermaid
flowchart TB
  subgraph hub [SSO Hub]
    SL[01 Single Login]
  end

  subgraph authoring [Authoring]
    RMS[02 RMS - Requirements]
    TRPMS[03 TRPMS - Test Plan Mgmt]
    PC[05 Project Charter]
  end

  subgraph execution [Execution]
    TRP[04 TRP - Test Results]
  end

  subgraph tracking [Issue Tracking]
    IT[06 Issue Tracker]
    PL[07 Post Launch]
  end

  subgraph labops [Lab Operations]
    INV[08 Inventory]
    TLI[09 Testline Inventory]
    CH[10 Chamber Booking]
  end

  SL --> RMS
  SL --> TRPMS
  SL --> TRP
  SL --> PC
  SL --> IT
  SL --> PL
  SL --> INV
  SL --> TLI
  SL --> CH

  PC -.->|program context| RMS
  RMS -.->|requirements| TRPMS
  TRPMS -.->|test packages / scope| TRP
  TRP -.->|defects during validation| IT
  IT -.->|release / field follow-up| PL
  INV -.->|devices under test| IT
  TLI -.->|SIMs / BANs for lab| INV
  CH -.->|RF chamber time| TRP
```

### Relationship themes

| Theme | Tools | Relationship |
|-------|-------|--------------|
| **SSO hub** | Single Login | Central authentication, site registry, access-token handoff, MFA/SSO options; every other tool is a registered “site” |
| **Authoring → execution** | Project Charter, RMS → TRPMS → TRP | Charter frames the program; RMS authors requirements; TRPMS manages TRP/scope bundles; TRP captures scores and validation results |
| **Tracking** | Issue Tracker, Post Launch | Pre/during program technical issues (TIP-capable) vs post-release field issues (dashboard UI) |
| **Lab ops** | Inventory, Testline Inventory, Chamber | Physical device assets, SIM/BAN test lines, RF chamber schedule — resources that support execution and issue investigation |

---

## 3. Tool catalog & document index

| # | Tool | Codebase path | Role | Specs |
|---|------|---------------|------|-------|
| 01 | **Single Login** | `online-tools-single-login/online-tools-single-login` | Identity hub, site catalog, session/access-token issuance | [SDD](01-single-login/SDD.md) · [TDD](01-single-login/TDD.md) |
| 02 | **RMS** | `online-tools-rms/online-tools-rms` | Requirements Management System — subjects, versions, diagrams, exports | [SDD](02-rms/SDD.md) · [TDD](02-rms/TDD.md) |
| 03 | **TRPMS** | `online-tools-trpms/online-tools-trpms` | TRP Management System — TRP editors, scope bundles, requirement mapping | [SDD](03-trpms/SDD.md) · [TDD](03-trpms/TDD.md) |
| 04 | **TRP** | `online-tools-trp/online-tools-trp` | Test Results Platform — scoring, validation projects, rankings | [SDD](04-trp/SDD.md) · [TDD](04-trp/TDD.md) |
| 05 | **Project Charter** | `online-tools-project-charter/online-tools-project-charter` | Device/program charter authoring, schedule, as-built | [SDD](05-project-charter/SDD.md) · [TDD](05-project-charter/TDD.md) |
| 06 | **Issue Tracker** | `online-tools-issue-tracker/online-tools-issue-tracker` | Project-scoped technical issue tracking, TIP Excel packages, reports, mobile | [SDD](06-issue-tracker/SDD.md) · [TDD](06-issue-tracker/TDD.md) |
| 07 | **Post Launch** | `online-tools-postlaunch/online-tools-postlaunch` | Post-release issue tracking (vendor/device tree, panel dashboard) | [SDD](07-postlaunch/SDD.md) · [TDD](07-postlaunch/TDD.md) |
| 08 | **Inventory** | `online-tools-inventory/online-tools-inventory` | Device asset inventory — public requester + admin console | [SDD](08-inventory/SDD.md) · [TDD](08-inventory/TDD.md) |
| 09 | **Testline Inventory** | `online-tools-testline-inventory/online-tools-testline-inventory` | SIM / BAN / MSISDN test-line inventory and assignments | [SDD](09-testline-inventory/SDD.md) · [TDD](09-testline-inventory/TDD.md) |
| 10 | **Chamber** | `online-tools-chamber/online-tools-chamber` | RF chamber booking calendar with tentative approval workflow | [SDD](10-chamber/SDD.md) · [TDD](10-chamber/TDD.md) |

---

## 4. Shared cross-cutting patterns

### 4.1 Authentication (Single Login token handoff)

1. User authenticates at Single Login (local credentials and/or corporate SSO + optional MFA).
2. User selects a registered site (tool).
3. Single Login places a short-lived **access token** on the shared session record and redirects the browser to the tool with `access_token` (and shared session cookie).
4. The tool validates the token against the Single Login session store using a configured **site passcode**, consumes the token (one-time use), and establishes a local application session mapped to a local user profile.
5. Logout / session expiry returns the user to Single Login with a message code.

### 4.2 Authorization

Most tools use **groups** with module/action bitmasks or preference JSON (e.g., `view_all_bookings`, `sim_expiry_alert`, admin flags). Issue Tracker additionally scopes access by **project membership**. Inventory separates **public** (requester) and **admin** surfaces.

### 4.3 Notifications

Email (and occasional internal message queues) for booking approvals, overdue assets, SIM expiry, issue notifications. Mailers often run as separate scheduled endpoints.

### 4.4 Configuration

Runtime configuration is stored as key/value application settings (URLs, schedule hours, locking timeouts, feature flags)—not hardcoded environment-only constants for business rules.

---

## 5. Suggested rewrite sequencing

1. **Single Login** (or an equivalent IdP/OIDC bridge that preserves site handoff semantics).
2. **Lab ops** (Inventory, Testline, Chamber) — relatively bounded domains; high operational value.
3. **Issue Tracker + Post Launch** — shared “issue” mental model; consider unification carefully.
4. **Authoring/execution** (Charter, RMS, TRPMS, TRP) — richest domain coupling; migrate after identity and shared user directory are stable.

---

## 6. Document conventions

- **SDD** = Spec-Driven Development: business intent, actors, FRs/NFRs, journeys, rules, logical data, integrations, permissions, acceptance.
- **TDD** = Technical Design Document: logical architecture, AuthN/AuthZ, domain model, API contracts, UI IA, security, deployment, migration notes — **stack-agnostic** with only brief optional modern-stack suggestions.
- IDs: `FR-xxx`, `NFR-xxx`, `UC-xxx`, `BR-xxx`, `INT-xxx`.
- Logical entities are named without vendor RDBMS types.

See also [README.md](./README.md) for pack history and batch notes.
