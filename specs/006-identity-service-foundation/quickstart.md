# Identity Service Foundation Quickstart

This guide validates the structure-only Identity foundation. It does not require
database access and does not exercise authentication behavior.

## Prerequisites

- Node.js 24
- npm 11

## Validate

From `src/Backend/`:

```powershell
npm ci
npm run build
npm test
npm run test:e2e
```

Expected results:

- Dependency installation and build succeed without database credentials.
- Jest unit and API tests pass without connecting to a client or production
  database.
- Existing `/api/v1`, health, and error conventions remain covered.
- No new authentication routes or business-service projects are present.

Do not set client or production database credentials for these checks. This
feature does not run schema changes, migrations, or persistence operations.
