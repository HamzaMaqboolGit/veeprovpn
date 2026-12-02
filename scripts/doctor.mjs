import { existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { createConnection } from 'node:net';

const root = fileURLToPath(new URL('../', import.meta.url));
const checks = [
  ['Next app', existsSync(`${root}apps/extension/app/page.tsx`)],
  ['MV3 manifest', existsSync(`${root}apps/extension/public/manifest.json`)],
  ['Background service worker', existsSync(`${root}apps/extension/public/background.js`)],
  ['Environment file', existsSync(`${root}.env`) || existsSync(`${root}.env.local`)],
  ['API workspace', existsSync(`${root}apps/api`)],
  ['Prisma schema', existsSync(`${root}packages/database/prisma/schema.prisma`)],
  ['MySQL Docker config', existsSync(`${root}infrastructure/docker/docker-compose.yml`)]
];
console.log('ZERO Proxy doctor');
for (const [name, ok] of checks) console.log(`${ok ? 'PASS' : 'MISSING'}  ${name}`);
const port = Number(process.env.API_PORT || 3006);
await new Promise((resolve) => { const socket = createConnection({ host: '127.0.0.1', port }); socket.once('connect', () => { console.log(`PASS  API port ${port}`); socket.destroy(); resolve(); }); socket.once('error', () => { console.log(`MISSING  API port ${port}`); resolve(); }); });
console.log('\nA missing backend, database, Stripe, SMTP, or proxy service is a setup blocker; no simulated success is reported.');
