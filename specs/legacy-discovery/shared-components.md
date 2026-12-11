# Legacy Shared Components

## Observed conventions

- Each application is a deployable PHP/Apache application with its own entry point,
  configuration, page/module handlers, UI templates, and database helper structure.
- `php_libraries/` and application-level helper files such as
  `application.functions.php` or `app_functions.php` recur across applications.
  Their presence does not prove that copies are identical or safe to consolidate.
- Single Login is the common authentication and tool registry component. Consumer
  applications establish local sessions and apply their own permissions.
- Several applications include `modules/`, `admin/`, `mailer/`, `templates/`,
  `languages/`, upload/storage helpers, and separate Docker configuration.
- MySQL-backed user, group, session, and preference concepts recur in the existing
  SDD/TDD pack. Physical ownership and cross-app write behavior are not yet proven.

## Modernization constraint

Do not make a shared library or platform service simply because similar PHP helper
files exist. Compare behavior and compatibility first, then propose reuse in the
approved architecture specification. Keep domain boundaries explicit and avoid a
shared database schema becoming an implicit cross-service API.
