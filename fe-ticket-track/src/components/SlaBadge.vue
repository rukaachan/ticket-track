<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  state: 'on_track' | 'warning' | 'breached' | 'resolved'
  remainingHours: number
}>()

const label = computed(() => {
  switch (props.state) {
    case 'resolved':
      return 'SLA Selesai'
    case 'breached':
      return 'SLA Terlewati'
    case 'warning':
      return `SLA Warning (${Math.max(0, props.remainingHours)}j)`
    default:
      return `SLA Aman (${Math.max(0, props.remainingHours)}j)`
  }
})

const classes = computed(() => {
  switch (props.state) {
    case 'resolved':
      return 'bg-emerald-100 text-emerald-700 border border-emerald-200'
    case 'breached':
      return 'bg-red-100 text-red-700 border border-red-200'
    case 'warning':
      return 'bg-amber-100 text-amber-700 border border-amber-200'
    default:
      return 'bg-blue-100 text-blue-700 border border-blue-200'
  }
})
</script>

<template>
  <span
    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium"
    :class="classes"
  >
    {{ label }}
  </span>
</template>
