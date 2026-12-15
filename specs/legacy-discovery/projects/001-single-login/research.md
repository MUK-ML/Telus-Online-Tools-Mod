# Research — Single Login

> **Technology note (2026-12-14):** .NET rewrite alternatives below are
> historical discovery material. The active backend target is
> Node.js/TypeScript/NestJS.

- **Why custom session DB?** The LB lost session data (changelog #1522, #1527); DB store + fingerprint fallback was the fix.
- **Why cross-DB linking?** Tools were built separately and share the user base. SL reads their `users` tables directly instead of calling APIs.
- **OIDC library**: `firebase/php-jwt` is installed, but the code base base64-decodes the JWT instead of verifying it. Using the library with the IdP JWKS is the preferred fix.
- **Password migration**: bcrypt in place since #1539; MD5 accepted until all users have logged in once.
- **Existing docs**: `D:\share-online\docs\01-single-login\{SDD,TDD}.md` describe a simplified token handoff. They do not mention OIDC, reCAPTCHA, rate limiting, MFA or CSRF, so they must be superseded by this spec.
- **Alternatives for the future .NET rewrite**: OIDC middleware plus ASP.NET Core Identity, signed short-lived JWT handoff instead of DB tokens, an API per tool instead of cross-DB reads.
