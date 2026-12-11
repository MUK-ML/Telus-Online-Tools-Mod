# Modernization Risks and Decisions

| Risk / unknown | Evidence | Required action before implementation |
|---|---|---|
| Implicit cross-application database coupling | Shared Single Login session access and linked workflows in the existing suite pack | Complete the table/query ownership map; decide service boundaries without assuming one service per PHP app |
| Authentication mismatch during migration | One-time `access_token` and shared PHP session in Single Login and consumer handlers | Review every consumer flow and approve JWT/SSO transition, claim mapping, logout, and rollback behavior |
| Unapproved MySQL changes | Legacy code depends on the existing database; complete schema export is absent | Obtain an approved schema-only reference; do not create migrations or alter schema in discovery |
| Lost business behavior | Ten distinct applications, roles, workflows, exports, and legacy rules | Trace requirements to source paths/functions and define parity acceptance before each implementation |
| Visual redesign drift | Existing PHP templates, CSS, JS, fonts, logos, and images are the reference | Inventory assets and capture representative screens; approve every intentional UX/brand change |
| Wrong microservice decomposition | App boundaries may not match bounded contexts; docs show shared workflows | Make an architecture decision after code/data dependency analysis |
| Wrong microfrontend integration choice | Charter explicitly defers runtime/composition choice | Compare options and record the decision; do not assume Module Federation or single-spa |
| File handling and data loss | Upload, export, storage, and attachment flows appear across tools | Document types, size limits, storage paths, malware scanning, retention, and recovery |
| Background processing omitted | Per-app mailers/jobs exist; scheduling behavior is not runtime-confirmed | Inventory schedulers, trigger URLs, retry behavior, idempotency, and operations ownership |
| Legacy packaging and libraries | Ten separate PHP 8.3.36 Apache Dockerfiles; Composer/vendor differs by application | Identify supported build/runtime dependencies and license/maintenance constraints before replacing |
| Incomplete discovery evidence | Prior SDD/TDD pack exists but does not replace code paths as evidence | Finish source-to-requirement traceability and mark unsupported claims as inferred or unknown |

## Approval gates

Human approval is required for database changes, new persistence/infrastructure,
authentication and authorization design, changed business behavior, breaking API
contracts, material UI changes, major dependencies, technology changes, feature
removal, and production deployment.
