import {
  IsDefined,
  IsEmail,
  IsInt,
  IsOptional,
  IsString,
  Matches,
  Min,
  MinLength,
} from "class-validator";

export class CreateAdminUserDto {
  @IsEmail() email!: string;
  @IsString() @MinLength(8) password!: string;
  @IsOptional() @IsString() name?: string;
  @IsOptional() @IsString() roleName?: string;
}

export class UserListQueryDto {
  @IsOptional() @IsString() search?: string;
  @IsOptional() @IsInt() @Min(1) page = 1;
  @IsOptional() @IsInt() @Min(1) limit = 25;
}

export class CreateProxyServerDto {
  @IsString() @MinLength(1) identifier!: string;
  @IsString() @MinLength(1) name!: string;
  @IsString() hostname!: string;
  @IsOptional() @IsString() ipAddress?: string;
  @IsInt() @Min(1) port!: number;
  @IsString() protocol!: string;
  @IsOptional() @IsString() username?: string;
  @IsOptional() @IsString() password?: string;
  @IsOptional() @IsInt() @Min(1) capacity?: number;
  @IsString() locationId!: string;
}

export class UpdateProxyServerDto {
  @IsOptional() @IsString() @MinLength(1) identifier?: string;
  @IsOptional() @IsString() @MinLength(1) name?: string;
  @IsOptional() @IsString() hostname?: string;
  @IsOptional() @IsString() ipAddress?: string;
  @IsOptional() @IsInt() @Min(1) port?: number;
  @IsOptional() @IsString() protocol?: string;
  @IsOptional() @IsString() username?: string;
  @IsOptional() @IsString() password?: string;
  @IsOptional() @IsInt() @Min(1) capacity?: number;
  @IsOptional() @IsString() locationId?: string;
  @IsOptional() enabled?: boolean;
  @IsOptional() maintenance?: boolean;
}

export class GlobalSettingDto {
  @IsString()
  @Matches(
    /^(companyName$|applicationUrl$|contactEmail$|defaultLanguage$|timezone$|registrationEnabled$|guestAccessEnabled$|emailVerificationRequired$|passwordResetEnabled$|defaultPackage$|privacyPolicyUrl$|termsOfServiceUrl$|refundPolicyUrl$|supportUrl$|applicationVersion$|applicationName|extensionManifestName$|extensionManifestShortName$|extensionManifestDescription$|maintenanceMode|maintenanceMessage|minimumSupportedVersion|appearance|stripeEnabled|stripeMode|stripePublishableKey|stripeSecretKey|stripeWebhookSecret|smtpHost|smtpPort|smtpEncryption|smtpUsername|smtpPassword|smtpSenderName|smtpSenderEmail|supportEmail|websiteUrl|defaultCurrency|Appearance\.|Payments\.|Email & SMTP\.|VPN Settings\.|Backups & Restore\.|Support Tickets\.|Email Templates\.)/,
  )
  key!: string;
  @IsDefined() value!: unknown;
}

export class CreateNotificationDto {
  @IsString() @MinLength(1) title!: string;
  @IsString() @MinLength(1) body!: string;
  @IsOptional() @IsString() scheduledAt?: string;
  @IsOptional() @IsString() campaignId?: string;
  @IsOptional() @IsString() couponCode?: string;
  @IsOptional() @IsString() ctaLabel?: string;
  @IsOptional() @IsString() targetAudience?: string;
  @IsOptional() @IsString() expiresAt?: string;
}

export class SupportTicketDto {
  @IsEmail() customerEmail!: string;
  @IsString() @MinLength(1) subject!: string;
  @IsOptional() @IsString() category?: string;
  @IsOptional() @IsString() priority?: string;
  @IsOptional() @IsString() status?: string;
  @IsOptional() @IsString() assignedAdminId?: string;
}

export class CampaignDto {
  @IsString() @MinLength(1) internalName!: string;
  @IsString() @MinLength(1) publicTitle!: string;
  @IsOptional() @IsString() subtitle?: string;
  @IsString() @MinLength(1) description!: string;
  @IsOptional() @IsString() imageUrl?: string;
  @IsOptional() @IsString() lightBackgroundColor?: string;
  @IsOptional() @IsString() darkBackgroundColor?: string;
  @IsOptional() @IsString() lightTextColor?: string;
  @IsOptional() @IsString() darkTextColor?: string;
  @IsOptional() @IsString() icon?: string;
  @IsOptional() @IsString() ctaLabel?: string;
  @IsOptional() @IsString() packageId?: string;
  @IsOptional() @IsString() couponCode?: string;
  @IsOptional() @IsString() placement?: string;
  @IsOptional() @IsString() trigger?: string;
  @IsOptional() @IsString() audience?: string;
  @IsString() startsAt!: string;
  @IsOptional() @IsString() endsAt?: string;
  @IsOptional() @IsString() timezone?: string;
  @IsOptional() @IsString() frequency?: string;
  @IsOptional() @IsInt() @Min(0) cooldownMinutes?: number;
  @IsOptional() dismissible?: boolean;
  @IsOptional() countdownEnabled?: boolean;
  @IsOptional() @IsInt() priority?: number;
  @IsOptional() active?: boolean;
  @IsOptional() @IsString() popupTemplateId?: string;
  @IsOptional() bannerEnabled?: boolean;
  @IsOptional() autoPopupEnabled?: boolean;
  @IsOptional() @IsString() bannerClickAction?: string;
  @IsOptional() @IsString() bannerExternalUrl?: string;
}

export class PopupTemplateDto {
  @IsString() @MinLength(1) name!: string;
  @IsDefined() configuration!: unknown;
  @IsOptional() active?: boolean;
  @IsOptional() @IsString() starterKey?: string;
}

export class CouponDto {
  @IsString() @MinLength(1) name!: string;
  @IsString() @MinLength(2) code!: string;
  @IsOptional() @IsString() discountType?: string;
  @IsDefined() discountValue!: number;
  @IsOptional() @IsString() currency?: string;
  @IsOptional() packageIds?: unknown;
  @IsOptional() billingCycles?: unknown;
  @IsString() startsAt!: string;
  @IsOptional() @IsString() expiresAt?: string;
  @IsOptional() @IsInt() @Min(1) maxRedemptions?: number;
  @IsOptional() @IsInt() @Min(1) maxPerCustomer?: number;
  @IsOptional() firstTimeOnly?: boolean;
  @IsOptional() @IsString() duration?: string;
  @IsOptional() active?: boolean;
}

export class FeedbackDto {
  @IsString() sentiment!: string;
  @IsOptional() @IsString() category?: string;
  @IsOptional() @IsString() message?: string;
  @IsOptional() @IsString() installationId?: string;
}

export class TicketMessageDto {
  @IsEmail() authorEmail!: string;
  @IsString() @MinLength(1) body!: string;
  @IsOptional() internal?: boolean;
}

export class EmailTemplateDto {
  @IsString() @MinLength(1) name!: string;
  @IsString() @MinLength(1) subject!: string;
  @IsString() htmlContent!: string;
  @IsString() textContent!: string;
  @IsOptional() @IsString() category?: string;
  @IsOptional() @IsString() trigger?: string;
  @IsOptional() variables?: string[];
  @IsOptional() enabled?: boolean;
}
