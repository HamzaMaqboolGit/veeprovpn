import { Controller, Get, Inject, ServiceUnavailableException } from '@nestjs/common';
import { DatabaseService } from '../database/database.service';
@Controller('health') export class HealthController {
  constructor(@Inject(DatabaseService) private readonly db: DatabaseService) {}
  @Get() getHealth(){return {status:'ok',service:'zero-proxy-api',timestamp:new Date().toISOString()};}
  @Get('database') async database(){
    try { await this.db.globalSetting.count(); return {status:'ok'}; }
    catch { throw new ServiceUnavailableException({status:'unavailable',dependency:'database'}); }
  }
}
