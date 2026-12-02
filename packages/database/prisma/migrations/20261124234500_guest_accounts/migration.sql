CREATE TABLE `GuestAccount` (
  `id` VARCHAR(191) NOT NULL,
  `userId` VARCHAR(191) NOT NULL,
  `installationId` VARCHAR(191) NOT NULL,
  `sessionTokenHash` VARCHAR(191) NOT NULL,
  `packageId` VARCHAR(191) NOT NULL,
  `bandwidthAllowanceBytes` BIGINT NULL,
  `bandwidthConsumedBytes` BIGINT NOT NULL DEFAULT 0,
  `expiresAt` DATETIME(3) NOT NULL,
  `status` VARCHAR(191) NOT NULL DEFAULT 'ACTIVE',
  `createdAt` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  `lastActiveAt` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE INDEX `GuestAccount_userId_key` (`userId`),
  UNIQUE INDEX `GuestAccount_installationId_key` (`installationId`),
  UNIQUE INDEX `GuestAccount_sessionTokenHash_key` (`sessionTokenHash`),
  INDEX `GuestAccount_status_expiresAt_idx` (`status`, `expiresAt`),
  PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `GuestAccount` ADD CONSTRAINT `GuestAccount_userId_fkey` FOREIGN KEY (`userId`) REFERENCES `User`(`id`) ON DELETE CASCADE ON UPDATE CASCADE;
ALTER TABLE `GuestAccount` ADD CONSTRAINT `GuestAccount_packageId_fkey` FOREIGN KEY (`packageId`) REFERENCES `Package`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
