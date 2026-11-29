# Web server, scheduler and workers

Provision HTTPS, an empty dedicated InnoDB database, PHP-FPM or the host's supported PHP handler, writable framework directories and storage for backups. This package targets a domain root. The built assets assume paths such as /build/. Initial planning allowances of 256 MB PHP memory and 500 MB free disk are estimates. Size persistent database, logs, media and separate backups against actual usage. A clean archive smoke test covers only the environment listed in the test report.

Use the adjacent Apache or Nginx example after replacing the example domain, paths, certificate files and PHP socket. Never expose the directory containing artisan, composer.json or .env as the document root. Run the server's configuration check (`apachectl configtest` or `nginx -t`) before reloading it. Follow the separate cPanel guide for a fixed document root. [Laravel deployment guide](https://laravel.com/docs/13.x/deployment)

## Scheduled work

Add the following crontab entry with your host's PHP path and absolute application path. Store its log outside public/. Review `php artisan schedule:list` for the jobs actually present in this release.

```cron
* * * * * cd /srv/tenth/Application && /usr/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

Use a supervised `php artisan queue:work database --sleep=3 --tries=3 --timeout=60` process for queued tasks on a VPS. The worker timeout must be less than the database queue retry_after interval. An alternative for shared hosts allowing minute cron is a bounded worker with a lock such as the example below. Configure log rotation.

```cron
* * * * * cd /srv/tenth/Application && flock -n storage/framework/queue-worker.lock /usr/bin/php artisan queue:work database --stop-when-empty --max-time=45 --timeout=30 --tries=3 >> storage/logs/queue.log 2>&1
```

Check `php artisan queue:failed` when mail or deferred work is delayed. Inspect the failure and fix its cause before retrying an individual job. PHP's development server serves local validation only. The package does not require Redis, Docker or a persistent Node process. [Laravel queues](https://laravel.com/docs/13.x/queues)

## Temporary public review demo on Render

Create a **Web Service** using the repository and choose the **Docker** runtime and **Free** instance. Keep the Dockerfile path at `./Dockerfile`, leave Root Directory blank, and use `/up` for the health check. The container uses the host-provided app URL, generates an application key at startup, and migrates a local SQLite database. It exposes sample roles at `/demo` and blocks regular account creation and login.

Use the service's public HTTPS URL followed by `/demo`. Free services can sleep and restart, and the SQLite file is disposable. Keep this setup for sample data only. The separate buyer ZIP has the regular installation workflow.

For a local container check over HTTP:

```sh
docker build -t tenth-review-demo .
docker run --rm -p 127.0.0.1:8767:10000 -e SESSION_SECURE_COOKIE=false tenth-review-demo
```
