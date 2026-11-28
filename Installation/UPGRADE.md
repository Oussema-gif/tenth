# Upgrade an existing installation

Read the release notes and specific migration requirements before choosing a maintenance window. Keep your current source tree, assets, database and encryption key recoverable. Release packages may be checkpoints with known limitations. Run the upgrade on a restored staging copy first.

1. Record the installed version and commit, `php -v`, database version and `php artisan migrate:status`. Test a fresh backup by restoring it.
2. Put the live app into maintenance mode, pause scheduler and workers, and let in-flight writes finish. Extract the new release in a separate private directory. Copy the current .env, private application data and installer completion state into the new deployment.
3. If using a source archive, run `composer install --no-dev --prefer-dist --optimize-autoloader` against the release lockfile. The installation-ready archive includes its PHP dependencies and built assets. Verify the web and CLI PHP version and extensions.
4. Run `php artisan config:clear`, `php artisan migrate --force` and `php artisan config:cache` against the intended database. Never regenerate APP_KEY during an upgrade.
5. Switch the document root or release symlink to the new public/. Check login, a program's enrollment URL, a member's balance, a sample reward history and the scheduled task list. Resume workers, scheduler and public traffic.
6. If migrations or verification fail, keep writes paused. Restore the previous release **and the matching database snapshot** before resuming. Do not assume a previous code version understands a newer schema. If live writes already occurred, preserve that database and reconcile them before restoring.
