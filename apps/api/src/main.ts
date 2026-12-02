import { createApiApp } from './create-app';

async function bootstrap() {
  const app = await createApiApp();
  await app.listen(Number(process.env.PORT ?? process.env.API_PORT ?? 3006), '0.0.0.0');
}

bootstrap();
