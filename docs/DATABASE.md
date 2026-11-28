# Database and ownership

```text
businesses ──< branches ──< staff accounts and invitations
           ├──< programs ──< memberships >── users
           │                 ├──< earned_rewards ──< reward_tokens
           │                 └──< loyalty_transactions
           │                 └──< program_versions (owned by programs)
           ├──< audit_logs
           ├──< payments
           └── subscriptions >── subscription_plans
users ──< notifications
users ─── account_factors
```

A membership is unique for a user and program. Its balance is updated alongside the append-only transaction ledger. The membership keeps the enrolled target and reward. Branch eligibility and program availability remain operational controls. Token digests are unique, expire and track consumption. The ledger's unique tenant-scoped request key and fingerprint constrain repeat delivery. Payment references are unique within each business.

Foreign keys constrain the owning records. Customer closure anonymizes the account while preserving ledger links. Database dumps may contain customer information and must be retained privately. Read the migrations for indexes, nullability and framework-owned storage tables.
