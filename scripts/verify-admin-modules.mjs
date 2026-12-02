import { readFileSync } from "node:fs";
import { resolve } from "node:path";
import { fileURLToPath } from "node:url";

const root = resolve(fileURLToPath(new URL("..", import.meta.url)));
const source = readFileSync(resolve(root, "apps/extension/app/admin/page.tsx"), "utf8");
const required = [
  "Dashboard", "Users", "Locations", "Proxy Servers", "Packages",
  "Feature Manager", "Payments", "Subscriptions", "Usage & Analytics",
  "Notifications", "Support Tickets", "Appearance", "VPN Settings",
  "Email & SMTP", "Email Templates", "General Settings",
  "Database & Infrastructure", "Backups & Restore", "System Health",
  "Admin Users", "Roles & Permissions", "Audit Logs",
  "Offers & Campaigns", "Coupon Codes", "User Feedback", "Integrations",
];
const missing = required.filter((name) => !source.includes(`["${name}"`));
if (source.includes("function Read(") || source.includes("<Read ")) {
  console.error("MISSING purpose-built admin rendering: generic Read renderer remains");
  process.exit(1);
}
if (missing.length) {
  console.error(`MISSING admin modules: ${missing.join(", ")}`);
  process.exit(1);
}
console.log(`PASS admin module coverage: ${required.length} required modules present`);
