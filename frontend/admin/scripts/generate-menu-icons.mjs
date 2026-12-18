// Генерирует список имён всех иконок Material Design Icons для пикера.
// Запуск: npm run generate:icons
// Сами SVG-пути в бандл не попадают: иконки рендерятся шрифтом @mdi/font.
import { writeFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import * as mdi from '@mdi/js'

/** `mdiAccountGroupOutline` → `account-group-outline`. */
function toKebabName(pascalName) {
    const body = pascalName.startsWith('mdi') ? pascalName.slice(3) : pascalName

    return body
        .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
        .replace(/([A-Z])([A-Z][a-z])/g, '$1-$2')
        .toLowerCase()
}

const names = Object.keys(mdi)
    .filter((key) => key.startsWith('mdi') && typeof mdi[key] === 'string')
    .map(toKebabName)
    .sort((a, b) => a.localeCompare(b))

const lines = []
for (let i = 0; i < names.length; i += 6) {
    lines.push(`    ${names.slice(i, i + 6).map((name) => `'${name}'`).join(', ')},`)
}

const output = `// Сгенерировано скриптом scripts/generate-menu-icons.mjs — не править руками.
// Запуск: npm run generate:icons

/** Имена всех иконок Material Design Icons (без префикса \`mdi:\`). */
export const MENU_ICON_NAMES: string[] = [
${lines.join('\n')}
]
`

const target = fileURLToPath(new URL('../src/menuIconNames.ts', import.meta.url))
writeFileSync(target, output, 'utf8')

console.log(`OK: ${names.length} icons -> ${target}`)
