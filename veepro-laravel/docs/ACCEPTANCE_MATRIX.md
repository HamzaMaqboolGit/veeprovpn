# VEEPRO Laravel acceptance matrix

This matrix is intentionally evidence-based. A local build is not treated as proof of a Hostinger production connection.

| Gate | Evidence in this workspace | Status |
|---|---|---|
| Laravel application boots | `php artisan test`, public availability feature tests | Passed locally: 23 tests / 423 assertions |
| Production assets compile | `npm run build`, committed `public/build/` manifest and files | Passed locally; PHP-only deployment artifact is committed |
| API route parity foundation | `php artisan route:list --path=api/v1`, `VeeproApiContractTest` | 162 routes present; legacy route assertions pass; Stripe webhook is database-guarded |
| Legacy SQL preserved | `database/sql/VEEPRO-database-schema.sql`, original Prisma schema inventory | Exact 53-model/53-table match; no missing or extra legacy tables |
| Non-destructive existing-DB migration | `2026_12_03_000000_verify_veepro_compatibility.php` | Additive only |
| Real MySQL authentication | `php artisan veepro:db-check --json` against Hostinger | Not run from this workspace |
| Required tables and columns | `VeeproDbCheck` | Implemented; production result pending |
| Admin authentication | Sanctum and `User` model | Local route/static checks only |
| Full Blade admin behavior | `resources/views/admin/*`, `AdminModuleController`, `VeeproAdminModulesTest` | Dashboard, all sidebar module routes, and guarded CRUD/read-only workflows are present; page-specific visual parity remains pending |
| Chrome extension contract | Existing extension source plus `/api/v1` routes | Route foundation present; live extension test pending |
| Stripe Checkout/webhooks | `PaymentController` | Code present; real Stripe test pending |
| SMTP delivery | `EmailController`, encrypted DB settings | Code present; real SMTP test pending |
| Campaigns/notifications | Config/admin controllers and campaign event storage | Code present; live acceptance pending |
| Proxy authorization/connection | Laravel requires a real HTTP CONNECT/SOCKS handshake before allocating a `CONNECTED` session; the MV3 worker applies HTTP/SOCKS settings | Verify browser egress, release semantics, provider telemetry and real usage accounting |
| Hostinger PHP deployment | `docs/DEPLOYMENT.md`, `.hostinger/site.json`, `VeeproDeploymentArtifactTest` | PHP target, public entrypoint, rewrite rules, and compiled assets verified locally; Hostinger cutover not executed |

## Required production evidence before cutover

1. Run `php artisan veepro:db-check --json` on the authorized Hostinger PHP runtime.
2. Confirm the result has `connection: true`, no missing tables, no missing columns, and no missing settings.
3. Run authenticated read-only API smoke tests against the imported database.
4. Run Stripe test-mode webhook and checkout tests, SMTP test delivery, and proxy-provider tests.
5. Only then point the Hostinger document root at `veepro-laravel/public`.
