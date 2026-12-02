import http from 'node:http';
import fs from 'node:fs';
import { spawnSync } from 'node:child_process';
import next from 'next';

const apiBuild = './apps/api/dist/create-app.js';
if (!fs.existsSync(apiBuild)) {
  const build = spawnSync('npm', ['--workspace', 'apps/api', 'run', 'build'], {
    cwd: process.cwd(),
    stdio: 'inherit',
  });
  if (build.status !== 0) {
    throw new Error(`API build failed with exit code ${build.status ?? 'unknown'}`);
  }
}

const { createApiApp } = await import('./apps/api/dist/create-app.js');

const port = Number(process.env.PORT ?? 3005);
const nextApp = next({ dev: false, dir: 'apps/extension' });
const nextHandler = nextApp.getRequestHandler();

await nextApp.prepare();
const apiApp = await createApiApp();
await apiApp.init();
const apiHandler = apiApp.getHttpAdapter().getInstance();

const server = http.createServer((request, response) => {
  if (request.url?.startsWith('/api/v1') || request.url?.startsWith('/docs')) return apiHandler(request, response);
  return nextHandler(request, response);
});

server.listen(port, '0.0.0.0', () => console.log(`VEEPRO combined server listening on ${port}`));
