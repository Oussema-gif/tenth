# Troubleshooting

## Blank page or server error

Check the PHP error log, storage/logs and the web server error log. Verify that CLI and web PHP have matching extensions, vendor/autoload.php exists and storage/ and bootstrap/cache/ are writable. Keep APP_DEBUG=false on a public host. A PHP version mismatch can surface before Laravel starts.

## HTML loads with missing styles or scripts

Check for public/build/manifest.json and its referenced bundle files. Point the domain at public/, clear any stale development public/hot marker and transfer the entire compiled build from the same release. A localhost Vite URL in source HTML usually means a dev marker was uploaded.

## Login returns a session or 419 error

Open the canonical HTTPS domain, check APP_URL, session cookie domain and secure flag, database session migrations, system time and cookie permissions. Clear config cache after changes and open a fresh private window. Verify PHP can write the selected session store. Keep Laravel's CSRF protection enabled.

## Database or migrations fail

Check MySQL host, socket or port, extension pdo_mysql, credentials and privileges on the dedicated database. Inspect migrate:status. A partially applied database requires a backup and a review of its migration state before it is reused. Never run migrate:fresh or database resets on a live loyalty ledger.

## The camera does not open

Use the actual HTTPS origin or localhost, allow camera permission in browser and device settings and close other apps using the camera. Select the manual-code workflow when camera access is unavailable. A photographed reward token may already be spent or expired. The member can open the live reward and request another eligible token.

## Email is missing

Check MAIL_MAILER and the provider's SMTP authentication and encryption settings. A log driver writes locally. Check the queue worker and failed jobs, mail quarantine, and the verified sender identity. Redact email addresses and reset tokens from any support attachment.

## Where do I get help?

Use the support tab or receipt channel supplied by the seller at purchase. Include release version, PHP and database versions, browser, reproduction steps, expected behavior and redacted error output. Keep real customer records, database dumps and credentials out of public tickets.
