CREATE TABLE `CouponRedemption` (
  `id` VARCHAR(191) NOT NULL,
  `couponId` VARCHAR(191) NOT NULL,
  `userId` VARCHAR(191) NULL,
  `installationId` VARCHAR(191) NULL,
  `stripeCheckoutSessionId` VARCHAR(191) NULL,
  `redeemedAt` DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE INDEX `CouponRedemption_stripeCheckoutSessionId_key` (`stripeCheckoutSessionId`),
  INDEX `CouponRedemption_couponId_userId_redeemedAt_idx` (`couponId`, `userId`, `redeemedAt`),
  INDEX `CouponRedemption_couponId_installationId_redeemedAt_idx` (`couponId`, `installationId`, `redeemedAt`),
  PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
