<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ status: 'open' | 'onprogress' | 'resolved' | 'rejected' }>()

const classes = computed(() => {
  switch (props.status) {
    case 'open':
      return 'bg-blue-100 text-blue-800'
    case 'onprogress':
      return 'bg-yellow-100 text-yellow-800'
    case 'resolved':
      return 'bg-green-100 text-green-800'
    case 'rejected':
      return 'bg-red-100 text-red-800'
    default:
      return 'bg-gray-100 text-gray-700'
  }
})

const label = computed(() => {
  switch (props.status) {
    case 'open':
      return 'Terbuka'
    case 'onprogress':
      return 'Diproses'
    case 'resolved':
      return 'Selesai'
    case 'rejected':
      return 'Ditolak'
    default:
      return props.status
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
