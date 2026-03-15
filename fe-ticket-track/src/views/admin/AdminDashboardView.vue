<script setup lang="ts">
import { computed, defineAsyncComponent, onMounted, onUnmounted, ref } from 'vue'
import AppIcon from '@/components/AppIcon.vue'
import AdminPageHeader from '@/components/AdminPageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { fetchDashboardRecentTickets, fetchDashboardStatistics } from '@/api/dashboard'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import { extractApiErrorMessage } from '@/security/apiError'
import { getCachedDashboardOverview, setCachedDashboardOverview } from '@/security/dashboardStatsCache'
import { useAuthStore } from '@/stores/auth'
import type { DashboardOverviewDto, DashboardRecentTicketDto } from '@/types/api'
import { formatDate } from '@/utils'

const DashboardStatusDonut = defineAsyncComponent(() => import('@/components/DashboardStatusDonut.vue'))

const cachedDashboardOverview = getCachedDashboardOverview()

const auth = useAuthStore()
const loading = ref(!cachedDashboardOverview)
const loadingStats = ref(!cachedDashboardOverview)
const loadingRecent = ref(false)
const error = ref('')
const stats = ref<DashboardOverviewDto | null>(cachedDashboardOverview?.stats ?? null)
const recentTickets = ref<DashboardRecentTicketDto[]>([])
const showMoreKpi = ref(false)
const showStatusDonut = ref(false)
const lastUpdatedAt = ref(cachedDashboardOverview?.cachedAt ?? '')
const kpiSkeletons = [1, 2, 3, 4]
const activitySkeletons = [1, 2, 3]
let recentLoadTimer: ReturnType<typeof setTimeout> | number | null = null
let statusDonutTimer: ReturnType<typeof setTimeout> | number | null = null

function scheduleAfterFirstPaint(callback: () => void, delay = 0) {
  if (typeof globalThis === 'undefined') {
    callback()
    return 0
  }

  const idleScheduler = (globalThis as typeof globalThis & {
    requestIdleCallback?: (handler: () => void, options?: { timeout: number }) => number
  }).requestIdleCallback

  if (idleScheduler) {
    return idleScheduler(callback, { timeout: 1500 })
  }

  return globalThis.setTimeout(callback, delay)
}

function scheduleRecentTicketsLoad() {
  if (recentLoadTimer) {
    return
  }

  recentLoadTimer = scheduleAfterFirstPaint(() => {
    recentLoadTimer = null
    void loadRecentTickets()
  }, 600)
}

function scheduleStatusDonutLoad() {
  if (showStatusDonut.value || statusDonutTimer) {
    return
  }

  statusDonutTimer = scheduleAfterFirstPaint(() => {
    showStatusDonut.value = true
    statusDonutTimer = null
  }, 700)
}

async function loadRecentTickets() {
  loadingRecent.value = true

  try {
    const response = await fetchDashboardRecentTickets()
    recentTickets.value = response.data
  } catch {
    recentTickets.value = []
  } finally {
    loadingRecent.value = false
  }
}

async function load() {
  loading.value = true
  loadingStats.value = true
  error.value = ''

  try {
    const response = await fetchDashboardStatistics()
    stats.value = response.data
    setCachedDashboardOverview(response.data)
    lastUpdatedAt.value = new Date().toISOString()

    scheduleStatusDonutLoad()
    scheduleRecentTicketsLoad()
  } catch (reason) {
    error.value = extractApiErrorMessage(reason)
  } finally {
    loading.value = false
    loadingStats.value = false
  }
}
const totalTickets = computed(() => stats.value?.total_tickets ?? 0)
const activeTickets = computed(() => stats.value?.active_tickets ?? 0)
const resolvedTickets = computed(() => stats.value?.resolved_tickets ?? 0)
const avgResolutionTime = computed(() => stats.value?.avg_resolution_time ?? 0)
const avgFirstResponseTime = computed(() => stats.value?.avg_first_response_time_hours ?? 0)
const overdueTickets = computed(() => stats.value?.overdue_tickets ?? 0)
const csatAvg = computed(() => stats.value?.csat_avg ?? 0)
const csatTotal = computed(() => stats.value?.csat_total ?? 0)
const adminName = computed(() => auth.user?.name ?? 'Admin')
const adminInitials = computed(() => {
  const words = adminName.value.trim().split(/\s+/).filter(Boolean)
  if (!words.length) {
    return 'AD'
  }

  return words
    .slice(0, 2)
    .map((word) => word[0]?.toUpperCase() ?? '')
    .join('')
})

