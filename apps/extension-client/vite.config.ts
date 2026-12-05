import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { resolve } from 'node:path';

export default defineConfig({
  plugins: [react()],
  base: './',
  publicDir: resolve(__dirname, '../extension/public'),
  server: { proxy: { '/api/v1': { target: 'http://127.0.0.1:8088', changeOrigin: true } } },
  build: { outDir: resolve(__dirname, '../extension/dist'), emptyOutDir: true, assetsDir: 'assets' }
});
