import { BadRequestException, Inject, Injectable } from '@nestjs/common';
import nodemailer from 'nodemailer';
import { createDecipheriv, createHash } from 'node:crypto';
import { DatabaseService } from './database/database.service';

const allowedVariables = new Set(['user_name','first_name','user_email','application_name','application_logo','package_name','subscription_price','currency','payment_amount','renewal_date','expiry_date','verification_url','password_reset_url','support_email','ticket_reference','remaining_data_allowance','website_url','privacy_policy_url','terms_url','support_url']);

@Injectable()
export class EmailService {
  constructor(@Inject(DatabaseService) private readonly db: DatabaseService) {}
  private async branding() {
    const rows = await this.db.globalSetting.findMany({
      where: { OR: [{ key: "applicationName" }, { key: { startsWith: "Appearance." } }] },
    });
    const values = Object.fromEntries(rows.map((row) => [row.key, row.value]));
    const appearance = Object.fromEntries(
      Object.entries(values)
        .filter(([key]) => key.startsWith("Appearance."))
        .map(([key, value]) => [key.slice("Appearance.".length), value]),
    ) as Record<string, unknown>;
    return {
      name: typeof values.applicationName === "string" ? values.applicationName : String(appearance.applicationName ?? "VEEPRO"),
      logo: String(appearance.lightLogoUrl ?? appearance.extensionIconUrl ?? ""),
    };
  }
  private decrypt(value: unknown) {
    if (typeof value !== 'string' || !value) return '';
    const [ivText, tagText, dataText] = value.split('.');
    if (!ivText || !tagText || !dataText) return value;
    const secret = process.env.PROXY_CREDENTIALS_KEY;
    if (!secret) throw new BadRequestException('PROXY_CREDENTIALS_KEY is required to use SMTP credentials');
    const decipher = createDecipheriv('aes-256-gcm', createHash('sha256').update(secret).digest(), Buffer.from(ivText, 'base64'));
    decipher.setAuthTag(Buffer.from(tagText, 'base64'));
    return Buffer.concat([decipher.update(Buffer.from(dataText, 'base64')), decipher.final()]).toString('utf8');
  }
  private async transport() {
    const rows = await this.db.globalSetting.findMany({ where: { key: { startsWith: 'Email & SMTP.' } } });
    const values = Object.fromEntries(rows.map(row => [row.key.slice('Email & SMTP.'.length), row.value]));
    if (!values.smtpHost || !values.smtpUsername) throw new BadRequestException('SMTP host and username are required');
    return { values, mailer: nodemailer.createTransport({ host: String(values.smtpHost), port: Number(values.smtpPort ?? 587), secure: String(values.smtpEncryption).toLowerCase() === 'ssl', auth: { user: String(values.smtpUsername), pass: this.decrypt(values.smtpPassword) }, connectionTimeout: Number(values.connectionTimeout ?? 10000) }) };
  }
  validate(content: string) {
    const unknown = [...content.matchAll(/\{\{\s*([a-z0-9_]+)\s*\}\}/gi)].map(match => match[1]).filter(name => !allowedVariables.has(name));
    if (unknown.length) throw new BadRequestException(`Unknown email variable(s): ${[...new Set(unknown)].join(', ')}`);
  }
  render(content: string, values: Record<string, unknown>) {
    this.validate(content);
    return content.replace(/\{\{\s*([a-z0-9_]+)\s*\}\}/gi, (_, key: string) => String(values[key] ?? ''));
  }
  async sendTemplate(name: string, recipient: string, variables: Record<string, unknown> = {}) {
    const template = await this.db.emailTemplate.findUnique({ where: { name } });
    if (!template || !template.enabled) throw new BadRequestException('Email template is missing or disabled');
    const { values, mailer } = await this.transport();
    const settings = Object.fromEntries((await this.db.globalSetting.findMany({ where: { key: { in: ['applicationName','applicationUrl','privacyPolicyUrl','termsOfServiceUrl','supportUrl','supportEmail'] } } })).map(row => [row.key, row.value]));
    const brand = await this.branding();
    const merged = { application_name: settings.applicationName ?? brand.name, application_logo: brand.logo, website_url: settings.applicationUrl ?? settings.websiteUrl ?? '', privacy_policy_url: settings.privacyPolicyUrl ?? '', terms_url: settings.termsOfServiceUrl ?? '', support_url: settings.supportUrl ?? '', support_email: settings.supportEmail ?? values.smtpSenderEmail ?? '', ...variables };
    const from = `${values.smtpSenderName ?? 'VEEPRO'} <${values.smtpSenderEmail ?? values.smtpUsername}>`;
    try {
      const info = await mailer.sendMail({ from, to: recipient, replyTo: values.replyToEmail ? String(values.replyToEmail) : undefined, subject: this.render(template.subject, merged), html: this.render(template.htmlContent, merged), text: this.render(template.textContent, merged) });
      await this.db.emailDeliveryLog.create({ data: { templateId: template.id, recipient, status: 'SENT', messageId: info.messageId } });
      return { accepted: true, messageId: info.messageId };
    } catch (error) {
      await this.db.emailDeliveryLog.create({ data: { templateId: template.id, recipient, status: 'FAILED', error: error instanceof Error ? error.message : String(error) } });
      throw error;
    }
  }
  async verify() { const { mailer } = await this.transport(); await mailer.verify(); return { verified: true }; }
  async sendRawTest(recipient: string, subject: string, text: string) {
    const { values, mailer } = await this.transport();
    const info = await mailer.sendMail({ from: `${values.smtpSenderName ?? 'VEEPRO'} <${values.smtpSenderEmail ?? values.smtpUsername}>`, to: recipient, replyTo: values.replyToEmail ? String(values.replyToEmail) : undefined, subject, text });
    return { sent: true, accepted: info.accepted, messageId: info.messageId };
  }
}
