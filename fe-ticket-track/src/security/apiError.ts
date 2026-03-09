interface ApiErrorPayload {
  message?: unknown
  code?: unknown
  errors?: unknown
}

interface ErrorResponse {
  status?: unknown
  data?: ApiErrorPayload
}

export interface NormalizedApiError {
  message: string
  code: string | null
  status: number | null
  fieldErrors: Record<string, string>
}

const defaultMessage = 'Terjadi kesalahan. Silakan coba lagi.'

function fallbackMessageByStatus(status: number | null): string {
  if (status === 401) {
    return 'Sesi Anda sudah berakhir. Silakan masuk kembali.'
  }

  if (status === 403) {
    return 'Anda tidak memiliki izin untuk melakukan ini.'
  }

  if (status === 404) {
    return 'Data yang Anda minta tidak ditemukan.'
  }

  if (status === 422) {
    return 'Periksa input Anda lalu coba lagi.'
  }

  if (status === 429) {
    return 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'
  }

  if (status !== null && status >= 500) {
    return 'Terjadi kesalahan pada sistem. Silakan coba lagi nanti.'
  }

  return defaultMessage
}

function toFieldErrorMap(errors: unknown): Record<string, string> {
  if (!errors || typeof errors !== 'object') {
    return {}
  }

  const entries = Object.entries(errors)
  const normalized: Record<string, string> = {}

  for (const [field, value] of entries) {
    if (Array.isArray(value) && typeof value[0] === 'string' && value[0].trim()) {
      normalized[field] = value[0]
      continue
    }

    if (typeof value === 'string' && value.trim()) {
      normalized[field] = value
    }
  }

  return normalized
}

export function normalizeApiError(error: unknown): NormalizedApiError {
  const response =
    typeof error === 'object' && error !== null && 'response' in error
      ? ((error as { response?: ErrorResponse }).response ?? null)
      : null

  const status = typeof response?.status === 'number' ? response.status : null
  const payload = response?.data

  const message =
    typeof payload?.message === 'string' && payload.message.trim()
      ? payload.message
      : fallbackMessageByStatus(status)

  const code = typeof payload?.code === 'string' && payload.code.trim() ? payload.code : null

  return {
    message,
    code,
    status,
    fieldErrors: toFieldErrorMap(payload?.errors),
  }
}

export function extractApiErrorMessage(error: unknown): string {
  return normalizeApiError(error).message
}

export function extractApiFieldErrors(error: unknown): Record<string, string> {
  return normalizeApiError(error).fieldErrors
}
