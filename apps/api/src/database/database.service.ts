import { Injectable, OnModuleDestroy, OnModuleInit } from '@nestjs/common';
import { PrismaClient } from '@zero-proxy/database';

@Injectable()
export class DatabaseService extends PrismaClient implements OnModuleInit, OnModuleDestroy {
  private ready = false;
  private lastError: unknown;

  async onModuleInit() {
    try {
      await this.$connect();
      this.ready = true;
      this.lastError = undefined;
    } catch (error) {
      this.ready = false;
      this.lastError = error;
      console.error('VEEPRO Prisma connection unavailable:', error instanceof Error ? error.message : 'unknown error');
      // Keep Nest initialized so the HTTP process remains bound. The combined
      // server gates database-dependent requests until isReady() is true.
    }
  }

  isReady() { return this.ready; }
  getLastError() { return this.lastError; }

  async retryConnection() {
    if (this.ready) return true;
    try { await this.$connect(); this.ready = true; this.lastError = undefined; return true; }
    catch (error) { this.lastError = error; return false; }
  }

  async onModuleDestroy() { await this.$disconnect(); }
}
