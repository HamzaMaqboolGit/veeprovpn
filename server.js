// Hostinger starts CommonJS entry files. tsx runs the TypeScript API directly,
// so the app does not depend on generated dist files being retained.
const fs = require('node:fs');
const { spawnSync } = require('node:child_process');
const nextBuildId = 'apps/extension/.next/BUILD_ID';
if (!fs.existsSync(nextBuildId)) {
  const build = spawnSync('npm', ['--workspace', 'apps/extension', 'run', 'build'], {
    cwd: process.cwd(),
    stdio: 'inherit',
  });
  if (build.error || build.status !== 0) {
    console.error('Failed to build VEEPRO frontend:', build.error ?? `exit code ${build.status}`);
    process.exit(1);
  }
}
process.env.TSX_TSCONFIG_PATH = './apps/api/tsconfig.json';
require('tsx/cjs');
require('./server.ts');

process.on('uncaughtException', (error) => {
  console.error('Failed to start VEEPRO server:', error);
  process.exit(1);
});
