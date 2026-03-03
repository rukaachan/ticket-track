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
