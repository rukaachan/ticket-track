<script setup lang="ts">
import { ref } from 'vue'
import AuthSplitLayout from '@/components/auth/AuthSplitLayout.vue'
import { forgotPassword } from '@/api/auth'
import { extractApiErrorMessage, extractApiFieldErrors } from '@/security/apiError'

const email = ref('')
const loading = ref(false)
const successMessage = ref('')
const error = ref('')
const fieldErrors = ref<Record<string, string>>({})

async function submit() {
  loading.value = true
  successMessage.value = ''
  error.value = ''
  fieldErrors.value = {}

  try {
    const response = await forgotPassword(email.value)
    successMessage.value = response.message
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
    title="Lupa kata sandi"
    subtitle="Masukkan email untuk menerima tautan atur ulang."
  >
    <form class="auth-form" @submit.prevent="submit">
      <div class="auth-field">
        <label class="auth-label" for="forgot-email">Email</label>
        <input
          id="forgot-email"
          v-model="email"
          class="auth-input"
          type="email"
          autocomplete="email"
          placeholder="nama@perusahaan.com"
          required
        />
        <p v-if="fieldErrors.email" class="text-xs text-red-600">{{ fieldErrors.email }}</p>
      </div>

      <p v-if="error" class="auth-feedback auth-feedback--error">{{ error }}</p>
      <p v-if="successMessage" class="auth-feedback auth-feedback--success">{{ successMessage }}</p>

      <button class="auth-submit" :disabled="loading" type="submit">
        {{ loading ? 'Mengirim...' : 'Kirim Tautan Atur Ulang' }}
      </button>
    </form>

    <template #footer>
      Kembali ke
      <RouterLink class="auth-inline-link" to="/login">Masuk</RouterLink>
    </template>
  </AuthSplitLayout>
</template>
