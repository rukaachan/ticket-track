import type { DashboardOverviewDto } from '@/types/api'

const STORAGE_KEY = 'tickettrack.dashboard.overview'
const MAX_AGE_MS = 60_000

interface CachedDashboardOverview {
  stats: DashboardOverviewDto
  cachedAt: string
}

function canUseSessionStorage() {
  return typeof window !== 'undefined' && typeof window.sessionStorage !== 'undefined'
}

export function getCachedDashboardOverview(): CachedDashboardOverview | null {
  if (!canUseSessionStorage()) {
    return null
  }

  try {
    const rawValue = window.sessionStorage.getItem(STORAGE_KEY)

    if (!rawValue) {
      return null
    }

    const parsedValue = JSON.parse(rawValue) as CachedDashboardOverview
    const cachedAt = Date.parse(parsedValue.cachedAt)

    if (!Number.isFinite(cachedAt) || Date.now() - cachedAt > MAX_AGE_MS) {
      window.sessionStorage.removeItem(STORAGE_KEY)
      return null
    }

    return parsedValue
  } catch {
    window.sessionStorage.removeItem(STORAGE_KEY)
    return null
  }
}

export function setCachedDashboardOverview(stats: DashboardOverviewDto) {
  if (!canUseSessionStorage()) {
    return
  }

  const payload: CachedDashboardOverview = {
    stats,
    cachedAt: new Date().toISOString(),
  }

  window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(payload))
}
