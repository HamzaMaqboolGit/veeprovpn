# VEEPRO Laravel deployment

## Existing database

1. Select PHP 8.3 or newer for the Hostinger website. Verify from the website directory with `php -v`.
2. Point the Hostinger document root at `veepro-laravel/public` (only `public/` is web-accessible).
   The committed `.hostinger/site.json` records `veeprovpn.store` as a PHP target with
   `public` as its document root; it does not contain credentials.
3. Copy `.env.example` to `.env` outside the public directory.
4. Set `APP_KEY`, `APP_URL`, `PROXY_CREDENTIALS_KEY`, and the individual `DB_*` variables. Replace the example `DB_HOST=127.0.0.1` with the exact MySQL hostname shown for this database in Hostinger if hPanel provides a host such as `db531.hstgr.io`; do not infer the host from the website domain. `DATABASE_URL` and `DATABASE_ADMIN_URL` are not used. Keep `PROXY_CREDENTIALS_KEY` stable after any credentials have been encrypted.
5. Run `composer install --no-dev --optimize-autoloader --no-interaction`.
6. Run `php artisan migrate --force`; the Laravel migrations are additive and create only framework infrastructure tables (`sessions`, cache/jobs, and Sanctum tokens).
7. Run `php artisan veepro:db-check --json` and require a real `SELECT 1` result, no missing tables/columns, and no missing required settings before enabling traffic.
8. Run `php artisan veepro:seed-system`; it inserts only missing roles, permissions, settings, packages, and system email templates. Existing values, prices, flags, relationships, and customized templates are never overwritten.
9. Run `php artisan veepro:seed-geography` to add missing countries/regions without replacing existing rows.
10. Create an administrator interactively: `php artisan veepro:admin-create admin@example.com --name="VEEPRO Admin"`.
11. Run `php artisan optimize` after `.env` and migrations are final, then smoke-test `/`, `/api/v1/health`, and `/api/v1/health/database`.
12. Run `php artisan veepro:proxy-check --json` to verify enabled proxy hosts and ports. It never prints proxy credentials; a non-zero exit means at least one enabled endpoint is unreachable.
13. Do not run `migrate:fresh`, `db:wipe`, or any command that drops existing tables.

Runtime integrations read cached Laravel configuration after `optimize`: Stripe keys,
the webhook secret, SMTP fallback values, `PROXY_CREDENTIALS_KEY`, and `BACKUP_DIR`
must be present before caching. The controllers do not read `.env` directly at request
time, so changing any of these values requires `php artisan optimize` again.

Frontend assets are compiled before upload with `npm ci && npm run build` and are committed under `public/build`; Node.js is not required as a Hostinger production runtime. A Git-based deployment therefore includes the verified assets without running `npm start` on Hostinger.

## Fresh installation

Create an empty MySQL database and import `database/sql/VEEPRO-database-schema.sql`, then import `database/sql/seeds.sql`. The seed file is idempotent and creates only required system roles, permissions, settings, packages, and system email templates; it creates no administrator, user, location, proxy, payment, or subscription records. The Laravel migrations then add only the framework support tables needed for sessions, queues/cache, and Sanctum tokens. Never import either SQL file over an existing production database without a verified backup and an explicit migration plan.

## Deployment ZIP

`veepro-laravel-hostinger.zip` is a PHP deployment bundle containing the Laravel
application, Composer `vendor/` dependencies, compiled `public/build/` assets,
SQL files, and deployment documentation. It intentionally excludes `.env`,
`node_modules/`, tests, and Git metadata. Upload and extract it outside the
public directory, then point the website document root at its `public/` folder.

## Administrator initialization

The bootstrap command prompts for the password, hashes it with Laravel's hasher, and upserts only the administrator role assignment. It never prints or stores the password in command arguments.

## Database diagnostic output

`php artisan veepro:db-check --json` performs both a direct native PDO `SELECT 1` and a Laravel database `SELECT 1`, then checks the legacy tables, required columns, and required system settings. The JSON includes the host, port, database, username, PDO class, and MySQL error code, but never includes the password. Do not treat the check as successful unless both `connection` and `native_pdo.connection` are `true` and the table/column/settings lists contain no missing entries.

## Cron

Use Hostinger cron for scheduled work where persistent workers are unavailable:

```text
* * * * * cd /path/to/veepro-laravel && php artisan schedule:run >> /dev/null 2>&1
```

For queued mail, webhook follow-up, and other database-backed jobs, add a second
minute cron entry. It exits after the queue is empty or after 50 seconds, so it
does not require a persistent worker:

```text
* * * * * cd /path/to/veepro-laravel && php artisan veepro:queue >> storage/logs/queue-cron.log 2>&1
```

The original application remains outside this directory until API, admin, Stripe, SMTP, extension, and proxy acceptance tests pass. The current Laravel migration is not yet a production replacement; run the acceptance matrix before switching the Hostinger document root. No production connection was tested from this workspace.
