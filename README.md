# Tenth

Tenth is a self-hosted loyalty platform for independent businesses. Merchants publish stamp and points programs, customers enroll into a browser wallet, and authorized staff award credit and redeem rewards.

## Run locally

Requires PHP 8.3+, Composer and Node 24+. Production deployments serve compiled assets without Node.

```sh
composer install
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm run build
php artisan serve --host=127.0.0.1 --port=8765
```

Open [Tenth](http://127.0.0.1:8765). Register a business or configure `TENTH_DEMO=true` in the local environment and open `/demo` to try the synthetic demo. Run `php artisan tenth:create-operator` for a private platform operator account.

Installation packages expect a dedicated MySQL-compatible database and the web document root set to `Application/public`. Open [the buyer handbook](Documentation/index.html) for setup, use and deployment. See [release status](PROJECT_STATUS.md) and [known limitations](KNOWN_LIMITATIONS.md) before deploying.
