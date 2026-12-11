# Share Online Legacy Discovery

**Status:** Reviewed and approved as an input to Foundation planning on 2026-11-26; architecture decisions remain pending  
**Date:** 2026-11-25  
**Source of truth:** `Legacy/share-online/` (read-only)  
**Charter:** `D:\Share Online baseline informaton.docx`

## Purpose and scope

This package records the existing behavior and evidence for the ten PHP applications
before target architecture or implementation work begins. The legacy source remains
read-only. Existing specifications in `Legacy/share-online/docs/` are retained as
reference material; they are not silently treated as approval for a redesign.

## Discovery results

- Ten applications were identified from the repository, not inferred from placeholder
  names.
- The repository already contains a version 1.1 SDD/TDD pack with one SDD and one TDD
  for each application. See [the document pack index](../../Legacy/share-online/docs/README.md)
  and [the suite overview](../../Legacy/share-online/docs/00-suite-overview.md).
- The ten application Dockerfiles use `php:8.3.36-apache`; each application root has
  a Docker Compose file. Seven applications have a Composer manifest.
- A first-party PHP/INC inventory found 848 files after excluding `vendor`,
  `php_libraries`, and `js_apis`. This rough source count is not a measure of system
  complexity or proof that every file has been analyzed.
- Additional source tracing now covers the key workflow/action paths across all ten
  applications, selected SQL/table-name declarations, TRP JSON APIs, upload/storage
  handling, and identity consumers. It remains a targeted reverse-engineering pass,
  not exhaustive per-file or runtime validation.
- The database report now records source-confirmed table-name candidates and
  explicitly distinguishes matching constants from proof of a shared deployed
  database. RMS, TRPMS, and TRP include runtime session-table DDL paths.
- Static CSS/template locations were inventoried separately from uploaded media.
  Prior file counts must not be interpreted as UI asset counts; no browser screenshots,
  responsive checks, or full visual audit have been performed.
- Per-application source paths, confirmed behavior, confidence, and open items are
  recorded in [projects/](./projects/).

## Evidence convention

- **Confirmed** — observed directly in a cited legacy source file.
- **Documented** — described in the existing SDD/TDD pack but not independently
  confirmed from the specific source path in this pass.
- **Unknown** — the repository does not establish the fact; do not treat it as a
  requirement or make an implementation assumption.

The legacy implementation is authoritative when it conflicts with prior prose. Any
proposed difference in behavior, permissions, API contracts, or UI requires review
and approval.

## Cross-cutting findings

- Single Login is the identity hub. Its `AccessTool` flow issues a short-lived,
  one-time `access_token` through a shared PHP session record; this is not a JWT.
- The business applications are legacy PHP applications with application-specific
  routing and database helpers. Existing HTTP interactions must be characterized
  before describing their replacement as REST APIs.
- The SDD/TDD pack describes linked business workflows across authoring, execution,
  tracking, and lab operations. Direct service/API boundaries for those relationships
  remain to be established from source evidence.
- The existing MySQL schemas and production database were not queried. No database
  structures were created or changed.
- The source confirms that some legacy session bootstrap paths attempt
  `CREATE TABLE IF NOT EXISTS` at runtime. This is documented behavior only; it was
  not executed during discovery and does not authorize target schema changes.
- Existing UI source and assets are present, but runtime screenshots and responsive
  behavior have not been independently captured. Uploaded/user-generated media is
  not considered a UI asset inventory.

## Review gate

The user reviewed and approved this discovery package and the target architecture
specification as inputs to Foundation planning on 2026-11-26. This approval
authorizes Foundation planning only. Unresolved architecture choices remain pending
and require explicit decisions and approval before affected implementation. No new
backend, frontend, Docker infrastructure, database structures, or authentication
design is authorized by this discovery package.

## Index

- [Project inventory](./project-inventory.md)
- [Dependency map](./dependency-map.md)
- [Database overview](./database-overview.md)
- [Integration overview](./integration-overview.md)
- [Security overview](./security-overview.md)
- [Shared components](./shared-components.md)
- [Modernization risks](./modernization-risks.md)
- [Per-project source analysis](./projects/)
