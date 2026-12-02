# VEEPRO implementation status

Last verified: 2026-11-27

## Verified in the current workspace

- MySQL Prisma schema and migrations: 10 migrations deployed, no pending migrations.
- Admin authentication, session validation, server-side role/permission checks, and audit logging.
- Admin navigation for the original modules plus Offers & Campaigns, Coupon Codes, User Feedback, and Integrations.
- Campaign CRUD, scheduling fields, audience/trigger/frequency filtering, analytics aggregation, image upload, and light/dark preview colors.
- Coupon validation, redemption limits, Stripe identifiers, campaign attribution, and verified webhook purchase attribution.
- Extension promotional banner/modal, Plans-page campaign trigger, dismissal/impression/click telemetry, and feedback submission.
- Package/location operational fields, explicit BigInt bandwidth conversion, and catalog mutation audit coverage.
- CSV export and import validation with mapped-column preview/confirmation and error report download.
- Opaque modal/drawer surfaces, independent extension scrolling, dark/light theme variables, and fixed bottom navigation.
- Production API/admin/extension builds and MV3 package verification.
- Profile account editing now persists through authenticated `PUT /api/v1/auth/profile` and records an audit event.
- Profile identity text is overflow-safe and the plan section exposes only state-appropriate actions.
- Profile Account security now exposes the existing validated password-change flow; successful changes revoke active sessions server-side.
- Admin generic record forms now provide human-readable labels, native selects for enumerated values, and accessible toggle switches.
- Admin API requests now use `NEXT_PUBLIC_API_URL`, with localhost only as the development fallback.
- The packaged extension client now also honors `NEXT_PUBLIC_API_URL` at build time.
- `/auth/me` now returns the real selected package pricing/currency/allowance and aggregated persisted usage bytes; Profile renders those values without fabricated statistics.
- MV3 packaging now accepts either `VEEPRO_API_BASE_URL` or `NEXT_PUBLIC_API_URL` for runtime API configuration.
- API CORS now permits configured web origins and `chrome-extension://` clients while omitting CORS permission for unconfigured websites; behavior was verified on a temporary API instance.
- Account deletion now refuses active, trialing, or past-due subscriptions instead of deleting subscription records; the extension surfaces the server explanation.
- Shared admin configuration forms now translate internal keys into professional labels and choose control types for colors, URLs, email/password fields, numbers, and Boolean switches.
- Appearance branding fields now use size-limited image upload controls with previews and persist through the existing settings API.
- Profile Account security now lists real active sessions and supports authenticated per-session revocation.
- Shared CRUD tables and detail drawers now use human-readable headers, status badges, formatted dates, currency values, and readable bandwidth units.
- Package detail drawers now include a customer-facing package preview with price, allowance, connection limit, and recommendation state.
- Profile billing history now loads persisted invoices from `/auth/invoices`; receipt URLs are resolved server-side through `/auth/invoices/:id/receipt` and remain protected by JWT ownership checks.
- Subscription billing cycle is now persisted in MySQL, propagated through Checkout/webhooks and subscription changes, and rendered accurately in Profile instead of always displaying monthly pricing.
- Added a dedicated Integrations configuration module to the admin navigation with persisted provider endpoint, authentication, enablement, and masked credential fields.
- Extension session restoration and guest initialization use bounded five-second requests so offline APIs cannot leave the splash screen indefinitely.
- Admin settings reads now use the same centralized secret classifier as writes, preventing stored API keys from being returned unmasked.

## Verification commands

```sh
npm run db:generate
npm run db:migrate
npm run lint
npm run build:api
npm run build:admin
npm run package:extension
npm run verify:extension
npm run doctor
npm run verify:admin-modules
npm run acceptance:smoke
```

The acceptance smoke suite currently covers 12 checks, including MySQL health, public catalogs, campaign event validation, feedback validation, invoice authentication, receipt authentication, and MV3 invariants.

For deployment, set `NEXT_PUBLIC_API_URL` to the public API base before `npm run build:admin`; do not use the localhost fallback in production.

## Not claimed as live-verified

- Stripe Checkout, recurring billing, refunds, and webhooks require configured Stripe test credentials.
- SMTP delivery requires configured SMTP credentials.
- Proxy connection and gateway health require authorized proxy infrastructure.
- Full browser coverage of every admin CRUD action and a production installed-extension session still requires a running browser test environment.
- Large streaming/asynchronous CSV jobs and complete enterprise-grade workflows across every admin module remain under active implementation.
- Full visual screenshots for every route and live Stripe/SMTP/proxy workflows remain dependent on configured credentials and browser/runtime access.
