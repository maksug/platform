// Иконки MDI как CSS-классы шрифта @mdi/font (подключён в plugins/vuetify.ts).
// Доступны все иконки Material Design Icons: в бандл попадает шрифт и CSS,
// а не тысячи SVG-путей. Имена констант сохранены прежними, чтобы не менять
// вызовы в компонентах; значение — класс вида `mdi-account-group-outline`.
export const mdiAccountGroupOutline = 'mdi-account-group-outline'
export const mdiAccountOutline = 'mdi-account-outline'
export const mdiAlertCircleOutline = 'mdi-alert-circle-outline'
export const mdiCheckCircleOutline = 'mdi-check-circle-outline'
export const mdiChevronDown = 'mdi-chevron-down'
export const mdiChevronLeft = 'mdi-chevron-left'
export const mdiChevronRight = 'mdi-chevron-right'
export const mdiCircleSmall = 'mdi-circle-small'
export const mdiClose = 'mdi-close'
export const mdiContentSave = 'mdi-content-save'
export const mdiDatabaseOffOutline = 'mdi-database-off-outline'
export const mdiDeleteOutline = 'mdi-delete-outline'
export const mdiEmailOutline = 'mdi-email-outline'
export const mdiEye = 'mdi-eye'
export const mdiEyeOff = 'mdi-eye-off'
export const mdiFilterVariant = 'mdi-filter-variant'
export const mdiHistory = 'mdi-history'
export const mdiKeyOutline = 'mdi-key-outline'
export const mdiLockOpenOutline = 'mdi-lock-open-outline'
export const mdiLockOutline = 'mdi-lock-outline'
export const mdiLogout = 'mdi-logout'
export const mdiMagnify = 'mdi-magnify'
export const mdiMapMarkerOffOutline = 'mdi-map-marker-off-outline'
export const mdiMenu = 'mdi-menu'
export const mdiPencilOutline = 'mdi-pencil-outline'
export const mdiPlus = 'mdi-plus'
export const mdiRefresh = 'mdi-refresh'
export const mdiShieldCheckOutline = 'mdi-shield-check-outline'
export const mdiShieldOffOutline = 'mdi-shield-off-outline'
export const mdiViewDashboardOutline = 'mdi-view-dashboard-outline'
export const mdiWeatherNight = 'mdi-weather-night'
export const mdiWeatherSunny = 'mdi-weather-sunny'

export interface MenuIconOption {
    /** Имя иконки, которое хранится в БД (поле `icon` пункта меню). */
    name: string
    /** Человекочитаемая подпись для выбора в редакторе. */
    label: string
}

/**
 * Имя иконки из БД (`mdi:account-group`, реже `mdi-account-group` или
 * `account-group`) → CSS-класс шрифта (`mdi-account-group`). Неизвестное имя
 * не ломает навигацию: Vuetify просто отрисует пустую ячейку.
 */
export function resolveMenuIcon(name: string | null | undefined): string {
    if (!name) {
        return mdiCircleSmall
    }

    const raw = name.startsWith('mdi:') || name.startsWith('mdi-') ? name.slice(4) : name

    return raw === '' ? mdiCircleSmall : `mdi-${raw}`
}
