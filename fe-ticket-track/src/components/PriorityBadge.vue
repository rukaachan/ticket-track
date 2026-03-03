<script setup lang="ts">
import { computed } from 'vue'
import { priorityLabel } from '@/utils'

const props = defineProps<{ priority: 'low' | 'medium' | 'high' }>()

const classes = computed(() => {
  switch (props.priority) {
    case 'high':
      return 'bg-red-100 text-red-700'
    case 'medium':
      return 'bg-orange-100 text-orange-700'
    case 'low':
      return 'bg-gray-100 text-gray-700'
    default:
      return 'bg-gray-100 text-gray-700'
  }
})
</script>

<template>
  <span
    class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium"
    :class="classes"
  >
    {{ priorityLabel(priority) }}
  </span>
</template>
