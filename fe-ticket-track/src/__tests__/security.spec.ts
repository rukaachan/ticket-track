import { beforeEach, describe, expect, it, vi } from 'vitest'

import { authStorage, authTokenKey } from '@/security/authStorage'
import { extractApiErrorMessage } from '@/security/apiError'
import { setUnauthorizedHandler } from '@/api/client'

describe('security helpers', () => {
  beforeEach(() => {
    localStorage.clear()
    setUnauthorizedHandler(null)
  })

  it('stores and clears auth token via centralized storage', () => {
    authStorage.setToken('abc')
    expect(localStorage.getItem(authTokenKey)).toBe('abc')
    expect(authStorage.getToken()).toBe('abc')

    authStorage.clearToken()
    expect(localStorage.getItem(authTokenKey)).toBeNull()
    expect(authStorage.getToken()).toBeNull()
  })

  it('extracts api error message safely', () => {
    expect(extractApiErrorMessage({ response: { data: { message: 'Bad request' } } })).toBe(
      'Bad request',
    )
    expect(extractApiErrorMessage({})).toBe('Unexpected error occurred')
    expect(extractApiErrorMessage(null)).toBe('Unexpected error occurred')
  })

  it('registers and clears unauthorized handler', () => {
    const handler = vi.fn()
    setUnauthorizedHandler(handler)
    setUnauthorizedHandler(null)
    expect(handler).not.toHaveBeenCalled()
  })
})
