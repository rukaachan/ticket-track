<script setup lang="ts">
defineProps<{
  icon?: string
  title?: string
}>()
</script>

<template>
  <div class="flex items-center gap-2 text-primary font-bold">
    <span class="material-symbols-outlined text-3xl">{{ icon ?? 'dataset' }}</span>
    <span class="text-xl">{{ title ?? 'TicketTrack' }}</span>
  </div>
</template>
