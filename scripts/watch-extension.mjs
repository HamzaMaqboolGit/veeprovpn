import { spawn } from 'node:child_process';
import { readdirSync, statSync, unwatchFile, watchFile } from 'node:fs';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(fileURLToPath(new URL('..', import.meta.url)));
const npm = process.platform === 'win32' ? 'npm.cmd' : 'npm';
let building = false;
let pending = false;
let timer;
function build() {
  if (building) { pending = true; return; }
  building = true;
  const child = spawn(npm, ['run', 'build:extension'], { cwd: root, stdio: 'inherit' });
  child.on('exit', (code) => {
    building = false;
    if (code !== 0) console.error(`Extension build failed (${code ?? 'unknown'})`);
    if (pending) { pending = false; build(); }
  });
}
build();
const watched = [resolve(root, 'apps/extension/app'), resolve(root, 'apps/extension/public'), resolve(root, 'apps/extension-client/src'), resolve(root, 'apps/extension-client/vite.config.ts')];
const schedule = (filename) => { clearTimeout(timer); timer = setTimeout(() => { console.log(`Extension source changed: ${filename ?? 'unknown'}`); build(); }, 150); };
const files = watched.flatMap(path => { try { return statSync(path).isDirectory() ? readdirSync(path).filter(file => file !== 'build-info.json').map(file => resolve(path, file)) : [path]; } catch { return []; } });
files.forEach(file => watchFile(file, { interval: 500 }, (current, previous) => { if (current.mtimeMs !== previous.mtimeMs) schedule(file); }));
const stop = () => { files.forEach(file => unwatchFile(file)); process.exit(0); };
process.on('SIGINT', stop);
process.on('SIGTERM', stop);