function percentage(part: number, total: number) {
  if (!total) {
    return '0%'
  }

  return `${Math.round((part / total) * 100)}%`
}

const activeShare = computed(() => percentage(activeTickets.value, totalTickets.value))
const resolvedShare = computed(() => percentage(resolvedTickets.value, totalTickets.value))
const openShare = computed(() => percentage(stats.value?.status_distribution.open ?? 0, totalTickets.value))
const averageResolutionDisplay = computed(() => `${Math.max(0, Math.round(avgResolutionTime.value))}h`)
const averageFirstResponseDisplay = computed(
  () => `${Math.max(0, Math.round(avgFirstResponseTime.value))}h`,
)
const notificationsPath = computed(() => {
  if (auth.user?.role === 'admin') {
    return '/admin/notifications'
  }

  return '/user/notifications'
})
const unreadNotificationCount = computed(() => Math.max(0, stats.value?.unread_notification_count ?? 0))

onMounted(() => {
  if (stats.value) {
    scheduleStatusDonutLoad()
  }

  void load()
})

onUnmounted(() => {
  if (recentLoadTimer) {
    window.clearTimeout(recentLoadTimer)
    recentLoadTimer = null
  }

  if (statusDonutTimer) {
    window.clearTimeout(statusDonutTimer)
    statusDonutTimer = null
  }
})

const dashboardStatusMessage = computed(() => {
  if (error.value) {
    return error.value
  }

  if (loadingStats.value) {
    return 'Memuat ringkasan terbaru...'
  }

  if (lastUpdatedAt.value) {
    return `Terakhir diperbarui: ${formatDate(lastUpdatedAt.value)}`
  }

  return 'Ringkasan siap ditinjau.'
})

const dashboardStatusHint = computed(() => {
  if (error.value) {
    return 'Coba muat ulang dashboard untuk mengambil data terbaru.'
  }

  if (loadingStats.value) {
    return 'Panel statistik ditahan tetap stabil saat data utama diproses.'
  }

  return 'Statistik utama, aktivitas terbaru, dan notifikasi siap dipantau.'
})
</script>

