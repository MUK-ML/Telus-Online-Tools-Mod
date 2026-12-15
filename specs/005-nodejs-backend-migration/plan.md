# Implementation Plan: Node.js Backend Migration

**Status**: Approved for implementation; implementation complete

**Branch**: `005-nodejs-backend-migration` | **Date**: 2026-12-14 | **Spec**: [spec.md](./spec.md)

## Summary

Replace the active .NET Identity Foundation with a Node.js 24 + TypeScript +
NestJS service that preserves the approved `/api/v1` API prefix,
`/health/live`, `/health/ready`, Problem Details behavior, environment
configuration, and local schema-free MySQL smoke validation. Remove the active
C#/.NET source and build artifacts, update project guidance, and add Node.js
tests.

## Technical Context

**Language/Version**: TypeScript 5 or newer on Node.js 24.x

**Primary Dependencies**: NestJS, Nest Config, Nest Swagger, Nest Terminus,
mysql2, Jest

**Storage**: Existing MySQL remains the data source. No schema or DDL changes.

**Testing**: Jest for unit and Nest testing utilities for integration/API tests;
Vitest remains the frontend test runner.

**Target Platform**: Linux/Windows local Node.js process and Docker container

**Project Type**: Web service plus repository documentation and build migration

**Performance Goals**: Preserve responsive local health/API behavior; no numeric
latency threshold is introduced by this migration.

**Constraints**: No schema changes, no production data, no credentials in source,
no legacy PHP changes, and no frontend runtime change.

**Scale/Scope**: Replace the one approved Identity backend shell and its
supporting tests and documentation.

## Constitution Check

- PASS: Legacy PHP source remains unchanged.
- PASS: Existing MySQL is not modified.
- PASS: Existing API and health behavior remains compatible unless a separate
  approved change exists.
- PASS: No authentication, schema, or business behavior is invented.
- PASS: Node.js 24, TypeScript, and NestJS are explicit migration decisions.
- GATE: Database client, test arrangement, API documentation package, and
  Docker image details must remain approved in the implementation plan and tasks.

## Project Structure

### Documentation

```text
specs/005-nodejs-backend-migration/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
└── tasks.md
```

### Source Code

```text
src/Backend/
├── package.json
├── tsconfig.json
├── nest-cli.json
├── Dockerfile
├── src/
│   ├── main.ts
│   ├── app.module.ts
│   ├── health/
│   ├── database/
│   └── common/
└── test/
```

**Structure Decision**: Keep `src/Backend/` and replace the .NET solution/projects
with a NestJS application. Jest and Nest testing utilities will cover unit and
integration behavior.

## Complexity Tracking

No constitution violations are introduced by this migration. Existing
authentication, database, and infrastructure decisions remain separately gated.
