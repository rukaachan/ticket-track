export function formatDate(value: string | null) {
  if (!value) {
    return '-'
  }

  return new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(value))
}

export function statusLabel(status: string) {
  switch (status) {
    case 'open':
      return 'Terbuka'
    case 'onprogress':
      return 'Diproses'
    case 'resolved':
      return 'Selesai'
    case 'rejected':
      return 'Ditolak'
    default:
      return status
  }
}

export function priorityLabel(priority: string) {
  switch (priority) {
    case 'low':
      return 'Rendah'
    case 'medium':
      return 'Sedang'
    case 'high':
      return 'Tinggi'
    default:
      return priority
  }
}

export function ticketEventLabel(type: string) {
  switch (type) {
    case 'ticket_created':
      return 'Tiket dibuat'
    case 'reply_added':
      return 'Balasan ditambahkan'
    case 'status_changed':
      return 'Status diubah'
    case 'assigned':
      return 'Penanggung jawab diubah'
    default:
      return type
  }
}
