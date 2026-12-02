import { resolveDatabaseConfig } from '../database-config';
resolveDatabaseConfig();
import { PrismaClient } from '@prisma/client';
import { config } from 'dotenv';
import { resolve } from 'node:path';
config({ path: resolve(process.cwd(), '../../.env') });
const db = new PrismaClient();
async function main() {
  const admin = await db.role.upsert({ where: { name: 'ADMIN' }, update: {}, create: { name: 'ADMIN' } });
  const superAdmin = await db.role.upsert({ where: { name: 'SUPER_ADMIN' }, update: {}, create: { name: 'SUPER_ADMIN' } });
  for (const name of ['admin.manage', 'dashboard.read', 'users.read', 'users.write', 'locations.read', 'locations.write', 'servers.read', 'servers.write', 'packages.read', 'packages.write', 'features.read', 'features.write', 'notifications.read', 'notifications.write', 'subscriptions.read', 'usage.read', 'support.read', 'support.write', 'email_templates.read', 'email_templates.write', 'settings.read', 'settings.write', 'audit-logs.read', 'admin_users.read', 'admin_users.write', 'roles.read', 'roles.write', 'permissions.read', 'infrastructure.read', 'health.read', 'backups.read', 'backups.write']) {
    const permission = await db.permission.upsert({ where: { name }, update: {}, create: { name } });
    await db.rolePermission.upsert({ where: { roleId_permissionId: { roleId: admin.id, permissionId: permission.id } }, update: {}, create: { roleId: admin.id, permissionId: permission.id } });
    await db.rolePermission.upsert({ where: { roleId_permissionId: { roleId: superAdmin.id, permissionId: permission.id } }, update: {}, create: { roleId: superAdmin.id, permissionId: permission.id } });
  }
  for (const [key, value] of [['applicationName', 'VEEPRO VPN'], ['maintenanceMode', false], ['minimumSupportedVersion', '0.1.0']] as const) {
    await db.globalSetting.upsert({ where: { key }, update: {}, create: { key, value } });
  }
  for (const plan of [
    { name: 'VEEPRO Free', slug: 'free', description: 'Free locations only', monthlyPrice: 0, yearlyPrice: 0, bandwidthBytes: BigInt(2 * 1024 * 1024 * 1024), deviceLimit: 1, displayOrder: 0 },
    { name: 'VEEPRO Plus', slug: 'plus', description: 'Premium locations', monthlyPrice: 4.99, yearlyPrice: 29.99, unlimitedBandwidth: true, deviceLimit: 3, popular: true, displayOrder: 1 },
    { name: 'VEEPRO Max', slug: 'max', description: 'All eligible locations and priority support', monthlyPrice: 8.99, yearlyPrice: 59.99, unlimitedBandwidth: true, deviceLimit: 10, active: false, displayOrder: 2 },
  ]) {
    await db.package.upsert({ where: { slug: plan.slug }, update: {}, create: plan });
  }
  const freePackage = await db.package.findUniqueOrThrow({ where: { slug: 'free' }, select: { id: true } });
  await db.globalSetting.upsert({ where: { key: 'defaultFreePackageId' }, update: { value: freePackage.id }, create: { key: 'defaultFreePackageId', value: freePackage.id } });
  for (const [key, value] of [['guestAccessEnabled', true], ['guestPackageSlug', 'free'], ['guestSessionDurationDays', 30], ['guestBandwidthGb', 1]] as const) {
    await db.globalSetting.upsert({ where: { key }, update: { value }, create: { key, value } });
  }
  const emailLayout = (content: string, cta?: string) => `<!doctype html><html><body style="margin:0;background:#eef3f8;font-family:Arial,sans-serif;color:#172a46"><div style="padding:28px 12px"><div style="max-width:620px;margin:auto;background:#fff;border-radius:18px;overflow:hidden"><header style="padding:26px 30px;border-bottom:1px solid #e5ebf2"><img src="{{application_logo}}" alt="{{application_name}}" style="height:38px;vertical-align:middle"><strong style="font-size:24px;margin-left:10px;vertical-align:middle">{{application_name}}</strong></header><main style="padding:34px 30px;font-size:16px;line-height:1.65">${content}${cta ? `<p style="margin:28px 0"><a href="{{${cta}_url}}" style="background:#172a46;color:#fff;text-decoration:none;border-radius:10px;padding:13px 22px;display:inline-block;font-weight:bold">${cta}</a></p>` : ""}</main><footer style="padding:24px 30px;border-top:1px solid #e5ebf2;color:#687b96;font-size:12px;text-align:center">{{application_name}} · <a href="{{privacy_policy_url}}">Privacy Policy</a> · <a href="{{terms_url}}">Terms</a> · <a href="{{support_url}}">Support</a></footer></div></div></body></html>`;
  const templates = [
    ['Welcome email','Welcome to {{application_name}}','account','WELCOME','Hi {{first_name}},<br><br>Your account is ready. Welcome to {{application_name}}!','Get Started','welcome'],
    ['Email verification','Verify your email address','security','EMAIL_VERIFICATION','Hi {{first_name}},<br><br>Please verify your email address to secure your account.','Verify email','verification'],
    ['Password reset','Reset your password','security','PASSWORD_RESET','Hi {{first_name}},<br><br>We received a request to reset your password. This link expires soon.','Reset password','password_reset'],
    ['Password changed','Your password was changed','security','PASSWORD_CHANGED','Hi {{first_name}},<br><br>Your password was changed successfully. If this was not you, contact {{support_email}} immediately.'],
    ['Subscription activated','Your subscription is active','billing','SUBSCRIPTION_ACTIVATED','Hi {{first_name}},<br><br>Your {{package_name}} subscription is now active.'],
    ['Payment successful','Payment received','billing','PAYMENT_SUCCESSFUL','Hi {{first_name}},<br><br>We received your payment of {{currency}} {{payment_amount}}.'],
    ['Payment failed','Action required: payment failed','billing','PAYMENT_FAILED','Hi {{first_name}},<br><br>Your payment could not be processed. Please update your payment method.','Update payment','billing'],
    ['Subscription renewal','Your subscription renewed','billing','SUBSCRIPTION_RENEWAL','Hi {{first_name}},<br><br>Your subscription renewed on {{renewal_date}}.'],
    ['Subscription expiring','Your subscription is expiring','billing','SUBSCRIPTION_EXPIRING','Hi {{first_name}},<br><br>Your subscription expires on {{expiry_date}}.','Manage subscription','subscription'],
    ['Subscription cancelled','Your subscription was cancelled','billing','SUBSCRIPTION_CANCELLED','Hi {{first_name}},<br><br>Your subscription has been cancelled.'],
    ['Subscription resumed','Your subscription resumed','billing','SUBSCRIPTION_RESUMED','Hi {{first_name}},<br><br>Your subscription is active again.'],
    ['Package changed','Your package was changed','billing','PACKAGE_CHANGED','Hi {{first_name}},<br><br>Your package is now {{package_name}}.'],
    ['Data allowance warning','You are running low on data','usage','DATA_ALLOWANCE_WARNING','Hi {{first_name}},<br><br>You have {{remaining_data_allowance}} remaining.'],
    ['Data allowance reached','Your data allowance was reached','usage','DATA_ALLOWANCE_REACHED','Hi {{first_name}},<br><br>Your data allowance has been reached.'],
    ['Support ticket created','We received your support request','support','SUPPORT_TICKET_CREATED','Hi {{first_name}},<br><br>Your support ticket {{ticket_reference}} has been created.'],
    ['Support ticket reply','New reply to your support ticket','support','SUPPORT_TICKET_REPLY','Hi {{first_name}},<br><br>There is a new reply on ticket {{ticket_reference}}.','View ticket','support'],
    ['Account deleted','Your account was deleted','security','ACCOUNT_DELETED','Hi {{first_name}},<br><br>Your {{application_name}} account has been deleted.'],
  ] as const;
  const vars = ['user_name','first_name','user_email','application_name','application_logo','package_name','subscription_price','currency','payment_amount','renewal_date','expiry_date','verification_url','password_reset_url','support_email','ticket_reference','remaining_data_allowance','website_url'];
  for (const [name, subject, category, trigger, body, cta, ctaKey] of templates) {
    const html = emailLayout(`<h1 style="font-size:28px;margin-top:0">${subject.replace(/\{\{[^}]+\}\}/g, '')}</h1><p>${body}</p>`, cta);
    const text = body.replace(/<br\s*\/?>(?=\s*)/gi, '\n').replace(/<[^>]+>/g, '');
    await db.emailTemplate.upsert({ where: { name }, update: {}, create: { name, subject, defaultSubject: subject, category, trigger, variables: vars, htmlContent: html, textContent: text, defaultHtmlContent: html, defaultTextContent: text, enabled: true, isSystem: true } });
  }
}
main().finally(() => db.$disconnect());
