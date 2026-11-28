# Security assessment

The primary trust boundaries are session identity, business membership, branch scope, customer ownership, operator authority, and the initial hosting-account setup key.

- Tenant, branch and customer checks execute on the server before scoped operations. Administrative changes generate audit events.
- Session authentication regenerates the session at login and after an authenticator challenge. Laravel validates CSRF and applies configured throttles. Administrator and owner secrets are encrypted at rest. Recovery codes are stored as hashes and consumed transactionally.
- The loyalty ledger uses idempotency keys, row locks and unique constraints. Reward token digests and expiration remain server-side. Redemption locks the corresponding reward before changing it.
- The installer requires a short-lived hosting-account key and an empty database. It creates a random application key and closes setup after configuration. Deploy with only the public directory under the document root.
- Approved platform images are size- and MIME-limited and re-encoded as PNG. The service worker avoids storing authenticated pages. Production responses apply a Content Security Policy and private cache directives.

Use HTTPS and private configuration and backups. Restrict database credentials to the application database. Configure SMTP separately and monitor queue health. Hardware camera compatibility and additional environment hardening remain deployment acceptance checks.

See [OWASP tenant security](https://cheatsheetseries.owasp.org/cheatsheets/Multi_Tenant_Security_Cheat_Sheet.html) and [configuration](../Installation/CONFIGURATION.md).
