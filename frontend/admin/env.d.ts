/// <reference types="vite/client" />

interface ImportMetaEnv {
  /** Базовый URL API v1, например http://localhost:8000/api/v1 */
  readonly VITE_API_URL: string
  /** `true` — работать на MSW-моках вместо реального API */
  readonly VITE_MOCK?: string
}

interface ImportMeta {
  readonly env: ImportMetaEnv
}
