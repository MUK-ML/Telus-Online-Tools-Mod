# TELUS Online Tools Backend

Node.js 24 / TypeScript / NestJS Identity Foundation.

## Setup

```powershell
npm ci
npm run build
```

Copy `.env.example` to `.env` and set only approved local smoke values.
Never commit client or production credentials.

## Run

```powershell
npm start
```

The service listens on port `3000` by default.

- `GET /health/live` reports process liveness.
- `GET /health/ready` performs a local-only MySQL `SELECT 1` smoke check.
- Development-only OpenAPI is available at `GET /openapi/v1.json`.

## Test

```powershell
npm test
npm run test:e2e
npm run lint
npm run build
```

Database smoke tests must use approved local configuration and must not create
tables, execute migrations, or fall back to client or production databases.
