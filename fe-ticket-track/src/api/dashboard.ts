import type { ApiEnvelope, DashboardOverviewDto, DashboardRecentTicketDto } from '@/types/api'
import { api } from './client'

export async function fetchDashboardStatistics() {
  const response = await api.get<ApiEnvelope<DashboardOverviewDto>>('/dashboard/statistics')
  return response.data
}

export async function fetchDashboardRecentTickets() {
  const response = await api.get<ApiEnvelope<DashboardRecentTicketDto[]>>('/dashboard/recent-tickets')
  return response.data
}
