# Configuration

Use .env beside artisan for site-specific values. Make a private backup of this file. Replace the example domain, database identifiers and mail settings with values from your own providers. The package ships compiled web assets. Node and an external font service are unnecessary at runtime.

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://loyalty.example.com
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tenth
DB_USERNAME=tenth_app
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SESSION_ENCRYPT=true
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
TENTH_DEMO=false
```

Set DB_PASSWORD privately. The installer or key:generate creates APP_KEY once. Preserve it through upgrades and restores. Do not paste production configuration, keys, QR tokens or raw logs into support requests. Match the domain and HTTPS scheme to the actual public entry point. Explicitly configure trusted reverse proxies to match your own network if TLS terminates upstream.

During staging use log mail or a private mail catcher. For production supply MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS and MAIL_FROM_NAME as appropriate to the provider. Verify actual receipt and link domains for a password reset before inviting customers. Mail logs can contain personal data and reset links. Restrict and rotate them.

After changing environment settings run `php artisan config:clear` followed by `php artisan config:cache` from the application directory. Restart persistent queue workers using `php artisan queue:restart`. Keep demo mode on a separate hostname and database.

The scheduler also queues a reminder for active rewards approaching their expiry. Deliveries use the queue worker and honor in-app and email preferences. A console operator can run `php artisan tenth:remind` to check due rewards.
