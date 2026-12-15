# Migration Data Model

This migration introduces no application database entities or schema changes.
Existing database behavior is not altered.

## HealthReadiness

- `live`: process liveness independent of MySQL.
- `ready`: dependency readiness based on a valid local smoke configuration and a
  successful `SELECT 1`.
- `configurationPresent`: internal boolean; never exposes credentials.

## SmokeConnectionConfiguration

- `host`: local smoke database host
- `port`: local smoke database port
- `database`: disposable smoke database name
- `user`: local smoke database user
- `password`: environment-provided local-only secret

No secret value or client/production credential may be stored in source code,
documentation examples, logs, or test fixtures.

## APIError

- `type`
- `title`
- `status`
- `instance`

The migration preserves the Problem Details-style response shape and omits
exception detail, stack traces, credentials, and sensitive identity data.
