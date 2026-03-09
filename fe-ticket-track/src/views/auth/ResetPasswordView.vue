<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AuthSplitLayout from '@/components/auth/AuthSplitLayout.vue'
import { resetPassword } from '@/api/auth'
import { extractApiErrorMessage, extractApiFieldErrors } from '@/security/apiError'

const route = useRoute()
const router = useRouter()

const form = reactive({
  email: String(route.query.email ?? ''),
  token: String(route.query.token ?? ''),
  password: '',
  password_confirmation: '',
})

const loading = ref(false)
const error = ref('')
const successMessage = ref('')
const fieldErrors = ref<Record<string, string>>({})

async function submit() {
  loading.value = true
  error.value = ''
  successMessage.value = ''
  fieldErrors.value = {}

  try {
    const response = await resetPassword(form)
    successMessage.value = response.message
    setTimeout(() => {
      void router.push('/login')
    }, 800)
  } catch (caughtError: unknown) {
    error.value = extractApiErrorMessage(caughtError)
    fieldErrors.value = extractApiFieldErrors(caughtError)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <AuthSplitLayout
    eyebrow="Reset"
    title="Atur ulang kata sandi"
    subtitle="Masukkan detail reset untuk mengganti kata sandi."
  >
    <form class="auth-form" @submit.prevent="submit">
      <div class="auth-field">
        <label class="auth-label" for="reset-email">Email</label>
        <input
          id="reset-email"
          v-model="form.email"
          class="auth-input"
          type="email"
          autocomplete="email"
          required
        />
        <p v-if="fieldErrors.email" class="text-xs text-red-600">{{ fieldErrors.email }}</p>
      </div>

      <div class="auth-field">
        <label class="auth-label" for="reset-token">Kode Reset</label>
        <input
          id="reset-token"
          v-model="form.token"
          class="auth-input"
          type="text"
          autocomplete="one-time-code"
          required
        />
        <p v-if="fieldErrors.token" class="text-xs text-red-600">{{ fieldErrors.token }}</p>
      </div>

      <div class="auth-field">
        <label class="auth-label" for="reset-password">Kata Sandi Baru</label>
        <input
          id="reset-password"
          v-model="form.password"
          class="auth-input"
          type="password"
          autocomplete="new-password"
          placeholder="Masukkan kata sandi baru"
          required
        />
        <p v-if="fieldErrors.password" class="text-xs text-red-600">{{ fieldErrors.password }}</p>
      </div>

      <div class="auth-field">
        <label class="auth-label" for="reset-password-confirmation">Konfirmasi Kata Sandi</label>
        <input
          id="reset-password-confirmation"
          v-model="form.password_confirmation"
          class="auth-input"
          type="password"
          autocomplete="new-password"
          placeholder="Ulangi kata sandi baru"
          required
        />
      </div>

      <p v-if="error" class="auth-feedback auth-feedback--error">{{ error }}</p>
      <p v-if="successMessage" class="auth-feedback auth-feedback--success">{{ successMessage }}</p>

      <button class="auth-submit" :disabled="loading" type="submit">
        {{ loading ? 'Menyimpan...' : 'Simpan Kata Sandi Baru' }}
      </button>
    </form>
  </AuthSplitLayout>
</template>
