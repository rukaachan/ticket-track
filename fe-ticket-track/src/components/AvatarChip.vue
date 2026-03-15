<script setup lang="ts">
import { computed } from 'vue'
import AppIcon from '@/components/AppIcon.vue'
import { useAuthStore } from '@/stores/auth'

defineEmits<{
  click: []
}>()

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

const displayName = computed(() => auth.user?.name ?? 'Pengguna')
const displayRole = computed(() => (auth.user?.role === 'admin' ? 'Admin' : 'User'))
</script>

<template>
  <button
    class="flex min-h-11 items-center gap-3 rounded-full border border-slate-300 bg-white py-1 pl-1 pr-3 text-left shadow-sm transition-colors duration-200 hover:border-blue-200 hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/20"
    type="button"
    @click="$emit('click')"
  >
    <div
      class="flex h-9 w-9 items-center justify-center rounded-full bg-primary text-xs font-semibold text-white"
    >
      {{ initials }}
    </div>
    <div class="hidden min-w-0 sm:block">
      <div class="truncate text-sm font-semibold text-slate-800">{{ displayName }}</div>
      <div class="text-xs text-slate-500">{{ displayRole }}</div>
    </div>
    <AppIcon class="text-xs text-slate-400" name="chevron_right" />
  </button>
</template>
