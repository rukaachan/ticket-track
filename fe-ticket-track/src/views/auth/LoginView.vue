<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
})
const error = ref('')

async function submit() {
  error.value = ''
  try {
    await auth.login(form.email, form.password)
    const to = auth.user?.role === 'admin' ? '/admin/dashboard' : '/user/tickets'
    await router.push(to)
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Login gagal'
  }
}
</script>

<template>
  <div class="min-h-screen bg-background-light flex items-center justify-center px-4">
    <main class="w-full max-w-md rounded-xl border border-gray-100 bg-white p-8 shadow-lg">
      <h1 class="mb-6 text-center text-2xl font-bold text-primary">TicketTrack</h1>
      <form class="space-y-5" @submit.prevent="submit">
        <div>
          <label class="mb-1 block text-sm font-medium">Email</label>
          <input
            v-model="form.email"
            class="w-full rounded-lg border border-gray-300 px-4 py-2.5"
            type="email"
            required
          />
        </div>
        <div>
          <label class="mb-1 block text-sm font-medium">Password</label>
          <input
            v-model="form.password"
            class="w-full rounded-lg border border-gray-300 px-4 py-2.5"
            type="password"
            required
          />
        </div>

        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

        <button
          class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-white hover:bg-primary-hover"
          :disabled="auth.loading"
          type="submit"
        >
          {{ auth.loading ? 'Loading...' : 'Masuk' }}
        </button>
      </form>

      <p class="mt-6 text-center text-sm text-text-sub-light">
        Belum punya akun?
        <RouterLink class="font-medium text-primary" to="/register">Daftar</RouterLink>
      </p>
    </main>
  </div>
</template>
