ALTER TABLE `EmailTemplate`
  ADD COLUMN `category` varchar(191) NOT NULL DEFAULT 'account',
  ADD COLUMN `trigger` varchar(191) NOT NULL DEFAULT 'MANUAL',
  ADD COLUMN `variables` json NULL,
  ADD COLUMN `defaultHtmlContent` text NULL,
  ADD COLUMN `defaultTextContent` text NULL;

CREATE TABLE `EmailDeliveryLog` (
  `id` varchar(191) NOT NULL,
  `templateId` varchar(191) NULL,
  `recipient` varchar(191) NOT NULL,
  `status` varchar(191) NOT NULL,
  `messageId` varchar(191) NULL,
  `error` text NULL,
  `attempts` integer NOT NULL DEFAULT 1,
  `createdAt` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  INDEX `EmailDeliveryLog_templateId_createdAt_idx`(`templateId`, `createdAt`),
  INDEX `EmailDeliveryLog_status_createdAt_idx`(`status`, `createdAt`),
  PRIMARY KEY (`id`),
  CONSTRAINT `EmailDeliveryLog_templateId_fkey` FOREIGN KEY (`templateId`) REFERENCES `EmailTemplate` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
