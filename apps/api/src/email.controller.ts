import { BadRequestException, Body, Controller, Inject, Post, UseGuards } from '@nestjs/common';
import { EmailService } from './email.service';
import { AdminGuard } from './auth/admin.guard';

@Controller('admin/email')
@UseGuards(AdminGuard)
export class EmailController {
  constructor(@Inject(EmailService) private readonly email: EmailService) {}

  @Post('test-connection') async testConnection() {
    return this.email.verify();
  }

  @Post('send-test') async sendTest(@Body() body: { recipientEmail?: string; subject?: string; message?: string }) {
    const recipient = body.recipientEmail?.trim();
    if (!recipient) throw new BadRequestException('recipientEmail is required');
    const subject = body.subject?.trim() || 'VEEPRO SMTP test';
    const message = body.message?.trim() || 'SMTP delivery is working.';
    return this.email.sendRawTest(recipient, subject, message);
  }
}
