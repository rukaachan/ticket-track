<script setup lang="ts">
import { computed, defineAsyncComponent, onMounted, ref } from 'vue'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import NotificationBell from '@/components/NotificationBell.vue'
import { fetchDashboardStatistics } from '@/api/dashboard'
import { fetchTickets } from '@/api/tickets'
import { extractApiErrorMessage } from '@/security/apiError'
import { useAuthStore } from '@/stores/auth'
import type { DashboardStatsDto, TicketDto } from '@/types/api'
import { formatDate, statusLabel } from '@/utils'

const DoughnutChart = defineAsyncComponent(async () => {
  const vueChart = await import('vue-chartjs')
  const chart = await import('chart.js')
  chart.Chart.register(chart.ArcElement, chart.Tooltip, chart.Legend)
  return vueChart.Doughnut
})

const auth = useAuthStore()
const loading = ref(false)
const loadingStats = ref(false)
const loadingRecent = ref(false)
const error = ref('')
const stats = ref<DashboardStatsDto | null>(null)
const recentTickets = ref<TicketDto[]>([])
const showMoreKpi = ref(false)
const lastUpdatedAt = ref('')

async function load() {
  loading.value = true
  error.value = ''
  loadingStats.value = true
  loadingRecent.value = true

  const [dashboardResult, ticketsResult] = await Promise.allSettled([
    fetchDashboardStatistics(),
    fetchTickets({ per_page: 3, page: 1 }),
  ])

  if (dashboardResult.status === 'fulfilled') {
    stats.value = dashboardResult.value.data
  } else {
    error.value = extractApiErrorMessage(dashboardResult.reason)
  }
  loadingStats.value = false

  if (ticketsResult.status === 'fulfilled') {
    recentTickets.value = ticketsResult.value.data
  } else if (!error.value) {
    error.value = extractApiErrorMessage(ticketsResult.reason)
  }

  lastUpdatedAt.value = new Date().toISOString()
  loadingRecent.value = false
  loading.value = false
}

const chartData = computed(() => ({
  labels: ['Terbuka', 'Diproses', 'Selesai', 'Ditolak'],
  datasets: [
    {
      data: [
        stats.value?.status_distribution.open ?? 0,
        stats.value?.status_distribution.onprogress ?? 0,
        stats.value?.status_distribution.resolved ?? 0,
        stats.value?.status_distribution.rejected ?? 0,
      ],
      backgroundColor: ['#3b82f6', '#fbbf24', '#10b981', '#ef4444'],
      borderWidth: 0,
      hoverOffset: 15,
      borderRadius: 5,
      cutout: '75%',
    },
  ],
}))

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
  },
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
const openShare = computed(() => {
  const openCount = stats.value?.status_distribution.open ?? 0
  return percentage(openCount, totalTickets.value)
})
const averageResolutionDisplay = computed(
  () => `${Math.max(0, Math.round(avgResolutionTime.value))}h`,
)
const averageFirstResponseDisplay = computed(
  () => `${Math.max(0, Math.round(avgFirstResponseTime.value))}h`,
)

function statusBadgeClass(status: TicketDto['status']) {
  switch (status) {
    case 'resolved':
      return 'bg-emerald-100 text-emerald-700 border border-emerald-200'
    case 'open':
      return 'bg-blue-100 text-blue-700 border border-blue-200'
    case 'onprogress':
      return 'bg-yellow-100 text-yellow-700 border border-yellow-200'
    case 'rejected':
      return 'bg-red-100 text-red-700 border border-red-200'
    default:
      return 'bg-gray-100 text-gray-700 border border-gray-200'
  }
}

onMounted(() => {
  void load()
})
</script>

