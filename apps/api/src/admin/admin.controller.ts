import {
  BadRequestException,
  Body,
  Controller,
  ConflictException,
  Delete,
  Get,
  Inject,
  Param,
  Post,
  Put,
  Query,
  UseGuards,
  UseInterceptors,
} from "@nestjs/common";
import { hash } from "bcryptjs";
import { createCipheriv, createDecipheriv, createHash, randomBytes } from "node:crypto";
import { execFile } from "node:child_process";
import { mkdir, readdir, stat, unlink } from "node:fs/promises";
import { basename, join } from "node:path";
import { promisify } from "node:util";
import Stripe from "stripe";
import { Prisma } from "@prisma/client";
import { DatabaseService } from "../database/database.service";
import { EmailService } from "../email.service";
import { AdminGuard } from "../auth/admin.guard";
import { AdminAuditInterceptor } from "./admin-audit.interceptor";
import {
  CreateAdminUserDto,
  CreateNotificationDto,
  CampaignDto,
  CouponDto,
  FeedbackDto,
  CreateProxyServerDto,
  EmailTemplateDto,
  GlobalSettingDto,
  SupportTicketDto,
  TicketMessageDto,
  PopupTemplateDto,
  UpdateProxyServerDto,
  UserListQueryDto,
} from "./admin.dto";

