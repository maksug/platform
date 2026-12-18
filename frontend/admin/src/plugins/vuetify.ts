// vite-plugin-vuetify добавляет стили используемых компонентов сам; здесь
// только база: reset/variables (core), сетка и utility-классы (ma-4, d-flex).
import '@mdi/font/css/materialdesignicons.css'
import 'vuetify/styles/core'
import 'vuetify/styles/utilities'

import { createVuetify } from 'vuetify'
import { aliases, mdi } from 'vuetify/iconsets/mdi'
import { ru } from 'vuetify/locale'

/**
 * Vuetify 4: компоненты подключаются точечно через vite-plugin-vuetify
 * (autoImport), поэтому весь пакет в бандл не тянется. Здесь только рантайм:
 * тема, иконки, локаль и дефолты компонентов.
 */
export default createVuetify({
  theme: {
    defaultTheme: 'light',
    themes: {
      light: {
        dark: false,
        colors: {
          primary: '#2962FF',
          secondary: '#37474F',
          accent: '#00B8A9',
          background: '#F5F7FA',
          surface: '#FFFFFF',
        },
      },
      dark: {
        dark: true,
        colors: {
          primary: '#82B1FF',
          secondary: '#B0BEC5',
          accent: '#64FFDA',
          background: '#12181D',
          surface: '#1B2329',
        },
      },
    },
  },

  icons: {
    defaultSet: 'mdi',
    aliases,
    sets: { mdi },
  },

  locale: {
    locale: 'ru',
    fallback: 'en',
    messages: { ru },
  },

  // Единый вид контролов админки: не перечислять вариант кнопки в каждом экране.
  defaults: {
    VBtn: { variant: 'flat', rounded: 'lg' },
    VCard: { rounded: 'lg', elevation: 1 },
    VTextField: { variant: 'outlined', density: 'comfortable' },
  },
})
