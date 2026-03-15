<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import { useAuthStore } from '@/stores/auth'

defineProps<{
  icon?: string
  title?: string
  compact?: boolean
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
    class="inline-flex items-center font-bold text-primary transition-[gap,opacity] duration-300 ease-out hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
    :class="compact ? 'justify-center gap-0' : 'gap-2'"
  >
    <AppIcon :name="icon ?? 'dataset'" class="text-lg" />
    <span
      class="overflow-hidden whitespace-nowrap text-lg transition-[max-width,opacity,transform,margin] duration-300 ease-out"
      :class="compact ? 'ml-0 max-w-0 translate-x-[-6px] opacity-0' : 'ml-0 max-w-[10rem] translate-x-0 opacity-100'"
    >{{ title ?? 'TicketTrack' }}</span>
  </RouterLink>
</template>
