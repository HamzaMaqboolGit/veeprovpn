ALTER TABLE `Package`
  ADD COLUMN `stripeProductId` VARCHAR(191) NULL,
  ADD COLUMN `stripeMonthlyPriceId` VARCHAR(191) NULL,
  ADD COLUMN `stripeYearlyPriceId` VARCHAR(191) NULL;
