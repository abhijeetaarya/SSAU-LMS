import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  root: 'resources/react',
  base: '/ssau_v2/public/assets/react/',
  build: {
    outDir: '../../public/assets/react',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: 'resources/react/main.jsx',
    },
  },
  server: {
    origin: 'http://localhost:5173',
  },
});
