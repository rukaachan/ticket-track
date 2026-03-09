<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AuthSplitLayout from '@/components/auth/AuthSplitLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { extractApiErrorMessage, extractApiFieldErrors } from '@/security/apiError'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  name: '',
  email: '',
  password: '',
})
const error = ref('')
const fieldErrors = ref<Record<string, string>>({})

async function submit() {
  error.value = ''
  fieldErrors.value = {}
  try {
    await auth.register(form.name, form.email, form.password)
    const to = auth.user?.role === 'admin' ? '/admin/dashboard' : '/user/tickets'
    await router.push(to)
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
    fieldErrors.value = extractApiFieldErrors(caughtError)
  }
}
</script>

<template>
  <AuthSplitLayout
    eyebrow="Daftar"
    title="Buat akun baru"
    subtitle="Daftarkan akun untuk mulai menggunakan TicketTrack."
  >
    <form class="auth-form" @submit.prevent="submit">
      <div class="auth-field">
        <label class="auth-label" for="register-name">Nama Lengkap</label>
        <input
          id="register-name"
          v-model="form.name"
          class="auth-input"
          type="text"
          autocomplete="name"
          placeholder="Nama lengkap Anda"
          required
        />
        <p v-if="fieldErrors.name" class="text-xs text-red-600">{{ fieldErrors.name }}</p>
      </div>

      <div class="auth-field">
        <label class="auth-label" for="register-email">Email</label>
        <input
          id="register-email"
          v-model="form.email"
          class="auth-input"
          type="email"
          autocomplete="email"
          placeholder="nama@perusahaan.com"
          required
        />
        <p v-if="fieldErrors.email" class="text-xs text-red-600">{{ fieldErrors.email }}</p>
      </div>

      <div class="auth-field">
        <label class="auth-label" for="register-password">Kata Sandi</label>
        <input
          id="register-password"
          v-model="form.password"
          class="auth-input"
          type="password"
          autocomplete="new-password"
          placeholder="Minimal sesuai kebijakan sistem"
          required
        />
        <p v-if="fieldErrors.password" class="text-xs text-red-600">
          {{ fieldErrors.password }}
        </p>
      </div>

      <p v-if="error" class="auth-feedback auth-feedback--error">{{ error }}</p>

      <button class="auth-submit" :disabled="auth.loading" type="submit">
        {{ auth.loading ? 'Memuat...' : 'Daftar' }}
      </button>
    </form>

    <template #footer>
      Sudah punya akun?
      <RouterLink class="auth-inline-link" to="/login">Masuk</RouterLink>
    </template>
  </AuthSplitLayout>
</template>
