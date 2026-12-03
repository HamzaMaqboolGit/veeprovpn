# VEEPRO Laravel migration inventory

This directory is a parallel replacement. The original NestJS, Next.js, Prisma, extension, and mobile files remain outside `veepro-laravel/` until acceptance testing is complete.

## Current source modules and Laravel targets

| Existing capability | Existing source | Laravel replacement target | Status |
|---|---|---|---|
| Authentication, registration, login, guest sessions, refresh, logout, password reset, email verification | `apps/api/src/auth/*` | Sanctum tokens, session guards, legacy `PasswordResetToken`/`EmailVerificationToken` workflows, `AuthController`, policies | Tokens are hashed, single-use, expiring and session-revoking where applicable; SMTP acceptance remains production-gated |
| Users, admin users, roles, permissions, sessions, devices | `apps/api/src/admin/admin.controller.ts`, Prisma schema | Explicit Eloquent models and policies for existing tables | Auth and core admin APIs present; compatibility testing pending |
| Packages, features, locations, countries, regions, proxy servers | `apps/api/src/catalog/*`, `apps/api/src/admin/admin.controller.ts` | Catalog/admin controllers and Eloquent relationships | Public catalog and admin CRUD/action routes present; live-schema testing pending |
| Subscriptions, checkout, invoices, payments, coupons, Stripe webhooks | `apps/api/src/auth/auth.controller.ts`, `payments.controller.ts` | Stripe PHP SDK, transactional webhook handlers | Checkout/webhook and subscription actions present; live Stripe acceptance pending |
| Campaigns, popup templates, campaign events, notifications | `config.controller.ts`, `admin.controller.ts` | Campaign admin CRUD and `/api/v1/config/*` routes | Public and admin campaign/event/action routes present; live acceptance pending |
| SMTP, templates, delivery logs, test email | `email.service.ts`, `email.controller.ts` | Laravel Mail, encrypted settings, delivery logging | SMTP test endpoints present; template delivery and live SMTP acceptance pending |
| Support tickets, feedback, audit logs | admin/config controllers | Policies, form requests, guarded Blade module workflows, API resources | Public/admin persistence routes present; dedicated page parity and live acceptance pending |
| Usage, bandwidth, connection sessions | Prisma schema and auth/admin controllers | Eloquent services with entitlement-aware proxy allocator and extension worker | Real proxy rows are allocated only after an HTTP CONNECT/SOCKS handshake; browser egress and authoritative usage telemetry still require acceptance |
| Landing page and admin UI | `apps/extension/app/*` | Blade layouts/components with existing CSS/assets preserved | Blade landing/admin shell and CSS compiled; full page-by-page behavior conversion pending |
| Chrome extension MV3 client and worker | `apps/extension-client/*`, `apps/extension/public/*` | Keep extension client; change API base to Laravel `/api/v1` | API route parity foundation present; extension integration and proxy acceptance pending |

## Explicit remaining gates

- Run `veepro:db-check --json` with the real Hostinger MySQL credentials and confirm every required table/settings check succeeds.
- Execute authenticated extension/admin contract tests against that database without modifying production records.
- Verify Stripe test/live mode with real server-side keys, webhook signatures, subscription changes, cancellation and resume.
- Verify SMTP delivery and email-template logging.
- Verify the real proxy provider authorization, browser egress, connection release, and usage accounting. Laravel now performs a real HTTP CONNECT/SOCKS handshake before allocating a `CONNECTED` session, but authoritative provider telemetry and browser egress verification remain production gates.
- Finish page-by-page Blade conversion and responsive acceptance against the existing admin design; the current Blade module surface now supports explicit, allowlisted create/update/archive workflows where the underlying schema permits them.

## Database compatibility

The source schema contains 53 existing models/tables and two enums. Laravel must use explicit `$table` values because the schema uses Prisma-style PascalCase table names and camelCase columns. The preserved schema artifact is `database/sql/VEEPRO-database-schema.sql`.

No destructive migration is permitted. Existing-database deployment runs only the additive Laravel migrations first, then `php artisan veepro:db-check` to require a real MySQL query, all legacy tables, framework support tables, and required system settings.

## Initialization records

The Laravel `VeeproSystemSeeder` now idempotently inserts only missing `ADMIN` and `SUPER_ADMIN` roles, the permission catalog, global application/guest settings, free/plus/max packages, the default free package pointer, and system email templates. Existing settings, package values, IDs, relationships, and customized templates are preserved. The geography seed is a separate non-destructive country/region importer. No seeder truncates or resets user, billing, proxy, or audit data.
