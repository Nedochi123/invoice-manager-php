import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

// "npm run build" puts the screen in public/app, where the PHP server shows it at /app/.
export default defineConfig({
  base: '/app/',
  plugins: [react()],
  build: { outDir: '../public/app', emptyOutDir: true },
  server: { proxy: { '/api': 'http://127.0.0.1:8000' } },
});
