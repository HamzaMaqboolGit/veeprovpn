import { Module } from '@nestjs/common';
import { JwtModule } from '@nestjs/jwt';
import { DatabaseModule } from '../database/database.module';
import { AuthController } from './auth.controller';
import { AuthService } from './auth.service';
import { AdminGuard } from './admin.guard';
import { JwtGuard } from './jwt.guard';
import { EmailService } from '../email.service';
const jwtSecret = process.env.JWT_SECRET;
if (!jwtSecret && process.env.NODE_ENV === 'production') throw new Error('JWT_SECRET is required in production');
@Module({imports:[DatabaseModule,JwtModule.register({secret:jwtSecret??'development-only-change-me'})],controllers:[AuthController],providers:[AuthService,AdminGuard,JwtGuard,EmailService],exports:[JwtModule,AdminGuard,JwtGuard]}) export class AuthModule {}
