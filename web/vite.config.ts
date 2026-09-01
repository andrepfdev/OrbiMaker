import { fileURLToPath, URL } from 'node:url'
import path from 'node:path'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'
import tailwindcss from '@tailwindcss/vite'
import type { UserConfigExport } from 'vite'

// https://vite.dev/config/
const config: UserConfigExport = {
  plugins: [
    vue(),
    tailwindcss(),
    vueDevTools(),
  ],
  server: {
    proxy: {
      // Todas as chamadas /api/* e /uploads/* são encaminhadas ao backend CI4
      '/api': {
        target: 'http://localhost:8080',
        changeOrigin: true,
      },
      '/uploads': {
        target: 'http://localhost:8080',
        changeOrigin: true,
      },
    },
  },
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
      // Force a single Vue instance — prevents PrimeVue from loading
      // a second copy of Vue which causes "resolveComponent can only be
      // used in render() or setup()" crashes in Select/Paginator.
      'vue': path.resolve('./node_modules/vue'),
    },
    dedupe: ['vue'],
  },
}

export default defineConfig(config)
