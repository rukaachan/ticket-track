export const authTokenKey = 'tickettrack.token'

export const authStorage = {
  getToken(): string | null {
    return localStorage.getItem(authTokenKey)
  },
  setToken(token: string) {
    localStorage.setItem(authTokenKey, token)
  },
  clearToken() {
    localStorage.removeItem(authTokenKey)
  },
}
