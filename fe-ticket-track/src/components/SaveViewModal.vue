<script setup lang="ts">
import { ref, watch } from 'vue'

const props = defineProps<{
  open: boolean
}>()

const emit = defineEmits<{
  close: []
  submit: [name: string]
}>()

const name = ref('')

watch(
  () => props.open,
  (value) => {
    if (value) {
      name.value = ''
    }
  },
)

function close() {
  emit('close')
}

function submit() {
  const normalized = name.value.trim()
  if (!normalized) {
    return
  }

  emit('submit', normalized)
}
</script>

<template>
  <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-black/30 px-4" @click.self="close">
    <div class="w-full max-w-md rounded-[1.5rem] border border-slate-200 bg-white p-5 shadow-xl sm:p-6">
      <h2 class="text-base font-semibold text-slate-800">Simpan Filter</h2>
      <p class="mt-1 text-sm text-slate-500">Berikan nama untuk filter saat ini.</p>

      <input
        v-model="name"
        class="admin-input mt-4 h-12"
        placeholder="Contoh: High Priority Minggu Ini"
        type="text"
        @keydown.enter.prevent="submit"
      />

      <div class="mt-4 flex justify-end gap-2">
        <button class="btn btn-secondary" type="button" @click="close">
          Batal
        </button>
        <button class="btn btn-primary" :disabled="!name.trim()" type="button" @click="submit">
          Simpan
        </button>
      </div>
    </div>
  </div>
</template>
