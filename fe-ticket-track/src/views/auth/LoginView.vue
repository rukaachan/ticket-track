<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import AuthSplitLayout from '@/components/auth/AuthSplitLayout.vue'
import { useAuthStore } from '@/stores/auth'
import { extractApiErrorMessage, extractApiFieldErrors } from '@/security/apiError'

const auth = useAuthStore()
const router = useRouter()

const form = reactive({
  email: '',
  password: '',
})
const error = ref('')
const fieldErrors = ref<Record<string, string>>({})

async function submit() {
  error.value = ''
  fieldErrors.value = {}
  try {
    await auth.login(form.email, form.password)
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
    eyebrow="Akses"
    title="Masuk ke akun Anda"
    subtitle="Masuk untuk melanjutkan ke workspace tiket."
  >
    <form class="auth-form" @submit.prevent="submit">
      <div class="auth-field">
        <label class="auth-label" for="login-email">Email</label>
        <input
          id="login-email"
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
        <div class="flex items-center justify-between gap-4">
          <label class="auth-label" for="login-password">Kata Sandi</label>
          <RouterLink class="auth-inline-link text-xs sm:text-sm" to="/forgot-password">
            Lupa kata sandi?
          </RouterLink>
        </div>
        <input
          id="login-password"
          v-model="form.password"
          class="auth-input"
          type="password"
          autocomplete="current-password"
          placeholder="Masukkan kata sandi"
          required
        />
        <p v-if="fieldErrors.password" class="text-xs text-red-600">
          {{ fieldErrors.password }}
        </p>
      </div>

      <p v-if="error" class="auth-feedback auth-feedback--error">{{ error }}</p>

      <button class="auth-submit" :disabled="auth.loading" type="submit">
        {{ auth.loading ? 'Memuat...' : 'Masuk' }}
      </button>
    </form>

    <template #footer>
      Belum punya akun?
      <RouterLink class="auth-inline-link" to="/register">Daftar</RouterLink>
    </template>
  </AuthSplitLayout>
</template>
