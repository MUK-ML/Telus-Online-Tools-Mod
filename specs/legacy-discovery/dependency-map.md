# Legacy Dependency Map

This map combines the existing [suite overview](../../Legacy/share-online/docs/00-suite-overview.md)
with source checks. Dotted business relationships below are **documented/inferred**
from that pack; they are not proof of direct API calls or an approved target service
boundary.

```mermaid
flowchart LR
  SL[Single Login] --> RMS
  SL --> TRPMS
  SL --> TRP
  SL --> PC[Project Charter]
  SL --> IT[Issue Tracker]
  SL --> PL[Post Launch]
  SL --> INV[Inventory]
  SL --> TLI[Testline Inventory]
  SL --> CH[Chamber]
  PC -. program context .-> RMS
  RMS -. requirements .-> TRPMS
  TRPMS -. test package and scope .-> TRP
  TRP -. defects .-> IT
  IT -. post-release follow-up .-> PL
  INV -. devices .-> IT
  TLI -. SIM/BAN .-> INV
  CH -. lab scheduling .-> TRP
```

## Confirmed authentication dependency

`online-tools-single-login/.../modules/class.index.php` creates a random token,
stores a payload containing site, passcode, and creation time in the active session,
and redirects with `access_token`. Consumer handlers in RMS, TRPMS, TRP, Inventory,
Testline Inventory, Issue Tracker, Post Launch, and Chamber read and consume this
shared session token; checked implementations use an approximately 60-second
window. Project Charter's complete consumer path was not confirmed in this source
pass; treat its relationship as documented until traced.

This is a PHP session/database coupling, not a REST service contract and not JWT.
Replacing it requires an approved authentication design informed by all consumer
behaviors.

RMS, TRPMS, and TRP also include session-table creation helpers containing runtime
`CREATE TABLE IF NOT EXISTS`. These are legacy implementation details and require
database-owner review; they do not justify adding equivalent DDL to the target.

## Boundaries still to prove

- Whether the authoring-to-execution relationships use shared tables, files, browser
  links, or a combination in each workflow.
- Which project-to-project calls are synchronous HTTP requests and their exact
  request/response contracts.
- Whether matching table names in different application configurations target the
  same database instance/schema and version.
- Whether a relationship is a business dependency or only shared terminology.
- Ownership of tables and any cross-tool writes.

Do not create one microservice per legacy application solely from this diagram.
