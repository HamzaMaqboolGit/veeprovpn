import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { resolve } from 'node:path';

export default defineConfig({
  plugins: [react()],
  base: './',
  publicDir: resolve(__dirname, '../extension/public'),
  build: { outDir: resolve(__dirname, '../extension/dist'), emptyOutDir: true, assetsDir: 'assets' }
});
