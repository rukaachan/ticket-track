import { computed, type Ref } from 'vue'
import type { TicketDto } from '@/types/api'

export function useAdminTicketDetailMeta(
  ticket: Ref<TicketDto | null>,
  replies: Ref<TicketDto['ticket_replies']>,
) {
  const statusTextClass = computed(() => {
    switch (ticket.value?.status) {
      case 'resolved':
        return 'text-green-700'
      case 'onprogress':
        return 'text-yellow-700'
      case 'rejected':
        return 'text-red-700'
      case 'open':
        return 'text-blue-700'
      default:
        return 'text-gray-700'
    }
  })

  const priorityTextClass = computed(() => {
    switch (ticket.value?.priority) {
      case 'high':
        return 'text-red-700'
      case 'medium':
        return 'text-yellow-700'
      case 'low':
        return 'text-green-700'
      default:
        return 'text-gray-700'
    }
  })

  const categoryLabel = computed(() => {
    const rawKategori = (ticket.value as (TicketDto & { category?: string }) | null)?.category
    if (rawKategori && rawKategori.trim()) {
      return rawKategori
    }

    const title = ticket.value?.title?.toLowerCase() ?? ''
    const description = ticket.value?.description?.toLowerCase() ?? ''
    const combined = `${title} ${description}`
    if (
      combined.includes('wifi') ||
      combined.includes('network') ||
      combined.includes('internet') ||
      combined.includes('kabel')
    ) {
      return 'Jaringan'
    }
    return 'Umum'
  })

  const attachmentsCount = computed(() => {
    const value = (ticket.value as (TicketDto & { attachments_count?: number }) | null)?.attachments_count
    if (Number.isFinite(value)) {
      return Number(value)
    }

    return ticket.value?.attachments?.length ?? 0
  })

  const latestReplyAt = computed(() => {
    const lastReply = replies.value?.[replies.value.length - 1]
    return lastReply?.created_at ?? null
  })

  return {
    statusTextClass,
    priorityTextClass,
    categoryLabel,
    attachmentsCount,
    latestReplyAt,
  }
}
