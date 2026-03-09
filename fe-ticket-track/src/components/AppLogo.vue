<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

defineProps<{
  icon?: string
  title?: string
}>()

const auth = useAuthStore()

const homePath = computed(() => {
  if (auth.user?.role === 'admin') {
    return '/admin/dashboard'
  }

  if (auth.user?.role === 'user') {
    return '/user/tickets'
  }

  return '/login'
})
</script>

<template>
  <RouterLink
    :to="homePath"
    class="inline-flex items-center gap-2 font-bold text-primary transition-opacity duration-200 hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
  >
    <span class="material-symbols-outlined text-3xl">{{ icon ?? 'dataset' }}</span>
    <span class="text-xl">{{ title ?? 'TicketTrack' }}</span>
  </RouterLink>
</template>
