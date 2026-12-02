# ZERO Proxy feature status

| Feature | Frontend | Backend | Persistence | Auth | Tests | Status |
| --- | --- | --- | --- | --- | --- | --- |
| Home preview | Yes | No | No | No | Build only | EXTERNAL CONFIGURATION REQUIRED |
| Locations | Yes, demo data | No | No | No | Build only | INCOMPLETE |
| Usage | Yes, demo data | No | No | No | Build only | INCOMPLETE |
| Plans | Yes, demo cards | No | No | No | Build only | INCOMPLETE |
| Profile | Yes, demo data | No | No | No | Build only | INCOMPLETE |
| Settings | Yes, local component state | No | No | No | Build only | INCOMPLETE |
| Admin dashboard | Yes, demo UI | No | No | No | Build only | INCOMPLETE |
| Admin location matrix | Yes, local component state | No | No | No | Build only | INCOMPLETE |
| Admin packages | Yes, demo UI | No | No | No | Build only | INCOMPLETE |
| Admin feature manager | Yes, demo UI | No | No | No | Build only | INCOMPLETE |
| Admin payments settings | Yes, status-only UI | No | No | No | Build only | EXTERNAL CONFIGURATION REQUIRED |
| Real proxy engine | No | No | No | No | Not runnable | EXTERNAL CONFIGURATION REQUIRED |
| Authentication | No | No | No | No | Not runnable | EXTERNAL CONFIGURATION REQUIRED |
| MySQL/Prisma | No | No | No | No | Not runnable | EXTERNAL CONFIGURATION REQUIRED |
| Stripe | No | No | No | No | Not runnable | EXTERNAL CONFIGURATION REQUIRED |
| MV3 packaging | No | N/A | N/A | N/A | Not runnable | INCOMPLETE |

## Verification performed

- `npm run build`: passed.
- `npm run lint`: configuration was added; rerun after dependency installation to verify lint output.
- No end-to-end or real integration tests are claimed because the required services are absent.
