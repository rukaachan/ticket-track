import type { ApiEnvelope, UserDto } from '@/types/api'
import { api } from './client'

export interface LoginPayload {
  email: string
  password: string
}

export interface RegisterPayload {
  name: string
  email: string
  password: string
}

interface AuthPayload {
  user: UserDto
  token: string
}

interface EmptyPayload {
  message: string
  data: null
}

export async function login(payload: LoginPayload) {
  const response = await api.post<ApiEnvelope<AuthPayload>>('/login', payload)
  return response.data
}

export async function register(payload: RegisterPayload) {
  const response = await api.post<ApiEnvelope<AuthPayload>>('/register', payload)
  return response.data
}

export async function me() {
  const response = await api.get<ApiEnvelope<UserDto>>('/me')
  return response.data
}

export async function logout() {
  const response = await api.post<ApiEnvelope<null>>('/logout')
  return response.data
}

export async function forgotPassword(email: string) {
  const response = await api.post<EmptyPayload>('/forgot-password', { email })
  return response.data
}

export async function resetPassword(payload: {
  email: string
  token: string
  password: string
  password_confirmation: string
}) {
  const response = await api.post<EmptyPayload>('/reset-password', payload)
  return response.data
}
