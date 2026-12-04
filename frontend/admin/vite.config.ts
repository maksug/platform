import { fileURLToPath, URL } from 'node:url'

import vue from '@vitejs/plugin-vue'
import vuetify from 'vite-plugin-vuetify'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [
    vue(),
    // autoImport: компоненты и директивы Vuetify подключаются точечно,
    // весь пакет в бандл не попадает.
    vuetify({ autoImport: true }),
  ],

  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },

  server: {
    // 0.0.0.0 — сервер доступен и из docker-сети, и через проброс порта на хост.
    host: true,
    // Внутри контейнера порт всегда 5173: наружу уходит на ADMIN_PORT
    // (см. compose.yml), поэтому конфиг не зависит от окружения.
    port: 5173,
    strictPort: true,
    watch: {
      // dev-сервер работает в контейнере, исходники приходят bind-mount'ом с
      // Windows: нативные файловые события до Docker Desktop доходят не всегда.
      usePolling: true,
      interval: 300,
    },
  },
})
