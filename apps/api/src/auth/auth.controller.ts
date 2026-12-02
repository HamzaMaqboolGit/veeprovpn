import {
  Body,
  Controller,
  Get,
  Inject,
  Param,
  Post,
  Put,
  Query,
  Req,
  UseGuards,
  ServiceUnavailableException,
  BadRequestException,
} from "@nestjs/common";
import { DatabaseService } from "../database/database.service";
import {
  GuestSessionDto,
  LoginDto,
  RegisterDto,
  SessionTokenDto,
} from "./auth.dto";
import { AuthService } from "./auth.service";
import { JwtGuard } from "./jwt.guard";
import Stripe from "stripe";
import { getStripeSecret } from "../stripe-config";

@Controller("auth")
export class AuthController {
  constructor(
    @Inject(AuthService) private readonly auth: AuthService,
    @Inject(DatabaseService) private readonly db: DatabaseService,
  ) {}
  @Post("register") register(@Body() dto: RegisterDto) {
    return this.auth.register(dto);
  }
  @Post("login") login(@Body() dto: LoginDto) {
    return this.auth.login(dto);
  }
  @Post("guest") guest(@Body() dto: GuestSessionDto) {
    return this.auth.guest(dto);
  }
  @Post("refresh") refresh(@Body() dto: SessionTokenDto) {
    return this.auth.refresh(dto);
  }
  @Post("logout") logout(@Body() dto: SessionTokenDto) {
    return this.auth.logout(dto);
  }
  @Post("checkout")
  @UseGuards(JwtGuard)
  async checkout(
    @Req() req: any,
    @Body()
    body: {
      packageSlug?: string;
      billingCycle?: "monthly" | "yearly";
      couponCode?: string;
      campaignId?: string;
      installationId?: string;
    },
  ) {
    const stripeSecret = await getStripeSecret(this.db, "test");
    if (!stripeSecret)
      throw new ServiceUnavailableException(
        "Stripe is not configured; checkout unavailable",
      );
    const slug = body.packageSlug?.trim();
    if (!slug) throw new BadRequestException("packageSlug is required");
    const pkg = await this.db.package.findUnique({
      where: { slug },
      select: {
        name: true,
        active: true,
        stripeMonthlyPriceId: true,
        stripeYearlyPriceId: true,
      },
    });
    if (!pkg?.active) throw new BadRequestException("Package is not available");
    const priceId =
      body.billingCycle === "yearly"
        ? pkg.stripeYearlyPriceId
        : pkg.stripeMonthlyPriceId;
    if (!priceId)
      throw new ServiceUnavailableException(
        "This package has no Stripe price configured",
      );
    const user = await this.db.user.findUnique({
      where: { id: req.user.sub },
      select: { email: true },
    });
    if (!user) throw new BadRequestException("Account not found");
    const stripe = new Stripe(stripeSecret);
    let couponId: string | undefined;
    let discount: { promotion_code: string } | undefined;
    if (body.couponCode?.trim()) {
      const coupon = await this.db.coupon.findFirst({
        where: {
          code: body.couponCode.trim().toUpperCase(),
          active: true,
          startsAt: { lte: new Date() },
          OR: [{ expiresAt: null }, { expiresAt: { gt: new Date() } }],
        },
      });
      if (!coupon)
        throw new BadRequestException("Coupon is expired or invalid");
      const packageIds = Array.isArray(coupon.packageIds)
        ? (coupon.packageIds as string[])
        : [];
      if (
        packageIds.length &&
        !packageIds.includes(
          (
            await this.db.package.findUnique({
              where: { slug },
              select: { id: true },
            })
          )?.id ?? "",
        )
      )
        throw new BadRequestException("Coupon is not valid for this package");
      const billingCycles = Array.isArray(coupon.billingCycles)
        ? (coupon.billingCycles as string[])
        : [];
      if (
        billingCycles.length &&
        !billingCycles.includes(body.billingCycle ?? "monthly")
      )
        throw new BadRequestException("Coupon is not valid for this billing cycle");
      const totalRedemptions = await this.db.couponRedemption.count({
        where: { couponId: coupon.id },
      });
      if (
        coupon.maxRedemptions !== null &&
        totalRedemptions >= coupon.maxRedemptions
      )
        throw new BadRequestException("Coupon redemption limit reached");
      const customerRedemptions = await this.db.couponRedemption.count({
        where: { couponId: coupon.id, userId: req.user.sub },
      });
      if (customerRedemptions >= coupon.maxPerCustomer)
        throw new BadRequestException(
          "Coupon has already been redeemed for this account",
        );
      if (coupon.firstTimeOnly) {
        const priorPayment = await this.db.payment.count({
          where: { userId: req.user.sub, status: "succeeded" },
        });
        if (priorPayment > 0)
          throw new BadRequestException(
            "This coupon is available to first-time customers only",
          );
      }
      if (!coupon.stripePromotionCodeId)
        throw new ServiceUnavailableException("Coupon is not linked to Stripe");
      couponId = coupon.id;
      discount = { promotion_code: coupon.stripePromotionCodeId };
    }
    const session = await stripe.checkout.sessions.create({
      mode: "subscription",
      customer_email: user.email,
      line_items: [{ price: priceId, quantity: 1 }],
      ...(discount ? { discounts: [discount] } : {}),
      success_url:
        process.env.STRIPE_SUCCESS_URL ??
        "http://localhost:3005/?checkout=success",
      cancel_url:
        process.env.STRIPE_CANCEL_URL ??
        "http://localhost:3005/?checkout=cancelled",
      metadata: {
        userId: req.user.sub,
        packageSlug: slug,
        billingCycle: body.billingCycle === "yearly" ? "yearly" : "monthly",
        ...(couponId ? { couponId } : {}),
        ...(body.campaignId ? { campaignId: body.campaignId } : {}),
        ...(body.installationId ? { installationId: body.installationId } : {}),
      },
    });
    return { url: session.url };
  }
  @Post("subscription/cancel")
  @UseGuards(JwtGuard)
  async cancelSubscription(@Req() req: any) {
    const stripeSecret = await getStripeSecret(this.db, "test");
    if (!stripeSecret)
      throw new ServiceUnavailableException(
        "Stripe is not configured; subscription unchanged",
      );
    const subscription = await this.db.subscription.findFirst({
      where: { userId: req.user.sub, status: { in: ["ACTIVE", "TRIALING"] } },
      orderBy: { createdAt: "desc" },
    });
    if (!subscription)
      throw new ServiceUnavailableException("No active subscription found");
    if (!subscription.stripeSubscriptionId)
      throw new ServiceUnavailableException(
        "Subscription is not linked to Stripe; subscription unchanged",
      );
    const stripe = new Stripe(stripeSecret);
    await stripe.subscriptions.cancel(subscription.stripeSubscriptionId);
    return this.db.subscription.update({
      where: { id: subscription.id },
      data: { status: "CANCELED", canceledAt: new Date() },
      select: { id: true, status: true, canceledAt: true },
    });
  }
  @Post("subscription/change")
  @UseGuards(JwtGuard)
  async changeSubscription(
    @Req() req: any,
    @Body() body: { packageSlug?: string; billingCycle?: "monthly" | "yearly" },
  ) {
    const stripeSecret = await getStripeSecret(this.db, "test");
    if (!stripeSecret)
      throw new ServiceUnavailableException(
        "Stripe is not configured; subscription unchanged",
      );
    const slug = body.packageSlug?.trim();
    if (!slug) throw new BadRequestException("packageSlug is required");
    const [current, target] = await Promise.all([
      this.db.subscription.findFirst({
        where: { userId: req.user.sub, status: { in: ["ACTIVE", "TRIALING"] } },
        orderBy: { createdAt: "desc" },
      }),
      this.db.package.findUnique({
        where: { slug },
        select: {
          id: true,
          name: true,
          active: true,
          stripeMonthlyPriceId: true,
          stripeYearlyPriceId: true,
        },
      }),
    ]);
    if (!current?.stripeSubscriptionId)
      throw new ServiceUnavailableException(
        "Subscription is not linked to Stripe; subscription unchanged",
      );
    if (!target?.active)
      throw new BadRequestException("Package is not available");
    const priceId =
      body.billingCycle === "yearly"
        ? target.stripeYearlyPriceId
        : target.stripeMonthlyPriceId;
    if (!priceId)
      throw new ServiceUnavailableException(
        "This package has no Stripe price configured",
      );
    const stripe = new Stripe(stripeSecret);
    const remote = await stripe.subscriptions.retrieve(
      current.stripeSubscriptionId,
    );
    const item = remote.items.data[0];
    if (!item)
      throw new ServiceUnavailableException(
        "Stripe subscription has no billable item",
      );
    const updated = await stripe.subscriptions.update(
      current.stripeSubscriptionId,
      {
        items: [{ id: item.id, price: priceId }],
        proration_behavior: "create_prorations",
      },
    );
    return this.db.subscription.update({
      where: { id: current.id },
      data: {
        packageId: target.id,
        billingCycle: body.billingCycle === "yearly" ? "yearly" : "monthly",
        status: updated.status === "trialing" ? "TRIALING" : "ACTIVE",
        canceledAt: null,
        currentPeriodEnd: current.currentPeriodEnd,
      },
      select: {
        id: true,
        packageId: true,
        status: true,
        currentPeriodEnd: true,
      },
    });
  }
  @Get("notifications/unread-count")
  @UseGuards(JwtGuard)
  async unreadNotifications(@Req() req: any) {
    return {
      count: await this.db.userNotification.count({
        where: { userId: req.user.sub, readAt: null },
      }),
    };
  }
  @Get("usage")
  @UseGuards(JwtGuard)
  async usage(@Req() req: any, @Query("period") periodParam?: string) {
    const days = Math.min(30, Math.max(1, Number(periodParam ?? 7) || 7));
    const since = new Date(Date.now() - days * 24 * 60 * 60 * 1000);
    const [bandwidth, sessions] = await Promise.all([
      this.db.bandwidthUsage.aggregate({
        where: { userId: req.user.sub, periodEnd: { gte: since } },
        _sum: { downloadBytes: true, uploadBytes: true },
      }),
      this.db.proxySession.count({ where: { userId: req.user.sub, startedAt: { gte: since } } }),
    ]);
    const user = await this.db.user.findUnique({ where: { id: req.user.sub }, select: { guestAccount: { select: { package: { select: { name: true, bandwidthBytes: true, unlimitedBandwidth: true } } } }, subscriptions: { where: { status: { in: ["ACTIVE", "TRIALING"] } }, take: 1, orderBy: { createdAt: "desc" }, select: { package: { select: { name: true, bandwidthBytes: true, unlimitedBandwidth: true } } } } } });
    const pkg = user?.subscriptions[0]?.package ?? user?.guestAccount?.package;
    return {
      downloadBytes: bandwidth._sum.downloadBytes?.toString() ?? "0",
      uploadBytes: bandwidth._sum.uploadBytes?.toString() ?? "0",
      totalConnections: sessions,
      packageName: pkg?.name ?? null,
      isPremium: Boolean(user?.subscriptions[0]),
      allowanceBytes: pkg?.unlimitedBandwidth ? null : pkg?.bandwidthBytes?.toString() ?? null,
      telemetry: "recorded",
    };
  }
  @Get("invoices")
  @UseGuards(JwtGuard)
  async invoices(@Req() req: any) {
    const items = await this.db.invoice.findMany({
      where: { userId: req.user.sub },
      orderBy: { issuedAt: "desc" },
      take: 50,
      select: { id: true, providerId: true, amount: true, status: true, issuedAt: true },
    });
    return items.map((item) => ({
      ...item,
      amount: item.amount.toString(),
    }));
  }
  @Get("invoices/:id/receipt")
  @UseGuards(JwtGuard)
  async invoiceReceipt(@Req() req: any, @Param("id") id: string) {
    const invoice = await this.db.invoice.findFirst({
      where: { id, userId: req.user.sub },
      select: { providerId: true },
    });
    if (!invoice?.providerId)
      throw new ServiceUnavailableException("This invoice has no provider receipt");
    const stripeSecret = await getStripeSecret(this.db, "test");
    if (!stripeSecret)
      throw new ServiceUnavailableException("Stripe is not configured");
    const remote = await new Stripe(stripeSecret).invoices.retrieve(invoice.providerId);
    if (!remote.hosted_invoice_url)
      throw new ServiceUnavailableException("The provider receipt is not available");
    return { url: remote.hosted_invoice_url };
  }
  @Get("notifications")
  @UseGuards(JwtGuard)
  async notifications(@Req() req: any) {
    const links = await this.db.userNotification.findMany({
      where: { userId: req.user.sub },
      orderBy: { notificationId: "desc" },
      take: 50,
    });
    const items = await this.db.notification.findMany({
      where: { id: { in: links.map((link) => link.notificationId) } },
      select: {
        id: true,
        title: true,
        body: true,
        scheduledAt: true,
        createdAt: true,
      },
    });
    const byId = new Map(items.map((item) => [item.id, item]));
    return links
      .map((link) => ({
        ...byId.get(link.notificationId),
        readAt: link.readAt,
      }))
      .filter((item) => item.id);
  }
  @Post("notifications/read")
  @UseGuards(JwtGuard)
  async markNotificationRead(
    @Req() req: any,
    @Body() body: { notificationId?: string },
  ) {
    if (!body.notificationId)
      throw new ServiceUnavailableException("notificationId is required");
    await this.db.userNotification.updateMany({
      where: { userId: req.user.sub, notificationId: body.notificationId },
      data: { readAt: new Date() },
    });
    return { notificationId: body.notificationId, read: true };
  }
  @Get("entitlements")
  @UseGuards(JwtGuard)
  async entitlements(@Req() req: any) {
    const user = await this.db.user.findUnique({
      where: { id: req.user.sub },
      select: {
        guestAccount: { select: { packageId: true } },
        subscriptions: {
          where: { status: { in: ["ACTIVE", "TRIALING"] } },
          orderBy: { createdAt: "desc" },
          take: 1,
          select: { packageId: true },
        },
      },
    });
    const packageId =
      user?.subscriptions[0]?.packageId ?? user?.guestAccount?.packageId;
    if (!packageId) return { packageId: null, features: [], limits: {} };
    const pkg = await this.db.package.findUnique({
      where: { id: packageId },
      select: {
        id: true,
        slug: true,
        bandwidthBytes: true,
        unlimitedBandwidth: true,
        deviceLimit: true,
        features: {
          where: { feature: { enabled: true } },
          select: { feature: { select: { key: true, name: true } } },
        },
      },
    });
    return {
      packageId: pkg?.id ?? null,
      packageSlug: pkg?.slug ?? null,
      features: pkg?.features.map((item) => item.feature) ?? [],
      limits: {
        bandwidthBytes: pkg?.bandwidthBytes?.toString() ?? null,
        unlimitedBandwidth: pkg?.unlimitedBandwidth ?? false,
        deviceLimit: pkg?.deviceLimit ?? null,
      },
    };
  }
  @Get("me")
  @Post("me")
  @UseGuards(JwtGuard)
  async me(@Req() req: any) {
    const [user, usage] = await Promise.all([this.db.user.findUnique({
      where: { id: req.user.sub },
      select: {
        id: true,
        email: true,
        name: true,
        phone: true,
        emailVerifiedAt: true,
        createdAt: true,
        guestAccount: {
          select: {
            id: true,
            package: { select: { name: true, slug: true, monthlyPrice: true, yearlyPrice: true, currency: true, bandwidthBytes: true, unlimitedBandwidth: true } },
            expiresAt: true,
            status: true,
          },
        },
        subscriptions: {
          where: { status: { in: ["ACTIVE", "TRIALING"] } },
          orderBy: { createdAt: "desc" },
          take: 1,
          select: {
            status: true,
            billingCycle: true,
            currentPeriodEnd: true,
            package: { select: { name: true, slug: true, monthlyPrice: true, yearlyPrice: true, currency: true, bandwidthBytes: true, unlimitedBandwidth: true } },
          },
        },
      },
    }), this.db.bandwidthUsage.aggregate({ where: { userId: req.user.sub }, _sum: { downloadBytes: true, uploadBytes: true } })]);
    if (!user) return { error: "Account not found" };
    const subscription = user.subscriptions[0];
    const packageInfo = subscription?.package ?? user.guestAccount?.package;
    const usedBytes = (usage._sum.downloadBytes ?? BigInt(0)) + (usage._sum.uploadBytes ?? BigInt(0));
    return { ...user, usage: { usedBytes: usedBytes.toString() }, package: packageInfo ?? null };
  }
  @Put("profile") @UseGuards(JwtGuard)
  async updateProfile(@Req() req: any, @Body() body: { name?: string; email?: string; phone?: string }) {
    const name = body.name?.trim();
    if (!name || name.length > 120) throw new BadRequestException("A valid name is required");
    const email = body.email?.trim().toLowerCase();
    if (!email || !/^\S+@\S+\.\S+$/.test(email)) throw new BadRequestException("A valid email is required");
    const phone = body.phone?.trim() || null;
    const existing = await this.db.user.findFirst({ where: { email, NOT: { id: req.user.sub } }, select: { id: true } });
    if (existing) throw new BadRequestException("Email address already exists");
    const existingName = await this.db.user.findFirst({ where: { name, NOT: { id: req.user.sub } }, select: { id: true } });
    if (existingName) throw new BadRequestException("Username already exists");
    if (phone) {
      const existingPhone = await this.db.user.findFirst({ where: { phone, NOT: { id: req.user.sub } }, select: { id: true } });
      if (existingPhone) throw new BadRequestException("Phone number already exists");
    }
    const current = await this.db.user.findUnique({ where: { id: req.user.sub }, select: { email: true } });
    const user = await this.db.user.update({ where: { id: req.user.sub }, data: { name, email, phone, ...(current?.email !== email ? { emailVerifiedAt: null } : {}) }, select: { id: true, name: true, email: true, phone: true, emailVerifiedAt: true, createdAt: true } });
    await this.db.auditLog.create({ data: { userId: req.user.sub, action: "PROFILE_UPDATED", entity: "AUTH", entityId: req.user.sub } });
    return user;
  }
  @Post("logout-all") @UseGuards(JwtGuard) logoutAll(@Req() req: any) {
    return this.auth.logoutAll(req.user.sub);
  }
  @Post("change-password") @UseGuards(JwtGuard) changePassword(
    @Req() req: any,
    @Body() body: { currentPassword?: string; newPassword?: string },
  ) {
    return this.auth.changePassword(
      req.user.sub,
      body.currentPassword ?? "",
      body.newPassword ?? "",
    );
  }
  @Get("sessions") @UseGuards(JwtGuard) sessions(@Req() req: any) {
    return this.auth.sessions(req.user.sub);
  }
  @Post("sessions/:id/revoke") @UseGuards(JwtGuard) revokeSession(
    @Req() req: any,
    @Param("id") id: string,
  ) {
    return this.auth.revokeSession(req.user.sub, id);
  }
  @Post("delete-account") @UseGuards(JwtGuard) deleteAccount(@Req() req: any) {
    return this.auth.deleteAccount(req.user.sub);
  }
}
