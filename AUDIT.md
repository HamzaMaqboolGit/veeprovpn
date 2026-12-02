# ZERO Proxy implementation audit

Audit date: 2026-11-24

## Scope and evidence

The repository was inspected with `rg --files`, the Next.js routes were enumerated, and `npm run build` / `npm run lint` were executed. The repository currently contains only `apps/extension`, which is a Next.js browser preview. There are no Chrome MV3 manifest/service-worker files, Fastify API, Prisma schema/migrations, MySQL client, Stripe SDK/webhook route, proxy adapter, public website, or separate admin application.

## Findings

| Priority | Area | Finding | Status |
| --- | --- | --- | --- |
| Critical | Proxy | No MV3 manifest, background service worker, `chrome.proxy` integration, proxy provider adapter, credentials, or connectivity verifier exists. | External implementation required |
| Critical | Backend | No Fastify API or server routes exist. Frontend does not make API requests. | External implementation required |
| Critical | Database | No Prisma schema, migrations, seed, or MySQL connection exists. | External implementation required |
| Critical | Billing | No Stripe SDK, checkout, portal, webhook verification, or subscription synchronization exists. | External implementation required |
| High | Authentication | No login/register/session/token/email verification implementation exists. | External implementation required |
| High | Admin | `/admin` is a client-only demo console. It has no persistence, authorization, CRUD API, or admin login. | Incomplete |
| High | Extension routes | Only `/` and `/admin` exist. Splash, auth, notifications, devices, billing, profile editing, password change, and account deletion routes are absent. | Incomplete |
| High | Data integrity | Home, usage, locations, plans, profile, and dashboard values are hardcoded demo values. | Repaired for honesty on Home; remaining pages incomplete |
| Medium | Error handling | No centralized API client, loading/error boundary, toast service, or backend error mapping exists. | Incomplete |
| Medium | Extension packaging | No Chrome extension manifest or popup build target exists, so localhost is not an installable MV3 extension. | Incomplete |
| Medium | QA | No unit, integration, Playwright, or extension tests exist. | Incomplete |
| Low | Lint | `next lint` was interactive and failed without a config. | Fixed |
| Low | Preview truthfulness | The preview initially rendered a connected state, public IP, latency, and bandwidth without a proxy. | Fixed on Home |

## Repairs made in this audit pass

- Added non-interactive Next ESLint configuration and dependencies.
- Kept the production build passing.
- Changed the Home preview to a disconnected/setup-required state.
- Removed fake Home public IP, latency, bandwidth, and speed values.
- Added a visible development-preview notice explaining that Chrome proxy APIs are unavailable outside the extension.
- Added `FEATURE_STATUS.md` to track end-to-end readiness.

## External blockers

The missing backend, database, Stripe, authentication, and proxy infrastructure cannot be safely fabricated in a UI-only repository. Completing those items requires MySQL credentials/schema ownership, Stripe test keys and webhook secret, SMTP configuration, an authorized proxy provider or self-hosted proxy fleet, and a decision on the authentication/session contract.
