import { setupWorker } from 'msw/browser'

import { handlers } from './handlers'

/**
 * Подключение моков. Вызывается из main.ts только при `VITE_MOCK=true`,
 * чтобы в проде сервисный воркер не регистрировался.
 *
 * Файл `public/mockServiceWorker.js` генерируется `npm run msw:init`
 * и коммитится — иначе контейнерная сборка не воспроизводима.
 */
export async function startMocks(): Promise<void> {
    const worker = setupWorker(...handlers)

    await worker.start({
        // Сеты вне моков (vite HMR, шрифты) идут напрямую.
        // В msw 3 опция переименована из onUnhandledRequest в onUnhandledFrame.
        onUnhandledFrame: 'bypass',
        quiet: true,
    })
}
