<script setup lang="ts">
import { useSlots } from 'vue'
import AdminSidebarToggle from '@/components/AdminSidebarToggle.vue'

defineProps<{
  title: string
  subtitle?: string
}>()

const slots = useSlots()
</script>

<template>
  <header class="mb-6 flex flex-col gap-4 border-b border-transparent pb-1 lg:flex-row lg:items-start lg:justify-between">
    <div class="flex items-start gap-3">
      <AdminSidebarToggle />

      <div>
        <h1 class="admin-page-title">{{ title }}</h1>
        <p v-if="subtitle" class="admin-page-subtitle">{{ subtitle }}</p>
      </div>
    </div>

    <div v-if="slots.actions" class="flex flex-wrap items-center gap-2 lg:justify-end">
      <slot name="actions" />
    </div>
  </header>
</template>
