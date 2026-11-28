# Architecture

Laravel 13 serves a same-origin Inertia application. React and TypeScript render the public site and the merchant, staff and customer portals. Server-rendered Blade handles the setup, account, subscription and operator surfaces. Laravel web middleware protects session routes with CSRF. The asset build separates the portal and camera decoder from initial public navigation.

Request path

```text
Browser → Laravel session and CSRF → role and business authorization
        → validated domain operation → SQL transaction → ledger and audit
        → response
        → notification after commit where applicable
```

The database provides final ownership and idempotency facts. Tenant membership comes from the authenticated session. Customer operations resolve membership ownership from the record. Staff operations use the assigned active branch and approved program scope. Manual billing records externally received payments with integer amounts. The service worker caches an offline information page.

See [API](API.md), [database relationships](DATABASE.md), and [security](SECURITY.md).