@Controller("admin")
@UseGuards(AdminGuard)
@UseInterceptors(AdminAuditInterceptor)
export class AdminController {
  constructor(@Inject(DatabaseService) private readonly db: DatabaseService, @Inject(EmailService) private readonly email: EmailService) {}
  private readonly execFile = promisify(execFile);
  private encryptCredential(value?: string) {
    if (!value) return undefined;
    const secret = process.env.PROXY_CREDENTIALS_KEY;
    if (!secret)
      throw new BadRequestException(
        "PROXY_CREDENTIALS_KEY is required to store proxy credentials",
      );
    const key = createHash("sha256").update(secret).digest();
    const iv = randomBytes(12);
    const cipher = createCipheriv("aes-256-gcm", key, iv);
    const encrypted = Buffer.concat([
      cipher.update(value, "utf8"),
      cipher.final(),
    ]);
    return `${iv.toString("base64")}.${cipher.getAuthTag().toString("base64")}.${encrypted.toString("base64")}`;
  }
  private decryptCredential(value?: string) {
    if (!value) return undefined;
    const secret = process.env.PROXY_CREDENTIALS_KEY;
    if (!secret) throw new BadRequestException("PROXY_CREDENTIALS_KEY is required to read credentials");
    const [ivText, tagText, encryptedText] = value.split(".");
    if (!ivText || !tagText || !encryptedText) throw new BadRequestException("Stored credential format is invalid");
    const decipher = createDecipheriv("aes-256-gcm", createHash("sha256").update(secret).digest(), Buffer.from(ivText, "base64"));
    decipher.setAuthTag(Buffer.from(tagText, "base64"));
    return Buffer.concat([decipher.update(Buffer.from(encryptedText, "base64")), decipher.final()]).toString("utf8");
  }
  private isSecretSetting(key: string) {
    return /secret|password|credential|token|apiKey|privateKey/i.test(key);
  }
  private validateCampaign(dto: CampaignDto) {
    const startsAt = new Date(dto.startsAt);
    const endsAt = dto.endsAt ? new Date(dto.endsAt) : undefined;
    if (Number.isNaN(startsAt.getTime()))
      throw new BadRequestException("Campaign start date is invalid");
    if (endsAt && (Number.isNaN(endsAt.getTime()) || endsAt <= startsAt))
      throw new BadRequestException("Campaign end date must be after its start date");
    for (const color of [dto.lightBackgroundColor, dto.darkBackgroundColor, dto.lightTextColor, dto.darkTextColor]) {
      if (color && !/^#[0-9a-f]{6}$/i.test(color.trim()))
        throw new BadRequestException("Campaign colors must be six-digit hex values");
    }
    if (dto.imageUrl && dto.imageUrl.length > 8_000_000)
      throw new BadRequestException("Campaign image is too large (maximum 5 MB)");
    return { startsAt, endsAt };
  }
  private validatePopupTemplate(dto: PopupTemplateDto) {
    if (!dto.configuration || typeof dto.configuration !== "object" || Array.isArray(dto.configuration))
      throw new BadRequestException("Popup template configuration must be an object");
    const config = dto.configuration as Record<string, unknown>;
    if (JSON.stringify(config).length > 250_000)
      throw new BadRequestException("Popup template configuration is too large");
    const benefits = config.benefits;
    if (benefits !== undefined && (!Array.isArray(benefits) || benefits.some((item) => typeof item !== "string" || item.length > 180)))
      throw new BadRequestException("Popup benefits must be a list of short text values");
    for (const color of [config.lightBackground, config.darkBackground, config.lightText, config.darkText, config.buttonBackground, config.buttonText]) {
      if (color !== undefined && typeof color === "string" && color && !/^(#[0-9a-f]{6}|linear-gradient\([^;]{1,300}\))$/i.test(color))
        throw new BadRequestException("Popup colors must be hex values or CSS linear gradients");
    }
    return config;
  }
  private validateCoupon(dto: CouponDto) {
    const value = Number(dto.discountValue);
    if (!Number.isFinite(value) || value <= 0)
      throw new BadRequestException("Coupon discount must be greater than zero");
    if ((dto.discountType ?? "PERCENTAGE") === "PERCENTAGE" && value > 100)
      throw new BadRequestException("Percentage discount cannot exceed 100");
    if (dto.discountType === "FIXED" && !/^[A-Z]{3}$/i.test(dto.currency ?? "USD"))
      throw new BadRequestException("Fixed discounts require a valid currency code");
    if (dto.maxRedemptions !== undefined && (!Number.isInteger(Number(dto.maxRedemptions)) || Number(dto.maxRedemptions) < 1))
      throw new BadRequestException("Maximum redemptions must be at least 1");
    if (!Number.isInteger(Number(dto.maxPerCustomer ?? 1)) || Number(dto.maxPerCustomer ?? 1) < 1)
      throw new BadRequestException("Redemptions per customer must be at least 1");
    const startsAt = new Date(dto.startsAt);
    const expiresAt = dto.expiresAt ? new Date(dto.expiresAt) : undefined;
    if (Number.isNaN(startsAt.getTime()))
      throw new BadRequestException("Coupon start date is invalid");
    if (expiresAt && (Number.isNaN(expiresAt.getTime()) || expiresAt <= startsAt))
      throw new BadRequestException("Coupon expiration must be after its start date");
    return { value, startsAt, expiresAt };
  }

  @Get("campaigns") campaigns() {
    return this.db.campaign.findMany({
      orderBy: [{ priority: "desc" }, { createdAt: "desc" }],
    });
  }
  @Post("campaigns") createCampaign(@Body() dto: CampaignDto) {
    const dates = this.validateCampaign(dto);
    const {
      internalName,
      publicTitle,
      subtitle,
      description,
      imageUrl,
      lightBackgroundColor,
      darkBackgroundColor,
      lightTextColor,
      darkTextColor,
      icon,
      ctaLabel,
      packageId,
      couponCode,
      placement,
      trigger,
      audience,
      timezone,
      frequency,
      cooldownMinutes,
      dismissible,
      countdownEnabled,
      priority,
      active,
      popupTemplateId,
      bannerEnabled,
      autoPopupEnabled,
      bannerClickAction,
      bannerExternalUrl,
    } = dto;

    try {
      return this.db.campaign.create({
        data: {
          internalName,
          publicTitle,
          subtitle: subtitle || null,
          description,
          imageUrl: imageUrl || null,
          lightBackgroundColor: lightBackgroundColor || null,
          darkBackgroundColor: darkBackgroundColor || null,
          lightTextColor: lightTextColor || null,
          darkTextColor: darkTextColor || null,
          icon: icon || null,
          ctaLabel: ctaLabel || "View offer",
          packageId: packageId || null,
          couponCode: couponCode || null,
          placement: placement || "BANNER_AND_POPUP",
          trigger: trigger || "LAUNCH",
          audience: audience || "EVERYONE",
          startsAt: dates.startsAt,
          endsAt: dates.endsAt ?? null,
          timezone: timezone || "UTC",
          frequency: frequency || "ONCE_PER_CAMPAIGN",
          cooldownMinutes: cooldownMinutes ?? 0,
          dismissible: dismissible ?? true,
          countdownEnabled: countdownEnabled ?? false,
          priority: priority ?? 0,
          active: active ?? true,
          popupTemplateId: popupTemplateId || null,
          bannerEnabled: bannerEnabled ?? true,
          autoPopupEnabled: autoPopupEnabled ?? true,
          bannerClickAction: bannerClickAction || "OPEN_POPUP_TEMPLATE",
          bannerExternalUrl: bannerExternalUrl || null,
        },
      });
    } catch (error) {
      if (typeof error === "object" && error && "code" in error && error.code === "P2002") {
        throw new ConflictException("A campaign with this internal name already exists");
      }
      throw error;
    }
  }
  @Put("campaigns/:id") updateCampaign(
    @Param("id") id: string,
    @Body() dto: CampaignDto,
  ) {
    const dates = this.validateCampaign(dto);
    const {
      internalName,
      publicTitle,
      subtitle,
      description,
      imageUrl,
      lightBackgroundColor,
      darkBackgroundColor,
      lightTextColor,
      darkTextColor,
      icon,
      ctaLabel,
      packageId,
      couponCode,
      placement,
      trigger,
      audience,
      startsAt,
      endsAt,
      timezone,
      frequency,
      cooldownMinutes,
      dismissible,
      countdownEnabled,
      priority,
      active,
      popupTemplateId,
      bannerEnabled,
      autoPopupEnabled,
      bannerClickAction,
      bannerExternalUrl,
    } = dto;
    return this.db.campaign.update({
      where: { id },
      data: {
        internalName,
        publicTitle,
        subtitle,
        description,
        imageUrl,
        lightBackgroundColor,
        darkBackgroundColor,
        lightTextColor,
        darkTextColor,
        icon,
        ctaLabel,
        packageId,
        couponCode,
        placement,
        trigger,
        audience,
        startsAt: dates.startsAt,
        endsAt: dates.endsAt ?? null,
        timezone,
        frequency,
        cooldownMinutes,
        dismissible,
        countdownEnabled,
        priority,
        active,
        popupTemplateId: popupTemplateId || null,
        bannerEnabled,
        autoPopupEnabled,
        bannerClickAction,
        bannerExternalUrl: bannerExternalUrl || null,
      },
    });
  }
  @Get("popup-templates") popupTemplates() {
    return this.db.popupTemplate.findMany({
      include: { _count: { select: { campaigns: true } } },
      orderBy: [{ active: "desc" }, { updatedAt: "desc" }],
    });
  }
  @Post("popup-templates") createPopupTemplate(@Body() dto: PopupTemplateDto) {
    const configuration = this.validatePopupTemplate(dto);
    return this.db.popupTemplate.create({
      data: {
        name: dto.name.trim(),
        configuration: configuration as Prisma.InputJsonValue,
        active: dto.active ?? true,
        starterKey: dto.starterKey?.trim() || null,
      },
    });
  }
  @Put("popup-templates/:id") updatePopupTemplate(@Param("id") id: string, @Body() dto: PopupTemplateDto) {
    const configuration = this.validatePopupTemplate(dto);
    return this.db.popupTemplate.update({ where: { id }, data: { name: dto.name.trim(), configuration: configuration as Prisma.InputJsonValue, ...(dto.active === undefined ? {} : { active: dto.active }), ...(dto.starterKey === undefined ? {} : { starterKey: dto.starterKey?.trim() || null }) } });
  }
  @Post("popup-templates/:id/duplicate") async duplicatePopupTemplate(@Param("id") id: string) {
    const source = await this.db.popupTemplate.findUnique({ where: { id } });
    if (!source) throw new BadRequestException("Popup template not found");
    return this.db.popupTemplate.create({ data: { name: `${source.name} copy`, configuration: source.configuration as Prisma.InputJsonValue, active: false } });
  }
  @Post("popup-templates/:id/activate") activatePopupTemplate(@Param("id") id: string) { return this.db.popupTemplate.update({ where: { id }, data: { active: true } }); }
  @Post("popup-templates/:id/deactivate") deactivatePopupTemplate(@Param("id") id: string) { return this.db.popupTemplate.update({ where: { id }, data: { active: false } }); }
  @Delete("popup-templates/:id") deletePopupTemplate(@Param("id") id: string) { return this.db.popupTemplate.delete({ where: { id } }); }
  @Delete("campaigns/:id") deleteCampaign(@Param("id") id: string) {
    return this.db.campaign.delete({ where: { id } });
  }
  @Get("campaigns/:id/analytics") async campaignAnalytics(
    @Param("id") id: string,
  ) {
    const groups = await this.db.campaignEvent.groupBy({
      by: ["eventType"],
      where: { campaignId: id },
      _count: { _all: true },
    });
    const purchaseEvents = await this.db.campaignEvent.findMany({
      where: { campaignId: id, eventType: "PURCHASED" },
      select: { metadata: true },
    });
    const counts = Object.fromEntries(
      groups.map((group) => [group.eventType, group._count._all]),
    );
    const impressions = counts.IMPRESSION ?? 0;
    return {
      impressions,
      clicks: counts.CLICK ?? 0,
      dismissals: counts.DISMISSED ?? 0,
      checkoutStarts: counts.CHECKOUT_STARTED ?? 0,
      successfulPurchases: counts.PURCHASED ?? 0,
      attributedRevenue: purchaseEvents.reduce((sum, event) => {
        const amount = (event.metadata as { amount?: unknown } | null)?.amount;
        return sum + (typeof amount === "number" ? amount : 0);
      }, 0),
      conversionRate: impressions
        ? Number((((counts.PURCHASED ?? 0) / impressions) * 100).toFixed(2))
        : 0,
    };
  }
  @Get("coupons") coupons() {
    return this.db.coupon.findMany({ orderBy: { createdAt: "desc" } });
  }
  @Post("coupons") async createCoupon(@Body() dto: CouponDto) {
    const couponDates = this.validateCoupon(dto);
    let stripeCouponId: string | undefined;
    let stripePromotionCodeId: string | undefined;
    if (process.env.STRIPE_SECRET_KEY) {
      const stripe = new Stripe(process.env.STRIPE_SECRET_KEY);
      const coupon = await stripe.coupons.create(
        dto.discountType === "FIXED"
          ? {
              name: dto.name,
              amount_off: Math.round(couponDates.value * 100),
              currency: (dto.currency ?? "USD").toLowerCase(),
              duration: dto.duration === "REPEATING" ? "repeating" : "once",
            }
          : {
              name: dto.name,
              percent_off: couponDates.value,
              duration: dto.duration === "REPEATING" ? "repeating" : "once",
            },
      );
      stripeCouponId = coupon.id;
      const promotion = await stripe.promotionCodes.create({
        promotion: { type: "coupon", coupon: coupon.id },
        code: dto.code.trim().toUpperCase(),
        active: dto.active ?? true,
      });
      stripePromotionCodeId = promotion.id;
    }
    return this.db.coupon.create({
      data: {
        name: dto.name.trim(),
        code: dto.code.trim().toUpperCase(),
        discountType: dto.discountType ?? "PERCENTAGE",
        discountValue: couponDates.value,
        currency: dto.currency ?? "USD",
        packageIds: dto.packageIds as any,
        billingCycles: dto.billingCycles as any,
        startsAt: couponDates.startsAt,
        expiresAt: couponDates.expiresAt ?? null,
        maxRedemptions: dto.maxRedemptions,
        maxPerCustomer: dto.maxPerCustomer ?? 1,
        firstTimeOnly: dto.firstTimeOnly ?? false,
        duration: dto.duration ?? "ONCE",
        active: dto.active ?? true,
        stripeCouponId,
        stripePromotionCodeId,
      },
    });
  }
  @Put("coupons/:id") async updateCoupon(
    @Param("id") id: string,
    @Body() dto: CouponDto,
  ) {
    const couponDates = this.validateCoupon(dto);
    const existing = await this.db.coupon.findUnique({
      where: { id },
      select: { stripePromotionCodeId: true },
    });
    if (dto.active !== undefined && existing?.stripePromotionCodeId && process.env.STRIPE_SECRET_KEY) {
      const stripe = new Stripe(process.env.STRIPE_SECRET_KEY);
      await stripe.promotionCodes.update(existing.stripePromotionCodeId, {
        active: dto.active,
      });
    }
    return this.db.coupon.update({
      where: { id },
      data: {
        name: dto.name.trim(),
        code: dto.code.trim().toUpperCase(),
        discountType: dto.discountType,
        discountValue: couponDates.value,
        currency: dto.currency,
        packageIds: dto.packageIds as any,
        billingCycles: dto.billingCycles as any,
        startsAt: couponDates.startsAt,
        expiresAt: couponDates.expiresAt ?? null,
        maxRedemptions: dto.maxRedemptions,
        maxPerCustomer: dto.maxPerCustomer,
        firstTimeOnly: dto.firstTimeOnly,
        duration: dto.duration,
        active: dto.active,
      },
    });
  }
  @Delete("coupons/:id") deleteCoupon(@Param("id") id: string) {
    return this.db.coupon.delete({ where: { id } });
  }
  @Get("feedback") async feedback() {
    const [items, total, positive, negative, reviewed, resolved] =
      await Promise.all([
        this.db.feedback.findMany({
          orderBy: { createdAt: "desc" },
          take: 500,
        }),
        this.db.feedback.count(),
        this.db.feedback.count({ where: { sentiment: "POSITIVE" } }),
        this.db.feedback.count({ where: { sentiment: "NEGATIVE" } }),
        this.db.feedback.count({ where: { reviewed: true } }),
        this.db.feedback.count({ where: { resolved: true } }),
      ]);
    return {
      items,
      summary: {
        total,
        positive,
        negative,
        reviewed,
        resolved,
        satisfaction: total ? Number(((positive / total) * 100).toFixed(2)) : 0,
      },
    };
  }
  @Put("feedback/:id") updateFeedback(
    @Param("id") id: string,
    @Body() body: { reviewed?: boolean; resolved?: boolean },
  ) {
    return this.db.feedback.update({
      where: { id },
      data: { reviewed: body.reviewed, resolved: body.resolved },
    });
  }

  @Get("users")
  async users(@Query() query: UserListQueryDto) {
    const page = Number(query.page ?? 1);
    const limit = Math.min(Number(query.limit ?? 25), 100);
    const search = query.search?.trim();
    const where = search
      ? {
          OR: [{ email: { contains: search } }, { name: { contains: search } }],
        }
      : undefined;
    const [items, total] = await Promise.all([
      this.db.user.findMany({
        where,
        select: {
          id: true,
          email: true,
          name: true,
          emailVerifiedAt: true,
          createdAt: true,
        },
        orderBy: { createdAt: "desc" },
        skip: (page - 1) * limit,
        take: limit,
      }),
      this.db.user.count({ where }),
    ]);
    return { items, page, limit, total, pages: Math.ceil(total / limit) };
  }

  @Get("admin-users")
  async adminUsers() {
    return this.db.user.findMany({
      where: {
        userRoles: {
          some: { role: { name: { in: ["ADMIN", "SUPER_ADMIN"] } } },
        },
      },
      select: {
        id: true,
        email: true,
        name: true,
        emailVerifiedAt: true,
        createdAt: true,
        updatedAt: true,
        userRoles: { select: { role: { select: { name: true } } } },
        sessions: {
          where: { revokedAt: null, expiresAt: { gt: new Date() } },
          select: { createdAt: true, expiresAt: true },
        },
      },
      orderBy: { createdAt: "desc" },
    });
  }

  @Post("admin-users")
  async createAdminUser(@Body() dto: CreateAdminUserDto) {
    const email = dto.email.trim().toLowerCase();
    const roleName = (dto.roleName ?? "ADMIN").trim().toUpperCase();
    if (!["ADMIN", "SUPER_ADMIN"].includes(roleName))
      throw new BadRequestException(
        "Administrator role must be ADMIN or SUPER_ADMIN",
      );
    const role = await this.db.role.findUnique({ where: { name: roleName } });
    if (!role)
      throw new BadRequestException(`Role ${roleName} is not configured`);
    return this.db.$transaction(async (tx) => {
      const user = await tx.user.create({
        data: {
          email,
          name: dto.name?.trim(),
          passwordHash: await hash(dto.password, 12),
        },
        select: { id: true, email: true, name: true, createdAt: true },
      });
      await tx.userRole.create({ data: { userId: user.id, roleId: role.id } });
      return { ...user, role: role.name };
    });
  }

  @Put("admin-users/:id")
  async updateAdminUser(
    @Param("id") id: string,
    @Body()
    body: {
      name?: string;
      email?: string;
      password?: string;
      roleName?: string;
    },
  ) {
    const existing = await this.db.user.findUnique({
      where: { id },
      include: { userRoles: { include: { role: true } } },
    });
    if (
      !existing ||
      !existing.userRoles.some((item) =>
        ["ADMIN", "SUPER_ADMIN"].includes(item.role.name.toUpperCase()),
      )
    )
      throw new BadRequestException("Administrator not found");
    const data: any = {};
    if (body.name !== undefined) data.name = body.name.trim();
    if (body.email !== undefined) data.email = body.email.trim().toLowerCase();
    if (body.password) data.passwordHash = await hash(body.password, 12);
    const requestedRole = body.roleName?.trim().toUpperCase();
    if (requestedRole && !["ADMIN", "SUPER_ADMIN"].includes(requestedRole))
      throw new BadRequestException(
        "Administrator role must be ADMIN or SUPER_ADMIN",
      );
    if (
      existing.userRoles.some(
        (item) => item.role.name.toUpperCase() === "SUPER_ADMIN",
      ) &&
      requestedRole === "ADMIN"
    ) {
      const count = await this.db.userRole.count({
        where: { role: { name: "SUPER_ADMIN" } },
      });
      if (count <= 1)
        throw new BadRequestException(
          "The last super administrator cannot be demoted",
        );
    }
    return this.db.$transaction(async (tx) => {
      const user = await tx.user.update({
        where: { id },
        data,
        select: {
          id: true,
          email: true,
          name: true,
          emailVerifiedAt: true,
          createdAt: true,
          updatedAt: true,
        },
      });
      if (requestedRole) {
        const role = await tx.role.findUnique({
          where: { name: requestedRole },
        });
        if (!role)
          throw new BadRequestException(
            `Role ${requestedRole} is not configured`,
          );
        await tx.userRole.deleteMany({ where: { userId: id } });
        await tx.userRole.create({ data: { userId: id, roleId: role.id } });
      }
      return user;
    });
  }

  @Delete("admin-users/:id")
  async deleteAdminUser(@Param("id") id: string) {
    const roles = await this.db.userRole.findMany({
      where: { userId: id },
      include: { role: true },
    });
    if (
      !roles.some((item) =>
        ["ADMIN", "SUPER_ADMIN"].includes(item.role.name.toUpperCase()),
      )
    )
      throw new BadRequestException("Administrator not found");
    if (roles.some((item) => item.role.name.toUpperCase() === "SUPER_ADMIN")) {
      const count = await this.db.userRole.count({
        where: { role: { name: "SUPER_ADMIN" } },
      });
      if (count <= 1)
        throw new BadRequestException(
          "The last super administrator cannot be deleted",
        );
    }
    await this.db.user.delete({ where: { id } });
    return { id, deleted: true };
  }

  @Post("users")
  async createUser(@Body() dto: CreateAdminUserDto) {
    const email = dto.email.trim().toLowerCase();
    return this.db.user.create({
      data: {
        email,
        name: dto.name?.trim(),
        passwordHash: await hash(dto.password, 12),
      },
      select: { id: true, email: true, name: true, createdAt: true },
    });
  }

  @Put("users/:id")
  async updateUser(
    @Param("id") id: string,
    @Body() body: { name?: string; email?: string; password?: string },
  ) {
    const data: any = {};
    if (body.name !== undefined) data.name = body.name.trim();
    if (body.email !== undefined) data.email = body.email.trim().toLowerCase();
    if (body.password) data.passwordHash = await hash(body.password, 12);
    return this.db.user.update({
      where: { id },
      data,
      select: {
        id: true,
        email: true,
        name: true,
        emailVerifiedAt: true,
        createdAt: true,
        updatedAt: true,
      },
    });
  }

  @Delete("users/:id")
  async deleteUser(@Param("id") id: string) {
    const administrator = await this.db.userRole.findFirst({
      where: { userId: id, role: { name: { in: ["ADMIN", "SUPER_ADMIN"] } } },
    });
    if (administrator)
      throw new BadRequestException(
        "Administrator accounts must be managed from Admin Users",
      );
    await this.db.user.delete({ where: { id } });
    return { id, deleted: true };
  }

  @Get("proxy-servers")
  proxyServers() {
    return this.db.proxyServer.findMany({
      select: {
        id: true,
        identifier: true,
        name: true,
        hostname: true,
        ipAddress: true,
        port: true,
        protocol: true,
        capacity: true,
        enabled: true,
        maintenance: true,
        locationId: true,
        location: {
          select: {
            name: true,
            country: { select: { name: true, code: true } },
          },
        },
        health: {
          orderBy: { checkedAt: "desc" },
          take: 1,
          select: { status: true, latencyMs: true, checkedAt: true },
        },
      },
      orderBy: { name: "asc" },
    });
  }

  @Post("proxy-servers")
  async createProxyServer(@Body() dto: CreateProxyServerDto) {
    return this.db.proxyServer.create({
      data: {
        identifier: dto.identifier,
        name: dto.name,
        hostname: dto.hostname,
        ipAddress: dto.ipAddress,
        port: dto.port,
        protocol: dto.protocol,
        username: dto.username,
        passwordEncrypted: this.encryptCredential(dto.password),
        capacity: dto.capacity,
        locationId: dto.locationId,
      },
      select: {
        id: true,
        identifier: true,
        name: true,
        hostname: true,
        port: true,
        protocol: true,
        capacity: true,
        enabled: true,
        maintenance: true,
        locationId: true,
      },
    });
  }

  @Put("proxy-servers/:id")
  async updateProxyServer(
    @Param("id") id: string,
    @Body() dto: UpdateProxyServerDto,
  ) {
    const { password, ...fields } = dto;
    return this.db.proxyServer.update({
      where: { id },
      data: {
        ...fields,
        ...(password === undefined
          ? {}
          : { passwordEncrypted: this.encryptCredential(password) }),
      },
      select: {
        id: true,
        identifier: true,
        name: true,
        hostname: true,
        port: true,
        protocol: true,
        capacity: true,
        enabled: true,
        maintenance: true,
        locationId: true,
      },
    });
  }

  @Delete("proxy-servers/:id")
  async archiveProxyServer(@Param("id") id: string) {
    return this.db.proxyServer.update({
      where: { id },
      data: { enabled: false, maintenance: true },
      select: { id: true, enabled: true, maintenance: true },
    });
  }

  @Get("settings") async settings() {
    const rows = await this.db.globalSetting.findMany({
      orderBy: { key: "asc" },
    });
    return rows.map((row) => ({
      ...row,
      value:
        this.isSecretSetting(row.key) && row.value
          ? "••••••••"
          : row.value,
    }));
  }

  @Get("infrastructure") async infrastructure() {
    const started = Date.now();
    let database = {
      status: "Offline",
      responseMs: 0,
      detail: "Database check failed",
    };
    try {
      await this.db.$queryRaw`SELECT 1`;
      database = {
        status: "Healthy",
        responseMs: Date.now() - started,
        detail: "MySQL connection verified",
      };
    } catch {
      database = {
        status: "Offline",
        responseMs: Date.now() - started,
        detail: "MySQL connection unavailable",
      };
    }
    return {
      environment: process.env.NODE_ENV ?? "development",
      apiVersion: "v1",
      nodeVersion: process.version,
      uptimeSeconds: Math.floor(process.uptime()),
      database,
      credentials: "Server-side credentials are protected",
    };
  }

  @Get("health")
  async health() {
    const started = Date.now();
    let database: { status: string; detail: string } = {
      status: "Offline",
      detail: "MySQL connection unavailable",
    };
    try {
      await this.db.$queryRaw`SELECT 1`;
      database = {
        status: "Healthy",
        detail: `MySQL connection verified in ${Date.now() - started}ms`,
      };
    } catch {}
    const [servers, activeServers] = await Promise.all([
      this.db.proxyServer.count(),
      this.db.proxyServer.count({
        where: { enabled: true, maintenance: false },
      }),
    ]);
    const smtpConfigured = Boolean(process.env.PROXY_CREDENTIALS_KEY);
    return {
      services: [
        {
          service: "MySQL database",
          status: database.status,
          detail: database.detail,
        },
        {
          service: "Backend API",
          status: "Healthy",
          detail: `API responding in ${Date.now() - started}ms`,
        },
        {
          service: "Stripe integration",
          status: process.env.STRIPE_SECRET_KEY
            ? "Configured"
            : "Not Configured",
          detail: process.env.STRIPE_SECRET_KEY
            ? "Secret key is configured server-side"
            : "Stripe credentials are not configured",
        },
        {
          service: "SMTP service",
          status: smtpConfigured ? "Configured" : "Not Configured",
          detail: smtpConfigured
            ? "Credential encryption is configured; run SMTP verification for delivery status"
            : "SMTP credential encryption key is not configured",
        },
        {
          service: "Proxy servers",
          status:
            activeServers > 0
              ? "Configured"
              : servers > 0
                ? "Degraded"
                : "Not Configured",
          detail: `${activeServers} active of ${servers} configured servers`,
        },
        {
          service: "File storage",
          status: process.env.BACKUP_DIR ? "Configured" : "Not Configured",
          detail: process.env.BACKUP_DIR
            ? "Backup storage directory is configured"
            : "BACKUP_DIR is not configured",
        },
      ],
    };
  }

  @Get("backups")
  async backups() {
    const directory = process.env.BACKUP_DIR;
    if (!directory)
      return {
        configured: false,
        items: [],
        message: "BACKUP_DIR is not configured on the server",
      };
    await mkdir(directory, { recursive: true });
    const entries = await readdir(directory, { withFileTypes: true });
    const items = await Promise.all(
      entries
        .filter((entry) => entry.isFile() && entry.name.endsWith(".sql"))
        .map(async (entry) => {
          const file = `${directory}/${entry.name}`;
          const info = await stat(file);
          return {
            name: entry.name,
            sizeBytes: info.size,
            createdAt: info.birthtime.toISOString(),
            status: "Available",
          };
        }),
    );
    return {
      configured: true,
      items: items.sort((a, b) => b.createdAt.localeCompare(a.createdAt)),
    };
  }

  @Post("backups")
  async createBackup() {
    const directory = process.env.BACKUP_DIR;
    const databaseUrl = process.env.DATABASE_URL;
    if (!directory || !databaseUrl)
      throw new BadRequestException(
        "BACKUP_DIR and DATABASE_URL are required for MySQL backups",
      );
    const connection = new URL(databaseUrl);
    if (connection.protocol !== "mysql:")
      throw new BadRequestException("Only MySQL backups are supported");
    await mkdir(directory, { recursive: true });
    const filename = `zero-proxy-${new Date().toISOString().replace(/[:.]/g, "-")}.sql`;
    const output = `${directory}/${filename}`;
    await this.execFile(
      "mysqldump",
      [
        "--host",
        connection.hostname,
        "--port",
        connection.port || "3306",
        "--user",
        decodeURIComponent(connection.username),
        "--single-transaction",
        "--quick",
        "--result-file",
        output,
        decodeURIComponent(connection.pathname.slice(1)),
      ],
      {
        env: {
          ...process.env,
          MYSQL_PWD: decodeURIComponent(connection.password),
        },
      },
    );
    return { name: filename, status: "Available" };
  }

  @Delete("backups/:name")
  async deleteBackup(@Param("name") name: string) {
    const directory = process.env.BACKUP_DIR;
    if (!directory)
      throw new BadRequestException(
        "BACKUP_DIR is not configured on the server",
      );
    const safeName = basename(name);
    if (safeName !== name || !safeName.endsWith(".sql"))
      throw new BadRequestException("Invalid backup name");
    const file = join(directory, safeName);
    try {
      await stat(file);
    } catch {
      throw new BadRequestException("Backup not found");
    }
    await unlink(file);
    return { ok: true, name: safeName };
  }

  @Post("settings") async saveSetting(@Body() dto: GlobalSettingDto) {
    const secret = this.isSecretSetting(dto.key);
    if (secret && (!dto.value || dto.value === "••••••••")) {
      const existing = await this.db.globalSetting.findUnique({
        where: { key: dto.key },
        select: { key: true },
      });
      if (existing) return { key: existing.key, saved: true, unchanged: true };
    }
    const value = secret
      ? this.encryptCredential(String(dto.value))
      : dto.value;
    await this.db.globalSetting.upsert({
      where: { key: dto.key },
      create: { key: dto.key, value: value as any },
      update: { value: value as any },
    });
    return { key: dto.key, saved: true };
  }

  @Post("settings/batch")
  async saveSettingsBatch(@Body() body: { settings?: Array<{ key?: string; value?: unknown }> }) {
    const settings = body?.settings;
    if (!Array.isArray(settings) || settings.length === 0)
      throw new BadRequestException("At least one setting is required");
    if (settings.length > 100)
      throw new BadRequestException("Too many settings in one request");

    const normalized = settings.map((item) => ({
      key: String(item?.key ?? ""),
      value: item?.value,
    }));
    for (const item of normalized) {
      if (!item.key) throw new BadRequestException("Setting key is required");
      // Reuse the same DTO contract as the single-setting endpoint.
      const valid = /^(companyName$|applicationUrl$|contactEmail$|defaultLanguage$|timezone$|registrationEnabled$|guestAccessEnabled$|emailVerificationRequired$|passwordResetEnabled$|defaultPackage$|privacyPolicyUrl$|termsOfServiceUrl$|refundPolicyUrl$|supportUrl$|applicationVersion$|applicationName|extensionManifestName$|extensionManifestShortName$|extensionManifestDescription$|maintenanceMode|maintenanceMessage|minimumSupportedVersion|appearance|stripeEnabled|stripeMode|stripePublishableKey|stripeSecretKey|stripeWebhookSecret|smtpHost|smtpPort|smtpEncryption|smtpUsername|smtpPassword|smtpSenderName|smtpSenderEmail|supportEmail|websiteUrl|defaultCurrency|Appearance\.|Payments\.|Email & SMTP\.|VPN Settings\.|Backups & Restore\.|Support Tickets\.|Email Templates\.)/.test(item.key);
      if (!valid) throw new BadRequestException(`Unsupported setting key: ${item.key}`);
      if (item.value === undefined) throw new BadRequestException(`${item.key}: a value is required`);
      if (['registrationEnabled', 'guestAccessEnabled', 'emailVerificationRequired', 'passwordResetEnabled', 'maintenanceMode'].includes(item.key) &&
          typeof item.value !== 'boolean')
        throw new BadRequestException(`${item.key}: choose enabled or disabled`);
    }

    const saved = await this.db.$transaction(async (tx) => {
      const results: Array<{ key: string; saved: boolean; unchanged?: boolean }> = [];
      for (const item of normalized) {
        const secret = this.isSecretSetting(item.key);
        if (secret && (!item.value || item.value === "••••••••")) {
          const existing = await tx.globalSetting.findUnique({ where: { key: item.key }, select: { key: true } });
          results.push({ key: existing?.key ?? item.key, saved: Boolean(existing), unchanged: true });
          continue;
        }
        const value = secret ? this.encryptCredential(String(item.value ?? "")) : item.value;
        await tx.globalSetting.upsert({
          where: { key: item.key },
          create: { key: item.key, value: value as any },
          update: { value: value as any },
        });
        results.push({ key: item.key, saved: true });
      }
      return results;
    });
    return { saved: true, settings: saved };
  }

  @Post("settings/stripe/test")
  async testStripeSettings(@Body() body: { mode?: "test" | "live" }) {
    const mode = body?.mode === "live" ? "live" : "test";
    const keyName = mode === "live" ? "Payments.liveSecretKey" : "Payments.testSecretKey";
    const row = await this.db.globalSetting.findUnique({ where: { key: keyName }, select: { value: true } });
    const secret = row?.value ? this.decryptCredential(String(row.value)) : undefined;
    if (!secret) throw new BadRequestException(`Configure the ${mode} Stripe secret key first`);
    if (!/^sk_(test|live)_/.test(secret)) throw new BadRequestException("Stripe secret key format is invalid");
    try {
      const stripe = new Stripe(secret);
      await stripe.balance.retrieve();
      return { connected: true, mode, testedAt: new Date().toISOString() };
    } catch {
      throw new BadRequestException("Stripe rejected the configured credentials");
    }
  }

  @Get("subscriptions") subscriptions() {
    return this.db.subscription.findMany({
      include: {
        user: { select: { email: true, name: true } },
        package: { select: { name: true, monthlyPrice: true, currency: true } },
      },
      orderBy: { createdAt: "desc" },
      take: 100,
    });
  }

  @Post("subscriptions/:id/change")
  async changeSubscription(
    @Param("id") id: string,
    @Body() body: { packageSlug?: string; billingCycle?: "monthly" | "yearly" },
  ) {
    if (!process.env.STRIPE_SECRET_KEY)
      throw new BadRequestException(
        "Stripe is not configured; subscription unchanged",
      );
    const subscription = await this.db.subscription.findUnique({
      where: { id },
    });
    const target = body.packageSlug
      ? await this.db.package.findUnique({
          where: { slug: body.packageSlug },
          select: {
            id: true,
            active: true,
            stripeMonthlyPriceId: true,
            stripeYearlyPriceId: true,
          },
        })
      : null;
    if (!subscription?.stripeSubscriptionId || !target?.active)
      throw new BadRequestException(
        "Subscription or target package is not Stripe-configured",
      );
    const price =
      body.billingCycle === "yearly"
        ? target.stripeYearlyPriceId
        : target.stripeMonthlyPriceId;
    if (!price)
      throw new BadRequestException(
        "Target package has no Stripe price configured",
      );
    const stripe = new Stripe(process.env.STRIPE_SECRET_KEY);
    const remote = await stripe.subscriptions.retrieve(
      subscription.stripeSubscriptionId,
    );
    const item = remote.items.data[0];
    if (!item)
      throw new BadRequestException("Stripe subscription has no billable item");
    const updated = await stripe.subscriptions.update(
      subscription.stripeSubscriptionId,
      {
        items: [{ id: item.id, price }],
        proration_behavior: "create_prorations",
      },
    );
    return this.db.subscription.update({
      where: { id },
      data: {
        packageId: target.id,
        status: updated.status === "trialing" ? "TRIALING" : "ACTIVE",
        canceledAt: null,
      },
    });
  }
  @Post("subscriptions/:id/cancel")
  async cancelSubscription(
    @Param("id") id: string,
    @Body() body: { immediately?: boolean },
  ) {
    if (!process.env.STRIPE_SECRET_KEY)
      throw new BadRequestException(
        "Stripe is not configured; subscription unchanged",
      );
    const subscription = await this.db.subscription.findUnique({
      where: { id },
    });
    if (!subscription?.stripeSubscriptionId)
      throw new BadRequestException("Subscription is not linked to Stripe");
    const stripe = new Stripe(process.env.STRIPE_SECRET_KEY);
    if (body.immediately)
      await stripe.subscriptions.cancel(subscription.stripeSubscriptionId);
    else
      await stripe.subscriptions.update(subscription.stripeSubscriptionId, {
        cancel_at_period_end: true,
      });
    return this.db.subscription.update({
      where: { id },
      data: {
        status: body.immediately ? "CANCELED" : subscription.status,
        canceledAt: body.immediately ? new Date() : subscription.canceledAt,
      },
      select: {
        id: true,
        status: true,
        canceledAt: true,
        stripeSubscriptionId: true,
      },
    });
  }
  @Post("subscriptions/:id/resume")
  async resumeSubscription(@Param("id") id: string) {
    if (!process.env.STRIPE_SECRET_KEY)
      throw new BadRequestException(
        "Stripe is not configured; subscription unchanged",
      );
    const subscription = await this.db.subscription.findUnique({
      where: { id },
    });
    if (!subscription?.stripeSubscriptionId)
      throw new BadRequestException("Subscription is not linked to Stripe");
    const stripe = new Stripe(process.env.STRIPE_SECRET_KEY);
    const remote = await stripe.subscriptions.update(
      subscription.stripeSubscriptionId,
      { cancel_at_period_end: false },
    );
    return this.db.subscription.update({
      where: { id },
      data: {
        status: remote.status === "trialing" ? "TRIALING" : "ACTIVE",
        canceledAt: null,
      },
      select: { id: true, status: true, canceledAt: true },
    });
  }

  @Get("usage") async usage() {
    const [records, totals] = await Promise.all([
      this.db.bandwidthUsage.findMany({
        orderBy: { periodStart: "desc" },
        take: 100,
      }),
      this.db.bandwidthUsage.aggregate({
        _sum: { downloadBytes: true, uploadBytes: true },
        _count: { _all: true },
      }),
    ]);
    return {
      records,
      totals: {
        downloadBytes: totals._sum.downloadBytes?.toString() ?? "0",
        uploadBytes: totals._sum.uploadBytes?.toString() ?? "0",
        periods: totals._count._all,
      },
    };
  }

  @Get("notifications") notifications() {
    return this.db.notification.findMany({
      orderBy: { createdAt: "desc" },
      take: 100,
    });
  }

  @Post("notifications") async createNotification(
    @Body() dto: CreateNotificationDto,
  ) {
    const notification = await this.db.notification.create({
      data: {
        title: dto.title.trim(),
        body: dto.body.trim(),
        scheduledAt: dto.scheduledAt ? new Date(dto.scheduledAt) : undefined,
        campaignId: dto.campaignId || null,
        couponCode: dto.couponCode || null,
        ctaLabel: dto.ctaLabel || null,
        targetAudience: dto.targetAudience || "EVERYONE",
        expiresAt: dto.expiresAt ? new Date(dto.expiresAt) : null,
      },
    });
    const users = await this.db.user.findMany({ select: { id: true } });
    if (users.length)
      await this.db.userNotification.createMany({
        data: users.map((user) => ({
          userId: user.id,
          notificationId: notification.id,
        })),
      });
    return notification;
  }

  @Put("notifications/:id") updateNotification(
    @Param("id") id: string,
    @Body() dto: CreateNotificationDto,
  ) {
    return this.db.notification.update({
      where: { id },
      data: {
        title: dto.title.trim(),
        body: dto.body.trim(),
        scheduledAt: dto.scheduledAt ? new Date(dto.scheduledAt) : null,
        campaignId: dto.campaignId || null,
        couponCode: dto.couponCode || null,
        ctaLabel: dto.ctaLabel || null,
        targetAudience: dto.targetAudience || "EVERYONE",
        expiresAt: dto.expiresAt ? new Date(dto.expiresAt) : null,
      },
    });
  }

  @Delete("notifications/:id") deleteNotification(@Param("id") id: string) {
    return this.db.notification.delete({ where: { id } });
  }

  @Get("features") features() {
    return this.db.feature.findMany({
      include: {
        packages: {
          include: { package: { select: { id: true, name: true } } },
        },
      },
      orderBy: { name: "asc" },
    });
  }

  @Post("features") createFeature(
    @Body() body: { key: string; name: string; enabled?: boolean },
  ) {
    return this.db.feature.create({
      data: {
        key: body.key.trim(),
        name: body.name.trim(),
        enabled: body.enabled ?? true,
      },
    });
  }

  @Put("features/:id") updateFeature(
    @Param("id") id: string,
    @Body() body: { key?: string; name?: string; enabled?: boolean },
  ) {
    return this.db.feature.update({
      where: { id },
      data: {
        ...(body.key === undefined ? {} : { key: body.key.trim() }),
        ...(body.name === undefined ? {} : { name: body.name.trim() }),
        ...(body.enabled === undefined ? {} : { enabled: body.enabled }),
      },
    });
  }

  @Delete("features/:id") deleteFeature(@Param("id") id: string) {
    return this.db.feature.delete({ where: { id } });
  }

  @Get("roles") roles() {
    return this.db.role.findMany({
      include: {
        permissions: { include: { permission: true } },
        _count: { select: { users: true } },
      },
      orderBy: { name: "asc" },
    });
  }
  @Get("permissions") permissions() {
    return this.db.permission.findMany({ orderBy: { name: "asc" } });
  }

  @Post("roles") async createRole(@Body() body: { name: string }) {
    const name = body.name?.trim();
    if (!name) throw new BadRequestException("Role name is required");
    const existing = await this.db.role.findFirst({
      where: { name: { equals: name } },
    });
    if (existing)
      throw new BadRequestException("A role with this name already exists");
    return this.db.role.create({ data: { name } });
  }

  @Put("roles/:id") async updateRole(
    @Param("id") id: string,
    @Body() body: { name: string },
  ) {
    const role = await this.db.role.findUnique({ where: { id } });
    if (!role) throw new BadRequestException("Role not found");
    if (role.name.toUpperCase() === "SUPER_ADMIN")
      throw new BadRequestException(
        "The super administrator role is protected",
      );
    const name = body.name?.trim();
    if (!name) throw new BadRequestException("Role name is required");
    return this.db.role.update({ where: { id }, data: { name } });
  }
  @Put("roles/:id/permissions") async updateRolePermissions(
    @Param("id") id: string,
    @Body() body: { permissionIds: string[] },
  ) {
    const role = await this.db.role.findUnique({ where: { id } });
    if (!role) throw new BadRequestException("Role not found");
    if (role.name.toUpperCase() === "SUPER_ADMIN")
      throw new BadRequestException(
        "The super administrator role has implicit full access",
      );
    const permissionIds = [
      ...new Set((body.permissionIds ?? []).filter(Boolean)),
    ];
    const valid = await this.db.permission.count({
      where: { id: { in: permissionIds } },
    });
    if (valid !== permissionIds.length)
      throw new BadRequestException("One or more permissions are invalid");
    await this.db.$transaction(async (tx) => {
      await tx.rolePermission.deleteMany({ where: { roleId: id } });
      if (permissionIds.length)
        await tx.rolePermission.createMany({
          data: permissionIds.map((permissionId) => ({
            roleId: id,
            permissionId,
          })),
        });
    });
    return this.db.role.findUnique({
      where: { id },
      include: { permissions: { include: { permission: true } } },
    });
  }

  @Delete("roles/:id") async deleteRole(@Param("id") id: string) {
    const role = await this.db.role.findUnique({
      where: { id },
      include: { _count: { select: { users: true } } },
    });
    if (!role) throw new BadRequestException("Role not found");
    if (role.name.toUpperCase() === "SUPER_ADMIN")
      throw new BadRequestException(
        "The super administrator role is protected",
      );
    if (role._count.users > 0)
      throw new BadRequestException(
        "Roles assigned to administrators cannot be deleted",
      );
    return this.db.role.delete({ where: { id } });
  }

  @Get("audit-logs") auditLogs(
    @Query("action") action?: string,
    @Query("module") module?: string,
    @Query("search") search?: string,
  ) {
    return this.db.auditLog.findMany({
      where: {
        ...(action ? { action: { contains: action } } : {}),
        ...(module ? { entity: { contains: module } } : {}),
        ...(search
          ? {
              OR: [
                { action: { contains: search } },
                { entity: { contains: search } },
                { entityId: { contains: search } },
              ],
            }
          : {}),
      },
      orderBy: { createdAt: "desc" },
      take: 200,
    });
  }

  @Get("support-tickets") supportTickets() {
    return this.db.supportTicket.findMany({
      include: { messages: { orderBy: { createdAt: "asc" } } },
      orderBy: { updatedAt: "desc" },
      take: 200,
    });
  }
  @Post("support-tickets") async createSupportTicket(
    @Body() dto: SupportTicketDto,
  ) {
    return this.db.supportTicket.create({
      data: {
        ticketNumber: `TKT-${Date.now()}`,
        customerEmail: dto.customerEmail.trim().toLowerCase(),
        subject: dto.subject.trim(),
        category: dto.category?.trim() || "general",
        priority: dto.priority?.trim() || "normal",
        status: dto.status?.trim() || "OPEN",
        ...(dto.assignedAdminId
          ? { assignedAdminId: dto.assignedAdminId }
          : {}),
      },
    });
  }
  @Put("support-tickets/:id") updateSupportTicket(
    @Param("id") id: string,
    @Body() dto: SupportTicketDto,
  ) {
    return this.db.supportTicket.update({
      where: { id },
      data: {
        customerEmail: dto.customerEmail.trim().toLowerCase(),
        subject: dto.subject.trim(),
        ...(dto.category === undefined
          ? {}
          : { category: dto.category.trim() }),
        ...(dto.priority === undefined
          ? {}
          : { priority: dto.priority.trim() }),
        ...(dto.status === undefined ? {} : { status: dto.status.trim() }),
        ...(dto.assignedAdminId === undefined
          ? {}
          : { assignedAdminId: dto.assignedAdminId || null }),
      },
    });
  }
  @Post("support-tickets/:id/messages") async addTicketMessage(
    @Param("id") ticketId: string,
    @Body() dto: TicketMessageDto,
  ) {
    const ticket = await this.db.supportTicket.findUnique({ where: { id: ticketId } });
    if (!ticket) throw new BadRequestException("Support ticket not found");
    const message = await this.db.ticketMessage.create({
      data: {
        ticketId,
        authorEmail: dto.authorEmail.trim().toLowerCase(),
        body: dto.body.trim(),
        internal: dto.internal ?? false,
      },
    });
    let emailSent = false;
    if (!dto.internal) {
      try {
        await this.email.sendRawTest(
          ticket.customerEmail,
          `Re: ${ticket.subject} (${ticket.ticketNumber})`,
          `${dto.body.trim()}\n\nTicket: ${ticket.ticketNumber}`,
        );
        emailSent = true;
      } catch {
        // Keep the reply in the ticket even when SMTP is not configured yet.
      }
    }
    return { ...message, emailSent };
  }
  @Delete("support-tickets/:id") deleteSupportTicket(@Param("id") id: string) {
    return this.db.supportTicket.delete({ where: { id } });
  }

  @Get("email-templates") emailTemplates() {
    return this.db.emailTemplate.findMany({ orderBy: { name: "asc" } });
  }
  @Post("email-templates") createEmailTemplate(@Body() dto: EmailTemplateDto) {
    this.email.validate(`${dto.subject}\n${dto.htmlContent}\n${dto.textContent}`);
    return this.db.emailTemplate.create({
      data: {
        name: dto.name.trim(),
        subject: dto.subject.trim(),
        category: dto.category?.trim() || "account",
        trigger: dto.trigger?.trim() || "MANUAL",
        variables: dto.variables ?? [],
        htmlContent: dto.htmlContent,
        textContent: dto.textContent,
        defaultHtmlContent: dto.htmlContent,
        defaultTextContent: dto.textContent,
        defaultSubject: dto.subject.trim(),
        enabled: dto.enabled ?? true,
      },
    });
  }
  @Put("email-templates/:id") updateEmailTemplate(
    @Param("id") id: string,
    @Body() dto: EmailTemplateDto,
  ) {
    this.email.validate(`${dto.subject}\n${dto.htmlContent}\n${dto.textContent}`);
    return this.db.emailTemplate.update({
      where: { id },
      data: {
        name: dto.name.trim(),
        subject: dto.subject.trim(),
        ...(dto.category === undefined ? {} : { category: dto.category.trim() }),
        ...(dto.trigger === undefined ? {} : { trigger: dto.trigger.trim() }),
        ...(dto.variables === undefined ? {} : { variables: dto.variables }),
        htmlContent: dto.htmlContent,
        textContent: dto.textContent,
        ...(dto.enabled === undefined ? {} : { enabled: dto.enabled }),
      },
    });
  }
  @Delete("email-templates/:id") deleteEmailTemplate(@Param("id") id: string) {
    return this.db.emailTemplate.delete({ where: { id, isSystem: false } });
  }
  @Post("email-templates/:id/restore") async restoreEmailTemplate(@Param("id") id: string) {
    const template = await this.db.emailTemplate.findUnique({ where: { id } });
    if (!template?.defaultHtmlContent || !template.defaultTextContent || !template.defaultSubject) throw new BadRequestException("No default version is available");
    return this.db.emailTemplate.update({ where: { id }, data: { htmlContent: template.defaultHtmlContent, textContent: template.defaultTextContent, subject: template.defaultSubject } });
  }
  @Post("email-templates/:id/preview") async previewEmailTemplate(@Param("id") id: string, @Body() body: { htmlContent?: string; textContent?: string; subject?: string }) {
    const template = await this.db.emailTemplate.findUnique({ where: { id } });
    if (!template) throw new BadRequestException("Template not found");
    const settings = await this.db.globalSetting.findMany({ where: { OR: [{ key: "applicationName" }, { key: { startsWith: "Appearance." } }] } });
    const valuesByKey = Object.fromEntries(settings.map((row) => [row.key, row.value]));
    const logo = valuesByKey["Appearance.lightLogoUrl"] ?? valuesByKey["Appearance.extensionIconUrl"] ?? "";
    const applicationName = valuesByKey.applicationName ?? valuesByKey["Appearance.applicationName"] ?? "VEEPRO";
    const values = { user_name: "Muhammad Hamza", first_name: "Hamza", user_email: "admin@example.com", application_name: applicationName, application_logo: logo, package_name: "VEEPRO Plus", subscription_price: "4.99", currency: "USD", payment_amount: "4.99", renewal_date: "December 27, 2026", expiry_date: "January 27, 2027", verification_url: "https://example.com/verify", password_reset_url: "https://example.com/reset", support_email: "support@example.com", ticket_reference: "VPR-1001", remaining_data_allowance: "750 MB", website_url: "https://veepro.example" };
    return { subject: this.email.render(body.subject ?? template.subject, values), html: this.email.render(body.htmlContent ?? template.htmlContent, values), text: this.email.render(body.textContent ?? template.textContent, values) };
  }
  @Post("email-templates/:id/send-test") async sendTemplateTest(@Param("id") id: string, @Body() body: { recipientEmail?: string; variables?: Record<string, unknown> }) {
    const recipient = body.recipientEmail?.trim();
    if (!recipient) throw new BadRequestException("recipientEmail is required");
    const template = await this.db.emailTemplate.findUnique({ where: { id } });
    if (!template) throw new BadRequestException("Template not found");
    return this.email.sendTemplate(template.name, recipient, body.variables ?? {});
  }
  @Get("email-delivery-logs") emailDeliveryLogs(@Query("templateId") templateId?: string) {
    return this.db.emailDeliveryLog.findMany({ where: templateId ? { templateId } : undefined, orderBy: { createdAt: "desc" }, take: 100 });
  }

  @Get("dashboard")
  async dashboard(
    @Query("range") range?: string,
    @Query("from") from?: string,
    @Query("to") to?: string,
  ) {
    const now = new Date();
    const start = new Date(now);
    if (range === "custom" && from) {
      const parsed = new Date(`${from}T00:00:00.000Z`);
      if (!Number.isNaN(parsed.getTime())) start.setTime(parsed.getTime());
    } else if (range === "today") start.setHours(0, 0, 0, 0);
    else if (range === "7d") start.setDate(start.getDate() - 7);
    else if (range === "30d") start.setDate(start.getDate() - 30);
    else if (range === "year") start.setFullYear(start.getFullYear() - 1);
    else start.setTime(0);
    const end = range === "custom" && to ? new Date(`${to}T23:59:59.999Z`) : now;
    const period = { gte: start, lte: end };
    const [
      users,
      registeredUsers,
      guestUsers,
      premiumUsers,
      activeSubscriptions,
      servers,
      enabledServers,
      sessions,
      openTickets,
      payments,
      bandwidth,
    ] = await Promise.all([
      this.db.user.count(),
      this.db.user.count({ where: { guestAccount: null } }),
      this.db.user.count({ where: { guestAccount: { isNot: null } } }),
      this.db.subscription.count({
        where: { status: { in: ["ACTIVE", "TRIALING"] } },
      }),
      this.db.subscription.count({ where: { status: "ACTIVE" } }),
      this.db.proxyServer.count(),
      this.db.proxyServer.count({
        where: { enabled: true, maintenance: false },
      }),
      this.db.proxySession.count({ where: { status: "CONNECTED" } }),
      this.db.supportTicket.count({
        where: { status: { in: ["OPEN", "IN_PROGRESS"] } },
      }),
      this.db.payment.aggregate({
        where: { status: "succeeded", createdAt: period },
        _sum: { amount: true },
      }),
      this.db.bandwidthUsage.aggregate({
        where: { periodStart: { gte: start, lte: now } },
        _sum: { downloadBytes: true, uploadBytes: true },
      }),
    ]);

    return {
      users,
      registeredUsers,
      guestUsers,
      premiumUsers,
      activeSubscriptions,
      servers: { total: servers, available: enabledServers },
      activeSessions: sessions,
      openTickets,
      revenue: payments._sum.amount?.toString() ?? "0",
      bandwidthBytes: {
        download: bandwidth._sum?.downloadBytes?.toString() ?? "0",
        upload: bandwidth._sum?.uploadBytes?.toString() ?? "0",
      },
    };
  }
}
