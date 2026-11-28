# Test report · 28 November 2026

## Checks run

- `php artisan test --compact` on SQLite — 27 passed, 167 assertions, 0 failed, 0 skipped.
- The same command using a disposable MariaDB 11.4 InnoDB database — 27 passed, 167 assertions, 0 failed, 0 skipped. The concurrency test started independent PHP workers behind a shared barrier.
- `npm test` on Node 24 — 2 passed, 0 failed, 0 skipped.
- `npx --no-install playwright test` on Chromium, repeated with production CSP enabled — 2 passed, 0 failed, 0 skipped. The business registration, program publishing, enrollment, manual scanner award and redemption paths run through the app. The test accesses the customer account and reward token through the browser session API. It checks replay rejection separately.
- `npm run build` includes TypeScript checks and compiled Vite assets. `npm run lint`, `vendor/bin/pint --test`, `composer audit --locked --no-interaction` and `npm audit` passed. The package audit tools reported zero known advisories.
- Playwright covered Arabic direction, French language switching, reduced-motion configuration and marketing viewport overflow. See [visual QA](VISUAL_QA_REPORT.md).

## Defects found during validation

Added the camera decoder's explicit peer dependency after Vite could not build it, and set the frontend build requirement to Node 24. Scoped database fixture cleanup to the isolated concurrency business after MariaDB runs exposed test pollution. Corrected operator queries that had used an Eloquent method on Laravel's query builder.

## Remaining verification

The checks do not cover commercial cPanel, Apache or Nginx infrastructure, SMTP delivery, HTTPS camera hardware, screen-reader workflows or complete translated copy. See [known limitations](../KNOWN_LIMITATIONS.md).

The browser test also completes the owner onboarding forms, verifies the persisted category and first location, and checks the launch confirmation before customer enrollment.
