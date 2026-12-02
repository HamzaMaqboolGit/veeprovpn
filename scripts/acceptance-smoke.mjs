import { existsSync, readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(fileURLToPath(new URL('..', import.meta.url)));
const base = process.env.ACCEPTANCE_API_URL || 'http://127.0.0.1:3006/api/v1';
const checks = [];

async function check(name, path) {
  const response = await fetch(`${base}${path}`, { signal: AbortSignal.timeout(5000) });
  const body = await response.text();
  if (!response.ok) throw new Error(`${name} failed (${response.status}): ${body.slice(0, 160)}`);
  checks.push(name);
}

async function checkRejected(name, path, payload) {
  const response = await fetch(`${base}${path}`, {
    method: 'POST',
    headers: { 'content-type': 'application/json' },
    body: JSON.stringify(payload),
    signal: AbortSignal.timeout(5000),
  });
  if (!response.ok) throw new Error(`${name} failed (${response.status})`);
  const body = await response.json();
  if (body.recorded !== false) throw new Error(`${name} was accepted unexpectedly`);
  checks.push(name);
}

async function checkUnauthorized(name, path) {
  const response = await fetch(`${base}${path}`, { signal: AbortSignal.timeout(5000) });
  if (response.status !== 401) throw new Error(`${name} expected 401, received ${response.status}`);
  checks.push(name);
}

async function checkPublicConfigurationSafety() {
  const response = await fetch(`${base}/config/public`, { signal: AbortSignal.timeout(5000) });
  if (!response.ok) throw new Error(`Public configuration safety failed (${response.status})`);
  const body = await response.json();
  const serialized = JSON.stringify(body).toLowerCase();
  for (const marker of ['secretkey', 'apikey', 'password', 'accesstoken', 'privatekey']) {
    if (serialized.includes(marker)) throw new Error(`Public configuration contains secret marker: ${marker}`);
  }
  checks.push('Public configuration secret safety');
}

await check('API health', '/health');
await check('MySQL health', '/health/database');
await check('Public configuration', '/config/public');
await checkPublicConfigurationSafety();
await check('Public notifications', '/config/notifications');
await check('Public features', '/config/features');
await check('Public package catalog', '/packages');
await check('Public location catalog', '/locations');
await checkRejected('Campaign event validation', '/config/campaigns/events', {
  campaignId: 'missing-campaign',
  eventType: 'UNSUPPORTED_EVENT',
});
await checkRejected('Feedback validation', '/config/feedback', {
  sentiment: 'NEGATIVE',
  category: 'Unsupported category',
});
await checkUnauthorized('Invoice authentication', '/auth/invoices');
await checkUnauthorized('Receipt authentication', '/auth/invoices/missing/receipt');

const dist = resolve(root, 'apps/extension/dist');
const manifestPath = resolve(dist, 'manifest.json');
if (!existsSync(manifestPath)) throw new Error('MV3 manifest is missing');
const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
if (manifest.manifest_version !== 3 || manifest.action?.default_popup !== 'index.html') throw new Error('MV3 manifest invariant failed');
for (const file of ['index.html', 'background.js', 'runtime-config.js', 'build-info.json']) if (!existsSync(resolve(dist, file))) throw new Error(`MV3 asset is missing: ${file}`);
checks.push('MV3 package invariants');

console.log(`PASS acceptance smoke (${checks.length} checks): ${checks.join(', ')}`);
