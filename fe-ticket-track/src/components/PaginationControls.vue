<script setup lang="ts">
const props = defineProps<{
  currentPage: number
  lastPage: number
  total: number
}>()

const emit = defineEmits<{
  change: [page: number]
}>()

function goTo(page: number) {
  if (page < 1 || page > props.lastPage || page === props.currentPage) {
    return
  }

  emit('change', page)
}
</script>

<template>
  <div v-if="lastPage > 1" class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3">
    <p class="text-xs text-slate-500">{{ total }} tiket • Halaman {{ currentPage }} / {{ lastPage }}</p>
    <div class="flex items-center gap-2">
      <button
        class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
        :disabled="currentPage <= 1"
        type="button"
        @click="goTo(currentPage - 1)"
      >
        Sebelumnya
      </button>
      <button
        class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
        :disabled="currentPage >= lastPage"
        type="button"
        @click="goTo(currentPage + 1)"
      >
        Berikutnya
      </button>
    </div>
  </div>
</template>
