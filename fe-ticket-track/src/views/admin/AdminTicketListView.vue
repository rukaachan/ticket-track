<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AdminSidebar from '@/layouts/AdminSidebar.vue'
import AppIcon from '@/components/AppIcon.vue'
import AdminPageHeader from '@/components/AdminPageHeader.vue'
import PaginationControls from '@/components/PaginationControls.vue'
import SaveViewModal from '@/components/SaveViewModal.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import PriorityBadge from '@/components/PriorityBadge.vue'
import { useTicketListView } from '@/composables/useTicketListView'
import type { TicketDto } from '@/types/api'
import { formatDate } from '@/utils'

const showAdvancedFilters = ref(false)

type TicketFilters = {
  search: string
  status: '' | 'open' | 'onprogress' | 'resolved' | 'rejected'
  priority: '' | 'low' | 'medium' | 'high'
  created_from: string
  created_to: string
  assigned_to: '' | 'me'
  escalated: boolean
  sort_by: '' | 'created_at' | 'updated_at' | 'priority' | 'status'
  sort_direction: '' | 'asc' | 'desc'
}

function asString(value: unknown, fallback = ''): string {
  return typeof value === 'string' ? value : fallback
}

const {
  tickets,
  savedViews,
  selectedViewId,
  loading,
  error,
  currentPage,
  lastPage,
  total,
  showSaveViewModal,
  lastUpdatedAt,
  filters,
  loadSavedViews,
  load,
  onSaveView,
  onDeleteView,
  onApplySavedView,
} = useTicketListView<TicketFilters>({
  initialFilters: {
    search: '',
    status: '',
    priority: '',
    created_from: '',
    created_to: '',
    assigned_to: '',
    escalated: false,
    sort_by: 'created_at',
    sort_direction: 'desc',
  },
  perPage: 15,
  filterCoercers: {
    search: (value) => asString(value),
    status: (value) => asString(value) as TicketFilters['status'],
    priority: (value) => asString(value) as TicketFilters['priority'],
    created_from: (value) => asString(value),
    created_to: (value) => asString(value),
    assigned_to: (value) => asString(value) as TicketFilters['assigned_to'],
    escalated: (value) => String(value ?? 'false') === 'true',
    sort_by: (value) => asString(value, 'created_at') as TicketFilters['sort_by'],
    sort_direction: (value) => asString(value, 'desc') as TicketFilters['sort_direction'],
  },
})

const activeFilterCount = computed(() => {
  return [
    filters.search,
    filters.status,
    filters.priority,
    filters.created_from,
    filters.created_to,
    filters.assigned_to,
    filters.escalated ? 'escalated' : '',
  ].filter(Boolean).length
})

function resetFilters() {
  filters.search = ''
  filters.status = ''
  filters.priority = ''
  filters.created_from = ''
  filters.created_to = ''
  filters.assigned_to = ''
  filters.escalated = false
  filters.sort_by = 'created_at'
  filters.sort_direction = 'desc'
  selectedViewId.value = ''
}

function actionButtonClass(status: TicketDto['status']) {
  if (status === 'resolved') {
    return 'btn-secondary border-green-200 bg-green-50 text-green-700 hover:border-green-300 hover:bg-green-100'
  }

  if (status === 'rejected') {
    return 'btn-destructive'
  }

  return 'btn-primary'
}

function actionLabel(status: TicketDto['status']) {
  if (status === 'resolved') {
    return 'Selesai'
  }

  if (status === 'rejected') {
    return 'Ditolak'
  }

  return 'Buka'
}

onMounted(() => {
  void loadSavedViews()
  void load()
})
</script>

