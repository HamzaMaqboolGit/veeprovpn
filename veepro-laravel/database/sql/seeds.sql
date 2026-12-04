-- VEEPRO system seed data for a fresh installation.
-- Run after VEEPRO-database-schema.sql and before the first admin login.
-- This file is idempotent and does not create an administrator, user, proxy,
-- country, region, location, subscription, payment, or other fake runtime data.

INSERT IGNORE INTO `Role` (`id`, `name`) VALUES
  ('veepro-role-admin', 'ADMIN'),
  ('veepro-role-super-admin', 'SUPER_ADMIN');

INSERT IGNORE INTO `Permission` (`id`, `name`) VALUES
  ('veepro-perm-admin-manage', 'admin.manage'),
  ('veepro-perm-dashboard-read', 'dashboard.read'),
  ('veepro-perm-users-read', 'users.read'),
  ('veepro-perm-users-write', 'users.write'),
  ('veepro-perm-locations-read', 'locations.read'),
  ('veepro-perm-locations-write', 'locations.write'),
  ('veepro-perm-servers-read', 'servers.read'),
  ('veepro-perm-servers-write', 'servers.write'),
  ('veepro-perm-packages-read', 'packages.read'),
  ('veepro-perm-packages-write', 'packages.write'),
  ('veepro-perm-features-read', 'features.read'),
  ('veepro-perm-features-write', 'features.write'),
  ('veepro-perm-notifications-read', 'notifications.read'),
  ('veepro-perm-notifications-write', 'notifications.write'),
  ('veepro-perm-subscriptions-read', 'subscriptions.read'),
  ('veepro-perm-usage-read', 'usage.read'),
  ('veepro-perm-support-read', 'support.read'),
  ('veepro-perm-support-write', 'support.write'),
  ('veepro-perm-email-read', 'email_templates.read'),
  ('veepro-perm-email-write', 'email_templates.write'),
  ('veepro-perm-settings-read', 'settings.read'),
  ('veepro-perm-settings-write', 'settings.write'),
  ('veepro-perm-audit-read', 'audit-logs.read'),
  ('veepro-perm-admin-users-read', 'admin_users.read'),
  ('veepro-perm-admin-users-write', 'admin_users.write'),
  ('veepro-perm-roles-read', 'roles.read'),
  ('veepro-perm-roles-write', 'roles.write'),
  ('veepro-perm-permissions-read', 'permissions.read'),
  ('veepro-perm-infrastructure-read', 'infrastructure.read'),
  ('veepro-perm-health-read', 'health.read'),
  ('veepro-perm-backups-read', 'backups.read'),
  ('veepro-perm-backups-write', 'backups.write');

INSERT IGNORE INTO `RolePermission` (`roleId`, `permissionId`)
SELECT r.`id`, p.`id`
FROM `Role` r CROSS JOIN `Permission` p
WHERE r.`name` IN ('ADMIN', 'SUPER_ADMIN');

INSERT IGNORE INTO `GlobalSetting` (`key`, `value`, `updatedAt`) VALUES
  ('applicationName', JSON_QUOTE('VEEPRO VPN'), CURRENT_TIMESTAMP(3)),
  ('maintenanceMode', 'false', CURRENT_TIMESTAMP(3)),
  ('minimumSupportedVersion', JSON_QUOTE('0.1.0'), CURRENT_TIMESTAMP(3)),
  ('guestAccessEnabled', 'true', CURRENT_TIMESTAMP(3)),
  ('guestPackageSlug', JSON_QUOTE('free'), CURRENT_TIMESTAMP(3)),
  ('guestSessionDurationDays', '30', CURRENT_TIMESTAMP(3)),
  ('guestBandwidthGb', '1', CURRENT_TIMESTAMP(3));

INSERT IGNORE INTO `Package`
  (`id`, `name`, `slug`, `description`, `monthlyPrice`, `yearlyPrice`, `currency`, `bandwidthBytes`, `unlimitedBandwidth`, `deviceLimit`, `active`, `popular`, `displayOrder`)
VALUES
  ('veepro-package-free', 'VEEPRO Free', 'free', 'Free locations only', 0.00, 0.00, 'USD', 2147483648, 0, 1, 1, 0, 0),
  ('veepro-package-plus', 'VEEPRO Plus', 'plus', 'Premium locations', 4.99, 29.99, 'USD', NULL, 1, 3, 1, 1, 1),
  ('veepro-package-max', 'VEEPRO Max', 'max', 'All eligible locations and priority support', 8.99, 59.99, 'USD', NULL, 1, 10, 0, 0, 2);

