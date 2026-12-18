<script setup lang="ts">
import { computed } from 'vue'

import DOMPurify from 'dompurify'
import { marked } from 'marked'

/**
 * Рендер Markdown в безопасный HTML.
 *
 * Контент приходит из БД (статьи помощи) и проходит DOMPurify: теги и
 * атрибуты из чёрного списка вырезаются, поэтому вставка `<script>` или
 * `onerror=` не исполняется.
 */
const props = defineProps<{
    content: string
}>()

const html = computed(() => {
    const raw = marked.parse(props.content, { async: false }) as string
    return DOMPurify.sanitize(raw)
})
</script>

<template>
    <div class="markdown-view" v-html="html" />
</template>

<style scoped>
.markdown-view :deep(h1),
.markdown-view :deep(h2),
.markdown-view :deep(h3) {
    margin: 16px 0 8px;
    font-weight: 600;
}

.markdown-view :deep(p) {
    margin: 8px 0;
}

.markdown-view :deep(ul),
.markdown-view :deep(ol) {
    margin: 8px 0;
    padding-left: 24px;
}

.markdown-view :deep(code) {
    padding: 2px 4px;
    border-radius: 4px;
    background: rgba(0, 0, 0, 0.06);
    font-family: monospace;
}

.markdown-view :deep(pre) {
    padding: 12px;
    border-radius: 4px;
    background: rgba(0, 0, 0, 0.06);
    overflow-x: auto;
}

.markdown-view :deep(blockquote) {
    margin: 8px 0;
    padding-left: 12px;
    border-left: 3px solid rgba(0, 0, 0, 0.2);
    color: rgba(0, 0, 0, 0.7);
}
</style>
