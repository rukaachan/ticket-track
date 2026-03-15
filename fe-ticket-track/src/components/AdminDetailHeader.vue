<script setup lang="ts">
import { useSlots } from 'vue'
import AdminSidebarToggle from '@/components/AdminSidebarToggle.vue'

defineProps<{
  title: string
}>()

const slots = useSlots()
</script>

<template>
  <header
    class="z-10 flex min-h-20 flex-col gap-4 border-b border-slate-200 bg-white/80 px-6 py-4 backdrop-blur-sm sm:px-10 lg:flex-row lg:items-start lg:justify-between"
  >
    <div class="flex items-start gap-3">
      <AdminSidebarToggle />
      <h1 class="admin-page-title">{{ title }}</h1>
    </div>

    <div v-if="slots.actions" class="flex flex-wrap items-center gap-4 lg:justify-end">
      <slot name="actions" />
    </div>
  </header>
</template>
