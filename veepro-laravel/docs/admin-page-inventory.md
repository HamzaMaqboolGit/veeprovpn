# VEEPRO admin page inventory

The Laravel admin surface is split between a dedicated Users page and the shared resource workspace. All module routes are protected by the existing database-availability, authentication and administrator middleware.

## Browser-verified module routes

The following routes were opened against the local Laravel server at 1440px after the redesign pass. Each returned HTTP 200 and reported `document.documentElement.scrollWidth === innerWidth`.

`users`, `admin-users`, `guest-accounts`, `devices`, `locations`, `countries`, `regions`, `proxy-servers`, `proxy-sessions`, `server-health`, `packages`, `feature-manager`, `payments`, `subscriptions`, `invoices`, `refunds`, `usage-analytics`, `usage-records`, `bandwidth-usage`, `notifications`, `support-tickets`, `appearance`, `vpn-settings`, `integrations`, `email-smtp`, `email-templates`, `general-settings`, `database-infrastructure`, `backups-restore`, `system-health`, `roles-permissions`, `audit-logs`, `offers-campaigns`, `popup-templates`, `coupon-codes`, `coupon-redemptions`, `user-feedback`, `campaign-events`, `email-delivery-logs`, `login-attempts`, and `stripe-webhook-events`.

## Rendering status

- `users`: dedicated purpose-built page with real summary queries, filters, pagination and create/edit drawer.
- All other modules: shared resource workspace with responsive heading, live record count, search, sort, contained table scrolling, human-readable labels, safe value masking, row actions and drawer-based create/edit forms where the existing controller permits writes.
- Specialized operational panels remain available for SMTP diagnostics, Stripe diagnostics, campaign analytics, role permissions, ticket replies and backups.

This inventory records local browser verification only. Stripe, SMTP, proxy health and Hostinger production behavior still require the corresponding real credentials and environment.
