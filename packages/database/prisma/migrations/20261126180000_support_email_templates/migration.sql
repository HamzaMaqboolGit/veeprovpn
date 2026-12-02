CREATE TABLE `SupportTicket` (
  `id` varchar(191) NOT NULL,
  `ticketNumber` varchar(191) NOT NULL,
  `customerEmail` varchar(191) NOT NULL,
  `subject` varchar(191) NOT NULL,
  `category` varchar(191) NOT NULL DEFAULT 'general',
  `priority` varchar(191) NOT NULL DEFAULT 'normal',
  `status` varchar(191) NOT NULL DEFAULT 'OPEN',
  `assignedAdminId` varchar(191) NULL,
  `createdAt` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  `updatedAt` datetime(3) NOT NULL,
  UNIQUE INDEX `SupportTicket_ticketNumber_key`(`ticketNumber`),
  INDEX `SupportTicket_status_priority_idx`(`status`, `priority`),
  INDEX `SupportTicket_customerEmail_idx`(`customerEmail`),
  PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `TicketMessage` (
  `id` varchar(191) NOT NULL,
  `ticketId` varchar(191) NOT NULL,
  `authorEmail` varchar(191) NOT NULL,
  `body` text NOT NULL,
  `internal` boolean NOT NULL DEFAULT false,
  `createdAt` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  INDEX `TicketMessage_ticketId_createdAt_idx`(`ticketId`, `createdAt`),
  PRIMARY KEY (`id`),
  CONSTRAINT `TicketMessage_ticketId_fkey` FOREIGN KEY (`ticketId`) REFERENCES `SupportTicket` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE `EmailTemplate` (
  `id` varchar(191) NOT NULL,
  `name` varchar(191) NOT NULL,
  `subject` varchar(191) NOT NULL,
  `htmlContent` text NOT NULL,
  `textContent` text NOT NULL,
  `enabled` boolean NOT NULL DEFAULT true,
  `isSystem` boolean NOT NULL DEFAULT false,
  `updatedAt` datetime(3) NOT NULL,
  `createdAt` datetime(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE INDEX `EmailTemplate_name_key`(`name`),
  PRIMARY KEY (`id`)
) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
