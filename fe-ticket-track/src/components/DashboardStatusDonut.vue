<script setup lang="ts">
import { computed } from 'vue'
import type { DashboardOverviewDto } from '@/types/api'

const props = defineProps<{
  stats: DashboardOverviewDto | null
}>()

const radius = 72
const strokeWidth = 22
const normalizedRadius = radius - strokeWidth / 2
const circumference = 2 * Math.PI * normalizedRadius

const segments = computed(() => {
  const openCount = props.stats?.status_distribution.open ?? 0
  const onProgressCount = props.stats?.status_distribution.onprogress ?? 0
  const resolvedCount = props.stats?.status_distribution.resolved ?? 0
  const rejectedCount = props.stats?.status_distribution.rejected ?? 0
  const total = openCount + onProgressCount + resolvedCount + rejectedCount
  let accumulated = 0

  const baseSegments: Array<{ key: string; color: string; count: number }> = [
    { key: 'open', color: '#3b82f6', count: openCount },
    { key: 'onprogress', color: '#f59e0b', count: onProgressCount },
    { key: 'resolved', color: '#10b981', count: resolvedCount },
    { key: 'rejected', color: '#ef4444', count: rejectedCount },
  ]

  return baseSegments.map((segment) => {
    const length = total > 0 ? (segment.count / total) * circumference : 0
    const dashOffset = -accumulated
    accumulated += length

    return {
      ...segment,
      dashArray: `${length} ${circumference - length}`,
      dashOffset,
    }
  })
})
</script>

<template>
  <svg
    viewBox="0 0 160 160"
    class="h-full w-full -rotate-90"
    aria-hidden="true"
  >
    <circle
      cx="80"
      cy="80"
      :r="normalizedRadius"
      fill="none"
      stroke="#e2e8f0"
      :stroke-width="strokeWidth"
    />
    <circle
      v-for="segment in segments"
      :key="segment.key"
      cx="80"
      cy="80"
      :r="normalizedRadius"
      fill="none"
      :stroke="segment.color"
      :stroke-width="strokeWidth"
      stroke-linecap="round"
      :stroke-dasharray="segment.dashArray"
      :stroke-dashoffset="segment.dashOffset"
    />
  </svg>
</template>