INSERT IGNORE INTO `GlobalSetting` (`key`, `value`, `updatedAt`)
VALUES ('defaultFreePackageId', JSON_QUOTE('veepro-package-free'), CURRENT_TIMESTAMP(3));

-- The Laravel seeder also installs the complete system email-template catalog
-- idempotently. Template bodies intentionally contain no credentials or users;
-- administrators may customize them from the admin panel after installation.
INSERT IGNORE INTO `EmailTemplate`
  (`id`, `name`, `subject`, `category`, `trigger`, `variables`, `htmlContent`, `textContent`, `defaultHtmlContent`, `defaultTextContent`, `defaultSubject`, `enabled`, `isSystem`, `updatedAt`, `createdAt`)
VALUES
  ('veepro-template-welcome', 'Welcome email', 'Welcome to {{application_name}}', 'account', 'WELCOME', JSON_ARRAY('first_name','application_name','support_email'), '<p>Hi {{first_name}},</p><p>Welcome to {{application_name}}.</p>', 'Hi {{first_name}},\n\nWelcome to {{application_name}}.', '<p>Hi {{first_name}},</p><p>Welcome to {{application_name}}.</p>', 'Hi {{first_name}},\n\nWelcome to {{application_name}}.', 'Welcome to {{application_name}}', 1, 1, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3)),
  ('veepro-template-verification', 'Email verification', 'Verify your email address', 'security', 'EMAIL_VERIFICATION', JSON_ARRAY('first_name','verification_url'), '<p>Hi {{first_name}},</p><p>Verify your email: {{verification_url}}</p>', 'Hi {{first_name}},\n\nVerify your email: {{verification_url}}', '<p>Hi {{first_name}},</p><p>Verify your email: {{verification_url}}</p>', 'Hi {{first_name}},\n\nVerify your email: {{verification_url}}', 'Verify your email address', 1, 1, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3)),
  ('veepro-template-reset', 'Password reset', 'Reset your password', 'security', 'PASSWORD_RESET', JSON_ARRAY('first_name','reset_url'), '<p>Hi {{first_name}},</p><p>Reset your password: {{reset_url}}</p>', 'Hi {{first_name}},\n\nReset your password: {{reset_url}}', '<p>Hi {{first_name}},</p><p>Reset your password: {{reset_url}}</p>', 'Hi {{first_name}},\n\nReset your password: {{reset_url}}', 'Reset your password', 1, 1, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3)),
  ('veepro-template-password-changed', 'Password changed', 'Your password was changed', 'security', 'PASSWORD_CHANGED', JSON_ARRAY('first_name','application_name'), '<p>Hi {{first_name}},</p><p>Your password was changed.</p>', 'Hi {{first_name}},\n\nYour password was changed.', '<p>Hi {{first_name}},</p><p>Your password was changed.</p>', 'Hi {{first_name}},\n\nYour password was changed.', 'Your password was changed', 1, 1, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3)),
  ('veepro-template-subscription-active', 'Subscription activated', 'Your subscription is active', 'billing', 'SUBSCRIPTION_ACTIVATED', JSON_ARRAY('first_name','package_name'), '<p>Hi {{first_name}},</p><p>Your {{package_name}} subscription is active.</p>', 'Hi {{first_name}},\n\nYour {{package_name}} subscription is active.', '<p>Hi {{first_name}},</p><p>Your {{package_name}} subscription is active.</p>', 'Hi {{first_name}},\n\nYour {{package_name}} subscription is active.', 'Your subscription is active', 1, 1, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3)),
  ('veepro-template-payment-success', 'Payment successful', 'Payment received', 'billing', 'PAYMENT_SUCCESSFUL', JSON_ARRAY('first_name','payment_amount'), '<p>Hi {{first_name}},</p><p>Payment received: {{payment_amount}}.</p>', 'Hi {{first_name}},\n\nPayment received: {{payment_amount}}.', '<p>Hi {{first_name}},</p><p>Payment received: {{payment_amount}}.</p>', 'Hi {{first_name}},\n\nPayment received: {{payment_amount}}.', 'Payment received', 1, 1, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3)),
  ('veepro-template-support-created', 'Support ticket created', 'We received your support request', 'support', 'SUPPORT_TICKET_CREATED', JSON_ARRAY('first_name','ticket_number'), '<p>Hi {{first_name}},</p><p>We received support ticket {{ticket_number}}.</p>', 'Hi {{first_name}},\n\nWe received support ticket {{ticket_number}}.', '<p>Hi {{first_name}},</p><p>We received support ticket {{ticket_number}}.</p>', 'Hi {{first_name}},\n\nWe received support ticket {{ticket_number}}.', 'We received your support request', 1, 1, CURRENT_TIMESTAMP(3), CURRENT_TIMESTAMP(3));
