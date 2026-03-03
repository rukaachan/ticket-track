import type { ApiEnvelope, UserDto } from '@/types/api'
import { api } from './client'

export async function fetchAgents() {
  const response = await api.get<ApiEnvelope<UserDto[]>>('/users/agents')
  return response.data
}
