# Clarifications (/speckit-clarify) — Single Login

## Resolved from code
| # | Question | Answer | Evidence |
|---|----------|--------|----------|
| 1 | How do tools receive identity? | A one-time `access_token` in the query string, plus a server-to-server `login_validation` with `passcode` and `session_id`. | `class.index.php`, `class.tools.php` |
| 2 | Is MFA mandatory? | Yes for local login, except emails in `admin_pass_MFA`. SSO users skip it. | `class.login.php` |
| 3 | What does lockout do? | 5 failures → `locked_out_till` = +3600s. It is time-based, with no permanent disable (#1544). | changelog #1544 |
| 4 | Are passwords hashed? | bcrypt via `PASSWORD_DEFAULT`. Legacy MD5 is still accepted and upgraded on login. | `app_password_verify` |
| 5 | Is forgot-password available? | Removed from the login page (#64). The `users_password_recover` table remains. | changelog |
| 6 | Where are sessions kept? | DB table `php_session_store`, TTL 7200s. | `index.php` |
| 7 | Can users self-unlink? | Removed in #33. The `unlink_account` endpoint and the admin form still exist. | changelog, `class.tools.php` |

## Open questions (need an owner answer)
| # | Question | Why it matters | Suggested default |
|---|----------|----------------|-------------------|
| Q1 | Which IdP issues the OIDC tokens, and can we use its JWKS to verify signatures? | The JWT is decoded without verification. | Verify `iss`, `aud`, `exp` and the signature with `firebase/php-jwt` (already a dependency). |
| Q2 | How do the other 9 tools consume the token (GET `login_validation`)? | A GET puts the passcode in URLs and logs. | Move to POST with an HMAC. |
| Q3 | Definition of DB trigger `trg_users_disable_account` and the `app_execute_jobs` jobs. | Not in the repo. | Export DDL into `data-model.md`. |
| Q4 | Is there an SQL schema or migration source? | None in repo; the schema is inferred. | Add `db/schema.sql` snapshot. |
| Q5 | Is MD5 data still present? | Decides when to drop the legacy verify path. | Report on `secretword` length 32. |
| Q6 | Should `check_account` keep comparing the tool's stored hash? | Couples SL to other tools' hash formats. | Use the tool's own auth API. |
| Q7 | Who runs `single_login_mailer.php` (cron/sidecar)? | Not in Dockerfile or Helm. | Confirm the CronJob. |