<template>
  <div class="admin-shell">
    <AdminSidebar />

    <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
      <main class="min-w-0 flex-1 overflow-y-auto p-5 sm:p-6">
        <header class="mb-6 flex items-center justify-between">
          <div>
            <h1 class="admin-page-title">Ringkasan</h1>
            <p class="admin-page-subtitle">Selamat datang kembali, berikut aktivitas hari ini.</p>
          </div>

          <div class="flex items-center gap-4">
            <NotificationBell />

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
        </header>

        <p
          v-if="error"
          class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
        >
          {{ error }}
        </p>
        <p v-if="loading" class="mb-4 text-sm text-slate-500">Memuat dashboard...</p>
        <div class="mb-4 flex items-center justify-between">
          <p v-if="lastUpdatedAt" class="text-xs text-slate-500">
            Terakhir diperbarui: {{ formatDate(lastUpdatedAt) }}
          </p>
          <button
            class="btn btn-secondary btn-sm"
            type="button"
            @click="load"
          >
            Refresh
          </button>
        </div>

        <div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-2">
          <article class="admin-surface p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="rounded-lg bg-blue-50 p-2.5 text-blue-600">
                <span class="material-symbols-outlined text-xl">confirmation_number</span>
              </div>
              <span
                class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-600"
              >
                {{ openShare }}
                <span class="material-symbols-outlined ml-1 text-sm">trending_up</span>
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Total Tiket</p>
            <h3 class="text-2xl font-bold tracking-tight text-slate-800">{{ totalTickets }}</h3>
            <p class="mt-2 text-xs text-slate-500">Total laporan sepanjang waktu</p>
          </article>

          <article class="admin-surface p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="rounded-lg bg-orange-50 p-2.5 text-orange-600">
                <span class="material-symbols-outlined text-xl">pending_actions</span>
              </div>
              <span
                class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-500"
              >
                {{ activeShare }}
                <span class="material-symbols-outlined ml-1 text-sm">trending_down</span>
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Tiket Aktif</p>
            <h3 class="text-2xl font-bold tracking-tight text-slate-800">{{ activeTickets }}</h3>
            <p class="mt-2 text-xs text-slate-500">Sedang diproses</p>
          </article>

          <article class="admin-surface p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="rounded-lg bg-emerald-50 p-2.5 text-emerald-600">
                <span class="material-symbols-outlined text-xl">check_circle</span>
              </div>
              <span
                class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-600"
              >
                {{ resolvedShare }}
                <span class="material-symbols-outlined ml-1 text-sm">trending_up</span>
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Selesai</p>
            <h3 class="text-2xl font-bold tracking-tight text-slate-800">{{ resolvedTickets }}</h3>
            <p class="mt-2 text-xs text-slate-500">Berhasil ditutup</p>
          </article>

          <article class="admin-surface p-4">
            <div class="mb-4 flex items-start justify-between">
              <div class="rounded-lg bg-red-50 p-2.5 text-red-600">
                <span class="material-symbols-outlined text-xl">warning</span>
              </div>
              <span
                class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-600"
              >
                {{ overdueTickets }}
              </span>
            </div>
            <p class="mb-1 text-sm font-medium text-slate-500">Tiket Lewat Batas Waktu</p>
            <h3 class="text-2xl font-bold tracking-tight text-slate-800">{{ overdueTickets }}</h3>
            <p class="mt-2 text-xs text-slate-500">Perlu tindakan segera</p>
          </article>

        </div>

        <div class="mb-8">
          <button
            class="btn btn-secondary"
            type="button"
            @click="showMoreKpi = !showMoreKpi"
          >
            {{ showMoreKpi ? 'Sembunyikan Detail Statistik' : 'Tampilkan Detail Statistik' }}
          </button>

          <div v-if="showMoreKpi" class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
            <article class="admin-surface p-4">
              <div class="mb-4 flex items-start justify-between">
                <div class="rounded-lg bg-indigo-50 p-2.5 text-indigo-600">
                  <span class="material-symbols-outlined text-xl">timelapse</span>
                </div>
                <span
                  class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-600"
                >
                  {{ averageResolutionDisplay }}
                  <span class="material-symbols-outlined ml-1 text-sm">trending_down</span>
                </span>
              </div>
              <p class="mb-1 text-sm font-medium text-slate-500">Rata-rata Waktu Selesai</p>
              <h3 class="text-2xl font-bold tracking-tight text-slate-800">
                {{ avgResolutionTime }} jam
              </h3>
              <p class="mt-2 text-xs text-slate-500">Rata-rata tiket selesai</p>
            </article>

            <article class="admin-surface p-4">
              <div class="mb-4 flex items-start justify-between">
                <div class="rounded-lg bg-purple-50 p-2.5 text-purple-600">
                  <span class="material-symbols-outlined text-xl">quickreply</span>
                </div>
                <span
                  class="inline-flex items-center rounded-full bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-600"
                >
                  {{ averageFirstResponseDisplay }}
                </span>
              </div>
              <p class="mb-1 text-sm font-medium text-slate-500">Rata-rata Respons Awal</p>
              <h3 class="text-2xl font-bold tracking-tight text-slate-800">
                {{ avgFirstResponseTime }} jam
              </h3>
              <p class="mt-2 text-xs text-slate-500">Kecepatan respon awal</p>
            </article>

            <article class="admin-surface p-4">
              <div class="mb-4 flex items-start justify-between">
                <div class="rounded-lg bg-cyan-50 p-2.5 text-cyan-600">
                  <span class="material-symbols-outlined text-xl">star</span>
                </div>
                <span
                  class="inline-flex items-center rounded-full bg-cyan-50 px-2.5 py-1 text-xs font-semibold text-cyan-700"
                >
                  {{ csatTotal }} ulasan
                </span>
              </div>
              <p class="mb-1 text-sm font-medium text-slate-500">Nilai Kepuasan</p>
              <h3 class="text-2xl font-bold tracking-tight text-slate-800">{{ csatAvg }}/5</h3>
              <p class="mt-2 text-xs text-slate-500">Kepuasan pengguna</p>
            </article>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
          <section class="admin-surface lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-200 px-6 py-5">
              <div>
                <h2 class="text-lg font-bold text-slate-800">Aktivitas Terbaru</h2>
                <p class="mt-1 text-xs text-slate-500">Pembaruan tiket dan status terakhir</p>
              </div>
              <RouterLink
                class="rounded-lg px-3 py-1.5 text-sm font-medium text-primary hover:bg-blue-50"
                to="/admin/tickets"
                >Lihat Semua</RouterLink
              >
            </div>

            <div class="max-h-[460px] overflow-auto">
              <p v-if="loadingRecent" class="p-6 text-sm text-slate-500">
                Memuat aktivitas terbaru...
              </p>
              <article
                v-for="ticket in recentTickets"
                :key="ticket.id"
                class="group border-b border-slate-100 p-5 last:border-b-0 hover:bg-slate-50/80"
              >
                <div class="flex items-start justify-between gap-4">
                  <div class="pt-1">
                    <div
                      class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-600"
                    >
                      <span class="material-symbols-outlined text-xl">confirmation_number</span>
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
                    <p class="mb-3 line-clamp-1 text-sm text-slate-500">{{ ticket.description }}</p>
                    <div class="flex flex-wrap items-center gap-3">
                      <span
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="statusBadgeClass(ticket.status)"
                      >
                        <span class="mr-1.5 h-1.5 w-1.5 rounded-full bg-current"></span>
                        {{ statusLabel(ticket.status) }}
                      </span>
                      <span class="inline-flex items-center gap-1 text-xs text-slate-500">
                        <span class="material-symbols-outlined text-sm">schedule</span>
                        {{ formatDate(ticket.created_at) }}
                      </span>
                    </div>
                  </div>
                  <RouterLink
                    :to="`/admin/tickets/${ticket.code}`"
                    class="rounded-full p-1.5 text-slate-400 opacity-0 transition-all group-hover:bg-slate-200 group-hover:opacity-100"
                  >
                    <span class="material-symbols-outlined text-xl">navigate_next</span>
                  </RouterLink>
                </div>
              </article>

              <p v-if="!loading && recentTickets.length === 0" class="p-6 text-sm text-slate-500">
                Belum ada aktivitas. Buka
                <RouterLink class="font-medium text-primary hover:underline" to="/admin/tickets"
                  >manajemen tiket</RouterLink
                >
                untuk mulai memantau tiket.
              </p>
            </div>
          </section>

          <section class="admin-surface flex h-full flex-col">
            <div class="border-b border-slate-200 px-6 py-5">
              <h2 class="text-lg font-bold text-slate-800">Distribusi Status</h2>
              <p class="mt-1 text-xs text-slate-500">Ringkasan berdasarkan status saat ini</p>
            </div>

            <div class="flex flex-1 flex-col items-center justify-center p-6">
              <div class="relative h-64 w-full">
                <p
                  v-if="loadingStats"
                  class="absolute inset-0 z-10 flex items-center justify-center text-sm text-slate-500"
                >
                  Memuat grafik...
                </p>
                <DoughnutChart v-if="stats" :data="chartData" :options="chartOptions" />
                <div
                  class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center"
                >
                  <span class="text-3xl font-bold text-slate-800">{{ totalTickets }}</span>
                  <span class="text-xs uppercase tracking-wide text-slate-500">Total</span>
                </div>
              </div>

              <div class="mt-6 grid w-full grid-cols-2 gap-3">
                <div class="flex items-center rounded-lg p-2 hover:bg-slate-50">
                  <span class="mr-2 h-3 w-3 rounded-full bg-blue-500"></span>
                  <div class="flex flex-col">
                    <span class="text-xs font-medium text-slate-800">Terbuka</span
                    ><span class="text-[10px] text-slate-500"
                      >{{ stats?.status_distribution.open ?? 0 }} tiket</span
                    >
                  </div>
                </div>
                <div class="flex items-center rounded-lg p-2 hover:bg-slate-50">
                  <span class="mr-2 h-3 w-3 rounded-full bg-orange-400"></span>
                  <div class="flex flex-col">
                    <span class="text-xs font-medium text-slate-800">Diproses</span
                    ><span class="text-[10px] text-slate-500"
                      >{{ stats?.status_distribution.onprogress ?? 0 }} tiket</span
                    >
                  </div>
                </div>
                <div class="flex items-center rounded-lg p-2 hover:bg-slate-50">
                  <span class="mr-2 h-3 w-3 rounded-full bg-emerald-500"></span>
                  <div class="flex flex-col">
                    <span class="text-xs font-medium text-slate-800">Selesai</span
                    ><span class="text-[10px] text-slate-500"
                      >{{ stats?.status_distribution.resolved ?? 0 }} tiket</span
                    >
                  </div>
                </div>
                <div class="flex items-center rounded-lg p-2 hover:bg-slate-50">
                  <span class="mr-2 h-3 w-3 rounded-full bg-red-500"></span>
                  <div class="flex flex-col">
                    <span class="text-xs font-medium text-slate-800">Ditolak</span
                    ><span class="text-[10px] text-slate-500"
                      >{{ stats?.status_distribution.rejected ?? 0 }} tiket</span
                    >
                  </div>
                </div>
              </div>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>
</template>
