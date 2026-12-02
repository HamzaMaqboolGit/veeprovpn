import { existsSync, readFileSync, readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { resolve } from 'node:path';

const root = resolve(fileURLToPath(new URL('..', import.meta.url)));
const dist = resolve(root, 'apps/extension/dist');
const required = ['manifest.json', 'index.html', 'background.js', 'build-info.json'];
const fail = (message) => { console.error(`FAIL ${message}`); process.exitCode = 1; };

if (!existsSync(dist)) fail(`missing dist directory: ${dist}`);
for (const file of required) if (!existsSync(resolve(dist, file))) fail(`missing ${file}`);
if (existsSync(dist)) {
  const manifest = JSON.parse(readFileSync(resolve(dist, 'manifest.json'), 'utf8'));
  if (manifest.manifest_version !== 3) fail('manifest is not Manifest V3');
  if (manifest.action?.default_popup !== 'index.html') fail('popup entry must be index.html');
  if (manifest.background?.service_worker !== 'background.js') fail('service worker entry must be background.js');
  if (!manifest.permissions?.includes('proxy')) fail('proxy permission is missing');
  if (!manifest.permissions?.includes('alarms')) fail('alarms permission is missing');
  if (manifest.content_security_policy?.extension_pages !== "script-src 'self'; object-src 'self'") fail('Manifest V3 CSP is not self-hosted');
  if (readdirSync(dist, { recursive: true }).some(file => String(file).split('/').includes('_next'))) fail('prohibited _next directory exists in dist');
}
if (!process.exitCode) console.log(`PASS MV3 extension verified: ${dist}`);
