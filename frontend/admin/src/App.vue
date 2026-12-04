<script setup lang="ts">
// Layout выбирает сам маршрут: /login и 404 рисуют собственный v-app,
// разделы админки рендерятся внутри AdminLayout.
</script>

<template>
    <router-view />
</template>
