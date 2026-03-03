<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  name: '',
  email: '',
  password: '',
})
const error = ref('')

async function submit() {
  error.value = ''
  try {
    await auth.register(form.name, form.email, form.password)
    const to = auth.user?.role === 'admin' ? '/admin/dashboard' : '/user/tickets'
    await router.push(to)
  } catch (e: any) {
    error.value = e?.response?.data?.message ?? 'Registrasi gagal'
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#f9fafb] flex items-center justify-center px-4">
    <main class="w-full max-w-[440px] rounded-2xl border border-gray-100 bg-white p-10 shadow-card">
      <div class="mb-8 text-center">
        <h1 class="text-2xl font-bold text-primary">TicketTrack</h1>
        <p class="mt-2 text-sm text-text-sub-light">Create your account</p>
      </div>

      <form class="space-y-5" @submit.prevent="submit">
        <div>
          <label class="mb-1.5 block text-sm font-medium">Full Name</label>
          <input
            v-model="form.name"
            class="w-full rounded-xl border border-gray-300 px-4 py-3"
            type="text"
            required
          />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">Email</label>
          <input
            v-model="form.email"
            class="w-full rounded-xl border border-gray-300 px-4 py-3"
            type="email"
            required
          />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">Password</label>
          <input
            v-model="form.password"
            class="w-full rounded-xl border border-gray-300 px-4 py-3"
            type="password"
            required
          />
        </div>

        <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

        <button
          class="w-full rounded-xl bg-primary px-4 py-3 text-sm font-medium text-white hover:bg-primary-hover"
          :disabled="auth.loading"
          type="submit"
        >
          {{ auth.loading ? 'Loading...' : 'Daftar' }}
        </button>
      </form>

      <p class="mt-6 text-center text-sm text-text-sub-light">
        Sudah punya akun?
        <RouterLink class="font-semibold text-primary" to="/login">Masuk</RouterLink>
      </p>
    </main>
  </div>
</template>
