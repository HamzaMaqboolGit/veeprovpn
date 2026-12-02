import { Module } from '@nestjs/common';
import { ConfigModule } from '@nestjs/config';
import { DatabaseModule } from './database/database.module';
import { HealthController } from './health/health.controller';
import { ConfigController } from './config/config.controller';
import { CatalogController } from './catalog/catalog.controller';
import { AuthModule } from './auth/auth.module';
import { AdminModule } from './admin/admin.module';
import { PaymentsController } from './payments.controller';
import { EmailController } from './email.controller';
import { EmailService } from './email.service';
import { AdminAuditInterceptor } from './admin/admin-audit.interceptor';

@Module({ imports: [ConfigModule.forRoot({ isGlobal: true, envFilePath: ['.env', '../../.env'], ignoreEnvFile: process.env.NODE_ENV === 'production' }), DatabaseModule, AuthModule, AdminModule], controllers: [HealthController, ConfigController, CatalogController, PaymentsController, EmailController], providers: [AdminAuditInterceptor, EmailService], exports: [EmailService] })
export class AppModule {}
