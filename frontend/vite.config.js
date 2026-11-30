import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { resolve } from 'path'

export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': resolve(import.meta.dirname, 'src'),
      cn: resolve(import.meta.dirname, 'src/lib/utils.js'),
    },
  },
  server: {
    port: 5173,
    cors: true,
    proxy: {
      '/api': 'http://localhost:8000',
      '/app': 'http://localhost:8000'
    }
  },
  build: {
    outDir: '../backend/public/build',
    emptyOutDir: true,
    manifest: true,
    rollupOptions: {
      input: 'src/main.js'
    }
  }
})
