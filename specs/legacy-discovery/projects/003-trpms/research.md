# Research — TRPMS (as-built)

## Why it is built this way (inferred)
- **Hash-routed single shell**: legacy jQuery template shared with sibling tools; pages are HTML fragments loaded into `#internal-wrapper`.
- **CSV membership columns** (`version_control`, `inscope_subject`, `inscope_phases`, `inscope_brands`): cheap multi-select storage; queried with `LIKE '%,N,%'`.
- **Row-forking revisions** (`Version+1`): preserves what a Closed version published without a history table.
- **Scope bundle JSON** `{subject_id: "ref,ref"}` per (bundle, version): avoids a join table.
- **Direct SL DB read** (changelog #165): validates the handoff without an S2S call; couples the tool to SL's schema, DB credentials and the shared `PHPSESSID` cookie.
- **DB-backed sessions**: multi-replica GKE pods need shared sessions.
- **GCS temp exports**: pods are stateless; Excel is generated, stored, streamed back, then deleted.

## Comparison with existing docs (`D:\share-online\docs\03-trpms\SDD.md`, `TDD.md`)
- Matches: purpose, actors, FR list (versions, areas, headers, test cases, bundles, checker, delta, export, admin).
- Differences: SDD NFR-002 "server-side enforcement of Closed immutability" holds only for test cases; no server-side role enforcement exists; no `modules\class.*.php` layer (flat pages); CSRF is weaker than the constitution design; SL handoff reads the SL DB.
- Code comments say "Device Lead" for version editing but code gates user_type 1 and 5 (Device Lead is 2).

## Alternatives for a rewrite
- Relational tables for version↔test-case, bundle↔test-case, test-case↔requirement, phases/brands.
- Immutable revision table instead of forked rows.
- S2S `login_validation` instead of SL DB reads; roles from SL claims.
- Server-generated exports with user-scoped signed URLs; transaction-wrapped reordering.
- Central `audit` table (Principle VI).
