import type { UserDto } from '@/types/api'

export const authTokenKey = 'tickettrack.token'
export const authUserKey = 'tickettrack.user'

export const authStorage = {
  getToken(): string | null {
    return localStorage.getItem(authTokenKey)
  },
  setToken(token: string) {
    localStorage.setItem(authTokenKey, token)
  },
  getUser(): UserDto | null {
    const rawUser = localStorage.getItem(authUserKey)

    if (!rawUser) {
      return null
    }

    try {
      return JSON.parse(rawUser) as UserDto
    } catch {
      localStorage.removeItem(authTokenKey)
      localStorage.removeItem(authUserKey)
      return null
    }
  },
  setUser(user: UserDto) {
    localStorage.setItem(authUserKey, JSON.stringify(user))
  },
  clearToken() {
    localStorage.removeItem(authTokenKey)
  },
  clearUser() {
    localStorage.removeItem(authUserKey)
  },
}
