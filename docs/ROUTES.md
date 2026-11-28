# Route and permission design

This is the implementation target. Consult the generated Laravel route list and release checklist for current coverage.

- Public routes cover the home page, feature walkthrough, use cases, pricing, FAQ, contact, terms and privacy, registration, login, recovery and business enrollment.
- Merchant routes cover overview, onboarding, programs, the card designer, customer directory, rewards, transactions, analytics, branches, team, settings and subscription.
- Staff routes cover scanner, eligible membership lookup, authorized awards, reward verification, redemption and operational history.
- Customer routes cover the wallet, card and QR detail, rewards, history, profile and notification preferences.
- Platform routes under /admin cover overview, business subscriptions and status, plans, payments, users, branding, audit history and system settings.
- /install/ is a standalone setup entry point that can operate before a Laravel application key exists.

## Permission matrix

- Anonymous visitors can read public pages, authenticate or start enrollment. Enrollment alone grants no credit.
- Customers can act on their own memberships and rewards. They cannot award credit to themselves.
- Staff can operate a scanner for their active assigned business and branch. Managers can supervise permitted branch operations. Neither role controls platform settings.
- Owners control programs, business settings, locations, invitations, exports and the business's subscription view.
- Platform administrators manage the operator database and commercial configuration in an audited area.
- Only the hosting-account operator can arm the installer. Successful setup closes the installer.
