# Operate the platform

Sign in with the operator account created by the installer or manual CLI. Open /admin. The Overview counts businesses, users, programs and recorded redemptions in the operator's environment. Opening administration and making configuration changes creates audit events. The demonstration operator has a restricted view.

## Configure the service

In Settings, enter the platform name, support contact, footer text, default locale and currency. Review the service's privacy and contact copy against your actual business practices before inviting merchants. Set whether plans are enforced. Maintenance mode affects merchant and customer access, so choose a window and keep an operator session available. Set SMTP privately in the hosting environment and test a recovery message.

## Plans, limits and payments

Open Plans to edit customer, branch and program limits, trial length and monthly or annual pricing. Enter prices in integer minor currency units. Check the permitted unlimited setting in the form before saving. Open a business to compare its actual usage with its assigned plan. Set the plan, billing interval, state and renewal date after confirming the business's agreement. A grace period affects access and should match the operator's published terms.

Use the payment form to record money received through your separate collection process. Enter the amount, ISO currency, received date and a unique reference. This operation records a payment, without charging a card. Do not store payment-card numbers in references. Review subscription changes and the audit history when handling a dispute.

Use the business status control to suspend or reactivate a business. Before suspending a live business, identify the correct account and explain the impact to its operator. Check the audit trail and confirm the resulting access state. An owner manages staff and day-to-day rewards without platform access.

## Demonstration and support

Enable TENTH_DEMO=true only in a dedicated demo deployment with its own database and safe mail transport. Open /demo to select a role. A new visitor session creates a private collection of fictional businesses and ledger history. Use another browser context for an independent demonstration. The scheduler runs a daily prune of older demo groups. Administrators can run `php artisan tenth:prune-demo --hours=24` on the demo deployment. Retain the default TENTH_DEMO=false for production.

Check the buyer handbook's troubleshooting and backup guides before upgrades or support sessions. For a lost operator password use the recovery email. An authorized host operator can create an additional operator with the private CLI if recovery email is unavailable.
