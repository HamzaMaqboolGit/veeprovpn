import { Module } from '@nestjs/common';
import { DatabaseModule } from '../database/database.module';
import { AuthModule } from '../auth/auth.module';
import { AdminController } from './admin.controller';
import { AdminAuditInterceptor } from './admin-audit.interceptor';
import { EmailService } from '../email.service';

@Module({ imports: [DatabaseModule, AuthModule], controllers: [AdminController], providers: [AdminAuditInterceptor, EmailService] })
export class AdminModule {}
