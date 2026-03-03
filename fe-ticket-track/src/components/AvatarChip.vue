<script setup lang="ts">
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const initials = computed(() => {
  const name = auth.user?.name ?? 'User'
  const tokens = name.split(' ').filter(Boolean)
  return (
    tokens
      .slice(0, 2)
      .map((token) => token[0]?.toUpperCase())
      .join('') || 'U'
  )
})
</script>

<template>
  <div class="flex items-center gap-2 rounded-full bg-blue-50 pl-1 pr-3 py-1">
    <div
      class="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white"
    >
      {{ initials }}
    </div>
    <span class="material-symbols-outlined text-sm text-gray-500">expand_more</span>
  </div>
</template>
