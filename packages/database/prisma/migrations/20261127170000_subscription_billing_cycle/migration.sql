ALTER TABLE `Subscription`
  ADD COLUMN `billingCycle` VARCHAR(16) NOT NULL DEFAULT 'monthly';
