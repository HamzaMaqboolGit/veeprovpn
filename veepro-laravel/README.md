# VEEPRO Laravel migration

This directory is the parallel Laravel/MySQL replacement for the VEEPRO VPN backend. The original NestJS, Next.js, Prisma, and extension source remains outside this directory until the acceptance gates pass.

## Runtime

- PHP 8.3+
- Laravel 12
- MySQL/MariaDB through PDO
- Blade, Vite, and preserved VEEPRO admin styles
- Sanctum for extension/API tokens
- Stripe PHP SDK and Laravel Mail

Production uses individual `DB_*` variables. It does not require `DATABASE_URL`, PostgreSQL, Redis, SQLite, or a persistent Node.js process.

## Verification commands

```sh
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan veepro:db-check --json
php artisan veepro:seed-system
php artisan veepro:seed-geography
php artisan veepro:admin-create admin@example.com --name="VEEPRO Admin"
```

`veepro:db-check` is the authoritative database check. It requires a real MySQL query, required legacy tables and columns, and required system settings. It never prints database passwords.

## Deployment

Import `database/sql/VEEPRO-database-schema.sql` only into a fresh database. For an existing VEEPRO database, run only the additive Laravel migrations and idempotent seed commands. Never run `migrate:fresh`, `db:wipe`, or destructive SQL.

Set the Hostinger document root to `public/`, keep `.env` outside the public directory, and follow [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Current acceptance status

Local PHP syntax checks, Laravel tests (17 tests / 399 assertions), Composer validation, Blade cache, deployment-artifact checks, and production asset builds pass. Live Hostinger MySQL, Stripe, SMTP, provider authorization, extension, and full page-by-page Blade acceptance still require an authorized runtime. See [docs/ACCEPTANCE_MATRIX.md](docs/ACCEPTANCE_MATRIX.md) before cutover.
