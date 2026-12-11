# Legacy Project Inventory

All source paths below are under `Legacy/share-online/`. Detailed behavior and logical
models are documented in the linked legacy SDD/TDD files. Source evidence notes are
in [projects/](./projects/).

| # | Application | Legacy source root | Main code landmarks | Existing SDD/TDD |
|---|---|---|---|---|
| 01 | Single Login | `online-tools-single-login/online-tools-single-login/` | `index.php`, `modules/class.login.php`, `modules/class.index.php`, `sso/` | [SDD](../../Legacy/share-online/docs/01-single-login/SDD.md) · [TDD](../../Legacy/share-online/docs/01-single-login/TDD.md) |
| 02 | RMS | `online-tools-rms/online-tools-rms/` | `index.php`, `req_editor.php`, `req_versions.php`, `delta_generator.php` | [SDD](../../Legacy/share-online/docs/02-rms/SDD.md) · [TDD](../../Legacy/share-online/docs/02-rms/TDD.md) |
| 03 | TRPMS | `online-tools-trpms/online-tools-trpms/` | `index.php`, `trp_editor.php`, `scope_bundle.php`, mapping/export endpoints | [SDD](../../Legacy/share-online/docs/03-trpms/SDD.md) · [TDD](../../Legacy/share-online/docs/03-trpms/TDD.md) |
| 04 | TRP | `online-tools-trp/online-tools-trp/` | `index.php`, `score_capture.php`, `validation_*`, `api/` | [SDD](../../Legacy/share-online/docs/04-trp/SDD.md) · [TDD](../../Legacy/share-online/docs/04-trp/TDD.md) |
| 05 | Project Charter | `online-tools-project-charter/online-tools-project-charter/` | `index.php`, `pc/`, `admin/modules/class.projects.php`, `webservice.php` | [SDD](../../Legacy/share-online/docs/05-project-charter/SDD.md) · [TDD](../../Legacy/share-online/docs/05-project-charter/TDD.md) |
| 06 | Issue Tracker | `online-tools-issue-tracker/online-tools-issue-tracker/` | `index.php`, `modules/class.issues.php`, `modules/class.tip.php`, `mobile/` | [SDD](../../Legacy/share-online/docs/06-issue-tracker/SDD.md) · [TDD](../../Legacy/share-online/docs/06-issue-tracker/TDD.md) |
| 07 | Post Launch | `online-tools-postlaunch/online-tools-postlaunch/` | `index.php`, `dashboard/`, `pages/issues-*`, `pages/projects-*` | [SDD](../../Legacy/share-online/docs/07-postlaunch/SDD.md) · [TDD](../../Legacy/share-online/docs/07-postlaunch/TDD.md) |
| 08 | Inventory | `online-tools-inventory/online-tools-inventory/` | public `modules/`, `admin/modules/`, inventory and request pages | [SDD](../../Legacy/share-online/docs/08-inventory/SDD.md) · [TDD](../../Legacy/share-online/docs/08-inventory/TDD.md) |
| 09 | Testline Inventory | `online-tools-testline-inventory/online-tools-testline-inventory/` | `modules/class.system.php`, `modules/class.users.php`, `testline_inventory/` | [SDD](../../Legacy/share-online/docs/09-testline-inventory/SDD.md) · [TDD](../../Legacy/share-online/docs/09-testline-inventory/TDD.md) |
| 10 | Chamber | `online-tools-chamber/online-tools-chamber/` | `modules/class.index.php`, `modules/class.system.php`, `mailer/chamber_mailer.php` | [SDD](../../Legacy/share-online/docs/10-chamber/SDD.md) · [TDD](../../Legacy/share-online/docs/10-chamber/TDD.md) |

## Runtime and dependency evidence

All ten application roots contain a `Dockerfile` based on PHP 8.3.36 with Apache and
a `docker-compose.yaml`. Composer manifests exist in Single Login, RMS, TRPMS, Project
Charter, Issue Tracker, Inventory, and Chamber. Composer presence does not establish
that a package is actively used; use the per-project analysis and source references.

The legacy source directories were not modified.
