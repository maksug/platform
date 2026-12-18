<script setup lang="ts">
import { computed, ref, watch } from 'vue'

import { mdiClose, resolveMenuIcon, type MenuIconOption } from '@/icons'
import { MENU_ICON_NAMES } from '@/menuIconNames'

/**
 * Поле выбора иконки: показывает текущую иконку и открывает модальное окно
 * с поиском по полному набору Material Design Icons (шрифт `@mdi/font`).
 */
const props = withDefaults(
    defineProps<{
        modelValue: string | null
        label?: string
        hint?: string
        errorMessages?: string[]
        disabled?: boolean
    }>(),
    {
        label: 'Иконка',
        hint: '',
        errorMessages: () => [],
        disabled: false,
    },
)

const emit = defineEmits<{
    'update:modelValue': [value: string | null]
}>()

const PAGE_SIZE = 120

/** `account-group-outline` → `Account Group Outline`. */
function toLabel(kebabName: string): string {
    return kebabName
        .split('-')
        .filter(Boolean)
        .map((word) => word[0]!.toUpperCase() + word.slice(1))
        .join(' ')
}

const allOptions: MenuIconOption[] = MENU_ICON_NAMES.map((name) => ({
    name: `mdi:${name}`,
    label: toLabel(name),
}))

const dialogOpen = ref(false)
const search = ref('')
const limit = ref(PAGE_SIZE)

const filteredOptions = computed(() => {
    const query = search.value.trim().toLowerCase()
    if (query === '') {
        return allOptions
    }

    const normalized = query.startsWith('mdi:') ? query.slice(4) : query

    return allOptions.filter(
        (option) =>
            option.name.toLowerCase().includes(query) ||
            option.label.toLowerCase().includes(normalized),
    )
})

const visibleOptions = computed(() => filteredOptions.value.slice(0, limit.value))
const hasMore = computed(() => filteredOptions.value.length > limit.value)

watch(search, () => {
    limit.value = PAGE_SIZE
})

function open(): void {
    if (props.disabled) {
        return
    }

    search.value = ''
    limit.value = PAGE_SIZE
    dialogOpen.value = true
}

function select(name: string | null): void {
    emit('update:modelValue', name)
    dialogOpen.value = false
}
</script>

<template>
    <v-text-field
        :model-value="modelValue ?? ''"
        :label="label"
        :hint="hint"
        :persistent-hint="hint !== ''"
        :error-messages="errorMessages"
        :disabled="disabled"
        readonly
        :prepend-inner-icon="resolveMenuIcon(modelValue)"
        @click="open"
    >
        <template #append-inner>
            <v-btn
                v-if="modelValue !== null && !disabled"
                :icon="mdiClose"
                size="x-small"
                variant="text"
                aria-label="Очистить иконку"
                @click.stop="select(null)"
            />
        </template>
    </v-text-field>

    <v-dialog v-model="dialogOpen" max-width="720" scrollable>
        <v-card title="Выбор иконки">
            <v-card-text>
                <v-text-field
                    v-model="search"
                    label="Поиск по названию (например: account, arrow, mdi:home)"
                    clearable
                    hide-details
                    density="compact"
                    class="mb-4"
                />

                <div
                    v-if="filteredOptions.length > 0"
                    class="text-caption text-medium-emphasis mb-2"
                >
                    Найдено: {{ filteredOptions.length }} · показано {{ visibleOptions.length }}
                </div>

                <div v-if="visibleOptions.length > 0" class="icon-grid">
                    <button
                        v-for="option in visibleOptions"
                        :key="option.name"
                        type="button"
                        class="icon-tile"
                        :class="{ 'icon-tile--active': option.name === modelValue }"
                        :title="option.name"
                        :aria-label="`${option.label} (${option.name})`"
                        @click="select(option.name)"
                    >
                        <v-icon size="28" :icon="resolveMenuIcon(option.name)" />
                        <span class="text-caption text-center">{{ option.label }}</span>
                        <span class="text-caption text-medium-emphasis icon-tile__name">
                            {{ option.name }}
                        </span>
                    </button>
                </div>

                <div v-else class="py-6 text-body-2 text-medium-emphasis text-center">
                    Иконка не найдена
                </div>

                <div v-if="hasMore" class="d-flex justify-center mt-4">
                    <v-btn variant="tonal" @click="limit += PAGE_SIZE">
                        Показать ещё ({{ filteredOptions.length - visibleOptions.length }})
                    </v-btn>
                </div>
            </v-card-text>

            <v-card-actions>
                <v-btn variant="text" @click="select(null)">Без иконки</v-btn>
                <v-spacer />
                <v-btn variant="text" @click="dialogOpen = false">Отмена</v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>

<style scoped>
.icon-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 8px;
}

.icon-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 12px 8px;
    border: 1px solid rgba(128, 128, 128, 0.25);
    border-radius: 8px;
    background: transparent;
    cursor: pointer;
    transition:
        background-color 0.15s ease,
        border-color 0.15s ease;
}

.icon-tile:hover {
    border-color: rgb(var(--v-theme-primary));
}

.icon-tile--active {
    border-color: rgb(var(--v-theme-primary));
    background: rgba(var(--v-theme-primary), 0.12);
}

.icon-tile__name {
    word-break: break-all;
    line-height: 1.2;
}
</style>
