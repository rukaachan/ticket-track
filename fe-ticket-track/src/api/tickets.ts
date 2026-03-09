import type {
  ApiEnvelope,
  PaginationMeta,
  TicketAttachmentDto,
  TicketFeedbackDto,
  TicketEventDto,
  TicketDto,
  TicketPriority,
  TicketReplyDto,
  TicketStatus,
  TicketViewDto,
} from '@/types/api'
import { api } from './client'

export interface TicketListQuery {
  search?: string
  status?: TicketStatus | ''
  priority?: TicketPriority | ''
  created_from?: string
  created_to?: string
  assigned_to?: number | 'me' | ''
  escalated?: boolean
  sort_by?: 'created_at' | 'updated_at' | 'priority' | 'status' | ''
  sort_direction?: 'asc' | 'desc' | ''
  per_page?: number
  page?: number
}

export interface TicketListResponse {
  message: string
  data: TicketDto[]
  meta: PaginationMeta
}

export interface CreateTicketPayload {
  title: string
  description: string
  priority: TicketPriority
}

export interface CreateReplyPayload {
  content: string
  status?: TicketStatus
}

export interface AssignTicketPayload {
  assignee_id: number | null
}

export interface TicketFeedbackPayload {
  rating: number
  comment?: string
}

export async function fetchTickets(query: TicketListQuery = {}) {
  const response = await api.get<TicketListResponse>('/tickets', { params: query })
  return response.data
}

export async function fetchTicket(code: string) {
  const response = await api.get<ApiEnvelope<TicketDto>>(`/tickets/${code}`)
  return response.data
}

export async function fetchTicketEvents(code: string) {
  const response = await api.get<ApiEnvelope<TicketEventDto[]>>(`/tickets/${code}/events`)
  return response.data
}

export async function createTicket(payload: CreateTicketPayload) {
  const response = await api.post<ApiEnvelope<TicketDto>>('/tickets', payload)
  return response.data
}

export async function createReply(code: string, payload: CreateReplyPayload) {
  const response = await api.post<ApiEnvelope<TicketReplyDto>>(`/tickets/${code}/replies`, payload)
  return response.data
}

export async function uploadTicketAttachment(code: string, file: File) {
  const formData = new FormData()
  formData.append('file', file)

  const response = await api.post<ApiEnvelope<TicketAttachmentDto>>(
    `/tickets/${code}/attachments`,
    formData,
    {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    },
  )

  return response.data
}

export async function downloadTicketAttachment(code: string, attachmentId: number) {
  const response = await api.get<Blob>(`/tickets/${code}/attachments/${attachmentId}`, {
    responseType: 'blob',
  })
  return response.data
}

export async function fetchSavedViews() {
  const response = await api.get<ApiEnvelope<TicketViewDto[]>>('/tickets/views')
  return response.data
}

export async function saveView(name: string, filters: TicketListQuery) {
  const response = await api.post<ApiEnvelope<TicketViewDto>>('/tickets/views', {
    name,
    filters,
  })
  return response.data
}

export async function deleteView(id: number) {
  const response = await api.delete<ApiEnvelope<null>>(`/tickets/views/${id}`)
  return response.data
}

export async function assignTicket(code: string, payload: AssignTicketPayload) {
  const response = await api.post<ApiEnvelope<TicketDto>>(`/tickets/${code}/assign`, payload)
  return response.data
}

export async function submitTicketFeedback(code: string, payload: TicketFeedbackPayload) {
  const response = await api.post<ApiEnvelope<TicketFeedbackDto>>(`/tickets/${code}/feedback`, payload)
  return response.data
}
