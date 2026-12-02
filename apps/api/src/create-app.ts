const express = require('express') as { json: (options: any) => any; urlencoded: (options: any) => any };
import 'reflect-metadata';
import { ValidationPipe } from '@nestjs/common';
import { NestFactory } from '@nestjs/core';
import helmet from 'helmet';
import { DocumentBuilder, SwaggerModule } from '@nestjs/swagger';
import { AppModule } from './app.module';

export async function createApiApp() {
  const app = await NestFactory.create(AppModule, { bufferLogs: true, bodyParser: false });
  app.use(express.json({ limit: '10mb', verify: (request: any, _response: any, buffer: Buffer) => { request.rawBody = buffer; } }));
  app.use(express.urlencoded({ extended: true, limit: '10mb' }));
  app.getHttpAdapter().getInstance().set('json replacer', (_key: string, value: unknown) => typeof value === 'bigint' ? value.toString() : value);
  app.setGlobalPrefix('api/v1');
  const configuredOrigins = (process.env.CORS_ORIGIN?.split(',') ?? ['http://localhost:3005']).map((value) => value.trim()).filter(Boolean);
  app.enableCors({ origin: (requestOrigin, callback) => { if (!requestOrigin || configuredOrigins.includes(requestOrigin) || requestOrigin.startsWith('chrome-extension://')) callback(null, true); else callback(null, false); } });
  app.use(helmet());
  app.useGlobalPipes(new ValidationPipe({ whitelist: true, transform: true, forbidUnknownValues: true }));
  const docs = new DocumentBuilder().setTitle('ZERO Proxy API').setVersion('1.0').build();
  SwaggerModule.setup('docs', app, SwaggerModule.createDocument(app, docs));
  app.enableShutdownHooks();
  return app;
}
