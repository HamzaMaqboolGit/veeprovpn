import { BadRequestException, Body, Controller, Get, Inject, Post, Query, Req } from "@nestjs/common";
import { JwtService } from "@nestjs/jwt";
import { DatabaseService } from "../database/database.service";
import { EmailService } from "../email.service";

@Controller("config")
export class ConfigController {
  constructor(
    @Inject(DatabaseService) private readonly db: DatabaseService,
    @Inject(JwtService) private readonly jwt: JwtService,
    @Inject(EmailService) private readonly email: EmailService,
  ) {}
  @Get("public") async getPublic() {
    const settings = await this.db.globalSetting.findMany({
      where: {
        OR: [
          {
            key: {
              in: [
                "applicationName",
                "maintenanceMode",
                "maintenanceMessage",
                "minimumSupportedVersion",
                "appearance",
                "supportEmail",
                "supportUrl",
              ],
            },
          },
          { key: { startsWith: "Appearance." } },
        ],
      },
    });
    const values = Object.fromEntries(settings.map((s) => [s.key, s.value]));
    const feedbackSetting = settings.find(
      (setting) =>
        setting.key === "Appearance.feedbackEnabled" ||
        setting.key === "appearance",
    );
    const appearance = {
      ...(typeof values.appearance === "object" && values.appearance
        ? (values.appearance as Record<string, unknown>)
        : {}),
      ...Object.fromEntries(
        Object.entries(values)
          .filter(([key]) => key.startsWith("Appearance."))
          .map(([key, value]) => [key.slice("Appearance.".length), value]),
      ),
    };
    return {
      applicationName:
        typeof values.applicationName === "string"
          ? values.applicationName
          : typeof appearance.applicationName === "string"
            ? appearance.applicationName
            : "VEEPRO",
      tagline:
        typeof appearance.tagline === "string"
          ? appearance.tagline
          : typeof appearance.applicationTagline === "string"
            ? appearance.applicationTagline
            : "Secure Browser Proxy",
      lightLogoUrl:
        typeof appearance.lightLogoUrl === "string"
          ? appearance.lightLogoUrl
          : typeof appearance.logoUrl === "string"
            ? appearance.logoUrl
            : typeof appearance.extensionIconUrl === "string"
              ? appearance.extensionIconUrl
              : null,
      darkLogoUrl:
        typeof appearance.darkLogoUrl === "string"
          ? appearance.darkLogoUrl
          : typeof appearance.lightLogoUrl === "string"
            ? appearance.lightLogoUrl
            : null,
      brandingVersion: settings.map((setting) => setting.updatedAt.toISOString()).sort().at(-1) ?? "default",
      apiEnvironment: process.env.NODE_ENV ?? "development",
      maintenanceMode:
        values.maintenanceMode === true || appearance.maintenanceMode === true,
      maintenanceMessage:
        typeof values.maintenanceMessage === "string"
          ? values.maintenanceMessage
          : null,
      minimumSupportedVersion:
        typeof values.minimumSupportedVersion === "string"
          ? values.minimumSupportedVersion
          : null,
      manifest: {
        name:
          typeof values.extensionManifestName === "string" &&
          values.extensionManifestName.trim()
            ? values.extensionManifestName.trim()
            : "VEEPRO VPN",
        shortName:
          typeof values.extensionManifestShortName === "string" &&
          values.extensionManifestShortName.trim()
            ? values.extensionManifestShortName.trim()
            : "VEEPRO",
        description:
          typeof values.extensionManifestDescription === "string" &&
          values.extensionManifestDescription.trim()
            ? values.extensionManifestDescription.trim()
            : "A simple and intuitive browser proxy with one-click connections, location selection and data usage tracking.",
      },
      supportEmail:
        typeof values.supportEmail === "string" ? values.supportEmail : null,
      supportUrl: typeof values.supportUrl === "string" ? values.supportUrl : null,
      feedbackEnabled:
        appearance.feedbackEnabled !== false &&
        appearance.feedbackEnabled !== "false",
      feedbackCycle: feedbackSetting?.updatedAt.toISOString() ?? "default",
      appearance,
    };
  }
  @Post("support-tickets") async createPublicSupportTicket(
    @Body()
    body: {
      customerEmail?: string;
      subject?: string;
      message?: string;
      category?: string;
      installationId?: string;
    },
  ) {
    const customerEmail = String(body.customerEmail ?? "").trim().toLowerCase();
    const subject = String(body.subject ?? "").trim();
    const message = String(body.message ?? "").trim();
    if (!/^\S+@\S+\.\S+$/.test(customerEmail))
      throw new BadRequestException("A valid email address is required");
    if (!subject || !message)
      throw new BadRequestException("Subject and message are required");
    const ticket = await this.db.supportTicket.create({
      data: {
        ticketNumber: `TKT-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
        customerEmail,
        subject,
        category: String(body.category ?? "support").trim() || "support",
        priority: "normal",
        status: "OPEN",
      },
    });
    const initialMessage = await this.db.ticketMessage.create({
      data: {
        ticketId: ticket.id,
        authorEmail: customerEmail,
        body: `${message}${body.installationId ? `\n\nInstallation ID: ${String(body.installationId).trim()}` : ""}`,
      },
    });
    return { ...ticket, messages: [initialMessage] };
  }
  @Get("notifications") async notifications(@Query("audience") audience?: string) {
    const now = new Date();
    const audiences = (audience ?? "")
      .split(",")
      .map((value) => value.trim().toUpperCase())
      .filter(Boolean);
    return this.db.notification.findMany({
      where: {
        AND: [
          { OR: [{ scheduledAt: null }, { scheduledAt: { lte: now } }] },
          { OR: [{ expiresAt: null }, { expiresAt: { gt: now } }] },
          ...(audiences.length
            ? [{ targetAudience: { in: ["EVERYONE", ...audiences] } }]
            : []),
        ],
      },
      select: {
        id: true,
        title: true,
        body: true,
        campaignId: true,
        couponCode: true,
        ctaLabel: true,
        targetAudience: true,
        expiresAt: true,
        scheduledAt: true,
        createdAt: true,
        campaign: {
          select: {
            id: true,
            publicTitle: true,
            description: true,
            imageUrl: true,
            couponCode: true,
            ctaLabel: true,
            popupTemplate: {
              select: { id: true, name: true, configuration: true, active: true },
            },
          },
        },
      },
      orderBy: { createdAt: "desc" },
      take: 50,
    });
  }
  @Get("features") async features() {
    return this.db.feature.findMany({
      where: { enabled: true },
      select: { key: true, name: true },
      orderBy: { name: "asc" },
    });
  }
  @Get("campaigns/active") async activeCampaigns(
    @Req() req: any,
    @Query("audience") audience?: string,
    @Query("installationId") installationId?: string,
    @Query("trigger") trigger?: string,
  ) {
    const now = new Date();
    const normalizedAudiences = (audience ?? "")
      .split(",")
      .map((value) => value.trim().toUpperCase())
      .filter(Boolean);
    const campaigns = await this.db.campaign.findMany({
      where: {
        active: true,
        startsAt: { lte: now },
        OR: [{ endsAt: null }, { endsAt: { gt: now } }],
        ...(normalizedAudiences.length
          ? { audience: { in: ["EVERYONE", ...normalizedAudiences] } }
          : {}),
        ...(trigger?.trim()
          ? { trigger: { in: ["ALL", trigger.trim().toUpperCase()] } }
          : {}),
      },
      select: {
        id: true,
        publicTitle: true,
        subtitle: true,
        description: true,
        imageUrl: true,
        icon: true,
        lightBackgroundColor: true,
        darkBackgroundColor: true,
        lightTextColor: true,
        darkTextColor: true,
        ctaLabel: true,
        packageId: true,
        couponCode: true,
        placement: true,
        trigger: true,
        audience: true,
        startsAt: true,
        endsAt: true,
        timezone: true,
        frequency: true,
        cooldownMinutes: true,
        dismissible: true,
        countdownEnabled: true,
        bannerEnabled: true,
        autoPopupEnabled: true,
        bannerClickAction: true,
        bannerExternalUrl: true,
        popupTemplateId: true,
        popupTemplate: { select: { id: true, name: true, configuration: true, active: true } },
      },
      orderBy: [{ priority: "desc" }, { startsAt: "desc" }],
      take: 5,
    });
    // Older records used the dark palette as the light fallback. Normalize that
    // legacy pair at the public boundary so installed clients never render an
    // unreadable light campaign while administrators migrate the record.
    const normalizedCampaigns = campaigns.map((campaign) =>
      campaign.lightBackgroundColor?.toLowerCase() === "#1b304d" &&
      campaign.lightTextColor?.toLowerCase() === "#14243a"
        ? {
            ...campaign,
            lightBackgroundColor: "#eaf2ff",
            darkBackgroundColor: campaign.darkBackgroundColor?.toLowerCase() === "#10233d" ? "#1b3557" : campaign.darkBackgroundColor,
          }
        : campaign,
    );
    const packageIds = [...new Set(normalizedCampaigns.map((campaign) => campaign.packageId).filter((value): value is string => Boolean(value)))];
    const packages = packageIds.length
      ? await this.db.package.findMany({ where: { id: { in: packageIds } }, select: { id: true, name: true, slug: true, monthlyPrice: true, yearlyPrice: true, currency: true } })
      : [];
    const packageMap = new Map(packages.map((item) => [item.id, item]));
    const couponCodes = [...new Set(normalizedCampaigns.map((campaign) => campaign.couponCode).filter((value): value is string => Boolean(value)))];
    const coupons = couponCodes.length
      ? await this.db.coupon.findMany({ where: { code: { in: couponCodes } }, select: { code: true, discountType: true, discountValue: true, currency: true } })
      : [];
    const couponMap = new Map(coupons.map((item) => [item.code, item]));
    let firstName = "";
    const authHeader = String(req.headers?.authorization ?? "");
    if (authHeader.startsWith("Bearer ")) {
      try {
        const token = this.jwt.verify<{ sub?: string }>(authHeader.slice(7));
        if (token.sub) firstName = (await this.db.user.findUnique({ where: { id: token.sub }, select: { name: true } }))?.name?.split(" ")[0] ?? "";
      } catch { /* public campaign requests may be anonymous */ }
    }
    const enrichedCampaigns = normalizedCampaigns.map((campaign) => {
      const pkg = campaign.packageId ? packageMap.get(campaign.packageId) : undefined;
      const coupon = campaign.couponCode ? couponMap.get(campaign.couponCode) : undefined;
      const original = Number(pkg?.monthlyPrice ?? 0);
      const discountValue = Number(coupon?.discountValue ?? 0);
      const percentage = coupon?.discountType === "PERCENTAGE" ? discountValue : original > 0 ? (discountValue / original) * 100 : 0;
      const discounted = coupon?.discountType === "PERCENTAGE" ? original * (1 - discountValue / 100) : Math.max(0, original - discountValue);
      return { ...campaign, user: { name: firstName }, packageName: pkg?.name ?? "", packageSlug: pkg?.slug ?? "", originalPrice: original ? original.toFixed(2) : "", discountedPrice: discounted ? discounted.toFixed(2) : "", discountPercentage: percentage ? Math.round(percentage).toString() : "", currency: coupon?.currency ?? pkg?.currency ?? "USD" };
    });
    if (!installationId?.trim()) return enrichedCampaigns;
    const events = await this.db.campaignEvent.findMany({
      where: {
        installationId: installationId.trim(),
        eventType: { in: ["IMPRESSION", "CLICK", "DISMISSED"] },
        campaignId: { in: campaigns.map((campaign) => campaign.id) },
      },
      orderBy: { createdAt: "desc" },
      select: { campaignId: true, eventType: true, createdAt: true },
    });
    const latest = new Map<string, Date>();
    const dismissed = new Set<string>();
    for (const event of events) {
      if (!latest.has(event.campaignId)) latest.set(event.campaignId, event.createdAt);
      if (event.eventType === "DISMISSED") dismissed.add(event.campaignId);
    }
    return enrichedCampaigns.filter((campaign) => {
      const last = latest.get(campaign.id);
      if (!last) return true;
      const frequency = campaign.frequency.toUpperCase();
      // An impression is analytics only. A once-per-campaign offer stays
      // eligible until the user explicitly dismisses it in the extension.
      if (frequency === "ONCE_PER_CAMPAIGN" || frequency === "ONCE")
        return !dismissed.has(campaign.id);
      const elapsed = now.getTime() - last.getTime();
      if (frequency.includes("DAY")) return elapsed >= 24 * 60 * 60 * 1000;
      if (frequency.includes("WEEK")) return elapsed >= 7 * 24 * 60 * 60 * 1000;
      if (campaign.cooldownMinutes > 0)
        return elapsed >= campaign.cooldownMinutes * 60 * 1000;
      return true;
    });
  }
  @Post("campaigns/events") async campaignEvent(
    @Req() req: any,
    @Body()
    body: {
      campaignId?: string;
      eventType?: string;
      installationId?: string;
      metadata?: unknown;
    },
  ) {
    const eventType = String(body.eventType ?? "").trim().toUpperCase();
    const supportedEvents = new Set([
      "IMPRESSION",
      "CLICK",
      "DISMISSED",
      "CHECKOUT_STARTED",
    ]);
    if (!body.campaignId || !supportedEvents.has(eventType))
      return { recorded: false };
    const campaign = await this.db.campaign.findUnique({
      where: { id: body.campaignId },
      select: {
        id: true,
        publicTitle: true,
        description: true,
        imageUrl: true,
        couponCode: true,
        ctaLabel: true,
        endsAt: true,
      },
    });
    if (!campaign) return { recorded: false };
    const serializedMetadata =
      body.metadata && typeof body.metadata === "object"
        ? JSON.stringify(body.metadata)
        : undefined;
    let userId: string | undefined;
    const authorization = req.headers?.authorization;
    if (authorization?.startsWith("Bearer ")) {
      try {
        const payload = await this.jwt.verifyAsync<{ sub?: string }>(
          authorization.slice(7),
        );
        userId = payload.sub;
      } catch {
        // Public telemetry remains available for guests; invalid tokens are ignored.
      }
    }
    await this.db.campaignEvent.create({
      data: {
        campaignId: body.campaignId,
        userId,
        installationId: body.installationId?.trim().slice(0, 255),
        eventType,
        metadata:
          serializedMetadata && serializedMetadata.length <= 4000
            ? (JSON.parse(serializedMetadata) as any)
            : undefined,
      },
    });
    if (eventType === "DISMISSED") {
      const existing = await this.db.notification.findFirst({
        where: { campaignId: campaign.id, title: `Offer: ${campaign.publicTitle}` },
        select: { id: true },
      });
      if (!existing) {
        await this.db.notification.create({
          data: {
            title: `Offer: ${campaign.publicTitle}`,
            body: "You can reopen this offer anytime from notifications.",
            campaignId: campaign.id,
            couponCode: campaign.couponCode,
            ctaLabel: "Open offer",
            targetAudience: "EVERYONE",
            expiresAt: campaign.endsAt,
          },
        });
      }
    }
    return { recorded: true };
  }
  @Post("feedback") async feedback(
    @Req() req: any,
    @Body()
    body: {
      sentiment?: string;
      category?: string;
      message?: string;
      installationId?: string;
    },
  ) {
    const sentiment = String(body.sentiment ?? "").trim().toUpperCase();
    const category = body.category?.trim();
    if (![
      "POSITIVE",
      "NEGATIVE",
    ].includes(sentiment))
      return { recorded: false };
    if (sentiment === "NEGATIVE" && category && ![
      "Slow connection",
      "Unable to connect",
      "Location unavailable",
      "Extension issue",
      "Other",
    ].includes(category))
      return { recorded: false };
    const record = await this.db.feedback.create({
      data: {
        sentiment,
        category,
        message: body.message?.trim().slice(0, 2000),
        installationId: body.installationId?.trim().slice(0, 255),
        userId: req.user?.sub,
      },
      select: { id: true, sentiment: true, createdAt: true },
    });
    return { recorded: true, feedback: record };
  }
}
