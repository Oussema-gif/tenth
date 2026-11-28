# Back up and restore

Back up the production database, .env (including APP_KEY), private uploaded files in storage/app and the exact application release. Store encrypted backups outside the website and limit access. Record backup time, application version, database version and SHA-256. Keep a separate protected copy. Restore tests should use a private hostname and isolated database with mail disabled.

## Take a consistent snapshot

1. Schedule a short maintenance window. Suspend the scheduler and the worker supervisor. Allow active jobs and database writes to finish, then enter maintenance mode using `php artisan down`.
2. Use your host's database backup tool or the appropriate dump utility for its engine. For MySQL using a protected client option file, an example is `mysqldump --defaults-extra-file=/secure/tenth-client.cnf --single-transaction --quick --no-tablespaces tenth > /secure/backup/tenth.sql`. For MariaDB use the corresponding mariadb-dump command. Use a private destination with restrictive permissions. Avoid passwords in command history.
3. Snapshot the files and .env while application writes are stopped. Retain installer completion state outside runtime caches. Run `php artisan up`, resume workers and scheduling, then confirm normal traffic.
4. Verify that the dump is readable, protected at rest and checksum-matches after transfer.

## Restore into a new database and path

1. Disable outbound mail, scheduler and workers on the restore host. Extract a matching release and restore storage/app, installer completion state and the backed-up encryption key. Set the staging hostname and credentials for an **empty** restore database.
2. Import the dump using the host's SQL import function or `mysql --defaults-extra-file=/secure/restore-client.cnf tenth_restore < /secure/backup/tenth.sql`. Do not import over the only live database.
3. Verify database versions with `php artisan migrate:status`. Review row counts, business boundaries, member balances and reward states. Confirm the customer wallet and merchant history against a known sample. Invalidate sessions if a secret exposure prompted the restore.
4. Check assets, authenticated access and scheduled work before switching traffic. Keep the previous database and environment available until sign-off. If transactions occurred after the backup point, reconcile them with the operator before reopening redemptions.
