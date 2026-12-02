# VEEPRO admin implementation checklist

Updated: 2026-11-26

## Browser-verified routes

All 22 registered admin routes render without the former placeholder screen, and the browser automation pass confirmed zero `.detail-json` raw-response blocks:

1. Dashboard — live aggregate metrics from `/admin/dashboard`
2. Users — persisted user listing
3. Locations — create/edit/archive catalog CRUD
4. Proxy Servers — create/edit/archive catalog CRUD
5. Packages — create/edit/archive/duplicate catalog CRUD
6. Feature Manager — reusable MySQL-backed create/edit/delete table
7. Payments — persisted configuration form and Stripe price/configuration fields; live operations require credentials
8. Subscriptions — Stripe-backed change, cancel-at-period-end, immediate-cancel and resume operations
9. Usage & Analytics — persisted bandwidth records and totals
10. Notifications — reusable MySQL-backed create/edit/delete table
11. Support Tickets — MySQL-backed ticket and conversation entities with protected create/update/message/delete routes
12. Appearance — persisted branding/theme configuration form
13. VPN Settings — persisted operational configuration form
14. Email & SMTP — persisted SMTP configuration form, connection verification and test-email delivery; delivery requires credentials
15. Email Templates — MySQL-backed template entities with protected create/update/delete routes
16. General Settings — persisted global settings form
17. Database & Infrastructure — server-side configuration status
18. Backups & Restore — protected storage configuration state
19. System Health — verified MySQL/API checks plus explicit external-service configuration states
20. Admin Users — authenticated user listing
21. Roles & Permissions — reusable MySQL-backed create/edit/delete table
22. Audit Logs — persisted authentication events, server-side filters and CSV export

## Verified commands

- `npm run build:admin`
- `npm run build:api`
- `npm run build:extension`
- `npm run verify:extension`
- `npm run acceptance:smoke`
- Browser navigation through all 22 menu items

## Honest external dependencies

Stripe, SMTP, proxy gateway health, ticket delivery, and protected backup storage are not marked live until their credentials/services are configured and a real request succeeds. Database credentials remain server-side and are never returned to the browser.
