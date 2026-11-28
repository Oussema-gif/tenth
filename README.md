<div align="center">
  <img src="public/brand/symbol.svg" alt="Tenth" width="60">

  <h1>Tenth</h1>
  <p><strong>Every visit counts.</strong></p>
  <p>Self-hosted digital loyalty cards and rewards for independent businesses.</p>
  <p>
    <a href="#product-tour">Product tour</a> ·
    <a href="#quick-start">Quick start</a> ·
    <a href="#deployment">Deployment</a> ·
    <a href="#documentation">Documentation</a>
  </p>
  <p><code>Laravel 13</code> · <code>React 19</code> · <code>Inertia</code> · <code>TypeScript</code></p>
</div>

[![Tenth landing page with a digital stamp card over a café counter](Documentation/images/home-desktop.png)](Documentation/images/home-desktop.png)

Tenth replaces paper punch cards with branded stamp cards and points programs. A business publishes a card, customers join by scanning a QR code, and staff award credit at the counter. Customers can keep cards from several businesses in one mobile browser wallet.

Run Tenth for a single business or operate an installation for multiple businesses. Each business manages its own programs, customers, branches, and team.

## Product tour

### Merchant workspace

Create stamp or points programs, set earning rules and reward thresholds, and review loyalty activity by date. The dashboard uses real enrollment and transaction records. Owners can manage staff and branches and export business data.

[![Merchant dashboard showing enrollment counts, stamps awarded, rewards redeemed, and recent loyalty activity](Documentation/images/merchant-dashboard.png)](Documentation/images/merchant-dashboard.png)

### Card designer

Start with one of eight templates and customize the title, colors, icon, stamp shape, and pattern. Preview the card as you work, then publish it and print the enrollment QR code.

[![Card designer showing program rules and a live loyalty card preview](Documentation/images/card-designer.png)](Documentation/images/card-designer.png)

### Customer wallet and staff scanner

The wallet shows joined programs, loyalty balances, and earned rewards. At the counter, staff can scan a code or enter it manually, review the operation, and confirm it.

<div align="center">
  <a href="Documentation/images/customer-wallet.png"><img src="Documentation/images/customer-wallet.png" alt="Customer wallet on mobile with joined loyalty cards and balances" width="285"></a>
  <a href="Documentation/images/staff-scanner.png"><img src="Documentation/images/staff-scanner.png" alt="Staff scanner on mobile with award, redemption, and manual entry controls" width="285"></a>
</div>

### Platform administration

The platform operator manages businesses, subscription plans, limits, manual payments, branding, and audit logs. Hosted subscription billing is manual. Operators collect payments externally, record them in Tenth, and activate or renew subscriptions separately.

[View the operator console](Documentation/images/operator-console.png) · [View the Arabic dark-theme dashboard](Documentation/images/merchant-arabic-dark.png) · [View the web installer](Documentation/images/installer.png)

## How a visit works

1. **Publish.** A merchant configures a program and places its enrollment QR code at the counter.
2. **Join.** A customer scans the code and adds the card to their wallet. The membership starts with zero credit.
3. **Earn.** After a purchase, staff look up the customer's card and confirm a stamp or points award.
4. **Redeem.** The customer shows a short-lived reward code. Staff verify it before confirming redemption.

The server checks tenant and branch permissions and records balance changes in an append-only ledger. Idempotency protects repeated award requests. A redeemed reward code cannot be used again.

## Quick start

Use PHP 8.3 or newer with PDO SQLite, Composer, and Node 24 or newer. Run these commands from the repository root on a fresh checkout.

```bash
composer install
npm ci
if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate
fi
touch database/database.sqlite
php artisan migrate
npm run build
php artisan serve --host=127.0.0.1 --port=8765
```

Open [Tenth on localhost](http://127.0.0.1:8765/). Keep the server terminal open while using the app. If you already have a configured installation, keep its existing `.env` and application key.

- **Try the demo.** Set `TENTH_DEMO=true` in your local `.env` and open [the demo](http://127.0.0.1:8765/demo). Choose Business owner, Business manager, Staff member, Customer, or Platform administrator. The demo uses isolated fictional businesses and activity.
- **Create a real business.** Open [registration](http://127.0.0.1:8765/register), register as a business owner, and follow the setup flow.
- **Create a platform administrator.** Run `php artisan tenth:create-operator` in a private terminal, then sign in and open [platform administration](http://127.0.0.1:8765/admin).

## Deployment

Use a dedicated MySQL-compatible database, HTTPS, and a web document root pointing to the application's `public/` directory. The installation ZIP includes the PHP dependencies and built frontend. Node is only needed when rebuilding assets from source.

See the [installation guide](Installation/INSTALLATION.md) for the web wizard and manual setup. The [deployment guide](Installation/DEPLOYMENT.md) covers the scheduler and queue worker. The [cPanel guide](Installation/CPANEL.md) explains shared-hosting directory setup.

## Testing

```bash
php artisan test
vendor/bin/pint --test
npm run lint
npm test
npm run build
npx playwright install chromium
npx playwright test
```

Start the local server before running Playwright. Use `TENTH_BROWSER_URL` to point the browser tests at another test instance. The [test report](docs/TEST_REPORT.md) records the SQLite, MariaDB, and Chromium results, including concurrent redemption and the end-to-end loyalty workflow.

## Documentation

- **Start here** · [Offline buyer handbook](Documentation/index.html) · [Configuration](Installation/CONFIGURATION.md) · [Backup and restore](Installation/BACKUP_RESTORE.md)
- **Using Tenth** · [Business owner guide](Documentation/BUSINESS_GUIDE.md) · [Staff guide](Documentation/STAFF_GUIDE.md) · [Customer guide](Documentation/USER_GUIDE.md) · [Operator guide](Documentation/ADMIN_GUIDE.md)
- **Engineering** · [Architecture](docs/ARCHITECTURE.md) · [Database](docs/DATABASE.md) · [Browser API](docs/API.md) · [Security](docs/SECURITY.md)

**Release status.** This repository contains the development preview. The install archive passed a clean MariaDB setup. Full localization coverage, physical QR camera testing, SMTP delivery, accessibility, and representative shared-hosting validation remain release gates. The screenshots show the running application with fictional demo data. See the [release checklist](docs/RELEASE_CHECKLIST.md), [known limitations](KNOWN_LIMITATIONS.md), and [third-party notices](Legal/THIRD_PARTY_NOTICES.md).
