# cPanel deployment

## Point the domain at public/

1. In MultiPHP Manager, select a PHP version accepted by the package. In the extension selector, enable the extensions listed in Installation. Confirm the PHP CLI used by cron has the same extensions and version.
2. Use MySQL Database Wizard to create an empty database and dedicated user. Assign that user privileges on this one database, including the privileges required to create and alter tables, indexes and foreign keys. Save the full cPanel-prefixed names.
3. Enable a valid HTTPS certificate for the domain. Extract the package **outside public_html**, for example into /home/account/tenth/. Set the domain document root to /home/account/tenth/Application/public in Domains. Only public/ should be web-accessible.
4. Follow the installation guide. Set the deployment account and PHP process as owners or group members with write access to storage/ and bootstrap/cache/. Keep .env readable only by the account and the application process. Follow the wizard's access requirements during setup.
5. Use Cron Jobs to schedule the exact CLI binary and application path. Visit the actual HTTPS domain and test login, a static asset and a customer enrollment before permitting live transactions. [cPanel Domains](https://docs.cpanel.net/cpanel/domains/domains/)

## When the main domain has a fixed document root

Prefer an addon domain or subdomain whose document root the host can set to Application/public. On a restricted main domain, keep the entire Application/ private. Copy only the **contents of Application/public/**, including .htaccess, to public_html. Replace the copied index.php with a small launcher. Set the absolute path to the private checkout.

```php
<?php
require '/home/account/tenth/Application/public/index.php';
```

For public_html/install/index.php, use the same arrangement with the private installer target. Keep any installer assets in the corresponding public directory.

```php
<?php
require '/home/account/tenth/Application/public/install/index.php';
```

The included entry points use their own source directory to locate the private application. Copy new public assets when upgrading and retain the launchers. A release that adds a public entry point requires reviewing this arrangement. Ask the host to provide a suitable document root if its open_basedir policy blocks private includes. Verify that /.env, /composer.json and /storage/logs/laravel.log do not serve their contents. No cPanel account was available for an end-to-end hosting test.
