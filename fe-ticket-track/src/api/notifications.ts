import type { ApiEnvelope, NotificationDto } from '@/types/api'
import { api } from './client'

export async function fetchNotifications(unreadOnly = false) {
  const response = await api.get<ApiEnvelope<NotificationDto[]>>('/notifications', {
    params: { unread_only: unreadOnly ? 1 : 0 },
  })
  return response.data
}

export async function fetchUnreadNotificationCount() {
  const response = await api.get<ApiEnvelope<{ unread_count: number }>>(
    '/notifications/unread-count',
  )
  return response.data
}

export async function markNotificationAsRead(id: number) {
  const response = await api.post<ApiEnvelope<NotificationDto>>(`/notifications/${id}/read`)
  return response.data
}

export async function markAllNotificationsAsRead() {
  const response = await api.post<ApiEnvelope<null>>('/notifications/read-all')
  return response.data
}
