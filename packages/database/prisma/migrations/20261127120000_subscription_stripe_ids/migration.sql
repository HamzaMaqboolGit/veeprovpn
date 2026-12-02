ALTER TABLE `Subscription`
  ADD COLUMN `stripeSubscriptionId` VARCHAR(191) NULL,
  ADD COLUMN `stripeCustomerId` VARCHAR(191) NULL;

CREATE UNIQUE INDEX `Subscription_stripeSubscriptionId_key` ON `Subscription`(`stripeSubscriptionId`);
