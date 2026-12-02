import {
  BadRequestException,
  Controller,
  Inject,
  Headers,
  Post,
  Req,
  ServiceUnavailableException,
} from "@nestjs/common";
import Stripe from "stripe";
import { DatabaseService } from "./database/database.service";
import { getStripeSecret, getStripeWebhookSecret } from "./stripe-config";

@Controller("payments")
export class PaymentsController {
  constructor(@Inject(DatabaseService) private readonly db: DatabaseService) {}

  @Post("stripe/webhook")
  async webhook(
    @Req() req: any,
    @Headers("stripe-signature") signature?: string,
  ) {
    const stripeSecret = await getStripeSecret(this.db, "test");
    const webhookSecret = await getStripeWebhookSecret(this.db, "test");
    if (!stripeSecret || !webhookSecret)
      throw new ServiceUnavailableException("Stripe webhook is not configured");
    if (!signature || !req.rawBody)
      throw new BadRequestException(
        "Stripe signature and raw request body are required",
      );
    const stripe = new Stripe(stripeSecret);
    let event: Stripe.Event;
    try {
      event = stripe.webhooks.constructEvent(
        req.rawBody,
        signature,
        webhookSecret,
      );
    } catch {
      throw new BadRequestException("Invalid Stripe webhook signature");
    }
    const existingEvent = await this.db.stripeWebhookEvent.findUnique({
      where: { eventId: event.id },
    });
    if (existingEvent?.processedAt) return { received: true, duplicate: true };
    await this.db.stripeWebhookEvent.upsert({
      where: { eventId: event.id },
      create: { eventId: event.id, type: event.type, payload: event as any },
      update: {},
    });
    if (event.type === "checkout.session.completed") {
      const session = event.data.object as Stripe.Checkout.Session;
      const userId = session.metadata?.userId;
      const slug = session.metadata?.packageSlug;
      const stripeSubscriptionId =
        typeof session.subscription === "string"
          ? session.subscription
          : session.subscription?.id;
      if (userId && slug && stripeSubscriptionId) {
        const pkg = await this.db.package.findUnique({
          where: { slug },
          select: { id: true },
        });
        if (pkg) {
          const current = await this.db.subscription.findFirst({
            where: { userId, status: { in: ["ACTIVE", "TRIALING"] } },
            orderBy: { createdAt: "desc" },
          });
          if (current)
            await this.db.subscription.update({
              where: { id: current.id },
              data: {
                packageId: pkg.id,
                billingCycle: session.metadata?.billingCycle === "yearly" ? "yearly" : "monthly",
                stripeSubscriptionId,
                stripeCustomerId:
                  typeof session.customer === "string"
                    ? session.customer
                    : session.customer?.id,
                status: "ACTIVE",
                canceledAt: null,
              },
            });
          else
            await this.db.subscription.create({
              data: {
                userId,
                packageId: pkg.id,
                billingCycle: session.metadata?.billingCycle === "yearly" ? "yearly" : "monthly",
                stripeSubscriptionId,
                stripeCustomerId:
                  typeof session.customer === "string"
                    ? session.customer
                    : session.customer?.id,
                status: "ACTIVE",
              },
            });
        }
      }
      const couponId = session.metadata?.couponId;
      if (couponId)
        await this.db.couponRedemption
          .create({
            data: {
              couponId,
              userId: userId ?? undefined,
              installationId: session.metadata?.installationId,
              stripeCheckoutSessionId: session.id,
            },
          })
          .catch(() => undefined);
      const campaignId = session.metadata?.campaignId;
      if (campaignId) {
        await this.db.campaignEvent.create({
          data: {
            campaignId,
            userId: userId ?? undefined,
            installationId: session.metadata?.installationId,
            eventType: "PURCHASED",
            metadata: {
              amount: session.amount_total ? session.amount_total / 100 : 0,
              currency: session.currency,
              checkoutSessionId: session.id,
            },
          },
        }).catch(() => undefined);
      }
    }
    if (
      event.type === "customer.subscription.deleted" ||
      event.type === "customer.subscription.updated"
    ) {
      const subscription = event.data.object as Stripe.Subscription;
      const status =
        subscription.status === "trialing"
          ? "TRIALING"
          : subscription.status === "active"
            ? "ACTIVE"
            : subscription.status === "past_due"
              ? "PAST_DUE"
              : subscription.status === "canceled"
                ? "CANCELED"
                : "EXPIRED";
      await this.db.subscription.updateMany({
        where: { stripeSubscriptionId: subscription.id },
        data: {
          status,
          canceledAt: status === "CANCELED" ? new Date() : undefined,
        },
      });
    }
    await this.db.stripeWebhookEvent.update({
      where: { eventId: event.id },
      data: { processedAt: new Date() },
    });
    return { received: true };
  }
}
