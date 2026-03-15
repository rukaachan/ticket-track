import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import * as authApi from '@/api/auth'
import { authStorage } from '@/security/authStorage'
import type { UserDto } from '@/types/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<UserDto | null>(authStorage.getUser())
  const token = ref<string | null>(authStorage.getToken())
  const loading = ref(false)

  const isAuthenticated = computed(() => Boolean(token.value))
  const isAdmin = computed(() => user.value?.role === 'admin')

  function setSession(nextToken: string, nextUser: UserDto) {
    token.value = nextToken
    user.value = nextUser
    authStorage.setToken(nextToken)
    authStorage.setUser(nextUser)
  }

  function clearSession() {
    token.value = null
    user.value = null
    authStorage.clearToken()
    authStorage.clearUser()
  }

  async function bootstrap() {
    if (!token.value) {
      return
    }

    try {
      const response = await authApi.me()
      user.value = response.data
      authStorage.setUser(response.data)
    } catch {
      clearSession()
    }
  }

  async function login(email: string, password: string) {
    loading.value = true
    try {
      const response = await authApi.login({ email, password })
      setSession(response.data.token, response.data.user)
      return response
    } finally {
      loading.value = false
    }
  }

  async function register(name: string, email: string, password: string) {
    loading.value = true
    try {
      const response = await authApi.register({ name, email, password })
      setSession(response.data.token, response.data.user)
      return response
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    try {
      if (token.value) {
        await authApi.logout()
      }
    } finally {
      clearSession()
    }
  }

  return {
    user,
    token,
    loading,
    isAuthenticated,
    isAdmin,
    bootstrap,
    login,
    register,
    logout,
    clearSession,
  }
})
