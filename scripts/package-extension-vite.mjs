import { cpSync, existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const dist = resolve(root, 'apps/extension/dist');
const publicDir = resolve(root, 'apps/extension/public');
mkdirSync(dist, { recursive: true });
for (const file of ['manifest.json', 'background.js', 'icon.svg', 'icon.png', 'veepro-icon.png']) cpSync(resolve(publicDir, file), resolve(dist, file));
const apiBaseUrl = process.env.VEEPRO_API_BASE_URL || process.env.NEXT_PUBLIC_API_URL || 'http://localhost:3006/api/v1';
const manifestPath = resolve(dist, 'manifest.json');
try {
  const response = await fetch(`${apiBaseUrl}/config/public`, { signal: AbortSignal.timeout(1500) });
  const config = response.ok ? await response.json() : null;
  if (config?.manifest) {
    const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
    manifest.name = config.manifest.name || manifest.name;
    manifest.short_name = config.manifest.shortName || manifest.short_name;
    manifest.description = config.manifest.description || manifest.description;
    manifest.action = { ...manifest.action, default_title: manifest.name };
    writeFileSync(manifestPath, JSON.stringify(manifest, null, 2) + '\n');
  }
} catch {}
const backgroundPath = resolve(dist, 'background.js');
writeFileSync(backgroundPath, readFileSync(backgroundPath, 'utf8').replace('__VEEPRO_API_BASE_URL__', apiBaseUrl));
const popupHtmlPath = resolve(dist, 'index.html');
if (existsSync(popupHtmlPath)) writeFileSync(popupHtmlPath, readFileSync(popupHtmlPath, 'utf8').replace('<head>', '<head><script src="runtime-config.js"></script>'));
writeFileSync(resolve(dist, 'runtime-config.js'), `globalThis.__VEEPRO_API_BASE_URL__ = ${JSON.stringify(apiBaseUrl)};\n`);
let commit = 'unavailable';
try { commit = execFileSync('git', ['rev-parse', '--short', 'HEAD'], { cwd: root, encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim(); } catch {}
const buildInfo = { version: '0.1.0', builtAt: new Date().toISOString(), commit, source: 'apps/extension-client', runtime: 'mv3' };
writeFileSync(resolve(dist, 'build-info.json'), JSON.stringify(buildInfo, null, 2) + '\n');
writeFileSync(resolve(root, 'apps/extension/public/build-info.json'), JSON.stringify({ ...buildInfo, runtime: 'preview' }, null, 2) + '\n');
console.log(`MV3 assets verified in ${dist}`);
