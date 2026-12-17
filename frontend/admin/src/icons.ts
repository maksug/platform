// Иконки MDI как SVG-пути. Шрифт @mdi/font не подключается: в бандл попадают
// только реально используемые иконки, а не весь набор Material Design Icons.
import {
    mdiAccountGroupOutline,
    mdiAccountOutline,
    mdiAlertCircleOutline,
    mdiCheckCircleOutline,
    mdiChevronDown,
    mdiChevronLeft,
    mdiChevronRight,
    mdiCircleSmall,
    mdiClose,
    mdiContentSave,
    mdiDatabaseOffOutline,
    mdiDeleteOutline,
    mdiEmailOutline,
    mdiEye,
    mdiEyeOff,
    mdiFilterVariant,
    mdiHistory,
    mdiKeyOutline,
    mdiLockOpenOutline,
    mdiLockOutline,
    mdiLogout,
    mdiMagnify,
    mdiMapMarkerOffOutline,
    mdiMenu,
    mdiPencilOutline,
    mdiPlus,
    mdiRefresh,
    mdiShieldCheckOutline,
    mdiShieldOffOutline,
    mdiViewDashboardOutline,
    mdiWeatherNight,
    mdiWeatherSunny,
} from '@mdi/js'

export {
    mdiAccountGroupOutline,
    mdiAccountOutline,
    mdiAlertCircleOutline,
    mdiCheckCircleOutline,
    mdiChevronDown,
    mdiChevronLeft,
    mdiChevronRight,
    mdiClose,
    mdiContentSave,
    mdiDatabaseOffOutline,
    mdiDeleteOutline,
    mdiEmailOutline,
    mdiEye,
    mdiEyeOff,
    mdiFilterVariant,
    mdiHistory,
    mdiKeyOutline,
    mdiLockOpenOutline,
    mdiLockOutline,
    mdiLogout,
    mdiMagnify,
    mdiMapMarkerOffOutline,
    mdiMenu,
    mdiPencilOutline,
    mdiPlus,
    mdiRefresh,
    mdiShieldCheckOutline,
    mdiShieldOffOutline,
    mdiViewDashboardOutline,
    mdiWeatherNight,
    mdiWeatherSunny,
}

/**
 * Белый список иконок для пунктов меню из API: в базе хранится имя вида
 * `mdi:history`, а в бандл попадают только перечисленные здесь SVG-пути.
 * Неизвестное имя не ломает навигацию — показывается нейтральная точка.
 */
const MENU_ICONS: Record<string, string> = {
    'mdi:view-dashboard': mdiViewDashboardOutline,
    'mdi:view-dashboard-outline': mdiViewDashboardOutline,
    'mdi:account-group': mdiAccountGroupOutline,
    'mdi:account-group-outline': mdiAccountGroupOutline,
    'mdi:shield-account': mdiShieldCheckOutline,
    'mdi:shield-check-outline': mdiShieldCheckOutline,
    'mdi:key-outline': mdiKeyOutline,
    'mdi:history': mdiHistory,
    'mdi:menu': mdiMenu,
}

export function resolveMenuIcon(name: string | null | undefined): string {
    const icon = name ? MENU_ICONS[name] : undefined

    return icon ?? mdiCircleSmall
}