<template>
  <div class="admin-shell">
    <AdminSidebar />

    <main class="admin-main">
      <AdminPageHeader title="Ringkasan" subtitle="Pantau tiket prioritas hari ini.">
        <template #actions>
          <div class="flex items-center gap-4">
            <RouterLink
              :aria-label="`Lihat notifikasi, ${unreadNotificationCount} belum dibaca`"
              :to="notificationsPath"
              class="btn-icon relative"
            >
              <AppIcon name="notifications" />
              <span
                v-if="unreadNotificationCount > 0"
                class="absolute right-[9px] top-[9px] block h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-white"
              ></span>
              <span class="sr-only">Lihat notifikasi</span>
            </RouterLink>

            <div class="flex items-center gap-3 border-l border-slate-200 pl-4">
              <div class="hidden text-right sm:block">
                <span class="block text-sm font-semibold text-slate-800">{{ adminName }}</span>
                <span class="block text-xs text-slate-500">Admin</span>
              </div>
              <div
                class="flex h-10 w-10 items-center justify-center rounded-full bg-gradient-to-tr from-blue-500 to-indigo-600 text-sm font-bold text-white"
              >
                {{ adminInitials }}
              </div>
            </div>
          </div>
        </template>
      </AdminPageHeader>

      <div
        class="mb-4 flex min-h-[4.5rem] flex-col gap-3 rounded-2xl border border-slate-200 bg-white/80 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
      >
        <div class="min-w-0" aria-live="polite">
          <p class="text-sm font-medium" :class="error ? 'text-red-700' : 'text-slate-700'">
            {{ dashboardStatusMessage }}
          </p>
          <p class="mt-1 text-xs" :class="error ? 'text-red-600' : 'text-slate-500'">
            {{ dashboardStatusHint }}
          </p>
        </div>
        <div class="ml-auto">
          <button class="btn btn-secondary btn-sm" type="button" @click="load">Refresh</button>
        </div>
      </div>

      <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
        <template v-if="loadingStats && !stats">
          <article
            v-for="item in kpiSkeletons"
            :key="item"
            class="admin-surface min-h-[11rem] animate-pulse p-4"
          >
            <div class="mb-6 flex items-start justify-between">
              <div class="h-12 w-12 rounded-lg bg-slate-200"></div>
              <div class="h-6 w-16 rounded-full bg-slate-200"></div>
            </div>
            <div class="h-4 w-28 rounded bg-slate-200"></div>
            <div class="mt-3 h-8 w-20 rounded bg-slate-200"></div>
            <div class="mt-4 h-3 w-32 rounded bg-slate-200"></div>
          </article>
        </template>

        <template v-else>
          <article class="admin-surface min-h-[11rem] p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                <AppIcon name="confirmation_number" />
              </div>
              <span
                class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700"
              >
                {{ openShare }}
                <AppIcon class="ml-1" name="trending_up" />
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Total Tiket</p>
            <p class="text-2xl font-bold tracking-tight text-slate-800">{{ totalTickets }}</p>
            <p class="mt-2 text-xs text-slate-500">Total laporan sepanjang waktu</p>
          </article>

          <article class="admin-surface min-h-[11rem] p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-orange-50 text-orange-700">
                <AppIcon name="pending_actions" />
              </div>
              <span
                class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700"
              >
                {{ activeShare }}
                <AppIcon class="ml-1" name="trending_down" />
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Tiket Aktif</p>
            <p class="text-2xl font-bold tracking-tight text-slate-800">{{ activeTickets }}</p>
            <p class="mt-2 text-xs text-slate-500">Sedang diproses</p>
          </article>

          <article class="admin-surface min-h-[11rem] p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                <AppIcon name="check_circle" />
              </div>
              <span
                class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700"
              >
                {{ resolvedShare }}
                <AppIcon class="ml-1" name="trending_up" />
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Selesai</p>
            <p class="text-2xl font-bold tracking-tight text-slate-800">{{ resolvedTickets }}</p>
            <p class="mt-2 text-xs text-slate-500">Berhasil ditutup</p>
          </article>

          <article class="admin-surface min-h-[11rem] p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-red-50 text-red-700">
                <AppIcon name="warning" />
              </div>
              <span
                class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700"
              >
                {{ overdueTickets }}
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Tiket Lewat Batas Waktu</p>
            <p class="text-2xl font-bold tracking-tight text-slate-800">{{ overdueTickets }}</p>
            <p class="mt-2 text-xs text-slate-500">Perlu tindakan segera</p>
          </article>
        </template>
      </div>

      <div class="mb-8">
        <button class="btn btn-secondary" type="button" @click="showMoreKpi = !showMoreKpi">
          {{ showMoreKpi ? 'Sembunyikan Detail Statistik' : 'Tampilkan Detail Statistik' }}
        </button>

        <div v-if="showMoreKpi" class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
          <article class="admin-surface min-h-[11rem] p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-700">
                <AppIcon name="timelapse" />
              </div>
              <span
                class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700"
              >
                {{ averageResolutionDisplay }}
                <AppIcon class="ml-1" name="trending_down" />
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Rata-rata Waktu Selesai</p>
            <p class="text-2xl font-bold tracking-tight text-slate-800">{{ avgResolutionTime }} jam</p>
            <p class="mt-2 text-xs text-slate-500">Rata-rata tiket selesai</p>
          </article>

          <article class="admin-surface min-h-[11rem] p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-purple-50 text-purple-700">
                <AppIcon name="quickreply" />
              </div>
              <span
                class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-1 text-xs font-semibold text-purple-700"
              >
                {{ averageFirstResponseDisplay }}
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Rata-rata Respons Awal</p>
            <p class="text-2xl font-bold tracking-tight text-slate-800">{{ avgFirstResponseTime }} jam</p>
            <p class="mt-2 text-xs text-slate-500">Kecepatan respon awal</p>
          </article>

          <article class="admin-surface min-h-[11rem] p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-cyan-50 text-cyan-700">
                <AppIcon name="star" />
              </div>
              <span
                class="inline-flex items-center rounded-full bg-cyan-100 px-2.5 py-1 text-xs font-semibold text-cyan-800"
              >
                {{ csatTotal }} ulasan
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Nilai Kepuasan</p>
            <p class="text-2xl font-bold tracking-tight text-slate-800">{{ csatAvg }}/5</p>
            <p class="mt-2 text-xs text-slate-500">Kepuasan pengguna</p>
          </article>
        </div>
      </div>

      <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="admin-surface min-h-[28rem] lg:col-span-2">
          <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
            <div>
              <h2 class="text-lg font-bold text-slate-800">Aktivitas Terbaru</h2>
              <p class="mt-1 text-xs text-slate-500">Pembaruan tiket dan status terakhir</p>
            </div>
            <RouterLink
              class="rounded-lg px-3 py-1.5 text-sm font-medium text-primary hover:bg-blue-50"
              to="/admin/tickets"
            >
              Lihat Semua
            </RouterLink>
          </div>

          <div class="max-h-[460px] overflow-auto">
            <template v-if="loadingRecent && recentTickets.length === 0">
              <article
                v-for="item in activitySkeletons"
                :key="item"
                class="border-b border-slate-100 p-5 last:border-b-0"
              >
                <div class="flex items-start gap-4 animate-pulse">
                  <div class="h-10 w-10 rounded-full bg-slate-200"></div>
                  <div class="flex-1 space-y-3">
                    <div class="h-4 w-2/3 rounded bg-slate-200"></div>
                    <div class="h-3 w-full rounded bg-slate-200"></div>
                    <div class="h-3 w-32 rounded bg-slate-200"></div>
                  </div>
                </div>
              </article>
            </template>

            <article
              v-for="ticket in recentTickets"
              v-else-if="recentTickets.length > 0"
              :key="ticket.id"
              class="group border-b border-slate-100 p-5 last:border-b-0 hover:bg-slate-50/80"
            >
              <div class="flex items-start justify-between gap-4">
                <div class="pt-1">
                  <div
                    class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-700"
                  >
                    <AppIcon name="confirmation_number" />
                  </div>
                </div>
                <div class="flex-1">
                  <div class="flex items-start justify-between gap-3">
                    <h3
                      class="mb-1 text-base font-semibold text-slate-800 transition-colors group-hover:text-primary"
                    >
                      {{ ticket.title }}
                    </h3>
                    <span class="font-mono text-xs text-slate-500">#{{ ticket.code }}</span>
                  </div>
                  <div class="flex flex-wrap items-center gap-3">
                    <StatusBadge :status="ticket.status" />
                    <span class="inline-flex items-center gap-1 text-xs text-slate-500">
                      <AppIcon name="schedule" />
                      {{ formatDate(ticket.created_at) }}
                    </span>
                  </div>
                </div>
                <RouterLink
                  :aria-label="`Buka detail tiket ${ticket.code}`"
                  :to="`/admin/tickets/${ticket.code}`"
                  class="inline-flex h-9 w-9 items-center justify-center rounded-full text-slate-400 opacity-0 transition-all group-hover:bg-slate-200 group-hover:opacity-100"
                >
                  <AppIcon name="navigate_next" />
                </RouterLink>
              </div>
            </article>

            <p v-else-if="!loading" class="p-6 text-sm text-slate-500">
              Belum ada aktivitas. Buka
              <RouterLink class="font-medium text-primary hover:underline" to="/admin/tickets">
                manajemen tiket
              </RouterLink>
              untuk mulai memantau tiket.
            </p>
          </div>
        </section>

        <section class="admin-surface flex min-h-[28rem] flex-col">
          <div class="border-b border-slate-200 px-6 py-5">
            <h2 class="text-lg font-bold text-slate-800">Distribusi Status</h2>
            <p class="mt-1 text-xs text-slate-500">Ringkasan berdasarkan status saat ini</p>
          </div>

          <div class="flex flex-1 flex-col items-center justify-center p-6">
            <div class="relative h-64 w-full" aria-label="Grafik distribusi status tiket">
              <div
                v-if="loadingStats && !stats"
                class="absolute inset-0 animate-pulse rounded-full bg-slate-100"
              ></div>
              <DashboardStatusDonut v-else-if="stats && showStatusDonut" :stats="stats" />
              <div
                v-else
                class="absolute inset-0 flex items-center justify-center rounded-full border border-dashed border-slate-200 bg-slate-50 text-center text-sm text-slate-500"
              >
                Visual status dimuat setelah ringkasan utama siap.
              </div>
              <div
                class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center"
              >
                <span class="text-3xl font-bold text-slate-800">{{ totalTickets }}</span>
                <span class="text-xs uppercase tracking-wide text-slate-500">Total</span>
              </div>
            </div>

            <p class="sr-only">
              Tiket terbuka {{ stats?.status_distribution.open ?? 0 }}, diproses
              {{ stats?.status_distribution.onprogress ?? 0 }}, selesai
              {{ stats?.status_distribution.resolved ?? 0 }}, ditolak
              {{ stats?.status_distribution.rejected ?? 0 }}.
            </p>

            <div class="mt-6 grid w-full grid-cols-2 gap-3">
              <div class="flex items-center rounded-lg p-2 hover:bg-slate-50">
                <span class="mr-2 h-3 w-3 rounded-full bg-blue-500"></span>
                <div class="flex flex-col">
                  <span class="text-xs font-medium text-slate-800">Terbuka</span>
                  <span class="text-[10px] text-slate-500">{{ stats?.status_distribution.open ?? 0 }} tiket</span>
                </div>
              </div>
              <div class="flex items-center rounded-lg p-2 hover:bg-slate-50">
                <span class="mr-2 h-3 w-3 rounded-full bg-amber-500"></span>
                <div class="flex flex-col">
                  <span class="text-xs font-medium text-slate-800">Diproses</span>
                  <span class="text-[10px] text-slate-500">{{ stats?.status_distribution.onprogress ?? 0 }} tiket</span>
                </div>
              </div>
              <div class="flex items-center rounded-lg p-2 hover:bg-slate-50">
                <span class="mr-2 h-3 w-3 rounded-full bg-emerald-500"></span>
                <div class="flex flex-col">
                  <span class="text-xs font-medium text-slate-800">Selesai</span>
                  <span class="text-[10px] text-slate-500">{{ stats?.status_distribution.resolved ?? 0 }} tiket</span>
                </div>
              </div>
              <div class="flex items-center rounded-lg p-2 hover:bg-slate-50">
                <span class="mr-2 h-3 w-3 rounded-full bg-red-500"></span>
                <div class="flex flex-col">
                  <span class="text-xs font-medium text-slate-800">Ditolak</span>
                  <span class="text-[10px] text-slate-500">{{ stats?.status_distribution.rejected ?? 0 }} tiket</span>
                </div>
              </div>
            </div>
          </div>
        </section>
      </div>
    </main>
  </div>
</template>
