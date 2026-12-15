# Research — Post Launch

> **Technology note (2026-12-14):** .NET rewrite alternatives below are
> historical discovery material. The active backend target is
> Node.js/TypeScript/NestJS.

- **Why read the SL DB directly?** Inferred: the tool predates the `login_validation` API; it uses the passcode stored in its own `configuration` and the SL `sessions.access_tokens` JSON. Clearing the token before comparing is a good single-use safeguard, but the SL DB credential is shared (Q1).
- **Why two UIs?** The shell is the admin/analyst workspace (panel JS, group menu). The dashboard (`dashboard/`, Session_Public heritage from the SL codebase) is a read/submit portal. They use separate PHP session names and separate copies of helper libraries (`includes/` vs `php_libraries/`), so behaviour drifts (e.g. device required only on the dashboard).
- **Device storage evolution**: `projects.bits` (bitmask, `issues.projects`) was the original link; later `issues.devices` pipe list and `info_text` JSON were added. Code mixes both: counts and export use the pipe list; the delete guard and `getProjects()` join still use bits. `issues.projects` is written as `array_sum` of project ids, not bits — wrong for non-power-of-two ids.
- **History**: `issues_history` stores only the previous value of 14 fields; no new value, no actor for create, no admin/user audit.
- **Mail design**: DB queue (`mails`) + HTTP-triggered sender restricted to 127.0.0.1 (a CronJob is the intended "next cron interval" per script text; none in Helm).
- **Security hardening seen in changelog/code**: CSRF tokens, POST-only logout, same-origin checks, one-time export token, Secure/HttpOnly/SameSite cookies, `no-store` on handoff, mailer/webservice local-only. Legacy remains (`$testing`, `getLogin`, `sql_mode=''`).
- **Existing docs**: `D:\share-online\docs\07-postlaunch\SDD.md` is broadly right on features but over-states: history "old→new for every field", device ≥1 on all paths, Viewer/Analyst enforcement, SL API validation. See `analysis.md` §Discrepancies.
- **Alternatives for rewrite (.NET)**: SL OIDC/JWT handoff, EF Core with a real `issue_devices` join table, role policies (Admin/Analyst/Viewer), audit table, outbox mail service, server-side paginated grid + CSV/XLSX streaming.
