ALTER TABLE `Notification`
  ADD COLUMN `campaignId` VARCHAR(191) NULL,
  ADD COLUMN `couponCode` VARCHAR(191) NULL,
  ADD COLUMN `ctaLabel` VARCHAR(191) NULL,
  ADD COLUMN `targetAudience` VARCHAR(191) NOT NULL DEFAULT 'EVERYONE',
  ADD COLUMN `expiresAt` DATETIME(3) NULL,
  ADD INDEX `Notification_campaignId_scheduledAt_expiresAt_idx` (`campaignId`, `scheduledAt`, `expiresAt`),
  ADD CONSTRAINT `Notification_campaignId_fkey` FOREIGN KEY (`campaignId`) REFERENCES `Campaign`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;
