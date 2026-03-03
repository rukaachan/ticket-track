export function extractApiErrorMessage(error: unknown): string {
  if (typeof error === 'object' && error !== null && 'response' in error) {
    const response = (error as { response?: { data?: { message?: unknown } } }).response
    if (
      response?.data &&
      typeof response.data.message === 'string' &&
      response.data.message.trim()
    ) {
      return response.data.message
    }
  }

  return 'Unexpected error occurred'
}
