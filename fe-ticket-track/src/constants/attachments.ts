export const allowedAttachmentExtensions = [
  'pdf',
  'xls',
  'xlsx',
  'csv',
  'ods',
  'png',
  'jpg',
  'jpeg',
] as const

export const allowedAttachmentAccept = '.pdf,.xls,.xlsx,.csv,.ods,.png,.jpg,.jpeg'

export const maxAttachmentBytes = 5 * 1024 * 1024
