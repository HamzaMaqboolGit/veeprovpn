import http from 'node:http';
import { createRequire } from 'node:module';
import next from 'next';
import { resolveDatabaseConfig, sanitizeDatabaseConfig } from './packages/database/database-config';

const requireModule = createRequire(__filename);

async function start() {
  const port = Number(process.env.PORT ?? 3005);
  let nextHandler: ((request: http.IncomingMessage, response: http.ServerResponse) => void) | undefined;
  let apiHandler: ((request: http.IncomingMessage, response: http.ServerResponse) => void) | undefined;
  let startupError: unknown;
  const server = http.createServer((request, response) => {
    const isApiRequest = request.url?.startsWith('/api/v1') || request.url?.startsWith('/docs');
    if (isApiRequest && apiHandler) return apiHandler(request, response);
    if (!isApiRequest && nextHandler) return nextHandler(request, response);
    response.statusCode = 503;
    response.setHeader('content-type', 'application/json; charset=utf-8');
    response.end(JSON.stringify({ status: 'unavailable', dependency: startupError ? 'database' : 'application' }));
  });

  server.listen(port, '0.0.0.0', () => console.log(`VEEPRO combined server listening on ${port}`));

  const nextApp = next({ dev: false, dir: 'apps/extension' });
  try {
    const databaseConfig = resolveDatabaseConfig();
    console.log('VEEPRO database configuration:', JSON.stringify({ ...sanitizeDatabaseConfig(databaseConfig), warnings: databaseConfig.warnings }));
    const { createApiApp } = requireModule('./apps/api/src/create-app');
    const { probeDatabase } = requireModule('./apps/api/src/database/database-diagnostics');
    const { DatabaseService } = requireModule('./apps/api/src/database/database.service');
    await nextApp.prepare();
    nextHandler = nextApp.getRequestHandler();

    const apiApp = await createApiApp();
    const probe = await probeDatabase();
    console.log('VEEPRO database probe:', JSON.stringify(probe));
    if (!probe.ok) throw new Error(`Database probe failed: ${probe.error?.code ?? 'unknown'}`);
    await apiApp.init();
    const database = apiApp.get(DatabaseService);
    const rawApiHandler = apiApp.getHttpAdapter().getInstance();
    apiHandler = (request, response) => {
      const publicHealth = request.url?.startsWith('/api/v1/health') || request.url?.startsWith('/docs');
      if (!publicHealth && !database.isReady()) {
        response.statusCode = 503;
        response.setHeader('content-type', 'application/json; charset=utf-8');
        response.end(JSON.stringify({ status: 'unavailable', dependency: 'database' }));
        return;
      }
      return rawApiHandler(request, response);
    };
    console.log('VEEPRO database and API are ready');
  } catch (error) {
    startupError = error;
    console.error('VEEPRO startup is degraded; database-dependent routes return 503:', error);
  }
}

start().catch((error) => console.error('Failed to initialize VEEPRO server:', error));
