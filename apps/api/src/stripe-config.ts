import { createDecipheriv, createHash } from "node:crypto";
import Stripe from "stripe";
import { DatabaseService } from "./database/database.service";

function decrypt(value: string) {
  const secret = process.env.PROXY_CREDENTIALS_KEY;
  if (!secret) throw new Error("PROXY_CREDENTIALS_KEY is not configured");
  const [ivText, tagText, encryptedText] = value.split(".");
  if (!ivText || !tagText || !encryptedText) throw new Error("Stored Stripe credential is invalid");
  const decipher = createDecipheriv("aes-256-gcm", createHash("sha256").update(secret).digest(), Buffer.from(ivText, "base64"));
  decipher.setAuthTag(Buffer.from(tagText, "base64"));
  return Buffer.concat([decipher.update(Buffer.from(encryptedText, "base64")), decipher.final()]).toString("utf8");
}

export async function getStripeSecret(db: DatabaseService, mode: "test" | "live" = "test") {
  const key = mode === "live" ? "Payments.liveSecretKey" : "Payments.testSecretKey";
  const row = await db.globalSetting.findUnique({ where: { key }, select: { value: true } });
  if (row?.value) return decrypt(String(row.value));
  return mode === "live" ? process.env.STRIPE_LIVE_SECRET_KEY ?? process.env.STRIPE_SECRET_KEY : process.env.STRIPE_TEST_SECRET_KEY ?? process.env.STRIPE_SECRET_KEY;
}

export async function getStripeClient(db: DatabaseService, mode: "test" | "live" = "test") {
  const secret = await getStripeSecret(db, mode);
  return secret ? new Stripe(secret) : null;
}

export async function getStripeWebhookSecret(db: DatabaseService, mode: "test" | "live" = "test") {
  const key = mode === "live" ? "Payments.liveWebhookSecret" : "Payments.testWebhookSecret";
  const row = await db.globalSetting.findUnique({ where: { key }, select: { value: true } });
  if (row?.value) return decrypt(String(row.value));
  return mode === "live" ? process.env.STRIPE_LIVE_WEBHOOK_SECRET ?? process.env.STRIPE_WEBHOOK_SECRET : process.env.STRIPE_TEST_WEBHOOK_SECRET ?? process.env.STRIPE_WEBHOOK_SECRET;
}
