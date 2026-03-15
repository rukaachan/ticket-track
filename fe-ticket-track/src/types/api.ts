export type UserRole = 'admin' | 'user'

export interface UserDto {
  id: number
  name: string
  email: string
  role: UserRole
}

export interface TicketReplyDto {
  id: number
  ticket_id: number
  user: UserDto
  content: string
  created_at: string
}

export interface TicketAttachmentDto {
  id: number
  ticket_id: number
  user?: UserDto
  original_name: string
  mime_type: string
  size: number
  created_at: string
}

export type TicketStatus = 'open' | 'onprogress' | 'resolved' | 'rejected'
export type TicketPriority = 'low' | 'medium' | 'high'

export interface TicketDto {
  id: number
  user: UserDto
  assigned_to: UserDto | null
  code: string
  title: string
  description: string
  status: TicketStatus
  priority: TicketPriority
  created_at: string
  updated_at: string
  completed_at: string | null
  escalated_at: string | null
  is_escalated: boolean
  sla_target_hours: number
  sla_remaining_hours: number
  sla_health: 'on_track' | 'warning' | 'breached' | 'resolved'
  ticket_replies_count?: number
  attachments_count?: number
  attachments?: TicketAttachmentDto[]
  ticket_replies?: TicketReplyDto[]
  events?: TicketEventDto[]
  feedback?: TicketFeedbackDto | null
}

export interface TicketEventDto {
  id: number
  type: 'ticket_created' | 'reply_added' | 'status_changed' | 'assigned'
  user: UserDto | null
  metadata: Record<string, unknown>
  created_at: string
}

export interface TicketFeedbackDto {
  id: number
  rating: number
  comment: string | null
  user?: UserDto
  created_at: string
}

export interface TicketViewDto {
  id: number
  name: string
  filters: Record<string, unknown>
  created_at: string
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

export interface DashboardStatsDto {
  total_tickets: number
  active_tickets: number
  open_tickets: number
  resolved_tickets: number
  avg_resolution_time: number
  avg_first_response_time_hours: number
  overdue_tickets: number
  csat_avg: number
  csat_total: number
  status_distribution: Record<TicketStatus, number>
}

export interface DashboardRecentTicketDto {
  id: number
  code: string
  title: string
  status: TicketStatus
  created_at: string
}

export interface DashboardOverviewDto extends DashboardStatsDto {
  unread_notification_count: number
}

export interface NotificationDto {
  id: number
  type: string
  title: string
  body: string | null
  data: Record<string, unknown>
  read_at: string | null
  created_at: string
}

export interface ApiEnvelope<T> {
  message: string
  data: T
  meta?: PaginationMeta
}
