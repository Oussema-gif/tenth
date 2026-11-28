# Install Tenth

Tenth runs on a PHP web host and a database you control. Use the install archive for a host without Composer. Use the source archive to maintain the code and rebuild it on a development machine. **Read the known limitations and test report before entrusting customer data to this build.**

## Check your host

Use a supported PHP 8.3 or later release compatible with the lockfile, with PDO MySQL, ctype, curl, DOM, fileinfo, filter, hash, mbstring, OpenSSL, PCRE, PDO, session, tokenizer and XML. Use InnoDB and utf8mb4. Target MySQL 8 or compatible MariaDB. Consult the archive test report for the actual versions exercised. SQLite is useful for local development. The web setup flow requires MySQL or MariaDB. Obtain HTTPS, cron access, a private application directory and a dedicated empty database. [Framework requirements](https://laravel.com/docs/13.x/deployment)

## Install from the web wizard

1. Compare the ZIP hash to the adjacent .sha256 file using `sha256sum -c Tenth-…zip.sha256` in the download directory. Extract the package into private storage. Point the website's document root to **Application/public**. If you use cPanel, read its guide first.
2. The install archive includes the PHP vendor tree and the production frontend build. With the source archive, change into Application and run `composer install --no-dev --prefer-dist --optimize-autoloader`. Run `composer check-platform-reqs --no-dev` if Composer is installed on the host.
3. Allow the application process to write storage/, bootstrap/cache/ and, temporarily during setup, the application root for creating .env. Keep public users away from private directories. Do not make them world-writable.
4. From the Application directory, run `php tools/enable-installer.php` in the hosting account's private terminal. It prints a setup key valid for 30 minutes. Keep the terminal private. On a new installation leave .env absent until the wizard completes.
5. Open **/install/** over HTTPS. Review System requirements. Enter the setup key, real public URL, database host, port, name and dedicated credentials. Supply your operator name, email and a new 12–72-byte password. Test connection. Password inputs clear after each response. Re-enter them before choosing Install Tenth.
6. Complete setup and log in at /login with the new operator account. Verify /install/ now returns a closed response. Restrict write access to the application root again while retaining necessary framework permissions.
7. Configure SMTP, scheduler and queue processing, then create a merchant, publish a program, enroll a customer, award a stamp and verify the result. Demo mode must be explicitly enabled on a separate test deployment.

## Manual installation

For an empty database, install dependencies and compiled assets as above. Copy .env.example to .env in the application root, set the actual database connection, production environment, HTTPS URL, secure session cookie and mail settings. Then run these commands from that directory.

```sh
php artisan key:generate --force
php artisan migrate --force
php artisan tenth:create-operator
php artisan config:cache
```

The operator command asks for a new name, unused email and password in a private terminal. The application key is generated **only for a fresh installation**. An existing .env closes the install wizard. Verify /up responds and sign in to the platform area. If you modify frontend source on a development machine, use the Node version declared in package.json, run `npm ci` and `npm run build`, then deploy the complete public/build tree.

## Recover an interrupted setup

If the installer failed after creating .env, keep that file and key. Inspect framework and server logs privately, make a backup of the partly migrated database and correct configuration or permissions. Run `php artisan config:clear` and `php artisan migrate:status`. If a database migration only partly applied (possible on MySQL DDL), inspect the affected migration and schema before retrying. For an isolated first install with no real records, a **new** empty database is a safer recovery target. Retain the original until the operator confirms recovery.

After resolving the cause, run `php artisan migrate --force` and, if the first operator was never created, `php artisan tenth:create-operator`. Validate login and the health endpoint. An existing administrator email will be rejected by the command. Use password recovery for an existing operator. Never expose installer keys, database dumps or your .env file in a support ticket.
