<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/AppIcon.vue'
import UserTopNav from '@/layouts/UserTopNav.vue'
import { createTicket } from '@/api/tickets'
import { extractApiErrorMessage, extractApiFieldErrors } from '@/security/apiError'
import type { TicketPriority } from '@/types/api'

const router = useRouter()
const loading = ref(false)
const error = ref('')
const fieldErrors = ref<Record<string, string>>({})

const form = reactive({
  title: '',
  description: '',
  priority: 'medium' as TicketPriority,
})

async function submit() {
  loading.value = true
  error.value = ''
  fieldErrors.value = {}
  try {
    const response = await createTicket(form)
    await router.push(`/user/tickets/${response.data.code}`)
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
    fieldErrors.value = extractApiFieldErrors(caughtError)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="min-h-screen bg-background-light">
    <UserTopNav />

    <main class="mx-auto mt-8 max-w-5xl px-4">
      <RouterLink
        class="mb-6 inline-flex items-center text-sm text-text-sub-light hover:text-primary"
        to="/user/tickets"
      >
        <AppIcon class="mr-1 text-xs" name="arrow_back" />
        Kembali ke Daftar Tiket
      </RouterLink>

      <section class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="border-b border-gray-100 px-8 py-6">
          <h1 class="text-2xl font-bold">Buat Tiket Baru</h1>
          <p class="text-sm text-text-sub-light">Isi form di bawah ini untuk membuat tiket baru</p>
        </div>

        <form class="space-y-6 px-8 py-8" @submit.prevent="submit">
          <div>
            <label class="mb-2 block text-sm font-medium">Judul Tiket</label>
            <input
              v-model="form.title"
              class="w-full rounded-lg border border-gray-300 px-4 py-3"
              type="text"
              required
            />
            <p v-if="fieldErrors.title" class="mt-1 text-xs text-red-600">{{ fieldErrors.title }}</p>
          </div>

          <div>
            <label class="mb-2 block text-sm font-medium">Prioritas</label>
            <select
              v-model="form.priority"
              class="w-full rounded-lg border border-gray-300 px-4 py-3"
            >
              <option value="low">Low</option>
              <option value="medium">Medium</option>
              <option value="high">High</option>
            </select>
            <p v-if="fieldErrors.priority" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.priority }}
            </p>
          </div>

          <div>
            <label class="mb-2 block text-sm font-medium">Deskripsi</label>
            <textarea
              v-model="form.description"
              class="min-h-40 w-full rounded-lg border border-gray-300 px-4 py-3"
              required
            ></textarea>
            <p v-if="fieldErrors.description" class="mt-1 text-xs text-red-600">
              {{ fieldErrors.description }}
            </p>
          </div>

          <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

          <div class="flex justify-end gap-3">
            <RouterLink
              class="btn btn-secondary"
              to="/user/tickets"
            >
              Batal
            </RouterLink>
            <button
              class="btn btn-primary"
              :disabled="loading"
              type="submit"
            >
              {{ loading ? 'Menyimpan...' : 'Kirim Tiket' }}
            </button>
          </div>
        </form>
      </section>
    </main>
  </div>
</template>
