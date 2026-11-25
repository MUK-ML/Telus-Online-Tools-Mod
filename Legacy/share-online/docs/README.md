# TELUS Online Tools — Spec & Design Docs Pack

**Version:** 1.1  
**Date:** 2026-11-03  
**Suite map:** [00-suite-overview.md](00-suite-overview.md)

## Purpose

This pack captures **Spec-Driven Development (SDD)** and **Technical Design Documents (TDD)** for TELUS Online Tools applications currently implemented in PHP under `D:\share-online`.

Documents are intentionally **language- and stack-agnostic**. They describe business behavior, domain rules, auth handoffs, data entities, and logical architecture so a rewrite (or greenfield reimplementation) in another tech stack can preserve equivalent behavior without inheriting PHP-specific design.

| Document type | Intent |
|---------------|--------|
| **SDD** | What the system must do: actors, functional/non-functional requirements, journeys, business rules, logical data, integrations, permissions, acceptance criteria |
| **TDD** | How a redesign should be structured: context, layers, AuthN/AuthZ (including Single Login `access_token` handoff), domain model, API contracts, UI IA, security, deployment concepts, migration notes |

## Full catalog (all 10 tools)

| # | Application | SDD | TDD | Source codebase |
|---|-------------|-----|-----|-----------------|
| 01 | **Single Login** (central auth portal) | [01-single-login/SDD.md](01-single-login/SDD.md) | [01-single-login/TDD.md](01-single-login/TDD.md) | `online-tools-single-login/online-tools-single-login/` |
| 02 | **RMS** (Requirements Management — authoring) | [02-rms/SDD.md](02-rms/SDD.md) | [02-rms/TDD.md](02-rms/TDD.md) | `online-tools-rms/online-tools-rms/` |
| 03 | **TRPMS** (Test Realization Package Management — authoring) | [03-trpms/SDD.md](03-trpms/SDD.md) | [03-trpms/TDD.md](03-trpms/TDD.md) | `online-tools-trpms/online-tools-trpms/` |
| 04 | **TRP** (Test Realization Package — execution) | [04-trp/SDD.md](04-trp/SDD.md) | [04-trp/TDD.md](04-trp/TDD.md) | `online-tools-trp/online-tools-trp/` |
| 05 | **Project Charter** | [05-project-charter/SDD.md](05-project-charter/SDD.md) | [05-project-charter/TDD.md](05-project-charter/TDD.md) | `online-tools-project-charter/online-tools-project-charter/` |
| 06 | **Issue Tracker** (TIP, reports, mobile) | [06-issue-tracker/SDD.md](06-issue-tracker/SDD.md) | [06-issue-tracker/TDD.md](06-issue-tracker/TDD.md) | `online-tools-issue-tracker/online-tools-issue-tracker/` |
| 07 | **Post Launch** (post-release issues) | [07-postlaunch/SDD.md](07-postlaunch/SDD.md) | [07-postlaunch/TDD.md](07-postlaunch/TDD.md) | `online-tools-postlaunch/online-tools-postlaunch/` |
| 08 | **Inventory** (device assets — public + admin) | [08-inventory/SDD.md](08-inventory/SDD.md) | [08-inventory/TDD.md](08-inventory/TDD.md) | `online-tools-inventory/online-tools-inventory/` |
| 09 | **Testline Inventory** (SIM / BAN) | [09-testline-inventory/SDD.md](09-testline-inventory/SDD.md) | [09-testline-inventory/TDD.md](09-testline-inventory/TDD.md) | `online-tools-testline-inventory/online-tools-testline-inventory/` |
| 10 | **Chamber** (RF chamber booking) | [10-chamber/SDD.md](10-chamber/SDD.md) | [10-chamber/TDD.md](10-chamber/TDD.md) | `online-tools-chamber/online-tools-chamber/` |

## Ecosystem relationships

```text
Single Login ──access_token handoff──► each Online Tool

Authoring → execution:
  Project Charter / RMS (requirements)
    └──► TRPMS (test packages mapped to requirements)
           └──► TRP (import → projects → lab execution → SCORE)

Tracking:
  Issue Tracker (validation / TIP) · Post Launch (post-release dashboard)

Lab ops:
  Inventory (devices) · Testline Inventory (SIM/BAN) · Chamber (RF schedule)
```

Full diagram and rewrite sequencing: [00-suite-overview.md](00-suite-overview.md).

## Conventions

- Requirement IDs: `FR-xxx`, `NFR-xxx`, `UC-xxx`, `BR-xxx`, `INT-xxx`
- Logical entities are named without MySQL-specific types
- Auth protocol for tool launch is specified in Single Login docs and mirrored in each consumer TDD
- Markdown only (no Word files)

## Batch history

| Version | Date | Contents |
|---------|------|----------|
| 1.0 | 2026-11-03 | 01–05 (Single Login, RMS, TRPMS, TRP, Project Charter) |
| 1.1 | 2026-11-03 | 06–10 (Issue Tracker, Post Launch, Inventory, Testline, Chamber) + suite overview |
