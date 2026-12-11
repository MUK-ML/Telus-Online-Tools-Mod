# Legacy Integration Overview

## Identity and session handoff

Single Login is the common entry point documented for the suite. Its selected-tool
flow sends an `access_token` URL parameter backed by the shared PHP session record.
The source confirms token generation and redirect behavior in
`online-tools-single-login/.../modules/class.index.php`; consumer examples include
`online-tools-rms/.../singleLogin_check_login.php` and the corresponding handlers
listed in [the dependency map](./dependency-map.md). The token is short-lived and
consumed by the receiving application. It must not be described as JWT.

The inspected consumer code in Post Launch and Chamber, in addition to the authoring
and execution applications, looks up `sessions.access_tokens`, compares the
site/passcode/token values and timestamp, then clears the token. Consumer code is
not identical: Post Launch preserves the query token in a local PHP session during
its dashboard handoff. Every consumer's timeout, logout, and account-link behavior
must be retained or explicitly changed by approval.

## Other integrations recorded by the existing design pack

- Google Cloud Storage clients are directly visible in RMS, TRPMS, and Inventory
  `storage.php`; RMS also calls an external scan endpoint. Project Charter attachment
  upload code validates extension, request MIME and detected MIME, applies category
  size limits, optionally scans for viruses, then uploads an object. Its deployed
  storage provider and environment configuration still need confirmation. Do not
  assume the Issue Tracker storage path is the same provider or contract.
- Email is implemented through application-specific mailer code. Chamber and
  Testline Inventory use PHPMailer/SMTP, and other apps expose mailer/webservice
  paths. Scheduling, retries, secrets/configuration, and delivery guarantees have
  not been runtime-tested.
- Spreadsheet/PDF generation and import/export are prominent in RMS, TRPMS, TRP,
  Project Charter, and Issue Tracker. Composer manifests include spreadsheet or
  storage packages for some applications.
- TRP exposes JSON endpoints under `api/`; `getValidationProjectList.php` accepts
  POST form or JSON input and returns grouped project/version/multiband results, and
  preference endpoints read/write a JSON filter preference. Project Charter has
  legacy `webservice.php` handlers, but `class.ws_projects.php::Execute()` exits
  before its dispatch switch; that handler is not a confirmed working API contract.
  Post Launch has JSON-returning session/CSRF-bound page actions. Do not infer a
  uniform REST contract from these implementation paths.

## Unresolved contracts

Full endpoint inventories and consumer contracts, provider/account ownership,
deployment configuration, webhook/queue use, scheduled job triggers, file retention,
and failure/retry behavior remain to be verified. No live service was called.
