# VEEPRO VPN

VEEPRO VPN workspace with the original application preserved alongside a
parallel Laravel/MySQL production migration.

## Production migration

The deployable PHP application is in [`veepro-laravel/`](veepro-laravel/). It
uses Laravel 12, Blade, Eloquent/PDO, Sanctum, Stripe PHP, Laravel Mail, and
MySQL/MariaDB. It does not require Node.js at runtime and does not use Prisma,
PostgreSQL, Redis, or SQLite.

Follow [`veepro-laravel/docs/DEPLOYMENT.md`](veepro-laravel/docs/DEPLOYMENT.md)
for Hostinger deployment. Run `php artisan veepro:db-check --json` on the
authorized Hostinger PHP runtime before switching the document root. The live
domain has not been cut over from Hostinger's parked-domain configuration.

## Current workspace

The repository contains the existing Next.js preview in `apps/extension`, the Vite MV3 build client in `apps/extension-client`, and the NestJS API in `apps/api`:

- Home / connect state
- Locations with search, region filters, and server selection
- Usage dashboard
- Plan comparison
- Profile
- Settings with explicit backend/setup states
- Responsive extension-style shell matching the references

Runtime screens do not claim live proxy connectivity, authoritative billing measurements, or configured account data when those backend services are unavailable. The API uses Prisma/MySQL, and Stripe, SMTP, and proxy gateway integrations remain external configuration requirements.

## Run

```bash
npm install
npm run dev
```

This builds and starts a stable production preview. Then open [http://localhost:3005](http://localhost:3005). The admin preview is at [http://localhost:3005/admin](http://localhost:3005/admin). Port 3005 is intentional so an older process on port 3000 cannot serve stale HTML/CSS. `npm run build` verifies the production bundle without starting the server.

To bootstrap an administrator without hardcoded credentials, set `VEEPRO_ADMIN_EMAIL`, `VEEPRO_ADMIN_PASSWORD` (12+ characters), and optionally `VEEPRO_ADMIN_NAME`, then run `node scripts/bootstrap-admin.mjs`. The command creates or updates only the explicitly supplied account and assigns the existing `SUPER_ADMIN` role.

## API and database setup

Copy `.env.example` to `.env`, configure a reachable MySQL 8.4 database, then run:

```bash
npm run db:generate
npm run db:migrate
npm run db:seed
npm run dev:api
```

The API listens on port 3006 by default. `GET /api/v1/health` is a process health check and `GET /api/v1/health/database` performs a real `SELECT 1` through Prisma.

## Diagnostics and extension build

```bash
npm run doctor
npm run build:extension
npm run watch:extension
npm run package:extension
npm run verify:extension
```

The unpacked MV3 output is:

`/Users/mymacbook/Downloads/Data_One/Developing/Web Apps/Chrome Extensions/VPN/apps/extension/dist`

Load that directory from `chrome://extensions` → Developer mode → Load unpacked. The current worker is guarded and reports `SETUP_REQUIRED` until an authenticated backend-issued proxy configuration exists; it will not route traffic or claim protection without one.

After changing source, run `npm run build:extension` (or `npm run package:extension`), then manually click Reload for the unpacked extension in `chrome://extensions`. Chrome does not automatically reload an installed unpacked extension after a filesystem rebuild. The ZIP is written to `ZERO-Proxy-extension.zip`.

## Original application (preserved for compatibility)

`apps/api` hosts the NestJS REST endpoints, `apps/extension` contains the preview/admin UI, `apps/extension-client` produces the MV3 popup, and `packages/database` holds Prisma/MySQL migrations and seed data. See `.env.example` and `IMPLEMENTATION_STATUS.md` for the configuration contract and verified blockers.

Do not use the original `npm run db:migrate` or Prisma deployment workflow for
the Laravel cutover. The original source remains recoverable until the Laravel
acceptance matrix passes.
