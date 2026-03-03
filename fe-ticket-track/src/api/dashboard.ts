import type { ApiEnvelope, DashboardStatsDto } from '@/types/api'
import { api } from './client'

export async function fetchDashboardStatistics() {
  const response = await api.get<ApiEnvelope<DashboardStatsDto>>('/dashboard/statistics')
  return response.data
}
