# VEEPRO Laravel deployment

## Existing database

1. Point the Hostinger document root at `veepro-laravel/public`.
2. Copy `.env.example` to `.env` outside the public directory.
3. Set `APP_KEY`, `APP_URL`, `PROXY_CREDENTIALS_KEY`, and the individual `DB_*` variables. `DATABASE_URL` and `DATABASE_ADMIN_URL` are not used. Keep `PROXY_CREDENTIALS_KEY` stable after any credentials have been encrypted.
4. Run `composer install --no-dev --optimize-autoloader`.
5. Run the additive Laravel migrations with `php artisan migrate --force`; these create only Laravel infrastructure tables (`sessions`, cache/jobs, and Sanctum tokens).
6. Run `php artisan veepro:db-check --json` and require a real `SELECT 1` result before enabling traffic.
7. Run `php artisan veepro:seed-system`; it inserts only missing roles, permissions, settings, packages, and system email templates. Existing values, prices, flags, relationships, and customized templates are never overwritten.
8. Run `php artisan veepro:seed-geography` to add missing countries/regions without replacing existing rows.
9. Create an administrator interactively: `php artisan veepro:admin-create admin@example.com --name="VEEPRO Admin"`.
10. Do not run `migrate:fresh`, `db:wipe`, or any command that drops existing tables.

## Fresh installation

Create an empty MySQL database and import `database/sql/VEEPRO-database-schema.sql`. The Laravel migrations then add only the framework support tables needed for sessions, queues/cache, and Sanctum tokens. Never import this file over an existing production database without a verified backup and an explicit migration plan.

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