<template>
  <div class="admin-shell">
    <AdminSidebar />

    <main class="admin-main">
      <AdminPageHeader title="Manajemen Tiket" subtitle="Kelola tiket dengan filter, saved view, dan aksi cepat.">
        <template #actions>
          <div class="flex flex-wrap gap-2">
            <div class="admin-stat-chip">
            <AppIcon class="text-sm text-primary" name="confirmation_number" />
            {{ total }} tiket
            </div>
            <div class="admin-stat-chip">
            <AppIcon class="text-sm text-primary" name="schedule" />
            {{ lastUpdatedAt ? formatDate(lastUpdatedAt) : 'Belum diperbarui' }}
            </div>
          </div>
        </template>
      </AdminPageHeader>

      <section class="admin-surface mb-6 p-5 sm:p-6">
        <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
          <div>
            <h2 class="text-base font-semibold text-slate-900">Filter Tiket</h2>
            <p class="mt-1 text-sm text-slate-500">
              Cari tiket lebih cepat tanpa membuat area filter terasa berat.
            </p>
          </div>

          <div class="flex flex-wrap gap-2">
            <span class="inline-flex items-center rounded-full border border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold text-primary">
              {{ activeFilterCount }} filter aktif
            </span>
            <button
              class="btn btn-ghost btn-sm rounded-xl"
              type="button"
              @click="resetFilters"
            >
              Reset
            </button>
          </div>
        </div>

        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-[minmax(0,1.8fr)_13rem_13rem_auto]">
          <div class="md:col-span-2 xl:col-span-1">
            <label class="sr-only" for="ticket-search">Cari tiket</label>
            <input
              id="ticket-search"
              v-model="filters.search"
              class="admin-input"
              placeholder="Cari kode, judul, atau isi tiket"
              type="text"
            />
          </div>

          <div class="xl:max-w-[13rem]">
            <label class="sr-only" for="ticket-status">Status tiket</label>
            <select
              id="ticket-status"
              v-model="filters.status"
              class="admin-input"
            >
              <option value="">Semua Status</option>
              <option value="open">Terbuka</option>
              <option value="onprogress">Diproses</option>
              <option value="resolved">Selesai</option>
              <option value="rejected">Ditolak</option>
            </select>
          </div>

          <div class="xl:max-w-[13rem]">
            <label class="sr-only" for="ticket-priority">Prioritas tiket</label>
            <select
              id="ticket-priority"
              v-model="filters.priority"
              class="admin-input"
            >
              <option value="">Semua Prioritas</option>
              <option value="high">Tinggi</option>
              <option value="medium">Sedang</option>
              <option value="low">Rendah</option>
            </select>
          </div>

          <div class="flex flex-col gap-3 sm:flex-row md:w-fit xl:justify-end">
            <button
              class="btn btn-secondary rounded-xl"
              type="button"
              :aria-expanded="showAdvancedFilters"
              aria-controls="advanced-ticket-filters"
              @click="showAdvancedFilters = !showAdvancedFilters"
            >
              <AppIcon class="text-xs" name="tune" />
              {{ showAdvancedFilters ? 'Tutup Filter' : 'Filter Lanjutan' }}
            </button>

            <button
              class="btn btn-primary rounded-xl"
              type="button"
              @click="load(1)"
            >
              Terapkan
            </button>
          </div>
        </div>

        <div v-show="showAdvancedFilters" id="advanced-ticket-filters" class="admin-subcard-muted mt-4">
          <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
              <h3 class="text-sm font-semibold text-slate-800">Filter Lanjutan</h3>
              <p class="mt-1 text-xs text-slate-500">Atur tanggal, penugasan, dan filter mendesak.</p>
            </div>
          </div>

          <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-[15rem_15rem_15rem_minmax(0,1fr)]">
            <div class="xl:max-w-[15rem]">
              <label class="mb-1 block text-xs font-medium text-slate-600" for="ticket-created-from">
                Dari Tanggal
              </label>
              <input
                id="ticket-created-from"
                v-model="filters.created_from"
                class="admin-input"
                type="date"
              />
            </div>

            <div class="xl:max-w-[15rem]">
              <label class="mb-1 block text-xs font-medium text-slate-600" for="ticket-created-to">
                Sampai Tanggal
              </label>
              <input
                id="ticket-created-to"
                v-model="filters.created_to"
                class="admin-input"
                type="date"
              />
            </div>

            <div class="xl:max-w-[15rem]">
              <label class="mb-1 block text-xs font-medium text-slate-600" for="ticket-assigned">
                Penugasan
              </label>
              <select
                id="ticket-assigned"
                v-model="filters.assigned_to"
                class="admin-input"
              >
                <option value="">Semua Penugasan</option>
                <option value="me">Ditugaskan ke Saya</option>
              </select>
            </div>

            <div class="xl:min-w-[14rem] xl:max-w-[18rem]">
              <span class="mb-1 block text-xs font-medium text-slate-600">Prioritas Tampilan</span>
              <label class="inline-flex h-11 w-full items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-sm text-slate-700 shadow-sm">
                <input
                  v-model="filters.escalated"
                  class="h-4 w-4 rounded border-gray-300 text-primary focus-visible:ring-2 focus-visible:ring-primary/30"
                  type="checkbox"
                />
                Hanya yang Mendesak
              </label>
            </div>
          </div>

          <div class="mt-4 border-t border-slate-200 pt-4">
            <div class="mb-3 flex flex-col gap-1 md:flex-row md:items-end md:justify-between">
              <div>
                <h3 class="text-sm font-semibold text-slate-800">Saved View</h3>
                <p class="mt-1 text-xs text-slate-500">Simpan kombinasi filter yang sering dipakai tim admin.</p>
              </div>
              <div class="text-xs text-slate-400 md:text-right">Simpan, pilih, lalu hapus bila sudah tidak dipakai.</div>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-[minmax(0,22rem)_auto] xl:grid-cols-[minmax(0,22rem)_auto_auto] md:items-end md:justify-start">
              <div class="md:max-w-[22rem]">
                <label class="sr-only" for="saved-view-select">Pilih saved view</label>
                <select
                  id="saved-view-select"
                  v-model="selectedViewId"
                  class="admin-input"
                  @change="onApplySavedView"
                >
                  <option value="">Pilih Saved View</option>
                  <option v-for="view in savedViews" :key="view.id" :value="String(view.id)">
                    {{ view.name }}
                  </option>
                </select>
              </div>

              <button
                class="btn btn-secondary rounded-xl whitespace-nowrap"
                type="button"
                @click="showSaveViewModal = true"
              >
                Simpan View
              </button>

              <button
                class="btn btn-destructive rounded-xl whitespace-nowrap"
                :disabled="!selectedViewId"
                type="button"
                @click="onDeleteView"
              >
                Hapus View
              </button>
            </div>
          </div>
        </div>
      </section>

      <section class="admin-surface overflow-hidden">
        <div class="admin-section-header">
          <div>
            <h2 class="text-base font-semibold text-slate-900">Daftar Tiket</h2>
            <p class="mt-1 text-sm text-slate-500">
              Fokus pada identitas tiket, pelapor, status, prioritas, dan waktu dibuat.
            </p>
          </div>
          <div class="text-sm text-slate-500">
            Halaman {{ currentPage }} dari {{ lastPage }}
          </div>
        </div>

        <div v-if="error" class="mx-4 mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 sm:mx-6">
          {{ error }}
        </div>

        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full border-collapse text-left">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/80">
                <th class="w-[150px] px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">ID Tiket</th>
                <th class="px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Judul</th>
                <th class="w-[170px] px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Pelapor</th>
                <th class="w-[130px] px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Status</th>
                <th class="w-[130px] px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Prioritas</th>
                <th class="w-[170px] px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal</th>
                <th class="w-[132px] px-6 py-4 text-xs font-semibold uppercase tracking-wide text-slate-500">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <template v-if="loading">
                <tr>
                  <td colspan="7" class="px-6 py-8 text-sm text-slate-500">Memuat data tiket...</td>
                </tr>
              </template>

              <template v-else-if="tickets.length === 0">
                <tr>
                  <td colspan="7" class="px-6 py-8 text-sm text-slate-500">
                    Belum ada tiket yang cocok dengan filter saat ini.
                    <RouterLink class="ml-2 font-semibold text-primary hover:underline" to="/admin/dashboard">
                      Lihat ringkasan dashboard
                    </RouterLink>
                  </td>
                </tr>
              </template>

              <template v-else>
                <tr v-for="ticket in tickets" :key="ticket.id" class="transition-colors duration-200 hover:bg-blue-50/40">
                  <td class="px-6 py-5 align-top">
                    <RouterLink
                      :to="`/admin/tickets/${ticket.code}`"
                      class="font-semibold text-primary transition-colors duration-200 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/30"
                    >
                      #{{ ticket.code }}
                    </RouterLink>
                  </td>
                  <td class="px-6 py-5 align-top">
                    <div class="text-sm font-semibold leading-6 text-slate-900">{{ ticket.title }}</div>
                    <div class="mt-1 line-clamp-2 max-w-[30rem] text-sm leading-6 text-slate-500">
                      {{ ticket.description }}
                    </div>
                  </td>
                  <td class="px-6 py-5 align-top text-sm text-slate-700">{{ ticket.user.name }}</td>
                  <td class="px-6 py-5 align-top"><StatusBadge :status="ticket.status" /></td>
                  <td class="px-6 py-5 align-top"><PriorityBadge :priority="ticket.priority" /></td>
                  <td class="px-6 py-5 align-top text-sm text-slate-600">{{ formatDate(ticket.created_at) }}</td>
                  <td class="px-6 py-5 align-top">
                    <RouterLink
                      :to="`/admin/tickets/${ticket.code}`"
                      class="btn btn-sm inline-flex items-center rounded-xl"
                      :class="actionButtonClass(ticket.status)"
                    >
                      <AppIcon class="text-xs" name="reply" />
                      {{ actionLabel(ticket.status) }}
                    </RouterLink>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>

        <div class="space-y-3 p-4 lg:hidden">
          <template v-if="loading">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-5 text-sm text-slate-500">
              Memuat data tiket...
            </div>
          </template>

          <template v-else-if="tickets.length === 0">
            <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-5 text-sm text-slate-500">
              Belum ada tiket yang cocok dengan filter saat ini.
              <RouterLink class="ml-2 font-semibold text-primary hover:underline" to="/admin/dashboard">
                Lihat ringkasan dashboard
              </RouterLink>
            </div>
          </template>

          <template v-else>
            <article
              v-for="ticket in tickets"
              :key="ticket.id"
              class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white p-4 shadow-soft"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <RouterLink
                    :to="`/admin/tickets/${ticket.code}`"
                    class="text-sm font-semibold text-primary transition-colors duration-200 hover:underline"
                  >
                    #{{ ticket.code }}
                  </RouterLink>
                  <h3 class="mt-2 text-base font-semibold leading-6 text-slate-900">
                    {{ ticket.title }}
                  </h3>
                  <p class="mt-1 line-clamp-2 text-sm leading-6 text-slate-500">
                    {{ ticket.description }}
                  </p>
                </div>

                <RouterLink
                  :to="`/admin/tickets/${ticket.code}`"
                  class="btn btn-sm rounded-2xl"
                  :class="actionButtonClass(ticket.status)"
                >
                  {{ actionLabel(ticket.status) }}
                </RouterLink>
              </div>

              <div class="mt-4 flex flex-wrap gap-2">
                <StatusBadge :status="ticket.status" />
                <PriorityBadge :priority="ticket.priority" />
              </div>

              <div class="mt-4 grid grid-cols-2 gap-3 text-sm text-slate-600">
                <div class="admin-subcard border-0 bg-slate-50 px-3 py-2.5">
                  <div class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">Pelapor</div>
                  <div class="mt-1 font-medium text-slate-700">{{ ticket.user.name }}</div>
                </div>
                <div class="admin-subcard border-0 bg-slate-50 px-3 py-2.5">
                  <div class="text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">Tanggal</div>
                  <div class="mt-1 font-medium text-slate-700">{{ formatDate(ticket.created_at) }}</div>
                </div>
              </div>
            </article>
          </template>
        </div>
      </section>

      <PaginationControls
        :current-page="currentPage"
        :last-page="lastPage"
        :total="total"
        @change="load"
      />

      <SaveViewModal
        :open="showSaveViewModal"
        @close="showSaveViewModal = false"
        @submit="onSaveView"
      />
    </main>
  </div>
</template>
