# Node.js Backend Migration Quickstart

**Status**: Verified on 2026-12-14

## Prerequisites

- Node.js 24
- npm 11
- An approved local smoke MySQL instance

## Install and validate

```powershell
Set-Location src/Backend
npm ci
npm run build
npm test
npm run test:e2e
npm start
```

## Verify routes

```powershell
Invoke-RestMethod http://localhost:3000/health/live
Invoke-RestMethod http://localhost:3000/health/ready
Invoke-RestMethod http://localhost:3000/openapi/v1.json
```

OpenAPI must be development-only unless a later approved change states otherwise.

## Database safety

Supply only the approved local smoke environment variables. The readiness check
must execute `SELECT 1` and must not create or modify database objects. Do not
copy client or production credentials into `.env`, package metadata, source code,
logs, or tests.
